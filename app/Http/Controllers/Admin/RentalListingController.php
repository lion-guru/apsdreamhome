<?php

namespace App\Http\Controllers\Admin;

/**
 * RentalListingController — admin desk for rental listings + manual rent
 * register (Rental Mgmt v1).
 *
 * Desk approves/rejects owner-submitted listings and records rent payments
 * manually. Register only: no lease or tenancy agreement is generated in
 * this system (agreements stay offline/legal-gated).
 */
class RentalListingController extends AdminController
{
    private const STATUSES = ['pending', 'approved', 'rejected'];
    private const TRANSITIONS = [
        'pending' => ['pending', 'approved', 'rejected'],
        'approved' => ['approved', 'rejected'],
        'rejected' => ['rejected'],
    ];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND r.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $status = strtolower(trim((string) ($_GET['status'] ?? '')));
        $q = trim((string) ($_GET['q'] ?? ''));

        $where = 'WHERE 1 = 1' . $tidSql;
        $params = $tidParams;
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where .= ' AND r.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where .= ' AND (r.title LIKE ? OR r.city LIKE ? OR u.name LIKE ? OR u.phone LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT r.id, r.title, r.property_type, r.city, r.area_sqft, r.expected_rent,
                        r.description, r.status, r.admin_notes, r.created_at,
                        u.name AS owner_name, u.phone AS owner_phone
                 FROM rental_listings r
                 LEFT JOIN users u ON u.id = r.owner_id
                 {$where}
                 ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'approved' THEN 1 ELSE 2 END,
                          r.created_at DESC
                 LIMIT 100",
                $params
            ) ?: [];

