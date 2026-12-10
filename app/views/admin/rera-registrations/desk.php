<?php
$dashboard = $dashboard ?? [];
$applications = $applications ?? [];
$stages = $stages ?? [];
$byStage = $dashboard['by_stage'] ?? [];
$stageBadge = [
    'preparation' => 'secondary', 'docs_collecting' => 'info', 'filed' => 'primary',
    'scrutiny' => 'warning', 'query_raised' => 'danger', 'registered' => 'success',
    'rejected' => 'dark', 'on_hold' => 'secondary',
];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h4 class="m-0"><i class="fas fa-landmark me-2"></i>RERA Registration Desk</h4>
        <div class="btn-group">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/rera-registrations/create"><i class="fas fa-plus me-1"></i>Nayi Application</a>
            <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/admin/rera-registrations/filings"><i class="fas fa-calendar-check me-1"></i>Filings Calendar</a>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/rera-registrations/guide"><i class="fas fa-book-open me-1"></i>Process Guide</a>
            <a class="btn btn-outline-success" href="<?= BASE_URL ?>/admin/rera-registrations/export"><i class="fas fa-file-csv me-1"></i>CSV Export</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Process me applications</div>
            <div class="fs-4 fw-bold"><?= (int)($dashboard['in_process'] ?? 0) ?></div>
            <div class="small text-muted">Registered: <?= (int)($byStage['registered'] ?? 0) ?> · Bina application colonies: <?= (int)($dashboard['colonies_without'] ?? 0) ?></div>
        </div></div></div>
        <div class="col-md-3 col-6"><div class="card shadow-sm h-100 border-danger"><div class="card-body">
            <div class="text-muted small">Authority queries due (7 din me)</div>
            <div class="fs-4 fw-bold text-danger"><?= (int)($dashboard['queries_due_soon'] ?? 0) ?></div>
            <div class="small text-muted">Open queries jinke reply ki deadline nazdeek hai</div>
        </div></div></div>
        <div class="col-md-3 col-6"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Filings due (30 din me)</div>
            <div class="fs-4 fw-bold"><?= (int)($dashboard['filings_due_soon'] ?? 0) ?></div>
            <div class="small text-muted">Renewal / quarterly / annual pending</div>
        </div></div></div>
        <div class="col-md-3 col-6"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Fees registered (govt + professional)</div>
            <div class="fs-5 fw-bold">₹<?= number_format((float)($dashboard['govt_fees_total'] ?? 0)) ?> + ₹<?= number_format((float)($dashboard['professional_fees_total'] ?? 0)) ?></div>
            <div class="small text-muted">Sirf recorded amounts — payment bank se hota hai</div>
        </div></div></div>
    </div>

    <?php if (!empty($dashboard['legacy_projects'])): ?>
    <div class="alert alert-warning">
        <strong><i class="fas fa-exclamation-triangle me-1"></i>Legacy unverified numbers:</strong>
        purani <code>rera_projects</code> registry me <?= count($dashboard['legacy_projects']) ?> numbers hain
        (<?php foreach ($dashboard['legacy_projects'] as $lp): ?>`<?= htmlspecialchars((string)$lp['rera_number']) ?>` (<?= htmlspecialchars((string)$lp['project_name']) ?>)<?php if (!($lp === end($dashboard['legacy_projects']))): ?>, <?php endif; ?><?php endforeach; ?>)
        jo ek hi seed batch (2026-07-19) ke lagte hain. Ye system inhe asal registration nahi manta —
        legal desk inhe <strong>up-rera.in par asal status se verify</strong> karein. Colonies par public status abhi bhi pending hi dikhta hai.
    </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="text-muted small fw-bold">PIPELINE:</span>
            <?php foreach ($stages as $key => $label): ?>
                <span class="badge bg-<?= $stageBadge[$key] ?? 'secondary' ?>"><?= htmlspecialchars($label) ?>: <?= (int)($byStage[$key] ?? 0) ?></span>
            <?php endforeach; ?>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 aps-mcards">
                    <thead class="table-dark"><tr>
                        <th scope="col">Colony</th>
                        <th scope="col">Stage</th>
                        <th scope="col" style="min-width:140px">Documents</th>
                        <th scope="col">Open Queries</th>
                        <th scope="col">Applied / Registered</th>
                        <th scope="col">CA/CS</th>
                        <th scope="col">Assigned</th>
                        <th scope="col" class="text-center">Action</th>
                    </tr></thead>
                    <tbody>
                    <?php if (empty($applications)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Abhi koi RERA application nahi hai. <a href="<?= BASE_URL ?>/admin/rera-registrations/create">Pehli application banayein</a> ya <a href="<?= BASE_URL ?>/admin/rera-registrations/guide">process guide</a> padhein.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($applications as $a): ?>
                        <?php $pct = ((int)$a['doc_total'] > 0) ? round(((int)$a['doc_done'] / (int)$a['doc_total']) * 100) : 0; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string)$a['colony_name']) ?></strong>
                                <?php if (!empty($a['registered_number'])): ?><div class="small text-success"><?= htmlspecialchars((string)$a['registered_number']) ?></div><?php endif; ?>
                            </td>
                            <td><span class="badge bg-<?= $stageBadge[$a['stage']] ?? 'secondary' ?>"><?= htmlspecialchars($stages[$a['stage']] ?? $a['stage']) ?></span></td>
                            <td>
                                <div class="progress" style="height:6px"><div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div></div>
                                <small class="text-muted"><?= (int)$a['doc_done'] ?>/<?= (int)$a['doc_total'] ?> ready</small>
                            </td>
                            <td><?= (int)$a['open_queries'] > 0 ? '<span class="badge bg-danger">' . (int)$a['open_queries'] . '</span>' : '<span class="text-muted">0</span>' ?></td>
                            <td class="small"><?= htmlspecialchars((string)($a['applied_date'] ?? '—')) ?><?php if (!empty($a['registered_date'])): ?><br><span class="text-success">Reg: <?= htmlspecialchars((string)$a['registered_date']) ?></span><?php endif; ?></td>
                            <td class="small"><?= htmlspecialchars((string)($a['ca_cs_name'] ?? '—')) ?></td>
                            <td class="small"><?= htmlspecialchars((string)($a['assigned_name'] ?? '—')) ?></td>
                            <td class="text-center"><a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/rera-registrations/<?= (int)$a['id'] ?>"><i class="fas fa-folder-open me-1"></i>Process</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
