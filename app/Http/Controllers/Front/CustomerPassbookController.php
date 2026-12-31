<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Services\Pdf\PdfService;

class CustomerPassbookController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Ensure customer is logged in. Redirect to login if not.
     */
    private function requireCustomer(): void
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }

        $allowedRoles = ['', 'customer', 'user'];
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, $allowedRoles, true)) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    /**
     * Get the PDO connection.
     */
    private function pdo(): \PDO
    {
        return $this->db->getConnection();
    }

    /**
     * Format amount in Indian currency style with ₹ symbol.
     */
    private function formatCurrency(float $amount): string
    {
        $decimals = ($amount == (int)$amount) ? 0 : 2;
        return '₹' . number_format($amount, $decimals, '.', ',');
    }

    /**
     * GET /customer/passbook
     *
     * Display the customer passbook with booking details, payment ledger,
     * and summary statistics.
     */
    public function passbook(): void
    {
        $this->requireCustomer();

        $customerId = (int)($_SESSION['user_id']);
        $pdo = $this->pdo();
        [$tWhere, $tParams] = $this->tenantWhere();

        $bookings = [];
        $ledger = [];
        $stats = [
            'total_investment'  => 0,
            'total_paid'        => 0,
            'total_outstanding' => 0,
            'next_emi_date'     => null,
        ];
        $paymentSchedules = [];
        $activeBookingId = (int)($_GET['booking_id'] ?? 0);

        try {
            // Fetch all active bookings for this customer
            $sql = "SELECT pb.*, p.plot_number, p.block, p.area_sqft, p.width_ft, p.length_ft,
                           p.facing, p.corner_plot,
                           c.name as colony_name, c.slug as colony_slug
                    FROM plot_bookings pb
                    JOIN plots p ON pb.plot_id = p.id
                    JOIN colonies c ON pb.colony_id = c.id
                    WHERE pb.customer_id = ?
                    AND pb.status NOT IN ('cancelled')
                    {$tWhere}
                    ORDER BY pb.created_at DESC";

            $params = array_merge([$customerId], $tParams);
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $bookings = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Compute payment summary for each booking
            foreach ($bookings as &$booking) {
                $bookingId = (int)$booking['id'];

                // Payment aggregates
                $payStmt = $pdo->prepare(
                    "SELECT
                        COALESCE(SUM(paid_amount), 0) as total_paid,
                        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_installments,
                        COUNT(*) as total_installments,
                        MIN(CASE WHEN status = 'pending' THEN due_date END) as next_due,
                        MAX(CASE WHEN status = 'overdue' THEN DATEDIFF(NOW(), due_date) ELSE 0 END) as overdue_days
                     FROM booking_payment_schedules
                     WHERE booking_id = ?"
                );
                $payStmt->execute([$bookingId]);
                $paySummary = $payStmt->fetch(\PDO::FETCH_ASSOC);

                $booking['total_paid'] = (float)($paySummary['total_paid'] ?? 0);
                $booking['paid_installments'] = (int)($paySummary['paid_installments'] ?? 0);
                $booking['total_installments'] = (int)($paySummary['total_installments'] ?? 0);
                $booking['pending_installments'] = $booking['total_installments'] - $booking['paid_installments'];
                $booking['next_due'] = $paySummary['next_due'] ?? null;
                $booking['overdue_days'] = (int)($paySummary['overdue_days'] ?? 0);
                $booking['plot_price'] = (float)($booking['total_plot_value'] ?? $booking['total_amount'] ?? 0);
                $booking['outstanding'] = $booking['plot_price'] - $booking['total_paid'];

                // Accumulate global stats
                $stats['total_investment'] += $booking['plot_price'];
                $stats['total_paid'] += $booking['total_paid'];
                $stats['total_outstanding'] += max(0, $booking['outstanding']);

                if ($booking['next_due'] && ($stats['next_emi_date'] === null || $booking['next_due'] < $stats['next_emi_date'])) {
                    $stats['next_emi_date'] = $booking['next_due'];
                }
            }
            unset($booking);

            // A URL booking_id must never reach another customer's schedules or
            // payments - only ids from this customer's own booking list pass.
            $ownedBookingIds = array_map('intval', array_column($bookings, 'id'));
            if ($activeBookingId > 0 && !in_array($activeBookingId, $ownedBookingIds, true)) {
                $activeBookingId = 0;
            }

            // If no active booking selected, pick the first one
            if ($activeBookingId <= 0 && !empty($bookings)) {
                $activeBookingId = (int)$bookings[0]['id'];
            }

            // Fetch payment schedules for the active booking
            if ($activeBookingId > 0) {
                $schedStmt = $pdo->prepare(
                    "SELECT * FROM booking_payment_schedules WHERE booking_id = ? ORDER BY installment_no ASC"
                );
                $schedStmt->execute([$activeBookingId]);
                $paymentSchedules = $schedStmt->fetchAll(\PDO::FETCH_ASSOC);
            }

            // Build the ledger from payment schedules + payments table
            if ($activeBookingId > 0) {
                // Fetch paid schedule entries for descriptions
                $paidStmt = $pdo->prepare(
                    "SELECT * FROM booking_payment_schedules
                     WHERE booking_id = ? AND status = 'paid'
                     ORDER BY due_date ASC"
                );
                $paidStmt->execute([$activeBookingId]);
                $paidEntries = $paidStmt->fetchAll(\PDO::FETCH_ASSOC);

                // Fetch payment records linked to this booking
                $paymentSql = "SELECT p.*, p.emi_month
                     FROM payments p
                     WHERE p.booking_id = ?{$tWhere}
                     ORDER BY p.created_at ASC";
                $paymentParams = array_merge([$activeBookingId], $tParams);
                $paymentStmt = $pdo->prepare($paymentSql);
                $paymentStmt->execute($paymentParams);
                $paymentRecords = $paymentStmt->fetchAll(\PDO::FETCH_ASSOC);

                // Merge payment records and schedule entries into a unified ledger
                $rawLedger = [];

                foreach ($paidEntries as $entry) {
                    $rawLedger[] = [
                        'date'        => $entry['paid_date'] ?? $entry['due_date'],
                        'description' => 'EMI Installment #' . $entry['installment_no'],
                        'debit'       => (float)($entry['paid_amount'] ?? 0),
                        'credit'      => 0,
                        'status'      => 'paid',
                        'sort_date'   => $entry['paid_date'] ?? $entry['due_date'],
                        'type'        => 'schedule',
                    ];
                }

                foreach ($paymentRecords as $rec) {
                    $gatewayLabel = $rec['gateway'] ?? 'N/A';
                    $emiLabel = !empty($rec['emi_month']) ? ' (EMI #' . $rec['emi_month'] . ')' : '';
                    $rawLedger[] = [
                        'date'        => $rec['created_at'],
                        'description' => 'Payment via ' . $gatewayLabel . $emiLabel,
                        'debit'       => (float)($rec['total_amount'] ?? $rec['amount'] ?? 0),
                        'credit'      => 0,
                        'status'      => $rec['status'] ?? 'completed',
                        'sort_date'   => $rec['created_at'],
                        'type'        => 'payment',
                        'receipt_available' => true,
                        'payment_id'  => (int)$rec['id'],
                    ];
                }

                // Sort by date ascending
                usort($rawLedger, function ($a, $b) {
                    return strtotime($a['sort_date']) - strtotime($b['sort_date']);
                });

                // Compute running balance
                $runningBalance = 0;
                foreach ($rawLedger as &$row) {
                    $runningBalance += $row['debit'];
                    $row['running_balance'] = $runningBalance;
                    if (!isset($row['receipt_available'])) {
                        $row['receipt_available'] = ($row['debit'] > 0);
                    }
                }
                unset($row);

                $ledger = $rawLedger;
            }
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::passbook error: ' . $e->getMessage());
        }

        // Active OTS scheme + this customer's live overdue payoff (fail-soft).
        $otsBanner = null;
        try {
            $otsScheme = $pdo->prepare(
                "SELECT * FROM ots_schemes WHERE is_active = 1 AND start_date <= CURDATE() AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1"
            );
            $otsScheme->execute();
            $scheme = $otsScheme->fetch(\PDO::FETCH_ASSOC);
            if ($scheme && !empty($bookings)) {
                $odPrincipal = 0.0;
                $odPenalty = 0.0;
                foreach ($bookings as $b) {
                    $odStmt = $pdo->prepare(
                        "SELECT COALESCE(SUM(GREATEST(amount - paid_amount, 0)), 0) od,
                                COALESCE(SUM(accrued_penalty), 0) pen
                         FROM booking_payment_schedules WHERE booking_id = ? AND status = 'overdue'"
                    );
                    $odStmt->execute([(int)$b['id']]);
                    $odRow = $odStmt->fetch(\PDO::FETCH_ASSOC);
                    $odPrincipal += (float)($odRow['od'] ?? 0);
                    $odPenalty += (float)($odRow['pen'] ?? 0);
                }
                $waiverPct = (float)($scheme['waiver_percentage'] ?? 0);
                $otsBanner = [
                    'scheme_name' => $scheme['scheme_name'],
                    'end_date' => $scheme['end_date'],
                    'waiver_percentage' => $waiverPct,
                    'overdue_principal' => $odPrincipal,
                    'overdue_penalty' => $odPenalty,
                    'waived' => round($odPenalty * $waiverPct / 100, 2),
                    'payoff' => round($odPrincipal + $odPenalty * (1 - $waiverPct / 100), 2),
                ];
            }
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::passbook OTS banner: ' . $e->getMessage());
        }

        $this->render('pages/user/passbook', [
            'page_title'       => 'My Passbook',
            'bookings'         => $bookings,
            'activeBookingId'  => $activeBookingId,
            'ledger'           => $ledger,
            'stats'            => $stats,
            'paymentSchedules' => $paymentSchedules,
            'ots_banner'       => $otsBanner,
        ]);
    }

    /**
     * POST /customer/pay-emi/upi-qr (AJAX/JSON)
     *
     * Generate a UPI QR code for EMI payment.
     */
    public function generateUpiQr(): void
    {
        $this->requireCustomer();

        $customerId = (int)($_SESSION['user_id']);
        $pdo = $this->pdo();
        [$tWhere, $tParams] = $this->tenantWhere();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $installmentNo = (int)($_POST['installment_no'] ?? 0);

        // Validate inputs
        if ($bookingId <= 0 || $amount <= 0 || $installmentNo <= 0) {
            $this->jsonResponse([
                'success' => false,
                'error'   => 'Invalid booking, amount, or installment number.',
            ], 400);
            return;
        }

        try {
            // Verify booking belongs to this customer
            $bookStmt = $pdo->prepare(
                "SELECT pb.id, p.plot_number
                 FROM plot_bookings pb
                 JOIN plots p ON pb.plot_id = p.id
                 WHERE pb.id = ? AND pb.customer_id = ? AND pb.status NOT IN ('cancelled')
                 {$tWhere}"
            );
            $bookParams = array_merge([$bookingId, $customerId], $tParams);
            $bookStmt->execute($bookParams);
            $booking = $bookStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$booking) {
                $this->jsonResponse([
                    'success' => false,
                    'error'   => 'Booking not found or does not belong to you.',
                ], 404);
                return;
            }

            // Verify installment exists and is pending
            $instStmt = $pdo->prepare(
                "SELECT * FROM booking_payment_schedules
                 WHERE booking_id = ? AND installment_no = ? AND status = 'pending'"
            );
            $instStmt->execute([$bookingId, $installmentNo]);
            $installment = $instStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$installment) {
                $this->jsonResponse([
                    'success' => false,
                    'error'   => 'Installment not found or already paid.',
                ], 404);
                return;
            }

            $plotNumber = $booking['plot_number'] ?? 'N/A';
            $timestamp = date('YmdHis');
            $txnRef = 'TXN' . $timestamp;

            // Build UPI string
            $upiString = sprintf(
                'upi://pay?pa=%s&pn=%s&am=%.2f&cu=INR&tn=%s&tr=%s',
                \App\Services\PaymentAccountConfig::upiId(),
                \App\Services\PaymentAccountConfig::upiDisplayName(),
                $amount,
                'EMI-' . $plotNumber . '-Inst-' . $installmentNo,
                $txnRef
            );

            // Generate QR code via qrserver.com (free, no API key)
            $upiVpa = \App\Services\PaymentAccountConfig::upiId();
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($upiString);

            $this->jsonResponse([
                'success'        => true,
                'qr_image'       => $qrUrl,
                'upi_link'       => $upiString,
                'upi_id'         => $upiVpa,
                'amount'         => $amount,
                'formatted_amount' => $this->formatCurrency($amount),
                'installment_no' => $installmentNo,
                'plot_number'    => $plotNumber,
                'txn_ref'        => $txnRef,
                'due_date'       => $installment['due_date'] ?? null,
            ]);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::generateUpiQr error: ' . $e->getMessage());
            $this->jsonResponse([
                'success' => false,
                'error'   => 'An unexpected error occurred. Please try again.',
            ], 500);
        }
    }

    /**
     * GET /customer/receipt/{id}
     *
     * Download or display a payment receipt as PDF (or HTML fallback).
     */
    public function downloadReceipt(int $paymentId): void
    {
        $this->requireCustomer();

        $customerId = (int)($_SESSION['user_id']);
        $pdo = $this->pdo();
        $paymentId = (int)$paymentId;

        if ($paymentId <= 0) {
            $this->jsonResponse(['success' => false, 'error' => 'Invalid payment ID.'], 400);
            return;
        }

        try {
            // Fetch payment record and verify it belongs to the customer
            $payStmt = $pdo->prepare(
                "SELECT p.*, bps.installment_no, bps.booking_id,
                        pb.customer_id, pb.plot_id, pb.colony_id,
                        p2.plot_number, p2.block,
                        c.name as colony_name
                 FROM payments p
                 LEFT JOIN booking_payment_schedules bps
                     ON bps.booking_id = p.booking_id AND bps.installment_no = p.emi_month
                 JOIN plot_bookings pb ON pb.id = p.booking_id
                 LEFT JOIN plots p2 ON pb.plot_id = p2.id
                 LEFT JOIN colonies c ON (c.id = pb.colony_id OR c.id = p2.colony_id)
                 WHERE p.id = ? AND pb.customer_id = ?"
            );
            $payStmt->execute([$paymentId, $customerId]);
            $payment = $payStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$payment) {
                // Try fetching from booking_payment_receipts (e.g. from /customer/receipt/{receiptId})
                $rcpStmt = $pdo->prepare(
                    "SELECT bpr.*, bpr.receipt_date AS paid_date, bpr.amount AS paid_amount,
                            bps.installment_no,
                            pb.customer_id, pb.plot_id, pb.colony_id,
                            p2.plot_number, p2.block,
                            c.name as colony_name
                     FROM booking_payment_receipts bpr
                     JOIN plot_bookings pb ON pb.id = bpr.booking_id
                     LEFT JOIN booking_payment_schedules bps ON bps.id = bpr.installment_id
                     LEFT JOIN plots p2 ON pb.plot_id = p2.id
                     LEFT JOIN colonies c ON (c.id = pb.colony_id OR c.id = p2.colony_id)
                     WHERE bpr.id = ? AND pb.customer_id = ?"
                );
                $rcpStmt->execute([$paymentId, $customerId]);
                $payment = $rcpStmt->fetch(\PDO::FETCH_ASSOC);
            }

            if (!$payment) {
                // Try fetching from booking_payment_schedules if payments table has no record
                $schedStmt = $pdo->prepare(
                    "SELECT bps.*, pb.customer_id, pb.plot_id, pb.colony_id,
                            p2.plot_number, p2.block,
                            c.name as colony_name
                     FROM booking_payment_schedules bps
                     JOIN plot_bookings pb ON pb.id = bps.booking_id
                     LEFT JOIN plots p2 ON pb.plot_id = p2.id
                     LEFT JOIN colonies c ON (c.id = pb.colony_id OR c.id = p2.colony_id)
                     WHERE bps.id = ? AND pb.customer_id = ? AND bps.status = 'paid'"
                );
                $schedStmt->execute([$paymentId, $customerId]);
                $payment = $schedStmt->fetch(\PDO::FETCH_ASSOC);

                if (!$payment) {
                    $this->jsonResponse(['success' => false, 'error' => 'Payment record not found.'], 404);
                    return;
                }
            }

            // Fetch customer name
            $userStmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
            $userStmt->execute([$customerId]);
            $user = $userStmt->fetch(\PDO::FETCH_ASSOC);
            $customerName = $user['name'] ?? 'Customer';

            // Build receipt data
            $receiptNumber = !empty($payment['receipt_number']) ? $payment['receipt_number'] : ('REC-' . str_pad((string)$paymentId, 6, '0', STR_PAD_LEFT) . '-' . date('Ym'));
            $receiptData = [
                'receipt_number' => $receiptNumber,
                'date'           => $payment['paid_date'] ?? $payment['created_at'] ?? date('Y-m-d'),
                'customer_name'  => $customerName,
                'plot_number'    => $payment['plot_number'] ?? 'N/A',
                'block'          => $payment['block'] ?? '',
                'colony_name'    => $payment['colony_name'] ?? 'N/A',
                'amount'         => (float)($payment['paid_amount'] ?? $payment['amount'] ?? 0),
                'formatted_amount' => $this->formatCurrency((float)($payment['paid_amount'] ?? $payment['amount'] ?? 0)),
                'payment_mode'   => $payment['gateway'] ?? $payment['payment_mode'] ?? 'N/A',
                'transaction_ref' => $payment['gateway_transaction_id'] ?? $payment['transaction_ref'] ?? '',
                'booking_number' => 'BK-' . str_pad((string)(int)($payment['booking_id'] ?? 0), 6, '0', STR_PAD_LEFT),
                'installment_no' => $payment['installment_no'] ?? $payment['emi_month'] ?? '',
            ];

            // Try to generate PDF via PdfService
            try {
                $pdfService = new PdfService();
                $bookingId = (int)($payment['booking_id'] ?? 0);
                $result = $pdfService->generate(PdfService::TYPE_RECEIPT, $bookingId ?: $paymentId);

                if ($result['success'] && !empty($result['data']['path']) && file_exists($result['data']['path'])) {
                    header('Content-Type: application/pdf');
                    header('Content-Disposition: inline; filename="' . $receiptNumber . '.pdf"');
                    header('Content-Length: ' . filesize($result['data']['path']));
                    header('Cache-Control: private, max-age=0, must-revalidate');
                    readfile($result['data']['path']);
                    exit;
                }
            } catch (\Throwable $e) {
                error_log('CustomerPassbookController::downloadReceipt PDF error: ' . $e->getMessage());
                // Fall through to HTML receipt
            }

            // HTML fallback receipt
            $this->renderReceiptHtml($receiptData);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::downloadReceipt error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to generate receipt.'], 500);
        }
    }

    /**
     * GET /customer/registry/{bookingId}
     *
     * Customer live registry & handover tracker — 7-stage timeline.
     * Resolves the canonical `bookings` registry row (falls back to the
     * customer's `plot_bookings` row when the registry file is not yet opened).
     */
    public function registryTimeline(int $bookingId): void
    {
        $this->requireCustomer();

        $customerId = (int)($_SESSION['user_id'] ?? 0);
        $bookingId = (int)$bookingId;
        if ($bookingId <= 0 || $customerId <= 0) {
            $_SESSION['flash_error'] = 'Invalid booking reference.';
            $this->redirect('/customer/passbook');
            return;
        }

        $resolved = $this->resolveRegistryBooking($bookingId, $customerId);
        if (!$resolved) {
            $_SESSION['flash_error'] = 'Booking not found or does not belong to you.';
            $this->redirect('/customer/passbook');
            return;
        }

        $stages = $this->buildRegistryStages($resolved);
        $completed = 0;
        $currentIndex = -1;
        foreach ($stages as $i => $s) {
            if (($s['status'] ?? '') === 'completed') {
                $completed++;
            } elseif ($currentIndex === -1) {
                $currentIndex = $i;
            }
        }
        $totalStages = count($stages) > 0 ? count($stages) : 1;
        $progressPct = round(($completed / $totalStages) * 100, 1);

        $this->render('customer/registry_timeline', [
            'page_title'      => 'Track Registry Status',
            'booking'         => $resolved['booking'],
            'registry_source' => $resolved['source'],
            'canonical_id'    => (int)$resolved['canonical_id'],
            'stages'          => $stages,
            'completed_count' => $completed,
            'current_index'   => $currentIndex,
            'progress_pct'    => $progressPct,
            'deed'            => $resolved['deed'] ?? null,
            'can_download'    => (bool)($resolved['can_download'] ?? false),
        ]);
    }

    /**
     * GET /customer/possession-certificate/{bookingId}
     *
     * Streams the branded Plot Possession & Handover Certificate PDF.
     * Gated on handed_over possession OR completed registry.
     */
    public function downloadPossessionCertificate(int $bookingId): void
    {
        $this->requireCustomer();

        $customerId = (int)($_SESSION['user_id'] ?? 0);
        $bookingId = (int)$bookingId;
        if ($bookingId <= 0 || $customerId <= 0) {
            $_SESSION['flash_error'] = 'Invalid booking reference.';
            $this->redirect('/customer/passbook');
            return;
        }

        $resolved = $this->resolveRegistryBooking($bookingId, $customerId);
        if (!$resolved || ($resolved['source'] ?? '') !== 'bookings') {
            $_SESSION['flash_error'] = 'Possession certificate is not available for this booking yet.';
            $this->redirect('/customer/passbook');
            return;
        }

        if (empty($resolved['can_download'])) {
            $_SESSION['flash_error'] = 'Possession certificate unlocks after physical handover (Stage 7).';
            $this->redirect('/customer/registry/' . (int)$resolved['canonical_id']);
            return;
        }

        try {
            $pdfService = new PdfService();
            $result = $pdfService->generate(PdfService::TYPE_POSSESSION, (int)$resolved['canonical_id']);
            if (!empty($result['success']) && !empty($result['data']['path']) && file_exists($result['data']['path'])) {
                $filename = 'Possession-Certificate-' . (int)$resolved['canonical_id'] . '.pdf';
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="' . $filename . '"');
                header('Content-Length: ' . filesize($result['data']['path']));
                header('Cache-Control: private, max-age=0, must-revalidate');
                readfile($result['data']['path']);
                exit;
            }
            error_log('CustomerPassbookController::downloadPossessionCertificate PDF failed: ' . json_encode($result['error'] ?? 'unknown'));
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::downloadPossessionCertificate error: ' . $e->getMessage());
        }

        $_SESSION['flash_error'] = 'Could not generate the certificate right now. Please try again.';
        $this->redirect('/customer/registry/' . (int)$resolved['canonical_id']);
    }

    /**
     * Resolve a customer-visible booking id to its canonical registry row.
     *
     * The passbook works on `plot_bookings` ids, while the legal registry
     * journey lives on `bookings` rows (registry_status / possession_status).
     * Returns ['source' => 'bookings'|'plot_bookings', 'booking' => row,
     * 'canonical_id' => bookings.id, 'deed' => row|null, 'can_download' => bool]
     * or null when the id belongs to nobody / nobody's customer.
     */
    private function resolveRegistryBooking(int $bookingId, int $customerId): ?array
    {
        $pdo = $this->pdo();
        $tid = (int)$this->tenantId();
        $tSql = $tid > 1 ? ' AND b.tenant_id = ?' : '';
        $tParams = $tid > 1 ? [$tid] : [];

        $booking = null;
        $source = 'bookings';

        // 1) Direct hit on the canonical registry table (customer_id OR user_id).
        try {
            $stmt = $pdo->prepare(
                "SELECT b.*, p.plot_number, p.block, p.area_sqft, p.width_ft, p.length_ft,
                        p.facing, c.name AS colony_name, c.slug AS colony_slug, c.location AS colony_location
                 FROM bookings b
                 LEFT JOIN plots p ON p.id = b.plot_id
                 LEFT JOIN colonies c ON c.id = COALESCE(b.colony_id, p.colony_id)
                 WHERE b.id = ? AND (b.customer_id = ? OR b.user_id = ?){$tSql}
                 LIMIT 1"
            );
            $stmt->execute(array_merge([$bookingId, $customerId, $customerId], $tParams));
            $booking = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::resolveRegistryBooking bookings error: ' . $e->getMessage());
        }

        // 2) Fallback: a plot_bookings id from the passbook — map to its registry row.
        $plotBooking = null;
        if (!$booking) {
            try {
                $pbT = $tid > 1 ? ' AND pb.tenant_id = ?' : '';
                $stmt = $pdo->prepare(
                    "SELECT pb.*, p.plot_number, p.block, p.area_sqft, p.width_ft, p.length_ft,
                            p.facing, c.name AS colony_name, c.slug AS colony_slug, c.location AS colony_location
                     FROM plot_bookings pb
                     LEFT JOIN plots p ON p.id = pb.plot_id
                     LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, p.colony_id)
                     WHERE pb.id = ? AND pb.customer_id = ?{$pbT}
                     LIMIT 1"
                );
                $stmt->execute(array_merge([$bookingId, $customerId], $tParams));
                $plotBooking = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
            } catch (\Throwable $e) {
                error_log('CustomerPassbookController::resolveRegistryBooking plot_bookings error: ' . $e->getMessage());
            }

            if (!$plotBooking) {
                return null;
            }

            // Same plot + same customer on the registry table?
            try {
                $stmt = $pdo->prepare(
                    "SELECT b.*, p.plot_number, p.block, p.area_sqft, p.width_ft, p.length_ft,
                            p.facing, c.name AS colony_name, c.slug AS colony_slug, c.location AS colony_location
                     FROM bookings b
                     LEFT JOIN plots p ON p.id = b.plot_id
                     LEFT JOIN colonies c ON c.id = COALESCE(b.colony_id, p.colony_id)
                     WHERE b.plot_id = ? AND (b.customer_id = ? OR b.user_id = ?)
                       AND b.status NOT IN ('cancelled'){$tSql}
                     ORDER BY b.id DESC LIMIT 1"
                );
                $stmt->execute(array_merge([(int)$plotBooking['plot_id'], $customerId, $customerId], $tParams));
                $booking = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
            } catch (\Throwable $e) {
                error_log('CustomerPassbookController::resolveRegistryBooking map error: ' . $e->getMessage());
            }

            if (!$booking) {
                $booking = $plotBooking;
                $source = 'plot_bookings';
            }
        }

        if (!$booking) {
            return null;
        }

        $canonicalId = $source === 'bookings' ? (int)$booking['id'] : (int)$bookingId;
        $extras = $source === 'bookings'
            ? $this->loadRegistryExtras((int)$booking['id'])
            : ['agreement' => null, 'noc' => null, 'deed' => null, 'possession' => null];

        $canDownload = false;
        if ($source === 'bookings') {
            $canDownload = (($booking['possession_status'] ?? '') === 'handed_over')
                || (($booking['registry_status'] ?? '') === 'completed')
                || ((($extras['possession'] ?? [])['status'] ?? '') === 'completed');
        }

        return [
            'source'       => $source,
            'booking'      => array_merge($booking, $extras),
            'canonical_id' => $canonicalId,
            'deed'         => $extras['deed'] ?? null,
            'can_download' => $canDownload,
        ];
    }

    /**
     * Load agreement / NOC / registry-deed / possession rows for a bookings id.
     * Every lookup is optional (tables may be empty) — failures degrade to null.
     */
    private function loadRegistryExtras(int $bookingsId): array
    {
        $pdo = $this->pdo();
        $out = ['agreement' => null, 'noc' => null, 'deed' => null, 'possession' => null];

        try {
            $stmt = $pdo->prepare(
                "SELECT * FROM booking_agreements WHERE booking_id = ? ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$bookingsId]);
            $out['agreement'] = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::loadRegistryExtras agreement: ' . $e->getMessage());
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT * FROM noc_requests WHERE booking_id = ? ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$bookingsId]);
            $out['noc'] = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::loadRegistryExtras noc: ' . $e->getMessage());
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT * FROM booking_documents WHERE booking_id = ? AND document_type = 'registry_deed' ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$bookingsId]);
            $out['deed'] = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::loadRegistryExtras deed: ' . $e->getMessage());
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT * FROM possession_records WHERE booking_id = ? ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$bookingsId]);
            $out['possession'] = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::loadRegistryExtras possession: ' . $e->getMessage());
        }

        return $out;
    }

    /**
     * Build the 7-stage registry progress array from real booking signals.
     * A later completed stage back-fills earlier gaps so the stepper always
     * reads sequentially (data-gap tolerant).
     */
    private function buildRegistryStages(array $resolved): array
    {
        $b = $resolved['booking'];

        $fmtDate = function ($v) {
            if (empty($v) || $v === '0000-00-00' || $v === '0000-00-00 00:00:00') return '';
            $ts = strtotime($v);
            return $ts ? date('d M Y', $ts) : '';
        };

        $stages = [];

        // Stage 1 — Token & Allotment (a visible booking row IS the allotment).
        $s1Done = !in_array(($b['status'] ?? ''), ['pending', 'cancelled'], true);
        $stages[] = [
            'key'    => 'allotment_done',
            'label'  => 'Token & Allotment',
            'desc'   => 'Plot blocked in your name with booking number.',
            'status' => $s1Done ? 'completed' : 'in_progress',
            'meta'   => array_values(array_filter([
                !empty($b['booking_number']) ? 'Booking No: ' . $b['booking_number'] : '',
                $fmtDate($b['booking_date'] ?? $b['created_at'] ?? '') !== '' ? 'Dated: ' . $fmtDate($b['booking_date'] ?? $b['created_at']) : '',
            ])),
        ];

        // Stage 2 — Agreement for Sale.
        $ag = $b['agreement'] ?? null;
        $agStatus = $ag['status'] ?? '';
        if ($agStatus === 'signed' || (($b['esign_status'] ?? '') === 'signed') || (($b['status'] ?? '') === 'agreement_signed')) {
            $s2 = 'completed';
        } elseif ($agStatus === 'draft' || $agStatus === 'pending' || !empty($ag)) {
            $s2 = 'in_progress';
        } else {
            $s2 = 'pending';
        }
        $stages[] = [
            'key'    => 'agreement_signed',
            'label'  => 'Agreement for Sale',
            'desc'   => 'Tripartite / sale agreement executed with APS Dream Home.',
            'status' => $s2,
            'meta'   => array_values(array_filter([
                !empty($ag['agreement_type']) ? 'Type: ' . $ag['agreement_type'] : '',
                !empty($ag['signed_at']) ? 'Signed: ' . $fmtDate($ag['signed_at']) : '',
            ])),
        ];

        // Stage 3 — NOC Verification.
        $noc = $b['noc'] ?? null;
        $nocStatus = $noc['status'] ?? '';
        if ($nocStatus === 'approved') {
            $s3 = 'completed';
        } elseif (in_array($nocStatus, ['pending', 'processing', 'rejected', 'blocked'], true)) {
            $s3 = 'in_progress';
        } else {
            $s3 = 'pending';
        }
        $stages[] = [
            'key'    => 'noc_cleared',
            'label'  => 'NOC Verification',
            'desc'   => 'No-objection clearance from authority / developer.',
            'status' => $s3,
            'meta'   => array_values(array_filter([
                $nocStatus !== '' ? 'Status: ' . ucfirst($nocStatus) : '',
                !empty($noc['purpose']) ? 'Purpose: ' . $noc['purpose'] : '',
            ])),
        ];

        // Stage 4 — Stamp Duty & Valuation.
        $stamp = (float)($b['stamp_duty_amount'] ?? 0);
        $regFee = (float)($b['registration_fees'] ?? 0);
        $regStatus = $b['registry_status'] ?? '';
        if ($stamp > 0) {
            $s4 = 'completed';
        } elseif (in_array($regStatus, ['appointment_scheduled', 'registered', 'mutation_pending', 'completed'], true)) {
            $s4 = 'completed'; // Implied — later registry milestones cannot precede duty payment.
        } elseif ($regStatus === 'stamp_duty_pending') {
            $s4 = 'in_progress';
        } else {
            $s4 = 'pending';
        }
        $stages[] = [
            'key'    => 'stamp_duty_paid',
            'label'  => 'Stamp Duty & Valuation',
            'desc'   => 'Circle-rate valuation with stamp duty + registration fee.',
            'status' => $s4,
            'meta'   => array_values(array_filter([
                $stamp > 0 ? 'Stamp Duty: Rs.' . number_format($stamp, 2) : '',
                $regFee > 0 ? 'Reg. Fee: Rs.' . number_format($regFee, 2) : '',
            ])),
        ];

        // Stage 5 — Sub-Registrar Appointment.
        $appt = $b['appointment_date'] ?? '';
        if ($appt !== '' && $appt !== null) {
            $s5 = 'completed';
        } elseif (($b['registry_status'] ?? '') === 'appointment_scheduled') {
            $s5 = 'in_progress';
        } else {
            $s5 = 'pending';
        }
        $stages[] = [
            'key'    => 'appointment_scheduled',
            'label'  => 'Sub-Registrar Appointment',
            'desc'   => 'Slot at the Sub-Registrar office for execution.',
            'status' => $s5,
            'meta'   => array_values(array_filter([
                $appt !== '' && $appt !== null ? 'On: ' . date('d M Y, h:i A', strtotime($appt)) : '',
                !empty($b['sub_registrar_office']) ? 'Venue: ' . $b['sub_registrar_office'] : '',
            ])),
        ];

        // Stage 6 — Registry Executed.
        $regNo = $b['registry_number'] ?? '';
        $stages[] = [
            'key'    => 'registered',
            'label'  => 'Registry Executed',
            'desc'   => 'Sale deed registered and deed number issued.',
            'status' => ($regNo !== '' && $regNo !== null) ? 'completed' : 'pending',
            'meta'   => array_values(array_filter([
                ($regNo !== '' && $regNo !== null) ? 'Deed No: ' . $regNo : '',
                !empty($b['registry_date']) ? 'Dated: ' . $fmtDate($b['registry_date']) : '',
                !empty($resolved['deed']['file_path']) ? 'Deed copy uploaded' : '',
            ])),
        ];

        // Stage 7 — Mutation & Possession Handover.
        $pos = $b['possession'] ?? null;
        if ((($b['possession_status'] ?? '') === 'handed_over')
            || (($b['registry_status'] ?? '') === 'completed')
            || ((($pos ?? [])['status'] ?? '') === 'completed')) {
            $s7 = 'completed';
        } elseif (in_array(($b['possession_status'] ?? ''), ['ready', 'scheduled'], true)
            || ((($pos ?? [])['status'] ?? '') === 'scheduled')) {
            $s7 = 'in_progress';
        } else {
            $s7 = 'pending';
        }
        $stages[] = [
            'key'    => 'completed',
            'label'  => 'Mutation & Possession',
            'desc'   => 'Dakhil-Kharij mutation with physical plot handover.',
            'status' => $s7,
            'meta'   => array_values(array_filter([
                !empty($b['mutation_number']) ? 'Mutation No: ' . $b['mutation_number'] : '',
                !empty($b['possession_date']) ? 'Handover: ' . $fmtDate($b['possession_date']) : '',
                !empty($b['possession_letter_number']) ? 'Letter: ' . $b['possession_letter_number'] : '',
            ])),
        ];

        // Sequential normalization: a completed later stage back-fills earlier gaps.
        $maxCompleted = -1;
        foreach ($stages as $i => $s) {
            if ($s['status'] === 'completed') $maxCompleted = $i;
        }
        for ($i = 0; $i <= $maxCompleted; $i++) {
            if ($stages[$i]['status'] !== 'completed') {
                $stages[$i]['status'] = 'completed';
            }
        }
        // First non-completed stage becomes the pulsing current stage.
        $foundCurrent = false;
        foreach ($stages as $i => $s) {
            if ($s['status'] !== 'completed' && !$foundCurrent) {
                $stages[$i]['status'] = 'in_progress';
                $foundCurrent = true;
            } elseif ($s['status'] === 'in_progress' && $foundCurrent) {
                $stages[$i]['status'] = 'pending';
            }
        }

        return $stages;
    }

    /**
     * Render a styled HTML receipt as fallback when PDF generation fails.
      */
    private function renderReceiptHtml(array $data): void
    {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '/apsdreamhome';
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - <?= htmlspecialchars($data['receipt_number']) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; }
        .receipt { max-width: 700px; margin: 0 auto; background: #fff; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
        .header { background: linear-gradient(135deg, #0a192f, #1e3a5f); color: #fff; padding: 30px; text-align: center; }
        .header h1 { font-size: 22px; margin-bottom: 4px; }
        .header p { font-size: 13px; opacity: 0.85; }
        .badge { display: inline-block; background: #10b981; color: #fff; padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; margin-top: 10px; }
        .body { padding: 30px; }
        .section-title { font-size: 13px; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; margin-bottom: 12px; border-bottom: 1px solid #e5e7eb; padding-bottom: 6px; }
        .row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6; }
        .row:last-child { border-bottom: none; }
        .label { color: #6b7280; font-size: 14px; }
        .value { font-weight: 600; font-size: 14px; color: #111827; }
        .amount-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 20px; text-align: center; margin: 20px 0; }
        .amount-box .amount { font-size: 32px; font-weight: 700; color: #059669; }
        .amount-box .label { font-size: 13px; color: #6b7280; margin-top: 4px; }
        .footer { background: #f9fafb; padding: 20px 30px; text-align: center; font-size: 12px; color: #9ca3af; border-top: 1px solid #e5e7eb; }
        @media print { body { background: #fff; padding: 0; } .receipt { border: none; box-shadow: none; } }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h1>APS Dream Home</h1>
            <p>Premium Real Estate — Payment Receipt</p>
            <div class="badge">PAID</div>
        </div>
        <div class="body">
            <div class="section-title">Receipt Details</div>
            <div class="row">
                <span class="label">Receipt Number</span>
                <span class="value"><?= htmlspecialchars($data['receipt_number']) ?></span>
            </div>
            <div class="row">
                <span class="label">Date</span>
                <span class="value"><?= htmlspecialchars($data['date']) ?></span>
            </div>
            <div class="row">
                <span class="label">Booking Number</span>
                <span class="value"><?= htmlspecialchars($data['booking_number']) ?></span>
            </div>

            <div class="section-title" style="margin-top: 20px;">Customer & Property</div>
            <div class="row">
                <span class="label">Customer Name</span>
                <span class="value"><?= htmlspecialchars($data['customer_name']) ?></span>
            </div>
            <div class="row">
                <span class="label">Colony</span>
                <span class="value"><?= htmlspecialchars($data['colony_name']) ?></span>
            </div>
            <div class="row">
                <span class="label">Plot</span>
                <span class="value"><?= htmlspecialchars($data['plot_number']) ?><?= $data['block'] ? ' (' . htmlspecialchars($data['block']) . ')' : '' ?></span>
            </div>
            <?php if (!empty($data['installment_no'])): ?>
            <div class="row">
                <span class="label">Installment</span>
                <span class="value">#<?= (int)$data['installment_no'] ?></span>
            </div>
            <?php endif; ?>

            <div class="amount-box">
                <div class="amount"><?= htmlspecialchars($data['formatted_amount']) ?></div>
                <div class="label">Amount Paid</div>
            </div>

            <div class="section-title">Payment Information</div>
            <div class="row">
                <span class="label">Payment Mode</span>
                <span class="value"><?= htmlspecialchars($data['payment_mode']) ?></span>
            </div>
            <?php if (!empty($data['transaction_ref'])): ?>
            <div class="row">
                <span class="label">Transaction Ref</span>
                <span class="value"><?= htmlspecialchars($data['transaction_ref']) ?></span>
            </div>
            <?php endif; ?>
        </div>
        <div class="footer">
            <p>This is a computer-generated receipt. For queries, contact support@apsdreamhome.com or call +91-7007444842.</p>
<p style="margin-top: 4px;">APS Dream Home &copy; <?= date('Y') ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
        <?php
    }

    /**
     * Download Allotment Letter
     */
    public function downloadAllotment(int $id): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();

        $doc = $this->db->fetchOne("
            SELECT * FROM allotment_documents
            WHERE id = ? AND customer_id = ? AND tenant_id = ?
        ", [$id, $userId, (int)$this->tenantId()]);

        if (!$doc) {
            http_response_code(404);
            echo 'Document not found';
            return;
        }

        // S272: gata line for the letter (plot → parcel → text fallback).
        $doc['gata_number'] = null;
        $doc['gata_owner'] = null;
        try {
            $pid = (int)($doc['plot_id'] ?? 0);
            if ($pid > 0) {
                $pg = $this->db->fetchOne("SELECT p.gata_number, lp.owner_name FROM plots p LEFT JOIN land_parcels lp ON lp.id = p.land_parcel_id WHERE p.id = ?", [$pid]);
                if ($pg) {
                    $doc['gata_number'] = $pg['gata_number'] ?? null;
                    $doc['gata_owner'] = $pg['owner_name'] ?? null;
                    if (empty($doc['gata_owner']) && !empty($doc['gata_number'])) {
                        $o = $this->db->fetchOne("SELECT owner_name FROM land_parcels WHERE khasra_no = ? LIMIT 1", [$doc['gata_number']]);
                        if ($o) $doc['gata_owner'] = $o['owner_name'];
                    }
                }
            }
        } catch (\Throwable $e) { error_log("downloadAllotment gata: " . $e->getMessage()); }

        // Generate PDF or serve file
        $filePath = $doc['file_path'] ?? '';
        if ($filePath && file_exists($filePath)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
            readfile($filePath);
            return;
        }

        // Fallback HTML
        $this->layout = '';
        $this->render('customer/allotment_letter', ['doc' => $doc]);
    }

    /**
     * Download Payment Passbook
     */
    public function downloadPassbook(int $id): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();

        $payment = $this->db->fetchOne("
            SELECT bp.*, b.booking_number, p.plot_number, c.name as colony_name
            FROM booking_payments bp
            JOIN plot_bookings b ON bp.booking_id = b.id
            LEFT JOIN plots p ON b.plot_id = p.id
            LEFT JOIN colonies c ON p.colony_id = c.id
            WHERE bp.payment_id = ? AND b.customer_id = ? AND bp.tenant_id = ?
        ", [$id, (int)$_SESSION['user_id'], (int)$this->tenantId()]);

        if (!$payment) {
            http_response_code(404);
            echo 'Payment not found';
            return;
        }

        // Generate PDF receipt
        $receiptData = [
            'receipt_number' => 'REC-' . str_pad((string)($payment['payment_id'] ?? ''), 6, '0', STR_PAD_LEFT) . '-' . date('Ym'),
            'date' => date('d M Y', strtotime($payment['payment_date'])),
            'booking_number' => $payment['booking_number'],
            'plot_number' => $payment['plot_number'],
            'colony_name' => $payment['colony_name'],
            'customer_name' => $_SESSION['user_name'] ?? 'Customer',
            'formatted_amount' => '₹' . number_format($payment['payment_amount'], 2),
            'payment_mode' => $payment['payment_method'] ?? 'Online',
            'transaction_ref' => $payment['transaction_id'] ?? '',
        ];

        $this->renderReceiptHtml($payment);
    }

    /**
     * Download Agreement
     */
    public function downloadAgreement(int $id): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();

        // S272: agreement_documents table has never been migrated - fail as 404.
        // Guard on table existence first so we do not emit a 1146 per customer visit.
        try {
            $agreementTableExists = $this->db->fetchOne(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
                ['agreement_documents']
            );
        } catch (\Throwable $e) { $agreementTableExists = false; }

        $doc = null;
        if ($agreementTableExists) {
            try {
                $doc = $this->db->fetchOne("
            SELECT ad.*, b.booking_number, p.plot_number, p.gata_number, p.khasra_number, lp.owner_name AS gata_owner, c.name as colony_name
            FROM agreement_documents ad
            LEFT JOIN plot_bookings b ON ad.booking_id = b.id
            LEFT JOIN plots p ON b.plot_id = p.id
            LEFT JOIN land_parcels lp ON lp.id = p.land_parcel_id
            LEFT JOIN colonies c ON p.colony_id = c.id
            WHERE ad.id = ? AND ad.customer_id = ? AND ad.tenant_id = ?
        ", [$id, (int)$_SESSION['user_id'], (int)$this->tenantId()]);
            } catch (\Throwable $e) {
                error_log("downloadAgreement: " . $e->getMessage());
                $doc = null;
            }
        }

        if (!$doc) {
            http_response_code(404);
            echo 'Document not found';
            return;
        }

        // S272: parcel-link may be empty while gata text exists — resolve owner by text.
        try {
            if (empty($doc['gata_owner']) && !empty($doc['gata_number'])) {
                $o = $this->db->fetchOne("SELECT owner_name FROM land_parcels WHERE khasra_no = ? LIMIT 1", [$doc['gata_number']]);
                if ($o && !empty($o['owner_name'])) $doc['gata_owner'] = $o['owner_name'];
            }
        } catch (\Throwable $e) { error_log("downloadAgreement gata: " . $e->getMessage()); }

        $filePath = $doc['file_path'] ?? '';
        if ($filePath && file_exists($filePath)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
            readfile($filePath);
            return;
        }

        // Fallback HTML
        $this->layout = '';
        $this->render('customer/agreement', ['doc' => $doc]);
    }

    /**
     * Customer Document Locker
     * Displays all customer documents: Allotment Letters, Payment Passbooks, Agreements
     */
    public function documents(): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();

        // Fetch allotment documents (table may not exist on older installs)
        try {
            $allotmentDocuments = $this->db->fetchAll("
            SELECT ad.*, c.name as colony_name
            FROM allotment_documents ad
            LEFT JOIN colonies c ON ad.colony_id = c.id
            WHERE ad.customer_id = ? AND ad.tenant_id = ?
              AND ad.status IN ('issued','accepted','expired')
            ORDER BY ad.created_at DESC
        ", [$userId, $tid]);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::documents allotments: ' . $e->getMessage());
            $allotmentDocuments = [];
        }

        // Fetch payment passbooks (booking_payments has no customer_id/payment_status
        // columns — resolve the customer through plot_bookings; every recorded row counts)
        try {
            $passbookDocuments = $this->db->fetchAll("
            SELECT bp.*, b.booking_number, p.plot_number, c.name as colony_name,
                   bp.payment_amount as amount, bp.payment_date as created_at,
                   'Payment Passbook' as title
            FROM booking_payments bp
            JOIN plot_bookings b ON bp.booking_id = b.id
            LEFT JOIN plots p ON b.plot_id = p.id
            LEFT JOIN colonies c ON p.colony_id = c.id
            WHERE b.customer_id = ? AND bp.tenant_id = ?
            ORDER BY bp.payment_date DESC
        ", [$userId, $tid]);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::documents passbooks: ' . $e->getMessage());
            $passbookDocuments = [];
        }

        // Fetch agreement documents (S272: table never migrated - guard on existence,
        // otherwise this emits a 1146 log entry on every customer page load).
        try {
            $agreementTableExistsDocs = $this->db->fetchOne(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
                ['agreement_documents']
            );
        } catch (\Throwable $e) { $agreementTableExistsDocs = false; }

        $agreementDocuments = [];
        if ($agreementTableExistsDocs) {
            try {
                $agreementDocuments = $this->db->fetchAll("
            SELECT ad.*, b.booking_number, p.plot_number, c.name as colony_name
            FROM agreement_documents ad
            LEFT JOIN plot_bookings b ON ad.booking_id = b.id
            LEFT JOIN plots p ON b.plot_id = p.id
            LEFT JOIN colonies c ON p.colony_id = c.id
            WHERE ad.customer_id = ? AND ad.tenant_id = ?
            ORDER BY ad.created_at DESC
        ", [$userId, $tid]);
            } catch (\Throwable $e) {
                error_log('CustomerPassbookController::documents agreements: ' . $e->getMessage());
                $agreementDocuments = [];
            }
        }

        // Fetch title certificates for the customer's booked plots
        try {
            $titleCertificates = $this->db->fetchAll("
                SELECT tc.*, p.plot_number, c.name as colony_name, b.booking_number
                FROM title_certificates tc
                LEFT JOIN plots p ON p.id = tc.plot_id
                LEFT JOIN colonies c ON c.id = tc.colony_id
                LEFT JOIN plot_bookings b ON b.id = tc.booking_id
                WHERE (tc.customer_id = ? OR b.customer_id = ?) AND tc.tenant_id = ?
                ORDER BY tc.created_at DESC
            ", [$userId, $userId, $tid]);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::documents title certs: ' . $e->getMessage());
            $titleCertificates = [];
        }

        // Joint ownerships: bookings where this customer is the primary buyer,
        // with co-owners + live UP female-concession indicator.
        try {
            $jointOwnerships = $this->db->fetchAll("
                SELECT b.id AS booking_id, b.booking_number, b.agreement_value, b.total_plot_value,
                       b.nominee_name, b.nominee_relation, b.nominee_dob, b.nominee_aadhaar, b.nominee_phone, b.guardian_name,
                       p.plot_number, c.name AS colony_name
                FROM plot_bookings b
                LEFT JOIN plots p ON b.plot_id = p.id
                LEFT JOIN colonies c ON p.colony_id = c.id
                WHERE b.customer_id = ? AND b.tenant_id = ?
                ORDER BY b.id DESC
            ", [$userId, $tid]);
            $stampSvc = new \App\Services\Finance\StampDutyService();
            $upRates = $stampSvc->getStateRates('UP');
            foreach ($jointOwnerships as &$jo) {
                try {
                    $jo['co_owners'] = $this->db->fetchAll(
                        "SELECT full_name, relationship, gender, share_percentage FROM booking_co_owners WHERE booking_id = ? ORDER BY id ASC",
                        [(int)$jo['booking_id']]
                    ) ?: [];
                } catch (\Throwable $e) {
                    $jo['co_owners'] = [];
                }
                $val = (float)($jo['agreement_value'] ?? 0) > 0 ? (float)$jo['agreement_value'] : (float)($jo['total_plot_value'] ?? 0);
                $jo['has_female'] = false;
                foreach ($jo['co_owners'] as $co) {
                    if (($co['gender'] ?? '') === 'female') { $jo['has_female'] = true; break; }
                }
                $jo['stamp_saving'] = null;
                if ($upRates && $val > 0 && !empty($jo['co_owners']) && $jo['has_female']) {
                    $jo['stamp_saving'] = round($val * ((float)$upRates['male_rate'] - (float)$upRates['joint_rate']) / 100, 2);
                }
            }
            unset($jo);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::documents joint ownerships: ' . $e->getMessage());
            $jointOwnerships = [];
        }

        // Tracked possession certificates issued for the customer's bookings.
        try {
            $possessionCerts = $this->db->fetchAll("
                SELECT pc.*, b.booking_number, p.plot_number, c.name as colony_name
                FROM possession_certificates pc
                LEFT JOIN plot_bookings b ON b.id = pc.booking_id
                LEFT JOIN plots p ON p.id = pc.plot_id
                LEFT JOIN colonies c ON c.id = p.colony_id
                WHERE pc.customer_id = ? AND pc.tenant_id = ?
                ORDER BY pc.id DESC
            ", [$userId, $tid]);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::documents possession certs: ' . $e->getMessage());
            $possessionCerts = [];
        }

        // Pending maintenance dues with UPI pay links.
        try {
            $maintenanceDues = $this->db->fetchAll("
                SELECT d.*, b.booking_number, p.plot_number, c.name as colony_name
                FROM maintenance_dues d
                LEFT JOIN plot_bookings b ON b.id = d.booking_id
                LEFT JOIN plots p ON p.id = b.plot_id
                LEFT JOIN colonies c ON c.id = p.colony_id
                WHERE d.customer_id = ? AND d.status = 'pending' AND d.tenant_id = ?
                ORDER BY d.bill_year DESC, d.bill_month DESC
            ", [$userId, $tid]);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::documents maintenance: ' . $e->getMessage());
            $maintenanceDues = [];
        }

        // Documents the customer uploaded themselves (KYC etc.), pending desk verification.
        $uploadedDocuments = [];
        try {
            $uploadedDocuments = $this->db->fetchAll(
                "SELECT id, document_type, document_name, verification_status, created_at
                 FROM user_documents WHERE user_id = ? AND tenant_id = ? ORDER BY id DESC LIMIT 50",
                [$userId, $tid]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::documents uploads: ' . $e->getMessage());
        }

        $this->layout = 'layouts/customer';
        $this->render('customer/documents', [
            'page_title' => 'My Documents - APS Dream Home',
            'allotmentDocuments' => $allotmentDocuments,
            'passbookDocuments' => $passbookDocuments,
            'agreementDocuments' => $agreementDocuments,
            'titleCertificates' => $titleCertificates,
            'jointOwnerships' => $jointOwnerships,
            'possessionCerts' => $possessionCerts,
            'maintenanceDues' => $maintenanceDues,
            'uploadedDocuments' => $uploadedDocuments,
        ]);
    }

    /**
     * Customer document upload (POST; CSRF is validated by BaseController).
     * Extension + server-sniffed MIME + size are validated, the file is stored
     * under storage/app (outside the web root) and a pending row is recorded.
     * GET /user/documents/upload is not routed - this is POST only.
     */
    public function uploadDocument(): void
    {
        $this->requireCustomer();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ' . BASE_URL . '/user/documents');
            exit;
        }
        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();

        $allowedTypes = ['aadhaar', 'pan', 'bank_statement', 'other'];
        $docType = in_array($_POST['document_type'] ?? '', $allowedTypes, true) ? (string)$_POST['document_type'] : 'other';

        $file = $_FILES['document'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Please choose a file to upload.';
            header('Location: ' . BASE_URL . '/user/documents');
            exit;
        }
        if ((int)$file['size'] <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = 'File must be between 1 byte and 5 MB.';
            header('Location: ' . BASE_URL . '/user/documents');
            exit;
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            $_SESSION['error'] = 'Only JPG, PNG, WEBP or PDF files are accepted.';
            header('Location: ' . BASE_URL . '/user/documents');
            exit;
        }
        // Server-sniffed MIME - the client's Content-Type is never trusted.
        $mime = '';
        try {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file((string)$file['tmp_name']);
        } catch (\Throwable $e) {
            $mime = '';
        }
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            $_SESSION['error'] = 'The file content does not look like an allowed document type.';
            header('Location: ' . BASE_URL . '/user/documents');
            exit;
        }

        $base = defined('STORAGE_PATH') ? STORAGE_PATH : dirname(__DIR__, 4) . '/storage';
        $dir = $base . '/app/customer_documents/' . $tid . '/' . $userId;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            $_SESSION['error'] = 'Storage is not writable right now.';
            header('Location: ' . BASE_URL . '/user/documents');
            exit;
        }
        $fileName = $docType . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file((string)$file['tmp_name'], $dir . '/' . $fileName)) {
            $_SESSION['error'] = 'Could not store the file.';
            header('Location: ' . BASE_URL . '/user/documents');
            exit;
        }
        $relPath = 'customer_documents/' . $tid . '/' . $userId . '/' . $fileName;

        try {
            $this->db->execute(
                "INSERT INTO user_documents (user_id, document_type, document_name, document_path, verification_status, tenant_id, created_at)
                 VALUES (?, ?, ?, ?, 'pending', ?, NOW())",
                [$userId, $docType, mb_substr((string)$file['name'], 0, 200), $relPath, $tid]
            );
            $_SESSION['success'] = 'Document uploaded - it is pending verification by our team.';
        } catch (\Throwable $e) {
            @unlink($dir . '/' . $fileName);
            error_log('CustomerPassbookController::uploadDocument: ' . $e->getMessage());
            $_SESSION['error'] = 'Could not save the document. Please try again.';
        }
        header('Location: ' . BASE_URL . '/user/documents');
        exit;
    }

    /**
     * Customer Wallet — wallet_points balance, recent transactions, UPI pay link.
     * GET /user/wallet
     */
    public function wallet(): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();

        $wallet = null;
        $transactions = [];
        $pendingTopups = [];
        $pendingWithdrawals = [];
        $stats = ['balance' => 0, 'total_earned' => 0, 'total_redeemed' => 0];

        try {
            $wallet = $this->db->fetch("
                SELECT * FROM wallet_points WHERE user_id = ? AND tenant_id = ?
            ", [$userId, $tid]);

            if (!$wallet) {
                $wallet = ['balance' => 0, 'total_earned' => 0, 'total_redeemed' => 0];
            } else {
                $wallet['balance'] = (float)($wallet['points_balance'] ?? $wallet['balance'] ?? 0);
                $wallet['total_redeemed'] = (float)($wallet['total_used'] ?? $wallet['total_redeemed'] ?? 0);
            }

            $transactions = $this->db->fetchAll("
                SELECT * FROM wallet_transactions
                WHERE user_id = ? AND tenant_id = ?
                ORDER BY created_at DESC
                LIMIT 50
            ", [$userId, $tid]);

            $pendingTopups = $this->db->fetchAll(
                "SELECT id, amount, description, status, created_at FROM wallet_transactions WHERE user_id = ? AND tenant_id = ? AND reference_type = 'topup_request' AND status = 'pending' ORDER BY created_at DESC LIMIT 10",
                [$userId, $tid]
            );
            $pendingWithdrawals = $this->db->fetchAll(
                "SELECT id, amount, status, created_at FROM withdrawal_requests WHERE user_id = ? AND tenant_id = ? AND status IN ('pending','processing','approved') ORDER BY created_at DESC LIMIT 10",
                [$userId, $tid]
            );

            $stats['balance'] = (float)($wallet['points_balance'] ?? $wallet['balance'] ?? 0);
            $stats['total_earned'] = (float)($wallet['total_earned'] ?? 0);
            $stats['total_redeemed'] = (float)($wallet['total_used'] ?? $wallet['total_redeemed'] ?? 0);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::wallet error: ' . $e->getMessage());
        }

        $this->layout = 'layouts/customer';
        $this->render('customer/wallet', [
            'page_title' => 'My Wallet - APS Dream Home',
            'page_description' => 'Wallet balance and transaction history',
            'current_page' => 'wallet',
            'wallet' => $wallet,
            'transactions' => $transactions,
            'pendingTopups' => $pendingTopups ?? [],
            'pendingWithdrawals' => $pendingWithdrawals ?? [],
            'stats' => $stats,
        ]);
    }

    /**
     * Wallet Activation Packages — purchase wallet activation.
     * GET /user/wallet/packages
     *
     * S714: this page was built against a phantom schema (ORDER BY amount — a column
     * that never existed on wallet_activation_packages; live columns are price /
     * referral_pct_l1 / referral_pct_l2 / features) and pointed its purchase form at
     * /user/wallet/packages/purchase, which has no route. Every render was 1054'd
     * silently and showed an empty shop. The live flow used by agent/associate is
     * /auth/wallet/packages -> /auth/wallet/purchase (Auth\WalletActivationController
     * + WalletActivationService, verified against production). Redirect there.
     */
    public function walletPackages(): void
    {
        $this->requireCustomer();
        $base = defined('BASE_URL') ? BASE_URL : '';
        header('Location: ' . rtrim($base, '/') . '/auth/wallet/packages');
        exit;
    }

    /**
     * Customer Colony Development Feed — live milestone progress bars +
     * site photos for the colonies the customer has booked in.
     * GET /customer/colony-progress
     */
    public function colonyProgress(): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();

        $colonies = [];
        try {
            $tCond = $tid > 1 ? " AND m.tenant_id = {$tid}" : '';
            $bCond = $tid > 1 ? " AND b.tenant_id = {$tid}" : '';
            $colonies = $this->db->fetchAll("
                SELECT DISTINCT c.id, c.name, c.location, d.name AS district_name,
                    (SELECT COUNT(*) FROM colony_milestones m WHERE m.colony_id = c.id{$tCond}) AS total_milestones,
                    (SELECT COUNT(*) FROM colony_milestones m WHERE m.colony_id = c.id AND m.status = 'completed'{$tCond}) AS done_milestones,
                    (SELECT COALESCE(AVG(m.progress_pct),0) FROM colony_milestones m WHERE m.colony_id = c.id{$tCond}) AS avg_progress
                FROM plot_bookings b
                JOIN plots p ON p.id = b.plot_id
                JOIN colonies c ON c.id = p.colony_id
                LEFT JOIN districts d ON d.id = c.district_id
                WHERE b.customer_id = ?{$bCond}
                ORDER BY c.name
            ", [$userId]);
            foreach ($colonies as &$c) {
                $cid = (int)$c['id'];
                try {
                    $ms = $this->db->fetchAll("
                        SELECT category, milestone_name, status, progress_pct, site_photo_path, updated_at
                        FROM colony_milestones WHERE colony_id = ?" . ($tid > 1 ? " AND tenant_id = {$tid}" : "") . "
                        ORDER BY category ASC, updated_at DESC
                    ", [$cid]);
                } catch (\Throwable $e) { $ms = []; }
                $c['milestones'] = $ms ?: [];
                $photos = [];
                foreach ($c['milestones'] as $m) {
                    if (!empty($m['site_photo_path'])) $photos[] = $m;
                }
                $c['photos'] = array_slice($photos, 0, 12);
            }
            unset($c);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::colonyProgress: ' . $e->getMessage());
            $colonies = [];
        }

        $this->layout = 'layouts/customer';
        $this->render('customer/colony_progress', [
            'page_title' => 'Colony Development Feed - APS Dream Home',
            'colonies' => $colonies,
        ]);
    }

    public function downloadTitleCertificate(int $id): void
    {        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];

        $doc = $this->db->fetchOne("
            SELECT tc.*, p.plot_number, c.name as colony_name
            FROM title_certificates tc
            LEFT JOIN plot_bookings b ON b.id = tc.booking_id
            LEFT JOIN plots p ON p.id = tc.plot_id
            LEFT JOIN colonies c ON c.id = tc.colony_id
            WHERE tc.id = ? AND (tc.customer_id = ? OR b.customer_id = ?) AND tc.tenant_id = ?
        ", [$id, $userId, $userId, (int)$this->tenantId()]);

        if (!$doc) {
            http_response_code(404);
            echo 'Document not found';
            return;
        }

        $filePath = $doc['file_path'] ?? '';
        if ($filePath && file_exists($filePath)) {
            while (ob_get_level() > 0) ob_end_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
            readfile($filePath);
            return;
        }

        http_response_code(404);
        echo 'Document file missing. Please contact support.';
    }

    /**
     * Update legal nominee for one of the customer's bookings.
     * Route: POST /customer/bookings/{id}/nominee
     */
    public function updateNominee(int $id): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $own = $this->db->fetchOne(
            "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND tenant_id = ? LIMIT 1",
            [$id, $userId, (int)$this->tenantId()]
        );
        if (!$own) {
            $_SESSION['flash_error'] = 'Booking not found.';
            $this->redirect('/customer/documents');
            return;
        }
        $result = \App\Http\Controllers\Admin\BookingLifecycleController::saveNominee(
            $id,
            trim((string)($_POST['nominee_name'] ?? '')),
            trim((string)($_POST['nominee_relation'] ?? '')),
            trim((string)($_POST['nominee_dob'] ?? '')),
            preg_replace('/\D/', '', (string)($_POST['nominee_aadhaar'] ?? '')),
            preg_replace('/\D/', '', (string)($_POST['nominee_phone'] ?? '')),
            trim((string)($_POST['guardian_name'] ?? ''))
        );
        $_SESSION[$result['success'] ? 'flash_success' : 'flash_error'] = $result['message'];
        $this->redirect('/customer/documents');
    }

    /**
     * Printable family asset succession sheet for one owned booking.
     * Route: GET /customer/bookings/{id}/nominee-sheet
     */
    public function nomineeSheet(int $id): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $booking = $this->db->fetchOne(
            "SELECT b.*, p.plot_number, p.area_sqft, c.name AS colony_name
             FROM plot_bookings b
             LEFT JOIN plots p ON p.id = b.plot_id
             LEFT JOIN colonies c ON c.id = p.colony_id
             WHERE b.id = ? AND b.customer_id = ? AND b.tenant_id = ? LIMIT 1",
            [$id, $userId, (int)$this->tenantId()]
        );
        if (!$booking) {
            http_response_code(404);
            echo 'Booking not found';
            return;
        }
        $me = $this->db->fetchOne("SELECT name, phone FROM users WHERE id = ? LIMIT 1", [$userId]);
        $this->layout = '';
        $this->render('customer/nominee_sheet', [
            'page_title' => 'Family Asset Succession Sheet',
            'booking' => $booking,
            'me' => $me ?: [],
        ]);
    }

    /**
     * Pre-pay simulator: extra lump-sum against earliest unpaid dues.
     * Read-only math, no writes. Route: POST /api/customer/passbook/{booking_id}/prepay-simulate
     * Returns {months_saved, penalty_saved, new_end_date, covered, leftover}.
     */
    public function simulatePrepay(int $bookingId): void
    {
        header('Content-Type: application/json');
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];
        $extra = (float)($_POST['extra_amount'] ?? 0);
        if ($bookingId <= 0 || $extra <= 0) {
            echo json_encode(['success' => false, 'error' => 'Booking and a positive extra_amount are required']);
            return;
        }
        try {
            $own = $this->db->fetchOne(
                "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND tenant_id = ? LIMIT 1",
                [$bookingId, $userId, (int)$this->tenantId()]
            );
            if (!$own) {
                echo json_encode(['success' => false, 'error' => 'Booking not found']);
                return;
            }
            $rows = $this->db->fetchAll(
                "SELECT due_date, amount, paid_amount, accrued_penalty
                 FROM booking_payment_schedules
                 WHERE booking_id = ? AND status != 'paid'
                 ORDER BY due_date ASC, id ASC",
                [$bookingId]
            ) ?: [];
            $left = $extra;
            $covered = 0;
            $penaltySaved = 0.0;
            $remainingDues = [];
            foreach ($rows as $r) {
                $due = max(0, (float)($r['amount'] ?? 0) - (float)($r['paid_amount'] ?? 0));
                if ($due <= 0) {
                    continue;
                }
                if ($left >= $due) {
                    $left -= $due;
                    $covered++;
                    $penaltySaved += (float)($r['accrued_penalty'] ?? 0);
                } else {
                    $remainingDues[] = $r['due_date'] ?? null;
                }
            }
            $newEndDate = null;
            foreach (array_reverse($remainingDues) as $d) {
                if ($d) {
                    $newEndDate = $d;
                    break;
                }
            }
            echo json_encode([
                'success' => true,
                'months_saved' => $covered,
                'penalty_saved' => round($penaltySaved, 2),
                'new_end_date' => $newEndDate,
                'covered' => $covered,
                'leftover' => round($left, 2),
            ]);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::simulatePrepay: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Simulation failed']);
        }
    }

    /**
     * Bank-grade passbook statement PDF for one of the customer's bookings.
     * Route: GET /customer/passbook/{booking_id}/statement-pdf
     */
    public function statementPdf(int $bookingId): void
    {
        $this->requireCustomer();
        $userId = (int)$_SESSION['user_id'];

        $booking = $this->db->fetchOne(
            "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND tenant_id = ? LIMIT 1",
            [$bookingId, $userId, (int)$this->tenantId()]
        );
        if (!$booking) {
            http_response_code(404);
            echo 'Booking not found';
            return;
        }

        try {
            $svc = new \App\Services\PDF\AgreementPDFService($this->pdo());
            $res = $svc->generatePassbookStatement($bookingId);
        } catch (\Throwable $e) {
            error_log('CustomerPassbookController::statementPdf: ' . $e->getMessage());
            $res = ['success' => false];
        }
        if (empty($res['success']) || !is_file($res['pdf_path'] ?? '')) {
            http_response_code(500);
            echo 'Statement generation failed. Please try again later.';
            return;
        }

        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($res['pdf_path']) . '"');
        header('Content-Length: ' . filesize($res['pdf_path']));
        readfile($res['pdf_path']);
    }
}
