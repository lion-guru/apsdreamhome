<?php
$colonies = $colonies ?? [];
$deadlines = $deadlines ?? [];
$missingCount = (int) ($missing_count ?? 0);
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-scale-balanced me-2 text-primary"></i>EC &amp; RERA Tracker</h4>
            <p class="text-muted mb-0">Colony-wise RERA number state and legal deadlines. Missing numbers are flagged for the legal desk — never auto-filled.</p>
            <a class="btn btn-sm btn-outline-primary mt-2" href="<?= htmlspecialchars((defined('BASE_URL') ? rtrim((string)BASE_URL,'/') : '') . '/admin/legal/ai-desk', ENT_QUOTES, 'UTF-8') ?>"><i class="fas fa-robot me-1"></i>Open Legal AI Desk</a>
        </div>
        <?php if ($missingCount > 0): ?>
            <span class="badge bg-danger fs-6"><?= $missingCount ?> colonies missing RERA number</span>
        <?php else: ?>
            <span class="badge bg-success fs-6">All colonies have RERA numbers</span>
        <?php endif; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Colony</th><th scope="col">Location</th><th scope="col">Status</th><th scope="col">RERA number</th><th scope="col">Linked legal docs</th></tr></thead>
            <tbody>
            <?php foreach ($colonies as $c): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($c['name'] ?? '') ?></td>
                    <td><small><?= htmlspecialchars(trim(($c['city'] ?? '') . ' ' . ($c['state'] ?? ''))) ?></small></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($c['status'] ?? '-') ?></span></td>
                    <td>
                        <?php if (($c['rera_state'] ?? '') === 'missing'): ?>
                            <span class="badge bg-danger">missing — legal desk to supply</span>
                        <?php else: ?>
                            <span class="badge bg-success"><?= htmlspecialchars($c['rera_number'] ?? '') ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)($c['legal_doc_count'] ?? 0) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($colonies)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No colonies recorded yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div></div>

    <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold">Legal Deadlines</div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Title</th><th scope="col">Type</th><th scope="col">Deadline</th><th scope="col">Assigned</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($deadlines)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No legal deadlines recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($deadlines as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['title'] ?? '') ?></td>
                    <td><?= htmlspecialchars($d['legal_type'] ?? '-') ?></td>
                    <td><small><?= htmlspecialchars($d['deadline_date'] ?? '') ?></small></td>
                    <td><?= htmlspecialchars($d['assigned_to'] ?? '-') ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($d['status'] ?? '-') ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
