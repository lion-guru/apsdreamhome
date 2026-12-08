<?php $pageTitle = 'Workflow Steps'; ?>
<div class="container-fluid">
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title"><i class="fas fa-list-check me-2"></i>Workflow Steps</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/workflows">Workflows</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/workflows/list">All Workflows</a></li>
                    <li class="breadcrumb-item active">Steps: <?= $workflow['name'] ?? 'Workflow' ?></li>
                </ul>
            </div>
            <div class="col-auto">
                <a href="<?= BASE_URL ?>/admin/workflows/list" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Back</a>
            </div>
        </div>
    </div>
    <?php if (empty($workflow)): ?>
        <div class="text-center py-5 text-muted"><i class="fas fa-diagram-project fa-4x d-block mb-3"></i><h5>Workflow not found</h5></div>
    <?php else: ?>
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3"><h5 class="mb-0"><i class="fas fa-diagram-project me-2"></i><?= $workflow['name'] ?> <small class="text-muted">(<?= $workflow['type'] ?? 'General' ?>)</small></h5></div>
        <div class="card-body aps-cp-card-body">
            <form method="POST" action="<?= BASE_URL ?>/admin/workflows/<?= (int)($workflow['id'] ?? 0) ?>/steps" class="row g-2 mb-4 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="col-md-2"><label class="form-label small mb-0" for="wf_step_order">Step order</label><input id="wf_step_order" type="number" name="step_order" class="form-control form-control-sm" value="<?= count($steps ?? []) + 1 ?>" min="1" required></div>
                <div class="col-md-3"><label class="form-label small mb-0" for="wf_step_name">Step name</label><input id="wf_step_name" type="text" name="step_name" class="form-control form-control-sm" maxlength="100" required></div>
                <div class="col-md-2"><label class="form-label small mb-0" for="wf_approver_type">Approver type</label>
                    <select id="wf_approver_type" name="approver_type" class="form-select form-select-sm" required>
                        <option value="role">Role</option><option value="user">User</option><option value="department">Department</option><option value="auto">Auto</option>
                    </select></div>
                <div class="col-md-2"><label class="form-label small mb-0" for="wf_approver_role">Approver role</label><input id="wf_approver_role" type="text" name="approver_role" class="form-control form-control-sm" maxlength="50" placeholder="e.g. finance_manager"></div>
                <div class="col-md-1"><label class="form-label small mb-0" for="wf_approver_id">Approver user #</label><input id="wf_approver_id" type="number" name="approver_id" class="form-control form-control-sm" min="1"></div>
                <div class="col-md-2"><label class="form-label small mb-0" for="wf_parent_step">Branch under (optional)</label>
                    <select id="wf_parent_step" name="parent_step_id" class="form-select form-select-sm">
                        <option value="">Top level (main flow)</option>
                        <?php foreach (($steps ?? []) as $sIdx => $sStep): ?>
                            <option value="<?= (int)($sStep['id'] ?? 0) ?>"><?= $sIdx + 1 ?>. <?= htmlspecialchars($sStep['step_name'] ?? ('Step ' . ($sIdx + 1))) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-plus me-1"></i>Add step</button></div>
            </form>
            <?php if (!empty($step_tree)): ?>
            <div class="mb-4 p-3 bg-light rounded">
                <div class="small fw-semibold text-muted mb-2"><i class="fas fa-diagram-project me-1"></i>Approval flow designer <span class="fw-normal">(indented steps are branches under their parent; execution currently runs the main linear order)</span></div>
                <?php
                $renderNode = static function (array $node, int $depth) use (&$renderNode): void {
                    $indent = $depth * 30;
                    $isBranch = $depth > 0;
                    ?>
                    <div class="d-flex align-items-center gap-2 mb-1" style="margin-left:<?= $indent ?>px">
                        <?php if ($isBranch): ?><span class="text-muted">↳</span><?php elseif ($depth === 0): ?><i class="fas fa-arrow-right text-muted" aria-hidden="true"></i><?php endif; ?>
                        <span class="badge <?= $isBranch ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-primary-subtle text-primary-emphasis border border-primary-subtle' ?> rounded-pill px-3 py-2">
                            <?= (int) ($node['step_order'] ?? 0) ?>. <?= htmlspecialchars($node['title'] ?? $node['step_name'] ?? 'Step') ?>
                            <span class="text-muted">· <?= htmlspecialchars($node['approver_role'] ?? $node['assigned_to_name'] ?? 'Unassigned') ?></span>
                            <?php if ($isBranch): ?><span class="badge bg-secondary ms-1">branch</span><?php endif; ?>
                        </span>
                    </div>
                    <?php foreach (($node['children'] ?? []) as $child): ?>
                        <?php $renderNode($child, $depth + 1); ?>
                    <?php endforeach; ?>
                    <?php
                };
                foreach ($step_tree as $rootNode): ?>
                    <?php $renderNode($rootNode, 0); ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="row g-4">
                <?php if (empty($steps)): ?>
                    <div class="col-12 text-center py-4 text-muted"><i class="fas fa-list-check fa-3x d-block mb-3"></i>No steps defined for this workflow</div>
                <?php else: ?>
                    <?php foreach ($steps as $i => $step): ?>
                    <div class="col-md-6 step-card-wrap">
                        <div class="card border-start border-3 border-<?= ($step['status'] ?? 'pending') === 'completed' ? 'success' : (($step['status'] ?? 'pending') === 'in_progress' ? 'primary' : 'secondary') ?> shadow-sm h-100" draggable="true" data-step-index="<?= $i ?>" data-step-id="<?= (int)($step['id'] ?? 0) ?>" style="cursor:grab" title="Drag to reorder">
                            <div class="card-body aps-cp-card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><i class="fas fa-grip-vertical text-muted me-1" aria-hidden="true"></i><?= $i+1 ?>. <?= htmlspecialchars($step['title'] ?? $step['step_name'] ?? 'Step '.($i+1)) ?><?php if (!empty($step['parent_step_id'])): ?> <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">branch</span><?php endif; ?></h6>
                                        <p class="text-muted small mb-0"><?= $step['description'] ?? '' ?></p>
                                    </div>
                                    <span class="badge bg-<?= ($step['status'] ?? 'pending') === 'completed' ? 'success' : (($step['status'] ?? 'pending') === 'in_progress' ? 'primary' : 'secondary') ?>-subtle text-<?= ($step['status'] ?? 'pending') === 'completed' ? 'success' : (($step['status'] ?? 'pending') === 'in_progress' ? 'primary' : 'secondary') ?> rounded-pill"><?= ucfirst(str_replace('_', ' ', $step['status'] ?? 'Pending')) ?></span>
                                </div>
                                <div class="mt-2 small text-muted">
                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($step['assigned_to_name'] ?? $step['approver_role'] ?? 'Unassigned') ?>
                                    <?php if ($step['due_date']): ?> | <i class="fas fa-calendar me-1"></i><?= date('d M Y', strtotime($step['due_date'])) ?><?php endif; ?>
                                </div>
                                <div class="mt-2 d-flex gap-1">
                                    <form method="POST" action="<?= BASE_URL ?>/admin/workflows/<?= (int)($workflow['id'] ?? 0) ?>/steps" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="reorder">
                                        <input type="hidden" name="step_id" value="<?= (int)($step['id'] ?? 0) ?>">
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" <?= $i === 0 ? 'disabled' : '' ?>><i class="fas fa-arrow-up"></i></button>
                                    </form>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/workflows/<?= (int)($workflow['id'] ?? 0) ?>/steps" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="reorder">
                                        <input type="hidden" name="step_id" value="<?= (int)($step['id'] ?? 0) ?>">
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" <?= $i === count($steps) - 1 ? 'disabled' : '' ?>><i class="fas fa-arrow-down"></i></button>
                                    </form>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/workflows/<?= (int)($workflow['id'] ?? 0) ?>/steps" class="d-inline" onsubmit="return confirm('Delete this step permanently?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete_step">
                                        <input type="hidden" name="step_id" value="<?= (int)($step['id'] ?? 0) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <p class="text-muted small mt-3 mb-0"><i class="fas fa-hand-pointer me-1"></i>Tip: drag a step card onto another position to reorder. The up/down buttons remain as fallback.</p>
        </div>
    </div>
    <script>
    (function () {
        var cards = Array.prototype.slice.call(document.querySelectorAll('[data-step-id]'));
        if (cards.length < 2) return;
        var tokenInput = document.querySelector('input[name="csrf_token"]');
        var token = tokenInput ? tokenInput.value : '';
        var dragIndex = null;
        cards.forEach(function (card) {
            card.addEventListener('dragstart', function (e) {
                dragIndex = parseInt(card.getAttribute('data-step-index'), 10);
                card.style.opacity = '0.5';
                if (e.dataTransfer) { e.dataTransfer.effectAllowed = 'move'; }
            });
            card.addEventListener('dragend', function () { card.style.opacity = ''; });
            card.addEventListener('dragover', function (e) { e.preventDefault(); });
            card.addEventListener('drop', function (e) {
                e.preventDefault();
                if (dragIndex === null) return;
                var toIndex = parseInt(card.getAttribute('data-step-index'), 10);
                var stepId = cards[dragIndex].getAttribute('data-step-id');
                var from = dragIndex;
                dragIndex = null;
                if (from === toIndex) return;
                var direction = toIndex > from ? 'down' : 'up';
                var swaps = Math.abs(toIndex - from);
                var action = document.querySelector('form[action*="/steps"]');
                var url = action ? action.getAttribute('action') : window.location.pathname;
                var chain = Promise.resolve();
                for (var i = 0; i < swaps; i++) {
                    chain = chain.then(function () {
                        var body = new URLSearchParams();
                        body.set('csrf_token', token);
                        body.set('action', 'reorder');
                        body.set('step_id', stepId);
                        body.set('direction', direction);
                        return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString(), credentials: 'same-origin' });
                    });
                }
                chain.then(function () { window.location.reload(); }).catch(function () { window.location.reload(); });
            });
        });
    })();
    </script>
    <?php endif; ?>
</div>