            $rows = $this->attachPayments($rows, $tid);
        } catch (\Throwable $e) {
            error_log('RentalListingController::index: ' . $e->getMessage());
        }

        $dueCount = 0;
        $currentMonth = date('Y-m');
        try {
            $pdo = $this->db->getConnection();
            if ($pdo instanceof \PDO) {
                $dueCount = count((new \App\Services\CRM\RentDueReminderService($pdo, $this->db))->dueListings($tid, $currentMonth));
            }
        } catch (\Throwable $e) {
            error_log('RentalListingController::index due count: ' . $e->getMessage());
        }

        return $this->render('admin/rental_listings/index', [
            'page_title' => 'Rental Listings',
            'rows' => $rows,
            'status' => $status,
            'q' => $q,
            'due_count' => $dueCount,
            'current_month' => $currentMonth,
        ]);
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $this->setFlash('error', 'Invalid status.');
            $this->redirect('/admin/rental-listings');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status FROM rental_listings WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect('/admin/rental-listings');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' listing to ' . $status . '.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $stmt = $this->db->execute(
            "UPDATE rental_listings SET status = ?, admin_notes = ? WHERE id = ? AND tenant_id = ? AND status = ?",
            [$status, $adminNotes !== '' ? $adminNotes : null, (int) $id, $tid, $fromStatus]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Listing changed concurrently — reload and retry.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $this->setFlash('success', 'Rental listing updated.');
        $this->redirect('/admin/rental-listings');
    }

    public function payments($listingId)
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();

        $listing = null;
        $payments = [];
        try {
            $listing = $this->db->fetchOne(
                "SELECT r.id, r.title, r.property_type, r.city, r.area_sqft, r.expected_rent,
                        r.description, r.status, r.admin_notes, r.created_at,
                        u.name AS owner_name, u.phone AS owner_phone
                 FROM rental_listings r
                 LEFT JOIN users u ON u.id = r.owner_id
                 WHERE r.id = ? AND r.tenant_id = ? LIMIT 1",
                [(int) $listingId, $tid]
            );
            if ($listing) {
                $payments = $this->db->fetchAll(
                    "SELECT p.id, p.listing_id, p.customer_id, p.period_label, p.amount, p.paid_date, p.mode, p.notes, p.created_at,
                            cu.name AS customer_name
                     FROM rental_payments p
                     LEFT JOIN users cu ON cu.id = p.customer_id
                     WHERE p.listing_id = ? AND p.tenant_id = ?
                     ORDER BY p.paid_date DESC, p.id DESC",
                    [(int) $listingId, $tid]
                ) ?: [];
            }
        } catch (\Throwable $e) {
            error_log('RentalListingController::payments: ' . $e->getMessage());
        }

        if (!$listing) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $listing['payments'] = $payments;

        return $this->render('admin/rental_listings/index', [
            'page_title' => 'Rental Listing Payments',
            'rows' => [$listing],
        ]);
    }

    public function recordPayment($listingId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $listing = $this->db->fetchOne(
            "SELECT id, owner_id FROM rental_listings WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $listingId, $tid]
        );
        if (!$listing) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $customerRaw = trim((string) ($_POST['customer_id'] ?? ''));
        $customerId = (int) $listing['owner_id'];
        if ($customerRaw !== '') {
            $customerParsed = filter_var($customerRaw, FILTER_VALIDATE_INT);
            if ($customerParsed === false || (int) $customerParsed <= 0) {
                $this->setFlash('error', 'Payer customer/user ID must be a valid user ID, or left blank to record against the listing owner.');
                $this->redirect('/admin/rental-listings');
                return;
            }
            $customerId = (int) $customerParsed;
        }

        $amountRaw = trim((string) ($_POST['amount'] ?? ''));
        if ($amountRaw === '' || !is_numeric($amountRaw)) {
            $this->setFlash('error', 'Please enter a valid payment amount.');
            $this->redirect('/admin/rental-listings');
            return;
        }
        $amount = (float) $amountRaw;
        if (!is_finite($amount) || $amount <= 0 || $amount > 10000000) {
            $this->setFlash('error', 'Amount must be greater than 0 and up to ₹1 crore.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $paidDate = trim((string) ($_POST['paid_date'] ?? ''));
        $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $paidDate);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $paidDate) {
            $this->setFlash('error', 'Please choose a valid paid date (Y-m-d).');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $periodLabel = mb_substr(trim((string) ($_POST['period_label'] ?? '')), 0, 30);
        if ($periodLabel === '') {
            $periodLabel = substr($paidDate, 0, 7);
        }
        $mode = mb_substr(trim((string) ($_POST['mode'] ?? 'cash')), 0, 30);
        $paymentRef = mb_substr(trim((string) ($_POST['payment_ref'] ?? '')), 0, 100);
        $depositTo = mb_substr(trim((string) ($_POST['deposit_to'] ?? '')), 0, 120);
        $notesRaw = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 700);
        $recordedBy = $this->getUserId();

        if ($mode !== '' && strtolower($mode) !== 'cash' && $paymentRef === '') {
            $this->setFlash('error', 'Reference/UTR/cheque no. required for non-cash rental payment.');
            $this->redirect('/admin/rental-listings');
            return;
        }
        $noteParts = array_filter([$notesRaw, $paymentRef !== '' ? 'Ref: ' . $paymentRef : '', $depositTo !== '' ? 'Deposited to: ' . $depositTo : '']);
        $notes = mb_substr(implode(' | ', $noteParts), 0, 1000);

        try {
            $this->db->insert('rental_payments', [
                'tenant_id' => $tid,
                'listing_id' => (int) $listingId,
                'customer_id' => $customerId,
                'period_label' => $periodLabel,
                'amount' => round($amount, 2),
                'paid_date' => $paidDate,
                'mode' => $mode !== '' ? $mode : null,
                'recorded_by' => $recordedBy > 0 ? $recordedBy : null,
                'notes' => $notes !== '' ? $notes : null,
            ]);
            $paymentId = (int)$this->db->lastInsertId();

            // Best-effort cashbook/voucher trail
            try {
                $voucherNo = 'RENT-' . $paymentId . '-' . strtoupper(substr(md5($paymentId . '|' . $amount . '|' . $paidDate), 0, 6));
                $exists = $this->db->fetchOne("SELECT id FROM daily_cash_book WHERE reference_type = 'rental_payment' AND reference_id = ? LIMIT 1", [$paymentId]);
                if (!$exists) {
                    $this->db->insert('daily_cash_book', [
                        'tenant_id' => $tid ?: 1,
                        'transaction_date' => $paidDate,
                        'transaction_type' => 'receipt',
                        'category' => 'rental_payment',
                        'amount' => round($amount, 2),
                        'payment_mode' => $mode !== '' ? strtolower($mode) : null,
                        'reference_type' => 'rental_payment',
                        'reference_id' => $paymentId,
                        'description' => mb_substr('Rental payment listing#' . (int)$listingId . ' period ' . $periodLabel . ($paymentRef !== '' ? ' | ref=' . $paymentRef : '') . ($depositTo !== '' ? ' | deposited_to=' . $depositTo : ''), 0, 500),
                        'voucher_number' => $voucherNo,
                        'recorded_by' => $recordedBy > 0 ? $recordedBy : null,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                $this->db->insert('payment_voucher_log', [
                    'tenant_id' => $tid ?: 1,
                    'voucher_number' => $voucherNo,
                    'voucher_type' => 'receipt',
                    'amount' => round($amount, 2),
                    'narration' => mb_substr('Rental payment | listing=' . (int)$listingId . ' | period=' . $periodLabel . ' | mode=' . $mode . ($paymentRef !== '' ? ' | ref=' . $paymentRef : '') . ($depositTo !== '' ? ' | deposited_to=' . $depositTo : ''), 0, 500),
                    'generated_for' => 'rental_payment',
                    'reference_id' => $paymentId,
                    'created_by' => $recordedBy > 0 ? $recordedBy : null,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
                error_log('RentalListingController::recordPayment trail: ' . $e->getMessage());
            }

            $this->setFlash('success', 'Rent payment recorded in the manual register. This entry does not create a lease or tenancy agreement.');
        } catch (\Throwable $e) {
            error_log('RentalListingController::recordPayment: ' . $e->getMessage());
            $this->setFlash('error', 'Could not record the payment. Please try again.');
        }
        $this->redirect('/admin/rental-listings');
    }

    /**
     * Printable rent-payment receipt for one manual register entry.
     * Register only: it documents a recorded payment; no money moves here.
     */
    public function paymentReceipt($paymentId)
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();

        $payment = null;
        try {
            $payment = $this->db->fetchOne(
                "SELECT p.id, p.listing_id, p.customer_id, p.period_label, p.amount, p.paid_date, p.mode,
                        p.notes, p.created_at,
                        r.title AS listing_title, r.city AS listing_city, r.property_type,
                        u.name AS payer_name, u.phone AS payer_phone,
                        o.name AS owner_name,
                        rb.name AS recorded_by_name
                 FROM rental_payments p
                 LEFT JOIN rental_listings r ON r.id = p.listing_id
                 LEFT JOIN users u ON u.id = p.customer_id
                 LEFT JOIN users o ON o.id = r.owner_id
                 LEFT JOIN users rb ON rb.id = p.recorded_by
                 WHERE p.id = ? AND p.tenant_id = ?
                 LIMIT 1",
                [(int) $paymentId, $tid]
            );
        } catch (\Throwable $e) {
            error_log('RentalListingController::paymentReceipt: ' . $e->getMessage());
        }

        if (!$payment) {
            http_response_code(404);
            echo 'Payment not found.';
            exit;
        }

        $paidDate = (string) ($payment['paid_date'] ?? '');
        $stamp = $paidDate !== '' ? date('Ymd', strtotime($paidDate)) : date('Ymd');
        $payment['receipt_no'] = sprintf('RR-T%d-%s-%06d', $tid, $stamp, (int) $payment['id']);

        $this->view('admin/rental_listings/receipt', [
            'page_title' => 'Rent Receipt ' . $payment['receipt_no'],
            'payment' => $payment,
        ]);
    }

    /**
     * Rent income register (read-only): collected totals, per-month and
     * per-listing breakdowns, and commission/owner-payout figures when a
     * commission rate is configured in Settings (`rental_commission_percent`).
     * Nothing here moves money or generates a payout.
     */
    public function income()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $rows = $this->fetchIncomeRows($tid);
        $rate = $this->commissionRate();
        $summary = $this->summarizeIncome($rows, $rate);

        // Current-month collection status across approved listings.
        $approvedListings = [];
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $approvedListings = $this->db->fetchAll(
                "SELECT id, title, expected_rent FROM rental_listings WHERE status = 'approved'{$tidSql} ORDER BY title",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('RentalListingController::income approved listings: ' . $e->getMessage());
        }
        $month = date('Y-m');
        $collectedThisMonth = 0.0;
        foreach ($summary['by_month'] as $monthRow) {
            if (($monthRow['month'] ?? '') === $month) {
                $collectedThisMonth = (float) $monthRow['total'];
            }
        }

        return $this->render('admin/rental_listings/income', [
            'page_title' => 'Rental Income Register',
            'summary' => $summary,
            'commission_rate' => $rate,
            'payments' => $rows,
            'current_month' => $month,
            'collected_this_month' => $collectedThisMonth,
            'approved_listings_count' => count($approvedListings),
            'due_this_month' => $this->listingsWithoutPaymentForMonth($approvedListings, $rows, $month),
        ]);
    }

    /**
     * Approved listings with no rent recorded for the given YYYY-MM month.
     * A payment counts when its period label or paid date starts with it.
     *
     * @param array<int, array<string, mixed>> $listings
     * @param array<int, array<string, mixed>> $payments
     * @return array<int, array{id:int, title:string, expected_rent:float}>
     */
    private function listingsWithoutPaymentForMonth(array $listings, array $payments, string $month): array
    {
        $paid = [];
        foreach ($payments as $payment) {
            $period = (string) ($payment['period_label'] ?? '');
            $paidDate = (string) ($payment['paid_date'] ?? '');
            if (($period !== '' && strpos($period, $month) === 0) || ($paidDate !== '' && strpos($paidDate, $month) === 0)) {
                $paid[(int) ($payment['listing_id'] ?? 0)] = true;
            }
        }
        $due = [];
        foreach ($listings as $listing) {
            $id = (int) ($listing['id'] ?? 0);
            if ($id > 0 && !isset($paid[$id])) {
                $due[] = [
                    'id' => $id,
                    'title' => (string) ($listing['title'] ?? ('Listing #' . $id)),
                    'expected_rent' => (float) ($listing['expected_rent'] ?? 0),
                ];
            }
        }
        return $due;
    }

    /**
     * Save or clear the rental commission rate (owner/admin setting).
     * Stored in the global settings table as `rental_commission_percent`.
     * This only configures a figure used by the read-only income register -
     * it never moves money.
     */
    public function setCommissionRate()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $raw = isset($_POST['clear']) ? '' : trim((string) ($_POST['rate'] ?? ''));
        $key = 'rental_commission_percent';

        try {
            if ($raw === '') {
                $this->db->execute("DELETE FROM settings WHERE `key` = ?", [$key]);
                $this->setFlash('success', 'Commission rate cleared.');
                $this->redirect('/admin/rental-listings/income');
                return;
            }
            if (!is_numeric($raw) || (float) $raw <= 0 || (float) $raw > 100) {
                $this->setFlash('error', 'Commission rate must be a number greater than 0 and up to 100.');
                $this->redirect('/admin/rental-listings/income');
                return;
            }
            $rate = number_format(round((float) $raw, 2), 2, '.', '');
            $existing = $this->db->fetchOne("SELECT id FROM settings WHERE `key` = ? ORDER BY id LIMIT 1", [$key]);
            if ($existing) {
                $this->db->execute("UPDATE settings SET value = ? WHERE id = ?", [$rate, (int) $existing['id']]);
            } else {
                $this->db->execute("INSERT INTO settings (`key`, `value`) VALUES (?, ?)", [$key, $rate]);
            }
            $this->setFlash('success', 'Commission rate saved: ' . $rate . '%.');
        } catch (\Throwable $e) {
            error_log('RentalListingController::setCommissionRate: ' . $e->getMessage());
            $this->setFlash('error', 'Could not save the commission rate.');
        }
        $this->redirect('/admin/rental-listings/income');
    }

    /**
     * CSV export of the same rent income register (no HTML).
     */
    public function incomeExport()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $rows = $this->fetchIncomeRows($tid);
        $rate = $this->commissionRate();
        $summary = $this->summarizeIncome($rows, $rate);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="rental-income-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputs($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Rental Income Register (read-only)', date('d M Y, h:i A')]);
        fputcsv($out, ['Commission rate', $rate === null ? 'not configured' : $rate . '%']);
        fputcsv($out, ['Note', 'Recording a payment does not move money; no payout is generated.']);
        fputcsv($out, []);
        fputcsv($out, ['Metric', 'Value']);
        fputcsv($out, ['Collected (Rs)', number_format((float) $summary['total_collected'], 2, '.', '')]);
        fputcsv($out, ['Payments', (int) $summary['payment_count']]);
        fputcsv($out, ['Listings', (int) $summary['distinct_listings']]);
        fputcsv($out, ['Commission (Rs)', $summary['commission'] === null ? 'not configured' : number_format((float) $summary['commission'], 2, '.', '')]);
        fputcsv($out, ['Owner payout (Rs)', $summary['owner_payout'] === null ? 'not configured' : number_format((float) $summary['owner_payout'], 2, '.', '')]);
        fputcsv($out, []);
        fputcsv($out, ['Month', 'Payments', 'Collected (Rs)']);
        foreach ($summary['by_month'] as $monthRow) {
            fputcsv($out, [$monthRow['month'], (int) $monthRow['count'], number_format((float) $monthRow['total'], 2, '.', '')]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Listing ID', 'Listing', 'Payments', 'Collected (Rs)', 'Last paid date']);
        foreach ($summary['by_listing'] as $listingRow) {
            fputcsv($out, [
                (int) $listingRow['listing_id'],
                $listingRow['title'],
                (int) $listingRow['count'],
                number_format((float) $listingRow['total'], 2, '.', ''),
                $listingRow['last_paid_date'] ?? '',
            ]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Owner ID', 'Owner', 'Payments', 'Collected (Rs)', 'Commission (Rs)', 'Owner payout (Rs)']);
        foreach ($summary['by_owner'] as $ownerRow) {
            fputcsv($out, [
                (int) $ownerRow['owner_id'],
                $ownerRow['owner_name'],
                (int) $ownerRow['count'],
                number_format((float) $ownerRow['total'], 2, '.', ''),
                $ownerRow['commission'] === null ? 'not configured' : number_format((float) $ownerRow['commission'], 2, '.', ''),
                $ownerRow['payout'] === null ? 'not configured' : number_format((float) $ownerRow['payout'], 2, '.', ''),
            ]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Payment ID', 'Listing', 'Period', 'Amount (Rs)', 'Paid date', 'Mode', 'Notes']);
        foreach ($rows as $payment) {
            fputcsv($out, [
                (int) ($payment['id'] ?? 0),
                (string) ($payment['listing_title'] ?? ''),
                (string) ($payment['period_label'] ?? ''),
                number_format((float) ($payment['amount'] ?? 0), 2, '.', ''),
                (string) ($payment['paid_date'] ?? ''),
                (string) ($payment['mode'] ?? ''),
                (string) ($payment['notes'] ?? ''),
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Tenant-scoped rent payments with their listing title (newest first).
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchIncomeRows(int $tid): array
    {
        try {
            $tidSql = $tid > 1 ? ' AND p.tenant_id = ?' : '';
            return $this->db->fetchAll(
                "SELECT p.id, p.listing_id, p.customer_id, p.period_label, p.amount, p.paid_date, p.mode, p.notes, p.created_at,
                        r.title AS listing_title, r.owner_id, ow.name AS owner_name
                 FROM rental_payments p
                 LEFT JOIN rental_listings r ON r.id = p.listing_id
                 LEFT JOIN users ow ON ow.id = r.owner_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY p.paid_date DESC, p.id DESC",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('RentalListingController::fetchIncomeRows: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Commission rate from the global settings table (key/value, no tenant_id).
     * Null when unset, non-numeric or outside 0-100 exclusive of 0: the UI must
     * then say "not configured" instead of pretending a 0% commission exists.
     */
    private function commissionRate(): ?float
    {
        try {
            $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = 'rental_commission_percent' LIMIT 1");
            if (!$row || !array_key_exists('value', $row) || !is_numeric($row['value'])) {
                return null;
            }
            $rate = (float) $row['value'];
            if (!is_finite($rate) || $rate <= 0 || $rate > 100) {
                return null;
            }
            return $rate;
        } catch (\Throwable $e) {
            error_log('RentalListingController::commissionRate: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Pure summary of rent-payment rows (no DB access, unit-testable).
     *
     * Commission/owner payout are null when no rate is configured; they are
     * an estimate over the recorded register only, never a real payout.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function summarizeIncome(array $rows, ?float $rate): array
    {
        $total = 0.0;
        $count = 0;
        $byListing = [];
        $byOwner = [];
        $byMonth = [];

        foreach ($rows as $row) {
            $amount = (float) ($row['amount'] ?? 0);
            if (!is_finite($amount)) {
                continue;
            }
            $total += $amount;
            $count++;

            $ownerId = (int) ($row['owner_id'] ?? 0);
            $ownerName = trim((string) ($row['owner_name'] ?? ''));
            if (!isset($byOwner[$ownerId])) {
                $byOwner[$ownerId] = [
                    'owner_id' => $ownerId,
                    'owner_name' => $ownerName !== '' ? $ownerName : 'Owner #' . $ownerId,
                    'count' => 0,
                    'total' => 0.0,
                ];
            }
            $byOwner[$ownerId]['count']++;
            $byOwner[$ownerId]['total'] += $amount;

            $listingId = (int) ($row['listing_id'] ?? 0);
            $paidDate = (string) ($row['paid_date'] ?? '');
            $title = trim((string) ($row['listing_title'] ?? ''));
            if (!isset($byListing[$listingId])) {
                $byListing[$listingId] = [
                    'listing_id' => $listingId,
                    'title' => $title !== '' ? $title : 'Listing #' . $listingId,
                    'count' => 0,
                    'total' => 0.0,
                    'last_paid_date' => null,
                ];
            }
            $byListing[$listingId]['count']++;
            $byListing[$listingId]['total'] += $amount;
            if ($paidDate !== '' && ($byListing[$listingId]['last_paid_date'] === null || $paidDate > $byListing[$listingId]['last_paid_date'])) {
                $byListing[$listingId]['last_paid_date'] = $paidDate;
            }

            $month = preg_match('/^(\d{4}-\d{2})/', $paidDate, $m) ? $m[1] : 'Unknown';
            if (!isset($byMonth[$month])) {
                $byMonth[$month] = ['month' => $month, 'count' => 0, 'total' => 0.0];
            }
            $byMonth[$month]['count']++;
            $byMonth[$month]['total'] += $amount;
        }

        $total = round($total, 2);
        foreach ($byListing as &$listing) {
            $listing['total'] = round($listing['total'], 2);
        }
        unset($listing);
        foreach ($byMonth as &$monthRow) {
            $monthRow['total'] = round($monthRow['total'], 2);
        }
        unset($monthRow);
        foreach ($byOwner as &$ownerRow) {
            $ownerRow['total'] = round($ownerRow['total'], 2);
            $ownerRow['commission'] = $rate === null ? null : round($ownerRow['total'] * $rate / 100, 2);
            $ownerRow['payout'] = $ownerRow['commission'] === null ? null : round($ownerRow['total'] - $ownerRow['commission'], 2);
        }
        unset($ownerRow);

        uasort($byListing, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);
        uasort($byOwner, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);
        uasort($byMonth, static fn (array $a, array $b): int => strcmp($b['month'], $a['month']));

        $commission = $rate === null ? null : round($total * $rate / 100, 2);
        $payout = $commission === null ? null : round($total - $commission, 2);

        return [
            'total_collected' => $total,
            'payment_count' => $count,
            'distinct_listings' => count($byListing),
            'commission' => $commission,
            'owner_payout' => $payout,
            'by_listing' => array_values($byListing),
            'by_month' => array_values($byMonth),
            'by_owner' => array_values($byOwner),
        ];
    }

    /**
     * Attach each listing's recorded payments (grouped by listing_id).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function attachPayments(array $rows, int $tid): array
    {
        foreach ($rows as &$row) {
            $row['payments'] = [];
        }
        unset($row);

        if (empty($rows)) {
            return $rows;
        }

        $ids = array_map(static fn ($row): int => (int) $row['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $tidSql = $tid > 1 ? ' AND p.tenant_id = ?' : '';
        $params = array_merge($ids, $tid > 1 ? [$tid] : []);

        $payments = $this->db->fetchAll(
            "SELECT p.id, p.listing_id, p.customer_id, p.period_label, p.amount, p.paid_date, p.mode, p.notes, p.created_at,
                    cu.name AS customer_name
             FROM rental_payments p
             LEFT JOIN users cu ON cu.id = p.customer_id
             WHERE p.listing_id IN ({$placeholders}){$tidSql}
             ORDER BY p.paid_date DESC, p.id DESC",
            $params
        ) ?: [];

        $byListing = [];
        foreach ($payments as $payment) {
            $byListing[(int) $payment['listing_id']][] = $payment;
        }
        foreach ($rows as &$row) {
            $row['payments'] = $byListing[(int) $row['id']] ?? [];
        }
        unset($row);

        return $rows;
    }

    /**
     * Tenancy register (read-only list): the record linking an approved
     * rental listing to a tenant, with rent/deposit/dates and status.
     * Record only — no money moves, no lease PDF, no online collection.
     */
    public function tenancies()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();

        $rows = [];
        $approvedListings = [];
        $stats = ['active' => 0, 'ended' => 0, 'total' => 0];
        try {
            $rows = $this->db->fetchAll(
                "SELECT t.id, t.listing_id, t.owner_id, t.tenant_user_id, t.tenant_name, t.tenant_phone,
                        t.start_date, t.end_date, t.monthly_rent, t.security_deposit, t.status,
                        t.agreement_url, t.notes, t.created_at, t.updated_at,
                        r.title AS listing_title, r.city AS listing_city,
                        ow.name AS owner_name, ow.phone AS owner_phone,
                        tu.name AS tenant_user_name
                 FROM rental_tenancies t
                 LEFT JOIN rental_listings r ON r.id = t.listing_id
                 LEFT JOIN users ow ON ow.id = t.owner_id
                 LEFT JOIN users tu ON tu.id = t.tenant_user_id
                 WHERE t.tenant_id = ?
                 ORDER BY CASE WHEN t.status IN ('active', 'notice') THEN 0 ELSE 1 END,
                          t.created_at DESC
                 LIMIT 200",
                [$tid]
            ) ?: [];

            $approvedListings = $this->db->fetchAll(
                "SELECT id, title, city, expected_rent FROM rental_listings
                 WHERE status = 'approved' AND tenant_id = ?
                 ORDER BY title",
                [$tid]
            ) ?: [];

            // Is this month's rent recorded for each tenancy's listing?
            $paidThisMonth = [];
            $month = date('Y-m');
            $payTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $payParams = $tid > 1 ? [$month . '%', $month . '%', $tid] : [$month . '%', $month . '%'];
            $paidRows = $this->db->fetchAll(
                "SELECT DISTINCT listing_id FROM rental_payments
                 WHERE (period_label LIKE ? OR paid_date LIKE ?){$payTidSql}",
                $payParams
            ) ?: [];
            foreach ($paidRows as $paidRow) {
                $paidThisMonth[(int) $paidRow['listing_id']] = true;
            }
            foreach ($rows as &$row) {
                $row['rent_recorded_this_month'] = isset($paidThisMonth[(int) ($row['listing_id'] ?? 0)]);
            }
            unset($row);

            foreach ($rows as $row) {
                $stats['total']++;
                if (($row['status'] ?? '') === 'active') {
                    $stats['active']++;
                } elseif (($row['status'] ?? '') === 'ended') {
                    $stats['ended']++;
                }
            }
        } catch (\Throwable $e) {
            error_log('RentalListingController::tenancies: ' . $e->getMessage());
        }

        return $this->render('admin/rental_listings/tenancies', [
            'page_title' => 'Rental Tenancies',
            'rows' => $rows,
            'approved_listings' => $approvedListings,
            'stats' => $stats,
            'current_month' => date('Y-m'),
        ]);
    }

    /**
     * Register one tenancy for an approved listing. POST + CSRF.
     * One active/notice tenancy per listing is enforced here.
     */
    public function storeTenancy()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $back = '/admin/rental-listings/tenancies';

        $listingId = (int) filter_var(trim((string) ($_POST['listing_id'] ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($listingId <= 0) {
            $this->setFlash('error', 'Please choose a valid listing.');
            $this->redirect($back);
            return;
        }
        $listing = $this->db->fetchOne(
            "SELECT id, owner_id FROM rental_listings WHERE id = ? AND tenant_id = ? LIMIT 1",
            [$listingId, $tid]
        );
        if (!$listing) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect($back);
            return;
        }

        $tenantName = mb_substr(trim((string) ($_POST['tenant_name'] ?? '')), 0, 150);
        if ($tenantName === '') {
            $this->setFlash('error', 'Tenant name is required.');
            $this->redirect($back);
            return;
        }
        $tenantPhone = mb_substr(trim((string) ($_POST['tenant_phone'] ?? '')), 0, 20);
        if ($tenantPhone === '') {
            $this->setFlash('error', 'Tenant phone is required.');
            $this->redirect($back);
            return;
        }

        $startDate = trim((string) ($_POST['start_date'] ?? ''));
        $parsedStart = \DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
        if ($parsedStart === false || $parsedStart->format('Y-m-d') !== $startDate) {
            $this->setFlash('error', 'Please choose a valid start date (Y-m-d).');
            $this->redirect($back);
            return;
        }
        $endDate = trim((string) ($_POST['end_date'] ?? ''));
        if ($endDate !== '') {
            $parsedEnd = \DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
            if ($parsedEnd === false || $parsedEnd->format('Y-m-d') !== $endDate) {
                $this->setFlash('error', 'Please choose a valid end date (Y-m-d), or leave it blank.');
                $this->redirect($back);
                return;
            }
            if ($endDate < $startDate) {
                $this->setFlash('error', 'End date cannot be before the start date.');
                $this->redirect($back);
                return;
            }
        } else {
            $endDate = null;
        }

        $rentRaw = trim((string) ($_POST['monthly_rent'] ?? ''));
        $rent = 0.0;
        if ($rentRaw !== '') {
            if (!is_numeric($rentRaw) || !is_finite((float) $rentRaw) || (float) $rentRaw < 0 || (float) $rentRaw > 1000000000) {
                $this->setFlash('error', 'Monthly rent must be a number between 0 and 1,00,00,00,000.');
                $this->redirect($back);
                return;
            }
            $rent = round((float) $rentRaw, 2);
        }
        $depositRaw = trim((string) ($_POST['security_deposit'] ?? ''));
        $deposit = 0.0;
        if ($depositRaw !== '') {
            if (!is_numeric($depositRaw) || !is_finite((float) $depositRaw) || (float) $depositRaw < 0 || (float) $depositRaw > 1000000000) {
                $this->setFlash('error', 'Security deposit must be a number between 0 and 1,00,00,00,000.');
                $this->redirect($back);
                return;
            }
            $deposit = round((float) $depositRaw, 2);
        }

        $tenantUserRaw = trim((string) ($_POST['tenant_user_id'] ?? ''));
        $tenantUserId = null;
        if ($tenantUserRaw !== '') {
            $parsedUser = filter_var($tenantUserRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($parsedUser === false) {
                $this->setFlash('error', 'Tenant user ID must be a valid user ID, or left blank.');
                $this->redirect($back);
                return;
            }
            $user = $this->db->fetchOne("SELECT id FROM users WHERE id = ? LIMIT 1", [(int) $parsedUser]);
            if (!$user) {
                $this->setFlash('error', 'Tenant user ID not found.');
                $this->redirect($back);
                return;
            }
            $tenantUserId = (int) $parsedUser;
        }

        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        $agreementUrl = trim((string) ($_POST['agreement_url'] ?? ''));
        if ($agreementUrl !== '') {
            if (strlen($agreementUrl) > 500 || !filter_var($agreementUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $agreementUrl)) {
                $this->setFlash('error', 'Agreement link must be a valid http(s) URL (max 500 chars), or left blank.');
                $this->redirect($back);
                return;
            }
        }

        try {
            $existing = $this->db->fetchOne(
                "SELECT id FROM rental_tenancies
                 WHERE tenant_id = ? AND listing_id = ? AND status IN ('active', 'notice')
                 LIMIT 1",
                [$tid, $listingId]
            );
            if ($existing) {
                $this->setFlash('error', 'This listing already has an active tenancy (#' . (int) $existing['id'] . '). End it before registering a new one.');
                $this->redirect($back);
                return;
            }

            $ownerId = (int) ($listing['owner_id'] ?? 0);
            $this->db->insert('rental_tenancies', [
                'tenant_id' => $tid,
                'listing_id' => $listingId,
                'owner_id' => $ownerId > 0 ? $ownerId : null,
                'tenant_user_id' => $tenantUserId,
                'tenant_name' => $tenantName,
                'tenant_phone' => $tenantPhone,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'monthly_rent' => $rent,
                'security_deposit' => $deposit,
                'status' => 'active',
                'agreement_url' => $agreementUrl !== '' ? $agreementUrl : null,
                'notes' => $notes !== '' ? $notes : null,
            ]);
            $this->setFlash('success', 'Tenancy registered for "' . $tenantName . '". Record only — no lease agreement is generated.');
        } catch (\Throwable $e) {
            error_log('RentalListingController::storeTenancy: ' . $e->getMessage());
            $this->setFlash('error', 'Could not register the tenancy. Please try again.');
        }
        $this->redirect($back);
    }

    /**
     * End one tenancy (CAS on status): POST + CSRF, tenant-scoped.
     * Sets status=ended and fills end_date only when it is still empty.
     */
    public function endTenancy($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $back = '/admin/rental-listings/tenancies';

        try {
            $stmt = $this->db->execute(
                "UPDATE rental_tenancies
                 SET status = 'ended', end_date = COALESCE(end_date, CURDATE())
                 WHERE id = ? AND tenant_id = ? AND status IN ('active', 'notice')",
                [(int) $id, $tid]
            );
            if ($stmt->rowCount() === 1) {
                $this->setFlash('success', 'Tenancy #' . (int) $id . ' marked as ended.');
            } else {
                $this->setFlash('error', 'Tenancy not found or already ended.');
            }
        } catch (\Throwable $e) {
            error_log('RentalListingController::endTenancy: ' . $e->getMessage());
            $this->setFlash('error', 'Could not end the tenancy. Please try again.');
        }
        $this->redirect($back);
    }
}
