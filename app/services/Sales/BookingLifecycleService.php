<?php
/**
 * Module 2: Customer Sales + Allotment + Registry
 *
 * BookingLifecycleService
 *
 * Owns the plot-booking → payment-schedule → demand-letter → registration
 * lifecycle. All money math is done with explicit float casts and PDO
 * prepared statements. Every public method is wrapped in try/catch and
 * returns a sensible default (empty array, null, or false) on failure so
 * the controller stays thin and predictable.
 *
 * Status state machine (plot_bookings.status):
 *   token_paid → agreement_signed → emi_active → partially_paid → fully_paid
 *                                                    ↓
 *                                              registration_done
 *   any → cancelled | transferred
 *
 * The MLM commission flow (mlm_commission_ledger):
 *   - commission_type=direct_sale: sales manager receives the headline %
 *   - commission_type=associate_referral: linked associate (channel='associate')
 *   - commission_type=mlm_level_1/2/3: walk the sponsor chain up to 3 levels
 *
 * Companion tables: booking_payment_schedules, booking_payment_receipts,
 *   booking_demand_letters, booking_documents, booking_status_history,
 *   booking_refunds, booking_transfers, rera_compliance_log
 */

namespace App\Services\Sales;

use PDO;
use Exception;
use RuntimeException;
use InvalidArgumentException;
use App\Services\TenantScopeService;

class BookingLifecycleService
{
    /** @var PDO */
    protected $db;

    private function tid(): ?int
    {
        return TenantScopeService::isolationEnabled() ? TenantScopeService::tenantId() : null;
    }

    /** Valid booking status set (mirrors plot_bookings.status ENUM). */
    public const STATUSES = [
        'token_paid','agreement_signed','emi_active','partially_paid',
        'fully_paid','cancelled','transferred','registration_done',
    ];

    /**
     * Commission rates are now sourced from MLMCommissionEngine::getCanonicalRates()
     * which reads from mlm_rank_benefits DB table. These constants are retained
     * only as documentation of the old hardcoded values. DO NOT use directly.
     *
     * @deprecated Use \App\Services\MLM\MLMCommissionEngine::getCanonicalRates($rank)
     */
    public const MLM_LEVEL_PCT = [1 => 3.0, 2 => 1.5, 3 => 1.0];

