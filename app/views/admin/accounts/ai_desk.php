<?php
$stats = $stats ?? [];
$pending = $pending ?? [];
$ownerActions = $owner_actions ?? [];
$suggestions = $suggestions ?? [];
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$badge = static function (string $p): string {
    return match (strtolower($p)) { 'critical' => 'danger', 'high' => 'warning text-dark', 'medium' => 'primary', default => 'secondary' };
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-calculator me-2 text-primary"></i>Accounts / CA AI Desk <span class="badge bg-info text-dark">Advisory</span></h4>
            <p class="text-muted mb-0">CA/accounts helper for reconciliation, GST/TDS/commission/payout checks, and month-close reminders. <strong>Advisory only — human CA/accountant must review before filing or payment.</strong></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/monetization">Monetization Policy</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/finance/cash-book">Cash Book</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/commission">Commissions</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings/income">Rent Income</a>
        </div>
    </div>

    <div class="alert alert-warning border-0 shadow-sm"><strong>Safety boundary:</strong> No tax/legal advice, no guessed GST/TDS rates, no auto-payment. This desk only highlights pending items and suggests checks for CA/accounts team.</div>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['label' => 'Rental commission', 'value' => ($stats['rental_commission_percent'] ?? null) !== null ? $esc($stats['rental_commission_percent']) . '%' : 'Not configured', 'ok' => ($stats['rental_commission_percent'] ?? null) !== null],
            ['label' => 'GST config', 'value' => ($stats['gst_percent'] ?? null) !== null ? $esc($stats['gst_percent']) . '%' : 'Not configured', 'ok' => ($stats['gst_percent'] ?? null) !== null],
            ['label' => 'EMI overdue', 'value' => (int) ($pending['emi_overdue'] ?? 0), 'ok' => ((int) ($pending['emi_overdue'] ?? 0)) === 0],
            ['label' => 'EMI due (7 days)', 'value' => (int) ($pending['emi_due_7d'] ?? 0), 'ok' => ((int) ($pending['emi_due_7d'] ?? 0)) === 0],
            ['label' => 'Pending commissions', 'value' => (int) ($pending['commission_pending'] ?? 0), 'ok' => ((int) ($pending['commission_pending'] ?? 0)) === 0],
            ['label' => 'Pending payouts', 'value' => (int) ($pending['payout_pending'] ?? 0), 'ok' => ((int) ($pending['payout_pending'] ?? 0)) === 0],
            ['label' => 'Rent due (month)', 'value' => (int) ($pending['rental_due_this_month'] ?? 0), 'ok' => ((int) ($pending['rental_due_this_month'] ?? 0)) === 0],
            ['label' => 'Rent collected (month)', 'value' => $money($pending['rental_collected_this_month'] ?? 0), 'ok' => true],
        ] as $c): ?>
        <div class="col-md-3 col-sm-6"><div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
            <div class="small text-muted"><?= $esc($c['label']) ?></div>
            <div class="fs-5 fw-bold"><?= is_int($c['value']) ? (int)$c['value'] : $esc($c['value']) ?></div>
            <span class="badge bg-<?= $c['ok'] ? 'success' : 'danger' ?>"><?= $c['ok'] ? 'OK / configured' : 'Action needed' ?></span>
        </div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>CA / Accounts AI suggestions</strong></div>
                <div class="card-body">
                    <?php foreach ($suggestions as $s): ?>
                        <div class="border rounded p-3 mb-2">
                            <span class="badge bg-<?= $esc($badge((string)($s['priority'] ?? 'medium'))) ?> me-2"><?= $esc(strtoupper((string)($s['priority'] ?? 'medium'))) ?></span>
                            <strong><?= $esc($s['title'] ?? '') ?></strong>
                            <div class="small text-muted mt-1"><?= $esc($s['body'] ?? '') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Owner/CA missing inputs</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Item</th><th>Status</th><th>Where</th></tr></thead>
                    <tbody>
                    <?php foreach ($ownerActions as $a): ?>
                        <tr>
                            <td><?= $esc($a['item'] ?? '') ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $esc($a['status'] ?? '') ?></span></td>
                            <td><a href="<?= $esc($base . ($a['where'] ?? '#')) ?>"><?= $esc($a['where'] ?? '') ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>CA checklist (copy/review)</strong></div>
                <div class="card-body">
<textarea class="form-control form-control-sm" rows="14" readonly>CA / Accounts month-close checklist (draft - verify before use):
- Confirm GST registration/applicability/rate with CA (do not guess).
- Reconcile cashbook, bank, UPI, gateway settlements.
- Match rent receipts to rental_payments; no receipt without actual collection proof.
- Review overdue EMIs/dues and confirm before dunning/escalation.
- Verify commission eligibility, refunds/clawbacks, and TDS before payout.
- Check payout KYC/bank details and min payout threshold.
- Review GST invoices/input credits/expense proofs.
- Confirm RERA/NOC/legal docs for projects before customer-facing claims.
- Owner sign-off on monetization numbers and refunds.
- Archive reports and backup evidence.</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
