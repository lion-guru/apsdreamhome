<?php
$gst_heads = $gst_heads ?? [];
$emi_heads = $emi_heads ?? [];
$month_close = $month_close ?? [];
$invoice_hints = $invoice_hints ?? [];
$compliance = $compliance ?? [];
$suggestions = $suggestions ?? [];
$knowledge = $knowledge ?? [];
$rag = $rag ?? ['available' => false, 'label' => 'RAG status unavailable', 'detail' => ''];
$pending_count = (int) ($pending_count ?? 0);
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$badge = static fn(string $p): string => match (strtolower($p)) {
    'critical' => 'danger', 'high' => 'warning text-dark', 'medium' => 'primary', default => 'secondary'
};
$headStatusClass = static fn(string $s): string => match(strtolower($s)) {
    'taxable' => 'warning text-dark',
    'exempt' => 'info',
    'non_taxable' => 'success',
    default => 'secondary',
};
$headStatusLabel = static fn(string $s): string => match(strtolower($s)) {
    'taxable' => 'Taxable',
    'exempt' => 'Exempt',
    'non_taxable' => 'Non-taxable',
    default => 'Not configured',
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-calculator me-2 text-primary"></i>CA AI Agent <span class="badge bg-info text-dark">Advisory</span></h4>
            <p class="text-muted mb-0">CA-style accounts assistant: GST charge-head status, EMI head classification, month-close checklist, invoice split hints and compliance reminders. <strong>Advisory only — human CA/accountant must review before filing or payment.</strong></p>
        </div>
        <span class="badge bg-<?= $pending_count > 0 ? 'danger' : 'success' ?> fs-6"><?= $pending_count ?> pending item(s)</span>
    </div>

    <div class="alert alert-warning border-0 shadow-sm"><strong>Safety boundary:</strong> No tax advice, no guessed GST/TDS rates, no auto-payment. CA/accountant must confirm every head before saving in GST Charge-Heads.</div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="small text-muted mb-2"><strong>End-to-end workflow</strong> (advisory only; owner/CA/lawyer confirms before action)</div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/owner-actions"><i class="fas fa-clipboard-check me-1"></i>Owner Action Center</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/gst/charge-heads"><i class="fas fa-percentage me-1"></i>GST Charge-Heads</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/accounts/ai-desk"><i class="fas fa-calculator me-1"></i>Accounts/CA AI Desk</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/accounting/transactions"><i class="fas fa-book me-1"></i>Transactions</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/monetization"><i class="fas fa-coins me-1"></i>Monetization</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $esc($base) ?>/admin/lawyer-ai-agent"><i class="fas fa-gavel me-1"></i>Lawyer AI Agent</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $esc($base) ?>/admin/legal/ai-desk"><i class="fas fa-scale-balanced me-1"></i>Legal AI Desk</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $esc($base) ?>/admin/erp"><i class="fas fa-tachometer-alt me-1"></i>ERP</a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php
        $gstConfigured = count(array_filter($gst_heads, static fn($h) => ($h['status'] ?? '') !== ''));
        $emiPending = count(array_filter($emi_heads, static fn($h) => in_array($h['type'] ?? '', ['taxable_candidate', 'exempt_candidate'], true)));
        $monthPending = count(array_filter($month_close, static fn($m) => ($m['status'] ?? '') === 'pending'));
        $legalOverdue = (int) ($compliance['legal_overdue'] ?? 0);
        $gstInvoicesMonth = (int) ($compliance['gst_invoices_this_month'] ?? 0);
        $cards = [
            ['label' => 'GST heads configured', 'value' => $gstConfigured . ' / ' . count($gst_heads), 'raw' => $gstConfigured, 'total' => count($gst_heads), 'color' => $gstConfigured === count($gst_heads) && count($gst_heads) > 0 ? 'success' : 'warning text-dark', 'action' => $gstConfigured < count($gst_heads)],
            ['label' => 'EMI heads pending CA class', 'value' => $emiPending, 'raw' => $emiPending, 'total' => count($emi_heads), 'color' => $emiPending > 0 ? 'warning text-dark' : 'success', 'action' => $emiPending > 0],
            ['label' => 'Month-close items pending', 'value' => $monthPending, 'raw' => $monthPending, 'total' => count($month_close), 'color' => $monthPending > 0 ? 'warning text-dark' : 'success', 'action' => $monthPending > 0],
            ['label' => 'Legal overdue', 'value' => $legalOverdue, 'raw' => $legalOverdue, 'total' => $legalOverdue, 'color' => $legalOverdue > 0 ? 'danger' : 'success', 'action' => $legalOverdue > 0],
            ['label' => 'GST invoices (month)', 'value' => $gstInvoicesMonth, 'raw' => $gstInvoicesMonth, 'total' => $gstInvoicesMonth, 'color' => 'info', 'action' => false],
        ];
        foreach ($cards as $c): ?>
        <div class="col-md-3 col-sm-6"><div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
            <div class="small text-muted"><?= $esc($c['label']) ?></div>
            <div class="fs-5 fw-bold"><?= $esc((string) $c['value']) ?></div>
            <span class="badge bg-<?= $esc($c['color']) ?>"><?= $c['action'] ? 'Action needed' : 'OK' ?></span>
        </div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>GST charge-head status</strong> <a class="btn btn-sm btn-outline-primary float-end" href="<?= $esc($base) ?>/admin/gst/charge-heads">Configure heads</a></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Charge head</th><th>Status</th><th>Rate</th></tr></thead>
                    <tbody>
                    <?php foreach ($gst_heads as $h): ?>
                        <tr>
                            <td><?= $esc($h['label']) ?></td>
                            <td><span class="badge bg-<?= $esc($headStatusClass($h['status'] ?? '')) ?>"><?= $esc($headStatusLabel($h['status'] ?? '')) ?></span></td>
                            <td class="small text-muted"><?= $h['rate'] !== '' && $h['rate'] !== null ? $esc($h['rate']) . '%' : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>EMI head classification (CA review)</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>EMI head</th><th>Type</th><th>Schedules</th><th>Note</th></tr></thead>
                    <tbody>
                    <?php foreach ($emi_heads as $h): ?>
                        <tr>
                            <td><?= $esc($h['label']) ?></td>
                            <td class="small text-muted"><?= $esc($h['type']) ?></td>
                            <td class="small text-muted"><?= (int) ($h['schedule_count'] ?? 0) ?></td>
                            <td class="small text-muted"><?= $esc($h['note']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div><strong>CA / Accounts AI suggestions</strong> <span class="text-muted small">(rule-based, review required)</span></div>
                    <span class="badge bg-<?= !empty($rag['available']) ? 'success' : 'warning text-dark' ?>"><?= $esc($rag['label'] ?? 'RAG') ?></span>
                </div>
                <div class="card-body">
                    <div class="small text-muted mb-3"><strong>Knowledge source:</strong> <?= $esc($rag['detail'] ?? '') ?> <a href="<?= $esc($base) ?>/admin/ai-hub">AI Hub/RAG</a> · <a href="<?= $esc($base) ?>/admin/ai-training">AI Training</a></div>
                    <?php foreach ($suggestions as $s): ?>
                        <div class="border rounded p-3 mb-2">
                            <span class="badge bg-<?= $esc($badge((string)($s['priority'] ?? 'medium'))) ?> me-2"><?= $esc(strtoupper((string)($s['priority'] ?? 'medium'))) ?></span>
                            <strong><?= $esc($s['title'] ?? '') ?></strong>
                            <div class="small text-muted mt-1"><?= $esc($s['body'] ?? '') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Invoice split hints (draft)</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Head</th><th>GST position</th><th>Hint</th></tr></thead>
                    <tbody>
                    <?php foreach ($invoice_hints as $h): ?>
                        <tr>
                            <td><?= $esc($h['head']) ?></td>
                            <td class="small text-muted"><?= $esc($h['gst']) ?></td>
                            <td class="small text-muted"><?= $esc($h['hint']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><strong>Role knowledge pack (CA / Accounts)</strong> <span class="text-muted small">(general workflow guidance; verify with CA/accountant and official rules)</span></div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach ($knowledge as $pack): ?>
                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-semibold mb-2"><?= $esc($pack['title'] ?? '') ?></div>
                            <ul class="small text-muted mb-0 ps-3">
                                <?php foreach (($pack['items'] ?? []) as $item): ?>
                                    <li class="mb-1"><?= $esc($item) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><strong>Month-close checklist</strong></div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Item</th><th>Count</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($month_close as $m): ?>
                <tr>
                    <td><?= $esc($m['label']) ?></td>
                    <td class="small text-muted"><?= $m['count'] !== null ? (int) $m['count'] : '—' ?></td>
                    <td><span class="badge bg-warning text-dark"><?= $esc($m['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
