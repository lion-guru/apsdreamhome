<?php
$page_title = $page_title ?? 'SLA Escalation Matrix';
$matrix = $matrix ?? [];
$tiers = $tiers ?? [];
$unmatched = $unmatched ?? 0;
$total = $total ?? 0;
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid px-4 py-4">
    <h4 class="fw-bold mb-1"><i class="fas fa-layer-group me-2 text-primary"></i>SLA Escalation Matrix</h4>
    <p class="text-muted small mb-4">Admin-defined tiers: when a breached SLA is overdue by at least N hours, it belongs to the escalation tier for that role. This page is display/dry-run only — no auto-assignment or notification happens from here yet.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3 fw-bold">Current breached SLAs by tier (<?= (int) $total ?> total<?= $unmatched ? ', ' . (int) $unmatched . ' below the lowest tier / no tier matched' : '' ?>)</h6>
        <?php if (empty($tiers)): ?>
            <p class="text-muted mb-0">No escalation tiers configured yet — add the first tier below. Until then breached SLAs are listed on the <a href="<?= BASE_URL ?>/admin/crm/sla/breach-log">breach log</a> without routing.</p>
        <?php else: ?>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th scope="col">Tier</th><th scope="col">Escalate to role</th><th scope="col" class="text-center">Breached now</th><th scope="col">Examples (oldest)</th></tr></thead>
            <tbody>
            <?php foreach ($tiers as $tier): ?>
                <tr>
                    <td><span class="badge bg-primary">≥<?= (int) ($tier['row']['min_overdue_hours'] ?? 0) ?>h overdue</span></td>
                    <td><?= $esc($tier['row']['escalate_to_role'] ?? '') ?></td>
                    <td class="text-center"><span class="badge bg-<?= ((int) ($tier['count'] ?? 0)) > 0 ? 'danger' : 'secondary' ?>"><?= (int) ($tier['count'] ?? 0) ?></span></td>
                    <td class="small">
                        <?php if (empty($tier['samples'])): ?>—<?php else: foreach ($tier['samples'] as $s): ?>
                            <div><?= $esc($s['lead_name'] ?? ('Lead #' . (int) ($s['lead_id'] ?? 0))) ?> · <?= $esc($s['rule_name'] ?? '') ?> · overdue <?= $esc($s['overdue_hours'] ?? '') ?>h</div>
                        <?php endforeach; endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div></div>

    <div class="row g-3">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="mb-3 fw-bold">Add tier</h6>
                <form method="POST" action="<?= BASE_URL ?>/admin/crm/sla/escalations/store">
                    <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                    <div class="mb-2"><label class="form-label small mb-0" for="min_hours">Overdue at least (hours)</label>
                    <input id="min_hours" type="number" name="min_overdue_hours" class="form-control form-control-sm" min="0" step="1" required></div>
                    <div class="mb-2"><label class="form-label small mb-0" for="esc_role">Escalate to role</label>
                    <input id="esc_role" type="text" name="escalate_to_role" class="form-control form-control-sm" maxlength="100" placeholder="e.g. sales_manager" required></div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Add tier</button>
                </form>
            </div></div>
        </div>
        <div class="col-md-7">
            <div class="card border-0 shadow-sm h-100"><div class="card-body p-0">
                <div class="card-header bg-white"><strong>Configured tiers</strong></div>
                <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                    <thead class="table-light"><tr><th scope="col">Min overdue</th><th scope="col">Escalate to</th><th scope="col"></th></tr></thead>
                    <tbody>
                    <?php if (empty($matrix)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No tiers configured.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($matrix as $m): ?>
                        <tr>
                            <td>≥<?= (int) ($m['min_overdue_hours'] ?? 0) ?> hours overdue</td>
                            <td><?= $esc($m['escalate_to_role'] ?? '') ?></td>
                            <td class="text-end">
                                <form method="POST" action="<?= BASE_URL ?>/admin/crm/sla/escalations/delete/<?= (int) $m['id'] ?>" onsubmit="return confirm('Delete this escalation tier?');">
                                    <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </div></div>
        </div>
    </div>
</div>