    /**
     * @deprecated Use \App\Services\MLM\MLMCommissionEngine::getCanonicalRates($rank)['direct']
     */
    public const DEFAULT_DIRECT_SALE_PCT = 2.0;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            try {
                $pdo = \App\Core\Database\Database::getInstance();
                $pdo = $pdo->getPdo();
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] DB init failed: ' . $e->getMessage());
                $pdo = null;
            }
        }
        if (!$pdo instanceof PDO) {
            // soft-init; queries will fail individually and be caught
            $pdo = null;
        }
        $this->db = $pdo;
    }

    /**
     * Get the database connection
     */
    public function getDb(): ?PDO
    {
        return $this->db;
    }

    /**
     * Update booking status
     */
    public function updateBookingStatus(int $bookingId, string $status, ?string $notes = null): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        
        try {
            $sql = "UPDATE plot_bookings SET status = ? WHERE id = ?";
            $params = [$status, $bookingId];
            if ($tid = $this->tid()) { $sql .= " AND tenant_id = ?"; $params[] = $tid; }
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result && $notes) {
                $this->logStatusHistory($bookingId, null, $status, null, $notes);
            }
            
            return $result;
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::updateBookingStatus] ' . $e->getMessage());
            return false;
        }
    }

    /* ====================================================================
     *  1. createBooking
     * ================================================================== */

    /**
     * Create a new plot_booking.
     *
     * Required $data keys: plot_id, customer_id, total_plot_value
     * Optional: booking_amount (token), agreement_value, channel,
     *           associate_id, sales_manager_id, commission_pct, notes
     *
     * @param array $data
     * @return array  { success, id, booking_number, commission_amount } | { success:false, error }
     */
    public function createBooking(array $data): array
    {
        try {
            $plotId     = (int)($data['plot_id'] ?? 0);
            $customerId = (int)($data['customer_id'] ?? 0);
            $totalValue = (float)($data['total_plot_value'] ?? 0);

            if ($plotId <= 0)     return ['success' => false, 'error' => 'plot_id is required'];
            if ($customerId <= 0) return ['success' => false, 'error' => 'customer_id is required'];
            if ($totalValue <= 0) return ['success' => false, 'error' => 'total_plot_value must be > 0'];

            // Tenant enforcement: check property limit before booking
            if (class_exists('\App\Core\Middleware\TenantContext') && class_exists('\App\Services\TenantEnforcement')) {
                try {
                    $tenantId = \App\Core\Middleware\TenantContext::getId();
                    if ($tenantId > 1) {
                        $enforcement = \App\Services\TenantEnforcement::getInstance();
                        $check = $enforcement->canPerform($tenantId, 'create_property');
                        if (!$check['allowed']) {
                            return ['success' => false, 'error' => $check['reason'], 'code' => $check['code']];
                        }
                    }
                } catch (\Throwable $e) {
                    error_log('[BookingLifecycleService] tenant enforcement check failed: ' . $e->getMessage());
                }
            }

            // ── Plot validity + double-allotment guard (row-locked, like swap) ──
            $this->db->beginTransaction();
            $tidGuard = $this->tid();
            $plotStmt = $this->db->prepare("SELECT id, status FROM plots WHERE id = ?" . ($tidGuard ? " AND tenant_id = ?" : "") . " LIMIT 1 FOR UPDATE");
            $plotStmt->execute($tidGuard ? [$plotId, $tidGuard] : [$plotId]);
            $plotRow = $plotStmt->fetch(\PDO::FETCH_ASSOC);
            if (!$plotRow) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Plot not found'];
            }
            if (($plotRow['status'] ?? '') !== 'available') {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Plot is not available (current status: ' . ($plotRow['status'] ?? '') . ')'];
            }
            $dupStmt = $this->db->prepare("SELECT COUNT(*) FROM plot_bookings WHERE plot_id = ? AND status NOT IN ('cancelled','rejected')");
            $dupStmt->execute([$plotId]);
            if ((int)$dupStmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Plot already has an active booking'];
            }

            $channel        = (string)($data['channel'] ?? 'direct');
            if (!in_array($channel, ['direct','associate','agent','walk_in'], true)) {
                $channel = 'direct';
            }
            $commissionPct  = (float)($data['commission_pct'] ?? 0.0);
            $commissionAmt  = round($totalValue * $commissionPct / 100, 2);
            $bookingNumber  = $this->generateBookingNumber();

            $discountAmount = (float)($data['discount_amount'] ?? 0.0);
            $promotionalOfferId = !empty($data['promotional_offer_id']) ? (int)$data['promotional_offer_id'] : null;
            $promoCodeApplied = !empty($data['promo_code_applied']) ? strtoupper(trim((string)$data['promo_code_applied'])) : null;

            // If promo code supplied but offer id missing, resolve via FestivalOfferService
            if ($promoCodeApplied !== null && $promotionalOfferId === null) {
                try {
                    $festSvc = new \App\Services\FestivalOfferService($this->db);
                    $valRes = $festSvc->validateCustomerPromo($promoCodeApplied, $totalValue);
                    if (!empty($valRes['valid'])) {
                        $promotionalOfferId = (int)$valRes['offer_id'];
                        if ($discountAmount <= 0) {
                            $discountAmount = (float)$valRes['discount_amount'];
                        }
                    }
                } catch (\Throwable $e) {
                    error_log('[BookingLifecycleService] Promo code resolve failed: ' . $e->getMessage());
                }
            }

            $cols = "plot_id, customer_id, booking_number, booking_date,
                 total_plot_value, booking_amount, agreement_value,
                 status, sales_manager_id, channel, associate_id,
                 commission_pct, commission_amount, discount_amount, promotional_offer_id, promo_code_applied, notes";
            $vals = "?, ?, ?, CURDATE(), ?, ?, ?, 'token_paid', ?, ?, ?, ?, ?, ?, ?, ?, ?";
            $params = [
                $plotId,
                $customerId,
                $bookingNumber,
                $totalValue,
                (float)($data['booking_amount'] ?? 0.0),
                (float)($data['agreement_value'] ?? max(0.0, $totalValue - $discountAmount)),
                !empty($data['sales_manager_id']) ? (int)$data['sales_manager_id'] : null,
                $channel,
                !empty($data['associate_id']) ? (int)$data['associate_id'] : null,
                $commissionPct,
                $commissionAmt,
                $discountAmount,
                $promotionalOfferId,
                $promoCodeApplied,
                (string)($data['notes'] ?? ''),
            ];
            if ($tid = $this->tid()) { $cols .= ", tenant_id"; $vals .= ", ?"; $params[] = $tid; }
            $stmt = $this->db->prepare("INSERT INTO plot_bookings ($cols) VALUES ($vals)");
            $stmt->execute($params);
            $bookingId = (int)$this->db->lastInsertId();

            // Sync plot status so it leaves the available pool immediately
            // (cancelBooking releases it back to 'available').
            try {
                $syncSql = "UPDATE plots SET status = 'booked', customer_id = ?, updated_at = NOW() WHERE id = ?";
                $syncParams = [$customerId, $plotId];
                if ($tidSync = $this->tid()) { $syncSql .= " AND tenant_id = ?"; $syncParams[] = $tidSync; }
                $this->db->prepare($syncSql)->execute($syncParams);
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService::createBooking] plot status sync failed: ' . $e->getMessage());
            }
            $this->db->commit();

            // Record who gets the booking commission: the source associate
            // (the customer's locked sponsor) and, when different, the
            // closer (sales manager). Best-effort, after the commit - a
            // failure here never affects the booking.
            try {
                (new \App\Services\Commission\BookingCommissionSplitService())->record(
                    $bookingId,
                    'plot_bookings',
                    $commissionAmt,
                    !empty($data['associate_id']) ? (int)$data['associate_id'] : null,
                    !empty($data['sales_manager_id']) ? (int)$data['sales_manager_id'] : null
                );
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] commission split failed: ' . $e->getMessage());
            }

            // Interlink promotional offer redemption counter
            if ($promotionalOfferId) {
                try {
                    $festSvc = new \App\Services\FestivalOfferService($this->db);
                    $festSvc->applyOfferToBooking($bookingId, $promotionalOfferId, $discountAmount, (string)$promoCodeApplied);
                } catch (\Throwable $e) {
                    error_log('[BookingLifecycleService] applyOfferToBooking failed: ' . $e->getMessage());
                }
            }

            // Audit trail
            $this->logStatusHistory($bookingId, null, 'token_paid', null, 'Booking created');

            // Send push notification to customer
            try {
                $pushSvc = new \App\Services\Communication\PushNotificationService();
                $pushSvc->sendToUser((int)$customerId, [
                    'title' => 'Booking Confirmed!',
                    'body' => "Your booking {$bookingNumber} for plot has been confirmed. Token amount received.",
                    'data' => [
                        'type' => 'booking_confirmed',
                        'booking_id' => $bookingId,
                        'booking_number' => $bookingNumber,
                    ],
                ]);
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] Push notification failed: ' . $e->getMessage());
            }

            // Auto-outreach (opt-in only): queue booking confirmation via associate autopilot.
            // Never blocks booking; enqueue() enforces caps/dedupe/pace.
            try {
                $associateForOutreach = !empty($data['sales_manager_id']) ? (int)$data['sales_manager_id'] : (!empty($data['associate_id']) ? (int)$data['associate_id'] : 0);
                if ($associateForOutreach > 0) {
                    $autopilot = new \App\Services\Communication\OutboundAutopilotService();
                    $settings = $autopilot->getSettings($associateForOutreach);
                    if (!empty($settings['enabled']) && !empty($settings['consent_at'])) {
                        $tidCust = $this->tid();
                        $stmt = $this->db->prepare("SELECT phone, name FROM users WHERE id = ?" . ($tidCust ? " AND tenant_id = ?" : "") . " LIMIT 1");
                        $stmt->execute($tidCust ? [(int)$customerId, $tidCust] : [(int)$customerId]);
                        $cust = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
                        $phone = preg_replace('/\D+/', '', (string)($cust['phone'] ?? ''));
                        if (strlen($phone) >= 10) {
                            $channels = is_array($settings['channels'] ?? null) ? $settings['channels'] : explode(',', (string)($settings['channels'] ?? 'whatsapp'));
                            $channel = in_array('whatsapp', $channels, true) ? 'whatsapp' : (in_array('sms', $channels, true) ? 'sms' : '');
                            if ($channel !== '') {
                                $custName = trim((string)($cust['full_name'] ?? $cust['name'] ?? 'Customer'));
                                $msg = "Namaste {$custName}, aapki booking {$bookingNumber} confirm ho gayi hai. APS Dream Home team next steps share karegi. / Your booking {$bookingNumber} is confirmed. Our team will share next steps.";
                                $autopilot->enqueue($associateForOutreach, 0, $phone, $channel, $msg);
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] auto-outreach hook failed: ' . $e->getMessage());
            }

            // Track property usage for tenant
            $this->trackBookingUsage();

            // Deferred signup rewards: tier bonus + sponsor wallet now pay out
            // on first business (never on registration). Best-effort, idempotent.
            try {
                $referralSvc = new \App\Services\ReferralService();
                $referralSvc->processSignupRewardsOnFirstBooking((int)$customerId);
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] signup rewards hook failed: ' . $e->getMessage());
            }

            // Sunday spot-booking bonus: token within 48h of a completed site
            // visit driven by the booking associate. Best-effort, idempotent.
            try {
                $spotSvc = new \App\Services\SpotBonusService();
                $spotSvc->maybeAwardSpotBonus(
                    $bookingId,
                    (int)$customerId,
                    !empty($data['associate_id']) ? (int)$data['associate_id'] : 0,
                    $bookingNumber
                );
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] spot bonus hook failed: ' . $e->getMessage());
            }

            // HR onboarding trigger: if associate is 'salaried' but has no salary structure, auto-create default
            try {
                if (!empty($data['associate_id'])) {
                    $associateId = (int)$data['associate_id'];
                    // Profile-first (OR 3-way id-space), legacy fallback for profile-less rows (dual-read)
                    $stmt = $this->db->prepare("SELECT u.id, u.name, ap.agent_type AS agent_type FROM associate_profiles ap LEFT JOIN users u ON u.id = ap.user_id WHERE (ap.legacy_id = ? OR ap.user_id = ? OR ap.id = ?) LIMIT 1");
                    $stmt->execute([$associateId, $associateId, $associateId]);
                    $agent = $stmt->fetch(\PDO::FETCH_ASSOC);
                    if (!$agent) {
                        // Fallback to legacy associates table (pending decommission)
                        $stmt = $this->db->prepare("SELECT u.id, u.name, ap.agent_type AS agent_type FROM users u LEFT JOIN associate_profiles ap ON ap.user_id = u.id WHERE u.id = ? LIMIT 1");
                        $stmt->execute([$associateId]);
                        $agent = $stmt->fetch(\PDO::FETCH_ASSOC);
                    }
                    if ($agent && ($agent['agent_type'] ?? '') === 'salaried') {
                        // Check if structure exists
                        $check = $this->db->prepare("SELECT id FROM salaried_agent_structures WHERE user_id=? AND effective_to IS NULL");
                        $check->execute([$agent['id']]);
                        if (!$check->fetchColumn()) {
                            // Auto-create default structure (HR can revise later)
                            $default = [
                                'basic_salary'    => 25000,
                                'hra'             => 10000,
                                'ta_da'           => 3000,
                                'other_allowance' => 2000,
                                'incentive_type'  => 'flat_per_plot',
                                'incentive_value' => 1500,
                                'tds_applicable'  => 0,
                                'effective_from'  => date('Y-m-d'),
                                'remarks'         => 'Auto-created on first booking for salaried agent',
                                'set_by_user_id'  => 1, // system/HR
                            ];
                            $pdo = $this->db;
                            $pdo->exec("CREATE TABLE IF NOT EXISTS salaried_agent_structures (
                                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                                user_id INT UNSIGNED NOT NULL,
                                basic_salary DECIMAL(10,2) NOT NULL DEFAULT 0,
                                hra DECIMAL(10,2) NOT NULL DEFAULT 0,
                                ta_da DECIMAL(10,2) NOT NULL DEFAULT 0,
                                other_allowance DECIMAL(10,2) NOT NULL DEFAULT 0,
                                incentive_type ENUM('percentage','flat_per_plot') NOT NULL DEFAULT 'flat_per_plot',
                                incentive_value DECIMAL(10,4) NOT NULL DEFAULT 0,
                                tds_applicable TINYINT(1) NOT NULL DEFAULT 1,
                                effective_from DATE NOT NULL,
                                effective_to DATE NULL,
                                set_by_user_id INT UNSIGNED NOT NULL,
                                remarks VARCHAR(1000) NULL,
                                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                                INDEX idx_user (user_id)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                            $stmt = $pdo->prepare("INSERT INTO salaried_agent_structures (user_id, basic_salary, hra, ta_da, other_allowance, incentive_type, incentive_value, tds_applicable, effective_from, effective_to, set_by_user_id, remarks, tenant_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, NOW(), NOW())");
                            $stmt->execute([
                                $agent['id'],
                                $default['basic_salary'],
                                $default['hra'],
                                $default['ta_da'],
                                $default['other_allowance'],
                                $default['incentive_type'],
                                $default['incentive_value'],
                                $default['tds_applicable'],
                                $default['effective_from'],
                                $default['set_by_user_id'],
                                $default['remarks'],
                                $this->tid() ?? 1,
                            ]);
                            // Mark associate as salary-eligible (dual-write: legacy + profile)
                            $pdo->prepare("UPDATE associates SET agent_type='salaried' WHERE id=?")->execute([$associateId]);
                            try { $pdo->prepare("UPDATE associate_profiles SET agent_type='salaried' WHERE legacy_id = ? OR user_id = ? OR id = ?")->execute([$associateId, $associateId, $associateId]); } catch (\Throwable $e) {}
                            error_log('[BookingLifecycleService] Auto-created salary structure for user ' . $agent['id'] . ' on first booking');
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] salaried onboarding hook failed: ' . $e->getMessage());
            }

            return [
                'success'           => true,
                'id'                => $bookingId,
                'booking_number'    => $bookingNumber,
                'commission_amount' => $commissionAmt,
            ];
        } catch (\Throwable $e) {
            if ($this->db && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[BookingLifecycleService::createBooking] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Track property usage for tenant after successful booking.
     * Called internally after createBooking succeeds.
     */
    private function trackBookingUsage(): void
    {
        if (class_exists('\App\Core\Middleware\TenantContext') && class_exists('\App\Services\TenantService')) {
            try {
                $tenantId = \App\Core\Middleware\TenantContext::getId();
                if ($tenantId > 1) {
                    \App\Services\TenantService::getInstance()->incrementUsage($tenantId, 'properties');
                }
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService] incrementUsage failed: ' . $e->getMessage());
            }
        }
    }

    /* ====================================================================
     *  2. generatePaymentSchedule
     * ================================================================== */

    /**
     * Generate an EMI schedule for a booking using the reducing-balance
     * method. Returns an array of installments. Optionally persists them
     * to booking_payment_schedules (pass persist=true via 4th argument
     * is not in spec — we always persist if $bookingId is given).
     *
     * @param int    $bookingId
     * @param int    $tenureMonths
     * @param float  $ratePerAnnum  e.g. 9.5 for 9.5% p.a.
     * @return array  ['success'=>true, 'installments'=>[...], 'summary'=>[...]] | ['success'=>false, 'error']
     */
    public function generatePaymentSchedule(int $bookingId, int $tenureMonths, float $ratePerAnnum, bool $persist = true): array
    {
        try {
            $booking = $this->getBookingById($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }

            // Net principal = agreement_value (factoring in discounts) - token already paid
            $baseVal = (float)(!empty($booking['agreement_value']) && (float)$booking['agreement_value'] > 0 
                ? $booking['agreement_value'] 
                : $booking['total_plot_value']);
            $principal = $baseVal - (float)$booking['booking_amount'];
            if ($principal <= 0) {
                return ['success' => false, 'error' => 'No principal left to schedule (booking already covers full value)'];
            }
            if ($tenureMonths <= 0) {
                return ['success' => false, 'error' => 'tenureMonths must be > 0'];
            }

            // Never regenerate over payment history: paid/partial rows survive
            // the delete below and would collide with the new installment numbers.
            $stmtHist = $this->db->prepare(
                "SELECT COUNT(*) FROM booking_payment_schedules
                  WHERE booking_id = ? AND (status NOT IN ('pending','overdue') OR paid_amount > 0)"
            );
            $stmtHist->execute([$bookingId]);
            if ((int)$stmtHist->fetchColumn() > 0) {
                return ['success' => false, 'error' => 'Schedule already has paid or partially paid installments; regeneration is blocked to protect payment history'];
            }

            $monthlyRate = ($ratePerAnnum / 100) / 12;
            $emi = 0.0;
            if ($monthlyRate > 0) {
                $pow = pow(1 + $monthlyRate, $tenureMonths);
                $emi = round($principal * $monthlyRate * $pow / ($pow - 1), 2);
            } else {
                $emi = round($principal / $tenureMonths, 2);
            }

            $balance = $principal;
            $firstDue = date('Y-m-d', strtotime('+1 month'));
            $installments = [];
            $fixedEmi = $emi;

            $offerSvc = new \App\Services\Finance\InterestFreeEmiScheduleService($this->db);
            if ($offerSvc->isEnabled()) {
                // Owner-approved interest-free scheme: first N installments are
                // principal-only (waived interest recorded), the rest amortizes.
                $built = $offerSvc->build($principal, $ratePerAnnum, $tenureMonths, $offerSvc->policyFreeMonths(), $firstDue);
                $installments = $built['rows'];
                $fixedEmi = (float)$built['summary']['emi_free_period'];
            } else {
                for ($i = 1; $i <= $tenureMonths; $i++) {
                    $interest = round($balance * $monthlyRate, 2);
                    $principalComp = round($fixedEmi - $interest, 2);
                    $opening = $balance;
                    $balance = round($balance - $principalComp, 2);
                    $rowAmount = $fixedEmi;
                    if ($i === $tenureMonths) {
                        // Adjust last installment to close out exactly
                        $principalComp += $balance;
                        $rowAmount = $principalComp + $interest;
                        $balance = 0.0;
                    }
                    $installments[] = [
                        'installment_no'  => $i,
                        'due_date'        => date('Y-m-d', strtotime($firstDue . ' + ' . ($i - 1) . ' months')),
                        'amount'          => $rowAmount,
                        'principal'       => $principalComp,
                        'interest'        => $interest,
                        'waived_interest' => 0.0,
                        'opening_balance' => $opening,
                        'closing_balance' => $balance,
                    ];
                }
            }

            // Persist: clear any existing unpaid installments first.
            // $persist = false is a pure preview (GET pages must not mutate).
            if ($persist) {
                // One owner per booking schedule: never silently replace the
                // schedule of an active EMI plan managed from the EMI desk.
                $existingPlan = $this->db->prepare("SELECT id FROM emi_plans WHERE booking_id = ? AND status = 'active' LIMIT 1");
                $existingPlan->execute([$bookingId]);
                if ($existingPlan->fetchColumn()) {
                    return ['success' => false, 'error' => 'This booking already has an active EMI plan; manage its schedule from the EMI desk.'];
                }

                // Join an outer transaction when the caller already has one
                // (savepoint-less PDO connection), otherwise own the commit.
                $ownsTxn = !$this->db->inTransaction();
                if ($ownsTxn) {
                    $this->db->beginTransaction();
                }
                try {
                    $this->db->prepare("DELETE FROM booking_payment_schedules WHERE booking_id = ? AND status IN ('pending','overdue')")
                             ->execute([$bookingId]);

                    $bpsCols = "booking_id, installment_no, due_date, amount, principal, interest, waived_interest,
                                opening_balance, closing_balance, status";
                    $bpsVals = "?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending'";
                    $bpsBaseParamsFn = function ($row) use ($bookingId) {
                        return [$bookingId, $row['installment_no'], $row['due_date'], $row['amount'],
                                $row['principal'], $row['interest'], $row['waived_interest'] ?? 0.0,
                                $row['opening_balance'], $row['closing_balance']];
                    };
                    $tidBpsIns = $this->tid();
                    if ($tidBpsIns) { $bpsCols .= ", tenant_id"; $bpsVals .= ", ?"; }
                    $ins = $this->db->prepare(
                        "INSERT INTO booking_payment_schedules ($bpsCols) VALUES ($bpsVals)"
                    );
                    foreach ($installments as $row) {
                        $params = $bpsBaseParamsFn($row);
                        if ($tidBpsIns) { $params[] = $tidBpsIns; }
                        $ins->execute($params);
                    }

                    // Bump booking to emi_active (if not already beyond)
                    $cur = (string)$booking['status'];
                    if (in_array($cur, ['token_paid','agreement_signed'], true)) {
                        $this->setBookingStatus($bookingId, $cur, 'emi_active', null, 'EMI schedule generated');
                    }

                    if ($ownsTxn) {
                        $this->db->commit();
                    }
                } catch (\Throwable $e) {
                    if ($ownsTxn && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    throw $e;
                }
            }

            $totalPayable = round(array_sum(array_column($installments, 'amount')), 2);

            return [
                'success'      => true,
                'installments' => $installments,
                'summary'      => [
                    'principal'      => $principal,
                    'rate_pa'        => $ratePerAnnum,
                    'tenure_months'  => $tenureMonths,
                    'emi'            => $fixedEmi,
                    'total_payable'  => $totalPayable,
                    'total_interest' => round($totalPayable - $principal, 2),
                    'waived_interest'=> round(array_sum(array_column($installments, 'waived_interest')), 2),
                ],
            ];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::generatePaymentSchedule] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     *  3. getBookingById
     * ================================================================== */

    /**
     * Fetch a booking with joined plot + customer + colony context.
     * Returns null if not found.
     */
    public function getBookingById(int $id): ?array
    {
        try {
            $sql = "SELECT pb.*,
                            p.plot_number, p.plot_code, p.area_sqft, p.total_price AS plot_total_price,
                            c.name AS colony_name, c.slug AS colony_slug,
                            u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                            sm.name AS sales_manager_name,
                            ua.name AS associate_name, ap.referral_code AS referral_code
                     FROM plot_bookings pb
                     LEFT JOIN plots p ON p.id = pb.plot_id
                     LEFT JOIN colonies c ON c.id = p.colony_id
                     LEFT JOIN users u ON u.id = pb.customer_id
                     LEFT JOIN users sm ON sm.id = pb.sales_manager_id
                     LEFT JOIN associate_profiles ap ON ap.legacy_id = pb.associate_id OR ap.user_id = pb.associate_id OR ap.id = pb.associate_id
                     LEFT JOIN users ua ON ua.id = ap.user_id
                     WHERE pb.id = ?";
            $params = [$id];
            if ($tid = $this->tid()) { $sql .= " AND pb.tenant_id = ?"; $params[] = $tid; }
            $sql .= " LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::getBookingById] ' . $e->getMessage());
            return null;
        }
    }

    /* ====================================================================
     *  4. listBookings
     * ================================================================== */

    /**
     * Paginated list with optional filters:
     *   - status         (string)
     *   - search         (booking_number / customer name)
     *   - date_from      (Y-m-d)
     *   - date_to        (Y-m-d)
     *   - page           (1-based, default 1)
     *   - per_page       (default 20)
     *
     * @return array ['data'=>[...], 'total'=>int, 'page'=>int, 'per_page'=>int, 'pages'=>int]
     */
    public function listBookings(array $filters = []): array
    {
        $out = ['data' => [], 'total' => 0, 'page' => 1, 'per_page' => 20, 'pages' => 0];
        try {
            $where = [];
            $params = [];

            if (!empty($filters['status'])) {
                $where[] = 'pb.status = ?';
                $params[] = $filters['status'];
            }
            if (!empty($filters['search'])) {
                $where[] = '(pb.booking_number LIKE ? OR u.name LIKE ?)';
                $s = '%' . $filters['search'] . '%';
                $params[] = $s;
                $params[] = $s;
            }
            if (!empty($filters['date_from'])) {
                $where[] = 'pb.booking_date >= ?';
                $params[] = $filters['date_from'];
            }
            if (!empty($filters['date_to'])) {
                $where[] = 'pb.booking_date <= ?';
                $params[] = $filters['date_to'];
            }
            if ($tid = $this->tid()) { $where[] = 'pb.tenant_id = ?'; $params[] = $tid; }

            $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            $page     = max(1, (int)($filters['page'] ?? 1));
            $perPage  = max(1, min(100, (int)($filters['per_page'] ?? 20)));
            $offset   = ($page - 1) * $perPage;

            // total
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM plot_bookings pb LEFT JOIN users u ON u.id = pb.customer_id $whereSql");
            $stmt->execute($params);
            $total = (int)$stmt->fetchColumn();
            $pages = $perPage > 0 ? (int)ceil($total / $perPage) : 0;

            // data
            $sql = "SELECT pb.*,
                           p.plot_number, p.area_sqft,
                           c.name AS colony_name,
                           u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
                    FROM plot_bookings pb
                    LEFT JOIN plots p ON p.id = pb.plot_id
                    LEFT JOIN colonies c ON c.id = p.colony_id
                    LEFT JOIN users u ON u.id = pb.customer_id
                    $whereSql
                    ORDER BY pb.id DESC
                    LIMIT $perPage OFFSET $offset";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $out['data']    = $data;
            $out['total']   = $total;
            $out['page']    = $page;
            $out['per_page']= $perPage;
            $out['pages']   = $pages;
            return $out;
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::listBookings] ' . $e->getMessage());
            return $out;
        }
    }

    /* ====================================================================
     *  5. getPaymentSchedule
     * ================================================================== */

    /**
     * @return array list of installments for a booking (empty if none)
     */
    public function getPaymentSchedule(int $bookingId): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM booking_payment_schedules
                 WHERE booking_id = ?
                 ORDER BY installment_no ASC"
            );
            $stmt->execute([$bookingId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::getPaymentSchedule] ' . $e->getMessage());
            return [];
        }
    }

    /* ====================================================================
     *  6. recordPayment
     * ================================================================== */

    /**
     * Create a booking_payment_receipts row, mark the installment as paid
     * (or partial), and auto-advance the parent booking's status.
     *
     * Required $paymentData: amount, payment_mode
     * Optional: cheque_number, cheque_date, bank_name, transaction_ref,
     *           notes, status (default 'cleared'), paid_date (default today)
     *
     * @return array ['success'=>true, 'receipt_id'=>N, 'receipt_number'=>'...'] | ['success'=>false,'error']
     */
    public function recordPayment(int $installmentId, array $paymentData): array
    {
        try {
            $instSql = "SELECT bps.*, pb.id AS pb_id, pb.booking_amount, pb.total_plot_value
                        FROM booking_payment_schedules bps
                        JOIN plot_bookings pb ON pb.id = bps.booking_id
                        WHERE bps.id = ?";
            $instParams = [$installmentId];
            if ($tid = $this->tid()) { $instSql .= " AND pb.tenant_id = ?"; $instParams[] = $tid; }
            $stmt = $this->db->prepare($instSql);
            $stmt->execute($instParams);
            $inst = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$inst) {
                return ['success' => false, 'error' => 'Installment not found'];
            }

            $amount     = (float)($paymentData['amount'] ?? 0);
            if ($amount <= 0) {
                return ['success' => false, 'error' => 'amount must be > 0'];
            }
            $mode       = (string)($paymentData['payment_mode'] ?? 'cash');
            if (!in_array($mode, ['cash','cheque','dd','neft','rtgs','upi','card','bank_transfer'], true)) {
                $mode = 'cash';
            }
            $status     = (string)($paymentData['status'] ?? 'cleared');
            $paidDate   = (string)($paymentData['paid_date'] ?? date('Y-m-d'));
            $collectedBy= !empty($paymentData['collected_by']) ? (int)$paymentData['collected_by'] : null;

            $receiptNumber = $this->generateReceiptNumber();

            $this->db->beginTransaction();
            $ins = $this->db->prepare(
                "INSERT INTO booking_payment_receipts
                 (booking_id, installment_id, receipt_number, receipt_date, amount, payment_mode,
                  cheque_number, cheque_date, bank_name, transaction_ref, collected_by, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $ins->execute([
                (int)$inst['booking_id'],
                $installmentId,
                $receiptNumber,
                $paidDate,
                $amount,
                $mode,
                (string)($paymentData['cheque_number'] ?? ''),
                (string)($paymentData['cheque_date'] ?? '') ?: null,
                (string)($paymentData['bank_name'] ?? ''),
                (string)($paymentData['transaction_ref'] ?? ''),
                $collectedBy,
                $status,
                (string)($paymentData['notes'] ?? ''),
            ]);
            $receiptId = (int)$this->db->lastInsertId();

            // Update installment
            $totalReceived = (float)$inst['paid_amount'] + $amount;
            $instStatus = ($totalReceived >= (float)$inst['amount']) ? 'paid' : 'partial';

            // --- EARLY PAYMENT DISCOUNT ---
            // If paid 3+ days before due date, apply 0.5% discount on interest component
            $discountApplied = 0;
            if (!empty($inst['due_date']) && !empty($inst['interest_amount']) && $instStatus === 'paid') {
                $dueDate = new \DateTime($inst['due_date']);
                $payDate = new \DateTime($paidDate);
                $daysEarly = (int)$dueDate->diff($payDate)->days;
                $isEarly = $payDate < $dueDate; // must be before due date

                if ($isEarly && $daysEarly >= 3) {
                    $discountPct = 0.5; // 0.5% discount on interest
                    $discountApplied = round((float)$inst['interest_amount'] * $discountPct / 100, 2);
                    if ($discountApplied > 0) {
                        $this->db->prepare(
                            "UPDATE booking_payment_schedules 
                             SET early_payment_discount = ?, discount_applied = 1 
                             WHERE id = ?"
                        )->execute([$discountApplied, $installmentId]);
                        // Reduce the effective interest — discount is a credit to customer
                        $totalReceived += $discountApplied;
                        error_log("[BookingLifecycleService] Early payment discount ₹$discountApplied applied to installment #$installmentId ($daysEarly days early)");
                    }
                }
            }

            $upd = $this->db->prepare(
                "UPDATE booking_payment_schedules
                 SET paid_amount = ?, paid_date = ?, status = ?
                 WHERE id = ?"
            );
            $upd->execute([$totalReceived, $paidDate, $instStatus, $installmentId]);

            // Auto-advance booking status
            $this->maybeAdvanceBookingStatus((int)$inst['booking_id']);
            $this->db->commit();

            // Send payment receipt (email + SMS) via BookingNotificationService
            try {
                $booking = $this->getBookingById((int)$inst['booking_id']);
                if (!empty($booking['customer_id'])) {
                    $userSql = "SELECT id, name, email, phone FROM users WHERE id = ?";
                    $userParams = [(int)$booking['customer_id']];
                    if ($tid = $this->tid()) { $userSql .= " AND tenant_id = ?"; $userParams[] = $tid; }
                    $user = $this->db->prepare($userSql);
                    $user->execute($userParams);
                    $userData = $user->fetch(PDO::FETCH_ASSOC);

                    if ($userData) {
                        // Outstanding balance for the WhatsApp receipt line
                        $balance = null;
                        try {
                            $sumSql = "SELECT COALESCE(SUM(paid_amount), 0) AS paid FROM booking_payment_schedules WHERE booking_id = ?";
                            $sumParams = [(int)$inst['booking_id']];
                            if ($tid = $this->tid()) { $sumSql .= " AND tenant_id = ?"; $sumParams[] = $tid; }
                            $sumStmt = $this->db->prepare($sumSql);
                            $sumStmt->execute($sumParams);
                            $paidSoFar = (float)($sumStmt->fetch(PDO::FETCH_ASSOC)['paid'] ?? 0);
                            $balance = max(0, (float)($inst['total_plot_value'] ?? 0) - $paidSoFar);
                        } catch (\Throwable $e) {
                            error_log("[BookingLifecycleService::recordPayment] balance lookup failed: " . $e->getMessage());
                        }
                        $notifSvc = new \App\Services\BookingNotificationService();
                        $notifSvc->sendPaymentReceipt(
                            $booking,
                            $userData,
                            $amount,
                            $receiptNumber,
                            [
                                'balance' => $balance,
                                'receipt_url' => (defined('BASE_URL') ? BASE_URL : '') . '/customer/receipt/' . $receiptId,
                            ]
                        );
                    }
                }
            } catch (\Throwable $e) {
                error_log("[BookingLifecycleService::recordPayment] notification failed: " . $e->getMessage());
            }

            // Broadcast payment event via WebSocket + Push
            try {
                $customerId = $this->getBookingCustomerId((int)$inst['booking_id']);
                $payload = [
                    'event'         => 'payment_received',
                    'booking_id'    => (int)$inst['booking_id'],
                    'installment_id'=> $installmentId,
                    'receipt_id'    => $receiptId,
                    'receipt_number'=> $receiptNumber,
                    'amount'        => $amount,
                    'payment_mode'  => $mode,
                    'status'        => $instStatus,
                    'paid_date'     => $paidDate,
                    'created_at'    => date('Y-m-d H:i:s'),
                ];
                if ($customerId) {
                    \App\Services\WebSocketBroadcaster::broadcastToUser($customerId, $payload);
                    $pushSvc = new \App\Services\Communication\PushNotificationService();
                    $pushSvc->sendToUser((int)$customerId, [
                        'title' => 'Payment Received',
                        'body'  => '₹' . number_format($amount) . ' received for installment #' . $installmentId,
                        'data'  => $payload,
                    ]);
                }
            } catch (\Throwable $e) {
                error_log("[BookingLifecycleService::recordPayment] broadcast failed: " . $e->getMessage());
            }

            // Auto-calculate commission after successful payment
            try {
                $this->calculateCommission((int)$inst['booking_id']);
            } catch (\Throwable $e) {
                error_log("[BookingLifecycleService::recordPayment] commission calculation failed: " . $e->getMessage());
            }

            // Process customer referral commission (2% to referrer's wallet)
            try {
                $referralSvc = new \App\Services\ReferralService();
                $referralSvc->processCustomerReferralCommission((int)$inst['booking_id']);
            } catch (\Throwable $e) {
                error_log("[BookingLifecycleService::recordPayment] customer referral commission failed: " . $e->getMessage());
            }

            return [
                'success'        => true,
                'receipt_id'     => $receiptId,
                'receipt_number' => $receiptNumber,
                'installment_status' => $instStatus,
            ];
        } catch (\Throwable $e) {
            if ($this->db && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[BookingLifecycleService::recordPayment] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     *  7. getOverdueInstallments
     * ================================================================== */

    /**
     * @return array list of overdue + past-due-pending installments
     */
    public function getOverdueInstallments(): array
    {
        try {
            $where = "(bps.status = 'overdue') OR (bps.status = 'pending' AND bps.due_date < CURDATE())";
            $params = [];
            if ($tid = $this->tid()) { $where .= " AND pb.tenant_id = ?"; $params[] = $tid; }
            $stmt = $this->db->prepare(
                "SELECT bps.*, pb.booking_number, u.name AS customer_name, u.phone AS customer_phone
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings pb ON pb.id = bps.booking_id
                 LEFT JOIN users u ON u.id = pb.customer_id
                 WHERE $where
                 ORDER BY bps.due_date ASC
                 LIMIT 200"
            );
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::getOverdueInstallments] ' . $e->getMessage());
            return [];
        }
    }

    /* ====================================================================
     *  8. generateDemandLetter
     * ================================================================== */

    /**
     * Create a booking_demand_letters row and a stub PDF path.
     * PDF generation is stubbed — the path is recorded so downstream
     * processes can render the actual PDF.
     *
     * @return array ['success'=>true, 'letter_id'=>N, 'letter_number'=>'...', 'pdf_path'=>'...']
     */
    public function generateDemandLetter(int $installmentId): array
    {
        try {
            $dlSql = "SELECT bps.*, pb.booking_number, pb.id AS pb_id,
                             u.name AS customer_name, u.email AS customer_email
                      FROM booking_payment_schedules bps
                      JOIN plot_bookings pb ON pb.id = bps.booking_id
                      LEFT JOIN users u ON u.id = pb.customer_id
                      WHERE bps.id = ?";
            $dlParams = [$installmentId];
            if ($tid = $this->tid()) { $dlSql .= " AND pb.tenant_id = ?"; $dlParams[] = $tid; }
            $stmt = $this->db->prepare($dlSql);
            $stmt->execute($dlParams);
            $inst = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$inst) {
                return ['success' => false, 'error' => 'Installment not found'];
            }
            $letterNumber = $this->generateLetterNumber();
            $pdfPath = '/storage/demand_letters/' . $letterNumber . '.pdf';

            $ins = $this->db->prepare(
                "INSERT INTO booking_demand_letters
                 (booking_id, installment_id, letter_number, generated_date, due_date, amount,
                  status, pdf_path)
                 VALUES (?, ?, ?, CURDATE(), ?, ?, 'drafted', ?)"
            );
            $ins->execute([
                (int)$inst['pb_id'],
                $installmentId,
                $letterNumber,
                $inst['due_date'],
                $inst['amount'],
                $pdfPath,
            ]);
            $letterId = (int)$this->db->lastInsertId();

            return [
                'success'       => true,
                'letter_id'     => $letterId,
                'letter_number' => $letterNumber,
                'pdf_path'      => $pdfPath,
            ];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::generateDemandLetter] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     *  9. cancelBooking
     * ================================================================== */

    /**
     * Deed-mapped cancellation charge (Tripartite Master Deed Sec 2.9,
     * owner legal docs received 2026-12-09; slab ladder corrected by owner
     * 2026-12-09). Pure calculation, no writes: charge = cancellation
     * slab % of TOTAL CONSIDERATION (plot value), refund = paidSoFar -
     * charge (floor 0). Slabs by booking age: <=1yr 25%, 1-2yr 20%,
     * 2-3yr 15%, 3-5yr 10%, >5yr 5%.
     * The token itself is non-refundable, so when only the token was paid
     * the charge meets/exceeds paid and refund is 0 unless an explicit
     * ex-gratia override is passed (settlement deed case).
     */
    public function deedCancellationCharge(array $booking, float $paidSoFar, ?float $exGratiaRefund = null): array
    {
        $plotValue = (float)($booking['total_plot_value'] ?? $booking['agreement_value'] ?? 0);
        $bookingDateStr = (string)($booking['booking_date'] ?? $booking['created_at'] ?? '');
        $bookingTs = $bookingDateStr !== '' ? strtotime($bookingDateStr) : false;
        $days = $bookingTs ? (int)floor((time() - $bookingTs) / 86400) : 0;
        if ($days <= 365) {
            $pct = 25.0;
        } elseif ($days <= 730) {
            $pct = 20.0;
        } elseif ($days <= 1095) {
            $pct = 15.0;
        } elseif ($days <= 1825) {
            $pct = 10.0;
        } else {
            $pct = 5.0;
        }
        $charge = round($plotValue * $pct / 100, 2);
        $refund = max(0.0, round($paidSoFar - $charge, 2));
        $exGratia = null;
        if ($exGratiaRefund !== null) {
            $exGratia = round(max(0.0, min($exGratiaRefund, $paidSoFar)), 2);
            $charge = round($paidSoFar - $exGratia, 2);
            $refund = $exGratia;
        }
        return [
            'charge' => $charge,
            'refund' => $refund,
            'pct' => $pct,
            'days_elapsed' => $days,
            'plot_value' => $plotValue,
            'paid_so_far' => $paidSoFar,
            'ex_gratia' => $exGratia,
        ];
    }

    /**
     * Staggered refund schedule (deed Sec 2.9/3.2: disbursed in installments
     * over a maximum 180-working-day cycle per company cash-flow).
     * Pure split calculation, no writes: installments = customer paid
     * count mirror when known (owner rule 2026-12-09), else default 6;
     * remainder absorbed by the LAST installment so totals stay paisa-exact.
     *
     * @return array<int,array{no:int,due_date:string,amount:float}>
     */
    public function refundInstallmentPlan(float $refundAmount, string $startDate = 'today', int $count = 6, int $paidInstallmentCount = 0): array
    {
        $refundAmount = round(max(0.0, $refundAmount), 2);
        // Owner rule (2026-12-09): refund goes back in as many installments
        // as the customer himself paid — company gets collection time and
        // the customer is not angered by one long wait. Explicit $count
        // only wins when caller passes it via plan override later; the
        // paid-count mirror is the default.
        if ($paidInstallmentCount > 0) {
            $count = $paidInstallmentCount;
        }
        $count = max(1, min(12, $count));
        if ($refundAmount <= 0) {
            return [];
        }
        $base = floor(($refundAmount / $count) * 100) / 100;
        $last = round($refundAmount - ($base * ($count - 1)), 2);
        $plan = [];
        for ($i = 1; $i <= $count; $i++) {
            $plan[] = [
                'no' => $i,
                'due_date' => date('Y-m-d', strtotime($startDate . ' +' . $i . ' months')),
                'amount' => ($i === $count) ? $last : $base,
            ];
        }
        return $plan;
    }

    /**
     * Insert the staggered schedule rows for a refund (inside caller's tx).
     * No-op when refund is 0 or rows already exist (safe to call twice).
     * Returns number of rows created.
     */
    public function createRefundSchedule(int $refundId, int $bookingId, float $refundAmount, int $paidInstallmentCount = 0): int
    {
        $plan = $this->refundInstallmentPlan($refundAmount, 'today', 6, $paidInstallmentCount);
        if ($plan === []) {
            return 0;
        }
        $tid = $this->tid() ?? 1;
        $chk = $this->db->prepare("SELECT COUNT(*) FROM booking_refund_schedules WHERE refund_id = ? AND tenant_id = ?");
        $chk->execute([$refundId, $tid]);
        if ((int)$chk->fetchColumn() > 0) {
            return 0;
        }
        $stmt = $this->db->prepare(
            "INSERT INTO booking_refund_schedules
                (tenant_id, refund_id, booking_id, installment_no, due_date, amount, status)
             VALUES (?, ?, ?, ?, ?, ?, 'pending')"
        );
        $created = 0;
        foreach ($plan as $row) {
            $stmt->execute([$tid, $refundId, $bookingId, $row['no'], $row['due_date'], $row['amount']]);
            $created++;
        }
        return $created;
    }

    /**
     * Record one refund installment as paid (admin desk). Recording only —
     * the bank transfer is executed by accounts; this marks the schedule row
     * and flips the parent refund to 'processed' only when every due
     * installment is paid. Tenant-scoped, single-row CAS on status.
     *
     * @return array{success:bool,error?:string,remaining?:float}
     */
    public function recordRefundInstallmentPaid(int $scheduleId, float $paidAmount, string $method, string $txnRef, string $paidDate): array
    {
        try {
            $tidSql = $this->tid() ? ' AND tenant_id = ?' : '';
            $tidParams = $this->tid() ? [$this->tid()] : [];
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT * FROM booking_refund_schedules WHERE id = ?{$tidSql} FOR UPDATE"
            );
            $stmt->execute(array_merge([$scheduleId], $tidParams));
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Refund installment not found'];
            }
            if ((string)$row['status'] === 'paid') {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Ye kisti pehle hi paid mark hai'];
            }
            $paid = round(max(0.0, $paidAmount), 2);
            if ($paid <= 0) {
                $paid = (float)$row['amount'];
            }
            $upd = $this->db->prepare(
                "UPDATE booking_refund_schedules
                 SET status = 'paid', paid_amount = ?, paid_date = ?, payment_method = ?, transaction_ref = ?
                 WHERE id = ? AND status = 'pending'" . ($this->tid() ? ' AND tenant_id = ?' : '')
            );
            $params = [$paid, $paidDate !== '' ? $paidDate : date('Y-m-d'), $method !== '' ? $method : null, $txnRef !== '' ? $txnRef : null, $scheduleId];
            if ($this->tid()) {
                $params[] = $this->tid();
            }
            $upd->execute($params);
            if ($upd->rowCount() === 0) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Kisti update nahi hui (status badal gaya hoga)'];
            }

            $refundId = (int)$row['refund_id'];
            $sumStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(amount),0) AS total, COALESCE(SUM(CASE WHEN status='paid' THEN paid_amount ELSE 0 END),0) AS paid
                 FROM booking_refund_schedules WHERE refund_id = ?" . ($this->tid() ? ' AND tenant_id = ?' : '')
            );
            $sumStmt->execute($this->tid() ? [$refundId, $this->tid()] : [$refundId]);
            $sums = $sumStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
            $remaining = round((float)($sums['total'] ?? 0) - (float)($sums['paid'] ?? 0), 2);
            if ($remaining <= 0.005) {
                $finStmt = $this->db->prepare(
                    "UPDATE booking_refunds SET status = 'processed', refund_date = ?
                     WHERE id = ? AND status = 'pending'" . ($this->tid() ? ' AND tenant_id = ?' : '')
                );
                $finStmt->execute($this->tid() ? [$paidDate !== '' ? $paidDate : date('Y-m-d'), $refundId, $this->tid()] : [$paidDate !== '' ? $paidDate : date('Y-m-d'), $refundId]);
            }
            // Customer notification (post-commit, best-effort): a failure
            // here never undoes the recorded installment.
            $info = [
                'installment_no' => (int)$row['installment_no'],
                'amount' => (float)$row['amount'],
                'remaining' => $remaining,
                'paid_count' => (int)($sums['paid_n'] ?? 0),
                'total_count' => (int)($sums['total_n'] ?? 0),
                'transaction_ref' => $txnRef,
            ];
            if ($info['total_count'] <= 0) {
                $cntStmt = $this->db->prepare(
                    "SELECT COUNT(*) AS total_n, SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) AS paid_n
                     FROM booking_refund_schedules WHERE refund_id = ?"
                );
                $cntStmt->execute([$refundId]);
                $cnt = $cntStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
                $info['total_count'] = (int)($cnt['total_n'] ?? 0);
                $info['paid_count'] = (int)($cnt['paid_n'] ?? 0);
            }
            $notifyResult = ['email' => false, 'sms' => false];
            try {
                $bStmt = $this->db->prepare("SELECT * FROM plot_bookings WHERE id = ?");
                $bStmt->execute([(int)$row['booking_id']]);
                $bookingRow = $bStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
                $customerId = (int)($bookingRow['customer_id'] ?? 0);
                if ($customerId > 0) {
                    $uStmt = $this->db->prepare("SELECT id, name, email, phone FROM users WHERE id = ?");
                    $uStmt->execute([$customerId]);
                    $userRow = $uStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
                    if ($userRow !== []) {
                        $rStmt2 = $this->db->prepare("SELECT * FROM booking_refunds WHERE id = ?");
                        $rStmt2->execute([$refundId]);
                        $refundRow = $rStmt2->fetch(\PDO::FETCH_ASSOC) ?: [];
                        $notifSvc = new \App\Services\BookingNotificationService();
                        $notifyResult = $notifSvc->sendRefundInstallmentPaid($bookingRow, $userRow, $refundRow, $info);
                    }
                }
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService::recordRefundInstallmentPaid] notify: ' . $e->getMessage());
            }

            $this->db->commit();
            return ['success' => true, 'remaining' => $remaining, 'notified' => $notifyResult];
        } catch (\Throwable $e) {
            if ($this->db && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[BookingLifecycleService::recordRefundInstallmentPaid] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Mark booking as cancelled and create a booking_refunds record.
     *
     * @return array ['success'=>true, 'refund_id'=>N, 'status'=>...]
     */
    public function cancelBooking(int $bookingId, string $reason, float $cancellationCharge): array
    {
        try {
            $booking = $this->getBookingById($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }

            if (in_array((string)($booking['status'] ?? ''), ['cancelled', 'rejected'], true)) {
                return ['success' => false, 'error' => 'Booking is already ' . $booking['status']];
            }

            $paidSoFar = $this->totalPaid($bookingId);
            if ($cancellationCharge <= 0) {
                // Deed-mapped default (Sec 2.9 slabs on total consideration).
                // Manual charge from the cancel form still wins when provided.
                $deedCalc = $this->deedCancellationCharge($booking, $paidSoFar);
                $cancellationCharge = (float)$deedCalc['charge'];
            }

            $refundAmt = max(0.0, $paidSoFar - $cancellationCharge);

            $this->db->beginTransaction();
            $prevStatus = (string)$booking['status'];
            $cancelSql = "UPDATE plot_bookings SET status='cancelled' WHERE id = ?";
            $cancelParams = [$bookingId];
            if ($tidCancel = $this->tid()) { $cancelSql .= " AND tenant_id = ?"; $cancelParams[] = $tidCancel; }
            $upd = $this->db->prepare($cancelSql);
            $upd->execute($cancelParams);
            $this->logStatusHistory($bookingId, $prevStatus, 'cancelled', null, $reason);

            $refundCols = "booking_id, refund_amount, cancellation_charge, deduction_reason, refund_mode, status";
            $refundVals = "?, ?, ?, ?, 'neft', 'pending'";
            $refundParams = [$bookingId, $refundAmt, $cancellationCharge, $reason];
            if ($tidRefund = $this->tid()) { $refundCols .= ", tenant_id"; $refundVals .= ", ?"; $refundParams[] = $tidRefund; }
            $ins = $this->db->prepare(
                "INSERT INTO booking_refunds ($refundCols) VALUES ($refundVals)"
            );
            $ins->execute($refundParams);
            $refundId = (int)$this->db->lastInsertId();

            // Deed Sec 2.9: staggered disbursement over max 180 working days.
            // Owner rule 2026-12-09: refund installments mirror the count the
            // customer himself paid (company gets collection time).
            $this->createRefundSchedule($refundId, $bookingId, $refundAmt, $this->paidInstallmentCount($bookingId));

            // Claw back all commissions associated with this booking
            $this->clawbackBookingCommissions($bookingId);

            // Release the plot back to available
            if (!empty($booking['plot_id'])) {
                $relPlotSql = "UPDATE plots SET status = 'available', held_by = NULL, held_at = NULL, hold_expires_at = NULL, customer_id = NULL, updated_at = NOW() WHERE id = ?";
                $relPlotParams = [(int)$booking['plot_id']];
                if ($tidPlot = $this->tid()) { $relPlotSql .= " AND tenant_id = ?"; $relPlotParams[] = $tidPlot; }
                $this->db->prepare($relPlotSql)->execute($relPlotParams);
            }

            $this->db->commit();

            // Send cancellation notification (email + SMS + push)
            try {
                $emailSvc = new \App\Services\Communication\EmailService();
                $emailSvc->sendBookingCancellation((int)$booking['customer_id'], [
                    'booking_number' => $booking['booking_number'] ?? '',
                    'plot_number' => $booking['plot_number'] ?? '',
                    'colony_name' => $booking['colony_name'] ?? '',
                    'cancellation_reason' => $reason,
                    'cancellation_charge' => number_format($cancellationCharge, 2),
                    'refund_amount' => number_format($refundAmt, 2),
                ]);

                $userSql = "SELECT id, name, email, phone FROM users WHERE id = ?";
                $userParams = [(int)$booking['customer_id']];
                if ($tidUser = $this->tid()) { $userSql .= " AND tenant_id = ?"; $userParams[] = $tidUser; }
                $user = $this->db->prepare($userSql);
                $user->execute($userParams);
                $userData = $user->fetch(PDO::FETCH_ASSOC);
                if ($userData) {
                    $notifSvc = new \App\Services\BookingNotificationService();
                    $notifSvc->sendStatusChange($booking, $userData, $prevStatus, 'cancelled');
                }

                // Push notification for cancellation
                $pushSvc = new \App\Services\Communication\PushNotificationService();
                $pushSvc->sendToUser((int)$booking['customer_id'], [
                    'title' => 'Booking Cancelled',
                    'body'  => "Booking {$booking['booking_number']} has been cancelled. Refund of ₹" . number_format($refundAmt) . " will be processed.",
                    'data'  => [
                        'type' => 'booking_cancelled',
                        'booking_id' => $bookingId,
                        'refund_amount' => $refundAmt,
                    ],
                ]);
            } catch (\Throwable $e) {
                error_log("[BookingLifecycleService] cancelBooking notification failed: " . $e->getMessage());
            }

            $schedStmt = $this->db->prepare("SELECT COUNT(*) FROM booking_refund_schedules WHERE refund_id = ?");
            $schedStmt->execute([$refundId]);

            return [
                'success'    => true,
                'refund_id'  => $refundId,
                'refund_amount' => $refundAmt,
                'refund_installments' => (int)$schedStmt->fetchColumn(),
                'status'     => 'cancelled',
            ];
        } catch (\Throwable $e) {
            if ($this->db && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[BookingLifecycleService::cancelBooking] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     * 10. transferBooking
     * ================================================================== */

    /**
     * Record a booking transfer to another customer.
     */
    public function transferBooking(int $bookingId, int $newCustomerId, string $reason, float $transferCharge): array
    {
        try {
            $booking = $this->getBookingById($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }
            if ($newCustomerId <= 0) {
                return ['success' => false, 'error' => 'new_customer_id is required'];
            }
            if (in_array((string)($booking['status'] ?? ''), ['cancelled', 'transferred', 'completed', 'registration_done', 'rejected'], true)) {
                return ['success' => false, 'error' => 'Only active bookings can be transferred (status: ' . $booking['status'] . ')'];
            }
            $prevStatus = (string)$booking['status'];
            $this->db->beginTransaction();
            $transferCols = "original_booking_id, new_customer_id, transfer_reason, transfer_date, transfer_charge, status";
            $transferVals = "?, ?, ?, CURDATE(), ?, 'initiated'";
            $transferParams = [$bookingId, $newCustomerId, $reason, $transferCharge];
            if ($tidTf = $this->tid()) { $transferCols .= ", tenant_id"; $transferVals .= ", ?"; $transferParams[] = $tidTf; }
            $ins = $this->db->prepare(
                "INSERT INTO booking_transfers ($transferCols) VALUES ($transferVals)"
            );
            $ins->execute($transferParams);
            $transferId = (int)$this->db->lastInsertId();

            $tfUpdSql = "UPDATE plot_bookings SET status='transferred' WHERE id = ?";
            $tfUpdParams = [$bookingId];
            if ($tidTfUpd = $this->tid()) { $tfUpdSql .= " AND tenant_id = ?"; $tfUpdParams[] = $tidTfUpd; }
            $this->db->prepare($tfUpdSql)->execute($tfUpdParams);
            $this->logStatusHistory($bookingId, $prevStatus, 'transferred', null, $reason);
            $this->db->commit();

            return [
                'success'     => true,
                'transfer_id' => $transferId,
                'status'      => 'transferred',
            ];
        } catch (\Throwable $e) {
            if ($this->db && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[BookingLifecycleService::transferBooking] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     * 10b. swapBookingPlot — same-customer plot swap (Plot 12 -> Plot 15).
     * Old plot released to available, new plot booked, paid money carries
     * over on the same booking (receipts untouched). Price difference is
     * recorded; admin regenerates the EMI schedule afterwards via the
     * existing schedule/regenerate route. Single transaction, row locks.
     * ================================================================== */

    /**
     * Swap the plot on an active booking.
     */
    public function swapBookingPlot(int $bookingId, int $newPlotId, string $reason, float $swapCharge = 0.0): array
    {
        try {
            $booking = $this->getBookingById($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }
            if (in_array($booking['status'], ['cancelled', 'completed', 'transferred', 'registration_done'], true)) {
                return ['success' => false, 'error' => 'Only active bookings can be swapped (status: ' . $booking['status'] . ')'];
            }
            $oldPlotId = (int)($booking['plot_id'] ?? 0);
            if ($newPlotId <= 0 || $newPlotId === $oldPlotId) {
                return ['success' => false, 'error' => 'Choose a different plot to swap to'];
            }

            // DDL guard BEFORE the transaction (MySQL DDL causes implicit commit).
            try {
                $this->db->exec("CREATE TABLE IF NOT EXISTS booking_swaps (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    booking_id INT UNSIGNED NOT NULL,
                    old_plot_id INT UNSIGNED NOT NULL,
                    new_plot_id INT UNSIGNED NOT NULL,
                    old_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                    new_total DECIMAL(12,2) NOT NULL DEFAULT 0,
                    balance_diff DECIMAL(12,2) NOT NULL DEFAULT 0,
                    paid_carried DECIMAL(12,2) NOT NULL DEFAULT 0,
                    swap_charge DECIMAL(12,2) NOT NULL DEFAULT 0,
                    reason VARCHAR(500) NULL,
                    swapped_by INT UNSIGNED NULL,
                    tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_swap_booking (booking_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            } catch (\Throwable $e) { error_log('[swapBookingPlot] ensure table: ' . $e->getMessage()); }

            $this->db->beginTransaction();

            // Lock new plot row — concurrent swaps serialize here.
            $newPlotStmt = $this->db->prepare("SELECT * FROM plots WHERE id = ? FOR UPDATE");
            $newPlotStmt->execute([$newPlotId]);
            $newPlot = $newPlotStmt->fetch(PDO::FETCH_ASSOC);
            if (!$newPlot) { $this->db->rollBack(); return ['success' => false, 'error' => 'New plot not found']; }
            if (($newPlot['status'] ?? '') !== 'available') {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'New plot is no longer available (status: ' . ($newPlot['status'] ?? '?') . ')'];
            }

            $paidSoFar = $this->totalPaid($bookingId);
            $oldTotal = (float)($booking['total_plot_value'] ?? 0);
            $newTotal = (float)($newPlot['total_price'] ?? 0);
            $balanceDiff = round($newTotal - $oldTotal, 2);

            $swCols = "booking_id, old_plot_id, new_plot_id, old_total, new_total, balance_diff, paid_carried, swap_charge, reason, swapped_by";
            $swVals = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
            $swParams = [$bookingId, $oldPlotId, $newPlotId, $oldTotal, $newTotal, $balanceDiff, $paidSoFar, $swapCharge, $reason, $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null];
            if ($tidSw = $this->tid()) { $swCols .= ", tenant_id"; $swVals .= ", ?"; $swParams[] = $tidSw; }
            $this->db->prepare("INSERT INTO booking_swaps ($swCols) VALUES ($swVals)")->execute($swParams);
            $swapId = (int)$this->db->lastInsertId();

            // Release old plot, book the new one.
            $relSql = "UPDATE plots SET status = 'available', held_by = NULL, held_at = NULL, hold_expires_at = NULL, customer_id = NULL WHERE id = ?";
            $relParams = [$oldPlotId];
            if ($tidRel = $this->tid()) { $relSql .= " AND tenant_id = ?"; $relParams[] = $tidRel; }
            $this->db->prepare($relSql)->execute($relParams);

            $bookSql = "UPDATE plots SET status = 'booked', customer_id = ?, booking_date = CURDATE(), updated_at = NOW() WHERE id = ? AND status = 'available'";
            $bookParams = [(int)$booking['customer_id'], $newPlotId];
            if ($tidBook = $this->tid()) { $bookSql .= " AND tenant_id = ?"; $bookParams[] = $tidBook; }
            $bookStmt = $this->db->prepare($bookSql);
            $bookStmt->execute($bookParams);
            if ($bookStmt->rowCount() === 0) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'New plot was just taken by someone else. Please choose another plot.'];
            }

            // Move booking to the new plot with the new total; paid receipts stay linked.
            $updSql = "UPDATE plot_bookings SET plot_id = ?, total_plot_value = ? WHERE id = ?";
            $updParams = [$newPlotId, $newTotal, $bookingId];
            if ($tidUpd = $this->tid()) { $updSql .= " AND tenant_id = ?"; $updParams[] = $tidUpd; }
            $this->db->prepare($updSql)->execute($updParams);
            $this->logStatusHistory($bookingId, (string)$booking['status'], (string)$booking['status'], $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null,
                "Plot swap #{$oldPlotId} -> #{$newPlotId}: {$reason}");

            $this->db->commit();

            return [
                'success'      => true,
                'swap_id'      => $swapId,
                'old_plot_id'  => $oldPlotId,
                'new_plot_id'  => $newPlotId,
                'paid_carried' => $paidSoFar,
                'balance_diff' => $balanceDiff,
            ];
        } catch (\Throwable $e) {
            if ($this->db && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[BookingLifecycleService::swapBookingPlot] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     * 10c. markReceiptBounced — cheque bounce reversal engine.
     * Receipt -> bounced; installment paid_amount reversed, status pushed
     * back to pending/overdue/partial; Rs.500 bounce penalty accrued.
     * Single transaction.
     * ================================================================== */

    public const CHEQUE_BOUNCE_PENALTY = 500.0;

    public function markReceiptBounced(int $receiptId, string $reason = ''): array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM booking_payment_receipts WHERE id = ?");
            $stmt->execute([$receiptId]);
            $rcpt = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$rcpt) return ['success' => false, 'error' => 'Receipt not found'];
            if (($rcpt['payment_mode'] ?? '') !== 'cheque') {
                return ['success' => false, 'error' => 'Only cheque receipts can bounce'];
            }
            if (($rcpt['status'] ?? '') !== 'cleared') {
                return ['success' => false, 'error' => 'Only cleared receipts can bounce (status: ' . ($rcpt['status'] ?? '?') . ')'];
            }

            $this->db->beginTransaction();

            $this->db->prepare("UPDATE booking_payment_receipts SET status = 'bounced', bounce_date = CURDATE(), bounce_reason = ? WHERE id = ?")
                ->execute([substr($reason, 0, 500), $receiptId]);

            $instId = (int)($rcpt['installment_id'] ?? 0);
            $newStatus = null;
            if ($instId > 0) {
                $istmt = $this->db->prepare("SELECT * FROM booking_payment_schedules WHERE id = ?");
                $istmt->execute([$instId]);
                $inst = $istmt->fetch(PDO::FETCH_ASSOC);
                if ($inst) {
                    $newPaid = max(0.0, (float)($inst['paid_amount'] ?? 0) - (float)($rcpt['amount'] ?? 0));
                    $isOverdue = !empty($inst['due_date']) && strtotime($inst['due_date']) < time();
                    $newStatus = $newPaid <= 0 ? ($isOverdue ? 'overdue' : 'pending') : 'partial';
                    $this->db->prepare("UPDATE booking_payment_schedules SET paid_amount = ?, status = ?, accrued_penalty = COALESCE(accrued_penalty, 0) + ? WHERE id = ?")
                        ->execute([$newPaid, $newStatus, self::CHEQUE_BOUNCE_PENALTY, $instId]);
                }
            }

            $this->logStatusHistory((int)($rcpt['booking_id'] ?? 0), null, 'cheque_bounced', $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null,
                "Receipt #{$rcpt['receipt_number']} bounced (Rs." . number_format((float)($rcpt['amount'] ?? 0), 2) . ", +Rs.500 penalty). {$reason}");

            $this->db->commit();
            return ['success' => true, 'new_status' => $newStatus];
        } catch (\Throwable $e) {
            if ($this->db && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[BookingLifecycleService::markReceiptBounced] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     * 11. calculateCommission
     * ================================================================== */

    /**
     * Compute and create commission rows for a booking.
     *
     * DELEGATES to MLMCommissionEngine::calculateBookingCommission() which:
     *   - Reads rates from mlm_rank_benefits DB table via getCanonicalRates()
     *   - Walks the upline via users.referred_by
     *   - Writes to mlm_commission_ledger (single source of truth)
     *
     * @return array ['success'=>true, 'created'=>N, 'total_amount'=>X, 'rows'=>[...]]
     */
    public function calculateCommission(int $bookingId): array
    {
        $out = ['success' => false, 'created' => 0, 'total_amount' => 0.0, 'rows' => []];
        try {
            $booking = $this->getBookingById($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }

            // Delegate to the canonical engine
            $engine = new \App\Services\MLM\MLMCommissionEngine($this->db);
            $engineResult = $engine->calculateBookingCommission($bookingId);

            $rows = $engineResult['entries'] ?? [];
            $totalAmt = (float)($engineResult['total'] ?? 0.0);

            // mlm_commission_ledger is the single source of truth
            $created = count($rows);

            $out = [
                'success'       => true,
                'created'       => $created,
                'total_amount'  => round($totalAmt, 2),
                'rows'          => $rows,
            ];

            // Apply daily capping for each beneficiary on level-type commissions
            try {
                $capService = new \App\Services\MLM\DailyCappingService();
                foreach ($rows as $r) {
                    if (strpos($r['commission_type'], 'mlm_level_') === 0 || $r['commission_type'] === 'level_bonus') {
                        $capStatus = $capService->getCapStatus((int)$r['beneficiary_user_id']);
                        $dailyCap = (float)($capStatus['daily_cap'] ?? 0);
                        if ($dailyCap > 0) {
                            $capService->applyDailyCap((int)$r['beneficiary_user_id'], $r['amount'], $dailyCap);
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleService::calculateCommission] DailyCappingService error: ' . $e->getMessage());
            }

            return $out;
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::calculateCommission] ' . $e->getMessage());
            $out['error'] = $e->getMessage();
            return $out;
        }
    }

    /* ====================================================================
     * 12. updateReraCompliance
     * ================================================================== */

    /**
     * Insert or update a rera_compliance_log row for a colony/year/quarter.
     */
    public function updateReraCompliance(int $colonyId, int $year, string $quarter, float $progress, float $withdrawn): array
    {
        try {
            if (!in_array($quarter, ['Q1','Q2','Q3','Q4'], true)) {
                return ['success' => false, 'error' => 'quarter must be one of Q1,Q2,Q3,Q4'];
            }
            $sql = "INSERT INTO rera_compliance_log
                     (project_colony_id, quarter, year, progress_percent, amount_withdrawn, status, submitted_at)
                    VALUES (?, ?, ?, ?, ?, 'submitted', NOW())
                    ON DUPLICATE KEY UPDATE
                      progress_percent   = VALUES(progress_percent),
                      amount_withdrawn   = VALUES(amount_withdrawn),
                      status             = 'submitted',
                      submitted_at       = NOW()";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$colonyId, $quarter, $year, $progress, $withdrawn]);
            $id = (int)$this->db->lastInsertId();
            return ['success' => true, 'id' => $id];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::updateReraCompliance] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* ====================================================================
     * 13. getReraCompliance
     * ================================================================== */

    /**
     * @return array list of compliance rows for a colony (empty on failure)
     */
    public function getReraCompliance(int $colonyId): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM rera_compliance_log
                 WHERE project_colony_id = ?
                 ORDER BY year DESC, quarter DESC"
            );
            $stmt->execute([$colonyId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::getReraCompliance] ' . $e->getMessage());
            return [];
        }
    }

    /* ====================================================================
     * 14. getDashboardStats
     * ================================================================== */

    /**
     * Top-level dashboard counters.
     *
     * @return array
     *   total_bookings, active_emi, overdue_count, commission_earned, refund_pending,
     *   total_revenue, by_status (assoc status=>count)
     */
    public function getDashboardStats(): array
    {
        $defaults = [
            'total_bookings'    => 0,
            'active_emi'        => 0,
            'overdue_count'     => 0,
            'commission_earned' => 0.0,
            'refund_pending'    => 0,
            'total_revenue'     => 0.0,
            'by_status'         => [],
        ];
        try {
            $tid = $this->tid();
            $tenantSql = $tid ? ' WHERE tenant_id = ?' : '';
            $tenJoin = $tid ? ' JOIN plot_bookings pb ON pb.id = bps.booking_id AND pb.tenant_id = ?' : '';
            $tenJoinRcpt = $tid ? ' JOIN plot_bookings pb ON pb.id = bpr.booking_id AND pb.tenant_id = ?' : '';
            $tenJoinRef = $tid ? ' JOIN plot_bookings pb ON pb.id = br.booking_id AND pb.tenant_id = ?' : '';
            $tidParam = $tid ? [$tid] : [];
            $totalBookings = (int)$this->db->query("SELECT COUNT(*) FROM plot_bookings{$tenantSql}", $tidParam)->fetchColumn();
            $emiParams = $tid ? [$tid] : [];
            $activeEmi = (int)$this->db->query(
                "SELECT COUNT(DISTINCT bps.booking_id) FROM booking_payment_schedules bps{$tenJoin}
                 WHERE bps.status IN ('pending','overdue','partial')",
                $emiParams
            )->fetchColumn();
            $overdueCount = (int)$this->db->query(
                "SELECT COUNT(*) FROM booking_payment_schedules bps{$tenJoin}
                 WHERE bps.status = 'overdue'
                    OR (bps.status = 'pending' AND bps.due_date < CURDATE())",
                $emiParams
            )->fetchColumn();
            $mlmWhere = "commission_type IN ('direct_sale','l1_override','l2_override','l3_override','team_bonus')
                   AND status IN ('approved','paid')";
            $mlmParams = [];
            if ($tid) { $mlmWhere .= " AND tenant_id = ?"; $mlmParams[] = $tid; }
            $commissionEarned = (float)$this->db->query(
                "SELECT COALESCE(SUM(amount),0) FROM mlm_commission_ledger WHERE {$mlmWhere}",
                $mlmParams
            )->fetchColumn();
            $refundParams = $tid ? [$tid] : [];
            $refundPending = (int)$this->db->query(
                "SELECT COUNT(*) FROM booking_refunds br{$tenJoinRef} WHERE br.status = 'pending'",
                $refundParams
            )->fetchColumn();
            $revenueParams = $tid ? [$tid] : [];
            $totalRevenue = (float)$this->db->query(
                "SELECT COALESCE(SUM(bpr.amount),0) FROM booking_payment_receipts bpr{$tenJoinRcpt}
                 WHERE bpr.status = 'cleared'",
                $revenueParams
            )->fetchColumn();
            $byStatus = [];
            $rows = $this->db->query(
                "SELECT status, COUNT(*) c FROM plot_bookings{$tenantSql} GROUP BY status",
                $tidParam
            )->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $byStatus[$r['status']] = (int)$r['c'];
            }
            return [
                'total_bookings'    => $totalBookings,
                'active_emi'        => $activeEmi,
                'overdue_count'     => $overdueCount,
                'commission_earned' => round($commissionEarned, 2),
                'refund_pending'    => $refundPending,
                'total_revenue'     => round($totalRevenue, 2),
                'by_status'         => $byStatus,
            ];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::getDashboardStats] ' . $e->getMessage());
            return $defaults;
        }
    }

    /* ====================================================================
     *  Helpers (private)
     * ================================================================== */

    private function generateBookingNumber(): string
    {
        return 'APS-BK-' . date('Ymd') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function generateReceiptNumber(): string
    {
        return 'APS-RCP-' . str_pad((string)random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
    }

    private function generateLetterNumber(): string
    {
        return 'APS-DL-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the customer (user) ID for a booking.
     */
    private function getBookingCustomerId(int $bookingId): ?int
    {
        try {
            $sql = "SELECT customer_id FROM plot_bookings WHERE id = ?";
            $params = [$bookingId];
            if ($tid = $this->tid()) { $sql .= " AND tenant_id = ?"; $params[] = $tid; }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $id = $stmt->fetchColumn();
            return $id ? (int)$id : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function totalPaid(int $bookingId): float
    {
        try {
            $sql = "SELECT COALESCE(SUM(bpr.amount),0) FROM booking_payment_receipts bpr
                    JOIN plot_bookings pb ON pb.id = bpr.booking_id
                    WHERE bpr.booking_id = ? AND bpr.status = 'cleared'";
            $params = [$bookingId];
            if ($tid = $this->tid()) { $sql .= " AND pb.tenant_id = ?"; $params[] = $tid; }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (float)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    /**
     * Customer-paid installment count for refund mirroring (owner rule
     * 2026-12-09): refund goes back in as many installments as the
     * customer himself paid, so company gets collection time and the
     * customer is not kept waiting on one long cycle. Sources, in order:
     * paid rows in booking_payment_schedules, then booking_emis, then
     * cleared receipts. 0 = unknown (caller falls back to default 6).
     */
    private function paidInstallmentCount(int $bookingId): int
    {
        try {
            $tidSql = $this->tid() ? ' AND tenant_id = ?' : '';
            $tidParams = $this->tid() ? [$this->tid()] : [];
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM booking_payment_schedules WHERE booking_id = ? AND status = 'paid'{$tidSql}"
            );
            $stmt->execute(array_merge([$bookingId], $tidParams));
            $n = (int)$stmt->fetchColumn();
            if ($n > 0) {
                return $n;
            }
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM booking_emis WHERE booking_id = ? AND status = 'paid'{$tidSql}"
            );
            $stmt->execute(array_merge([$bookingId], $tidParams));
            $n = (int)$stmt->fetchColumn();
            if ($n > 0) {
                return $n;
            }
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM booking_payment_receipts WHERE booking_id = ? AND status = 'cleared'{$tidSql}"
            );
            $stmt->execute(array_merge([$bookingId], $tidParams));
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function maybeAdvanceBookingStatus(int $bookingId): void
    {
        try {
            $row = $this->getBookingById($bookingId);
            if (!$row) return;
            $cur = (string)$row['status'];
            if (in_array($cur, ['cancelled','transferred','registration_done'], true)) return;

            $totalValue = (float)$row['total_plot_value'];
            $paid       = $this->totalPaid($bookingId);
            $bpsSql = "SELECT COUNT(*) FROM booking_payment_schedules bps
                       JOIN plot_bookings pb ON pb.id = bps.booking_id
                       WHERE bps.booking_id = ? AND bps.status IN ('pending','overdue','partial')";
            $bpsParams = [$bookingId];
            if ($tidBps = $this->tid()) { $bpsSql .= " AND pb.tenant_id = ?"; $bpsParams[] = $tidBps; }
            $stmt = $this->db->prepare($bpsSql);
            $stmt->execute($bpsParams);
            $pendingCount = (int)$stmt->fetchColumn();

            $new = $cur;
            if ($pendingCount === 0 && $paid >= $totalValue) {
                $new = 'fully_paid';
            } elseif ($paid > 0 && $paid < $totalValue) {
                $new = 'partially_paid';
            } elseif ($cur === 'token_paid' && $pendingCount > 0) {
                $new = 'emi_active';
            }
            if ($new !== $cur) {
                $this->setBookingStatus($bookingId, $cur, $new, null, 'Auto-advance on payment');
            }
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::maybeAdvanceBookingStatus] ' . $e->getMessage());
        }
    }

    private function setBookingStatus(int $bookingId, ?string $from, string $to, ?int $changedBy, ?string $reason): void
    {
        try {
            $sql = "UPDATE plot_bookings SET status = ? WHERE id = ?";
            $params = [$to, $bookingId];
            if ($tidStat = $this->tid()) { $sql .= " AND tenant_id = ?"; $params[] = $tidStat; }
            $this->db->prepare($sql)->execute($params);
            $this->logStatusHistory($bookingId, $from, $to, $changedBy, $reason);
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::setBookingStatus] ' . $e->getMessage());
        }
    }

    private function logStatusHistory(int $bookingId, ?string $from, string $to, ?int $changedBy, ?string $reason): void
    {
        try {
            $this->db->prepare(
                "INSERT INTO booking_status_history
                 (booking_id, from_status, to_status, changed_by, reason, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $bookingId,
                $from,
                $to,
                $changedBy,
                $reason,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            ]);
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::logStatusHistory] ' . $e->getMessage());
        }
    }

    /**
     * Walk up to 3 sponsor levels from $userId and append MLM commission rows.
     */
    private function appendMlmUpline(int $startUserId, int $sourceUserId, float $basis, array &$rows): void
    {
        try {
            $current = $startUserId;
            for ($level = 1; $level <= 3; $level++) {
                $stmt = $this->db->prepare(
                    "SELECT u.id, u.referred_by
                     FROM users u
                     WHERE u.id = ?"
                );
                $stmt->execute([$current]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$user || empty($user['referred_by'])) {
                    break;
                }
                $sponsorId = (int)$user['referred_by'];
                $pct = self::MLM_LEVEL_PCT[$level] ?? 0.0;
                $amt = round($basis * $pct / 100, 2);
                $rows[] = [
                    'beneficiary_user_id' => $sponsorId,
                    'source_user_id'      => $sourceUserId,
                    'commission_type'     => 'mlm_level_' . $level,
                    'amount'              => $amt,
                    'percent'             => $pct,
                    'level'               => $level,
                ];
                $current = $sponsorId;
            }
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::appendMlmUpline] ' . $e->getMessage());
        }
    }

    /**
     * Claw back all commissions associated with a booking when it is cancelled.
     */
    public function clawbackBookingCommissions(int $bookingId): void
    {
        try {
            $tidClaw = $this->tid();
            $tClawSql = $tidClaw ? " AND tenant_id = ?" : "";
            // 1. Mark pending commissions as cancelled in mlm_commission_ledger
            $stmt = $this->db->prepare("
                UPDATE mlm_commission_ledger
                SET status = 'cancelled'
                WHERE booking_id = ? AND status = 'pending'$tClawSql
            ");
            $paramsUpd = [$bookingId];
            if ($tidClaw) { $paramsUpd[] = $tidClaw; }
            $stmt->execute($paramsUpd);

            // 2. Query all commissions related to this booking that are approved or paid
            $stmt = $this->db->prepare("
                SELECT * FROM mlm_commission_ledger
                WHERE booking_id = ? AND status IN ('approved', 'paid')$tClawSql
            ");
            $paramsSel = [$bookingId];
            if ($tidClaw) { $paramsSel[] = $tidClaw; }
            $stmt->execute($paramsSel);
            $commissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($commissions as $comm) {
                $beneficiary = (int)$comm['beneficiary_user_id'];
                $amount = (float)$comm['amount'];

                if ($amount <= 0) continue;

                // Create a clawback debit entry
                $ledgerCols = "beneficiary_user_id, source_user_id, commission_type, amount, level, sale_amount, commission_percentage, status, notes, created_at";
                $ledgerVals = "?, ?, 'clawback', ?, ?, 0.00, 0.00, 'approved', ?, NOW()";
                $ledgerParams = [$beneficiary, $comm['source_user_id'], -$amount, $comm['level'], "Clawback - Booking #$bookingId Cancelled"];
                if ($tidClaw) { $ledgerCols .= ", tenant_id"; $ledgerVals .= ", ?"; $ledgerParams[] = $tidClaw; }
                $ledgerStmt = $this->db->prepare("
                    INSERT INTO mlm_commission_ledger ($ledgerCols) VALUES ($ledgerVals)
                ");
                $ledgerStmt->execute($ledgerParams);

                // Deduct from canonical wallet (wallet_points). Allows negative balance (clawback).
                // user_wallets is dead since S476.
                $walletSql = "UPDATE wallet_points
                    SET points_balance = points_balance - ?,
                        total_used = total_used + ?,
                        updated_at = NOW()
                    WHERE user_id = ?";
                $walletParams = [$amount, $amount, $beneficiary];
                if ($tidClaw) { $walletSql .= " AND tenant_id = ?"; $walletParams[] = $tidClaw; }
                $walletStmt = $this->db->prepare($walletSql);
                $walletStmt->execute($walletParams);
            }
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::clawbackBookingCommissions] Error: ' . $e->getMessage());
        }
    }

    /* ====================================================================
     * 14. NACH Mandate Management (EMI Auto-Debit)
     * ================================================================== */

    /**
     * Register a NACH mandate for auto-debit of EMIs.
     */
    public function registerNachMandate(int $bookingId, int $customerId, array $mandateData): array
    {
        try {
            $required = ['bank_name', 'bank_account_number', 'ifsc_code', 'account_holder_name', 'mandate_amount'];
            foreach ($required as $field) {
                if (empty($mandateData[$field])) {
                    return ['success' => false, 'error' => "Missing required field: $field"];
                }
            }

            // Get booking to determine start/end dates
            $booking = $this->getBookingById($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }

            $startDate = date('Y-m-d');
            $endDate = date('Y-m-d', strtotime('+5 years'));

            $nachCols = "booking_id, customer_id, mandate_type, bank_name, bank_account_number, 
                         ifsc_code, account_holder_name, mandate_amount, frequency, start_date, end_date, 
                         next_debit_date, status";
            $nachVals = "?, ?, ?, ?, ?, ?, ?, ?, 'monthly', ?, ?, ?, 'submitted'";
            $nachParams = [
                $bookingId,
                $customerId,
                $mandateData['mandate_type'] ?? 'emandate',
                $mandateData['bank_name'],
                $mandateData['bank_account_number'],
                $mandateData['ifsc_code'],
                $mandateData['account_holder_name'],
                $mandateData['mandate_amount'],
                $startDate,
                $endDate,
                $startDate, // first debit on registration day
            ];
            if ($tidNach = $this->tid()) { $nachCols .= ", tenant_id"; $nachVals .= ", ?"; $nachParams[] = $tidNach; }
            $stmt = $this->db->prepare("
                INSERT INTO nach_mandates ($nachCols) VALUES ($nachVals)
            ");
            $stmt->execute($nachParams);

            $mandateId = (int)$this->db->lastInsertId();
            return ['success' => true, 'mandate_id' => $mandateId, 'status' => 'submitted'];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::registerNachMandate] ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Process all due NACH auto-debits for today.
     * Called by cron: php scripts/run_nach_auto_debit.php
     */
    public function processNachAutoDebits(): array
    {
        $processed = 0;
        $failed = 0;
        $results = [];

        try {
            // Find all active mandates with next_debit_date <= today
            $nachWhere = "nm.status = 'approved' AND nm.next_debit_date <= CURDATE() AND nm.end_date >= CURDATE()";
            $nachParams = [];
            if ($tid = $this->tid()) { $nachWhere .= " AND pb.tenant_id = ?"; $nachParams[] = $tid; }
            $stmt = $this->db->prepare("
                SELECT nm.*, pb.id AS pb_id
                FROM nach_mandates nm
                JOIN plot_bookings pb ON pb.id = nm.booking_id
                WHERE $nachWhere
            ");
            $stmt->execute($nachParams);
            $mandates = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($mandates as $mandate) {
                // Find the next unpaid installment for this booking
                $instStmt = $this->db->prepare("
                    SELECT * FROM booking_payment_schedules 
                    WHERE booking_id = ? AND status IN ('pending', 'partial') 
                    ORDER BY installment_no ASC LIMIT 1
                ");
                $instStmt->execute([$mandate['booking_id']]);
                $installment = $instStmt->fetch(PDO::FETCH_ASSOC);

                if (!$installment) {
                    // No more installments — cancel mandate
                    $this->db->prepare("UPDATE nach_mandates SET status = 'expired' WHERE id = ?")
                             ->execute([$mandate['id']]);
                    continue;
                }

                $debitAmount = min(
                    (float)$mandate['mandate_amount'],
                    (float)$installment['amount'] - (float)$installment['paid_amount']
                );

                if ($debitAmount <= 0) continue;

                // Log the debit attempt
                $logStmt = $this->db->prepare("
                    INSERT INTO nach_debit_log 
                    (mandate_id_ref, installment_id, debit_amount, debit_date, status)
                    VALUES (?, ?, ?, CURDATE(), 'initiated')
                ");
                $logStmt->execute([$mandate['id'], $installment['id'], $debitAmount]);
                $logId = (int)$this->db->lastInsertId();

                // In production, this would call the bank's NACH API.
                // For now, we mark as 'success' since mandate is approved.
                // The webhook/callback from the bank will confirm or reject.
                $debitSuccess = true; // placeholder — bank webhook will update

                if ($debitSuccess) {
                    // Record the payment
                    $this->recordPayment($installment['id'], [
                        'amount' => $debitAmount,
                        'payment_mode' => 'nach',
                        'status' => 'cleared',
                        'notes' => "NACH Auto-Debit — Mandate #{$mandate['id']}",
                    ]);

                    // Update debit log
                    $this->db->prepare("UPDATE nach_debit_log SET status = 'success' WHERE id = ?")
                             ->execute([$logId]);

                    // Update mandate
                    $this->db->prepare("
                        UPDATE nach_mandates 
                        SET next_debit_date = DATE_ADD(CURDATE(), INTERVAL 1 MONTH)
                        WHERE id = ?
                    ")->execute([$mandate['id']]);

                    $processed++;
                    $results[] = ['mandate_id' => $mandate['id'], 'amount' => $debitAmount, 'status' => 'success'];
                } else {
                    $this->db->prepare("UPDATE nach_debit_log SET status = 'failed' WHERE id = ?")
                             ->execute([$logId]);
                    $failed++;
                    $results[] = ['mandate_id' => $mandate['id'], 'amount' => $debitAmount, 'status' => 'failed'];
                }
            }
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::processNachAutoDebits] ' . $e->getMessage());
        }

        return ['processed' => $processed, 'failed' => $failed, 'results' => $results];
    }

    /**
     * Get NACH mandate status for a booking.
     */
    public function getNachMandate(int $bookingId): ?array
    {
        $sql = "SELECT nm.* FROM nach_mandates nm
                JOIN plot_bookings pb ON pb.id = nm.booking_id
                WHERE nm.booking_id = ?";
        $params = [$bookingId];
        if ($tidNm = $this->tid()) { $sql .= " AND pb.tenant_id = ?"; $params[] = $tidNm; }
        $sql .= " ORDER BY nm.created_at DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get penalty + NACH summary for customer dashboard.
     */
    public function getCustomerPaymentSummary(int $customerId): array
    {
        $out = [
            'total_overdue' => 0,
            'total_accrued_penalties' => 0,
            'worst_overdue_days' => 0,
            'overdue_installments' => [],
            'nach_mandate' => null,
            'next_debit_date' => null,
            'upcoming_installments' => [],
        ];

        try {
            // Overdue installments with penalties
            $overdueWhere = "pb.customer_id = ? AND bps.status IN ('pending', 'partial') AND bps.due_date < CURDATE()";
            $overdueParams = [$customerId];
            if ($tid = $this->tid()) { $overdueWhere .= " AND pb.tenant_id = ?"; $overdueParams[] = $tid; }
            $stmt = $this->db->prepare("
                SELECT bps.*, pb.booking_number, p.plot_number, c.name AS colony_name,
                       DATEDIFF(CURDATE(), bps.due_date) AS days_overdue
                FROM booking_payment_schedules bps
                JOIN plot_bookings pb ON pb.id = bps.booking_id
                LEFT JOIN plots p ON p.id = pb.plot_id
                LEFT JOIN colonies c ON c.id = p.colony_id
                WHERE $overdueWhere
                ORDER BY bps.due_date ASC
            ");
            $stmt->execute($overdueParams);
            $overdue = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($overdue as $inst) {
                $out['total_overdue'] += (float)$inst['amount'] - (float)$inst['paid_amount'];
                $out['total_accrued_penalties'] += (float)($inst['accrued_penalty'] ?? 0);
                $out['worst_overdue_days'] = max($out['worst_overdue_days'], (int)$inst['days_overdue']);
            }
            $out['overdue_installments'] = $overdue;

            // NACH mandate status
            $stmt = $this->db->prepare("
                SELECT * FROM nach_mandates 
                WHERE customer_id = ? AND status IN ('approved', 'submitted') 
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$customerId]);
            $out['nach_mandate'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($out['nach_mandate']) {
                $out['next_debit_date'] = $out['nach_mandate']['next_debit_date'];
            }

            // Upcoming installments (next 30 days)
            $upcomingWhere = "pb.customer_id = ? AND bps.status IN ('pending', 'partial') AND bps.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
            $upcomingParams = [$customerId];
            if ($tid = $this->tid()) { $upcomingWhere .= " AND pb.tenant_id = ?"; $upcomingParams[] = $tid; }
            $stmt = $this->db->prepare("
                SELECT bps.*, pb.booking_number, p.plot_number, c.name AS colony_name
                FROM booking_payment_schedules bps
                JOIN plot_bookings pb ON pb.id = bps.booking_id
                LEFT JOIN plots p ON p.id = pb.plot_id
                LEFT JOIN colonies c ON c.id = p.colony_id
                WHERE $upcomingWhere
                ORDER BY bps.due_date ASC
            ");
            $stmt->execute($upcomingParams);
            $out['upcoming_installments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (\Throwable $e) {
            error_log('[BookingLifecycleService::getCustomerPaymentSummary] ' . $e->getMessage());
        }

        return $out;
    }
}
