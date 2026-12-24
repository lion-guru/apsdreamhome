<?php
/** AI Employee Desk — roster, queue, stats */
$employees = $employees ?? [];
$stats = $stats ?? ['total' => 0, 'pending' => 0, 'awaiting_approval' => 0, 'done' => 0, 'failed' => 0];
$queue = $queue ?? [];
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$csrf = $_SESSION['csrf_token'] ?? '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-robot me-2 text-primary"></i>AI Employee Desk</h4>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card h-100"><div class="card-body text-center">
            <h3><?= (int)($stats['total'] ?? 0) ?></h3><small class="text-muted">Tasks total</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100 border-warning"><div class="card-body text-center">
            <h3><?= (int)($stats['pending'] ?? 0) ?></h3><small class="text-muted">Pending</small>
            <?php if (!empty($stats['awaiting_approval'])): ?><div><small class="text-warning"><?= (int)$stats['awaiting_approval'] ?> awaiting approval</small></div><?php endif; ?>
            <?php if (!empty($oldest_pending_days)): ?><div><small class="text-danger"><i class="fas fa-hourglass-half me-1"></i>Oldest pending: <?= (int)$oldest_pending_days ?> days</small></div><?php endif; ?>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100 border-success"><div class="card-body text-center">
            <h3><?= (int)($stats['done'] ?? 0) ?></h3><small class="text-muted">Done</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100 border-danger"><div class="card-body text-center">
            <h3><?= (int)($stats['failed'] ?? 0) ?></h3><small class="text-muted">Failed</small>
        </div></div></div>
    </div>

    <div class="card mb-4"><div class="card-header fw-bold">Employees</div>
        <div class="table-responsive"><table class="table table-hover mb-0 aps-mcards">
            <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Workload</th><th scope="col">Last active</th><th scope="col">Task types</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($employees as $e): ?>
                <tr>
                    <td class="fw-bold" data-label="Name"><?= htmlspecialchars($e['name'] ?? '') ?></td>
                    <td data-label="Role"><?= htmlspecialchars($e['role'] ?? '') ?></td>
                    <td data-label="Status"><span class="badge bg-<?= ($e['status'] ?? '') === 'active' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($e['status'] ?? '') ?></span></td>
                    <td data-label="Workload"><?= (int)($e['workload'] ?? 0) ?></td>
                    <td data-label="Last active"><?= htmlspecialchars($e['last_active'] ?? '-') ?></td>
                    <td data-label="Task types">
                        <?php
                        $scope = json_decode((string)($e['scope'] ?? ''), true);
                        $enabledTypes = (is_array($scope) && isset($scope['enabled_task_types']) && is_array($scope['enabled_task_types']) && $scope['enabled_task_types'] !== []) ? $scope['enabled_task_types'] : null;
                        $typeLabels = ['qualify_lead' => 'Qualify lead', 'followup_draft' => 'Follow-up draft', 'notify_stale' => 'Notify stale', 'handoff' => 'Handoff', 'social_draft' => 'Social content drafts', '*_report' => 'Analyst reports'];
                        ?>
                        <?php if ($enabledTypes === null): ?>
                            <span class="badge bg-primary">All types</span> <small class="text-muted">unrestricted</small>
                        <?php else: foreach ($enabledTypes as $et): ?>
                            <span class="badge bg-info text-dark"><?= htmlspecialchars($typeLabels[$et] ?? $et) ?></span>
                        <?php endforeach; endif; ?>
                        <details class="mt-1"><summary><small>Configure</small></summary>
                            <form method="POST" action="<?= $base ?>/admin/ai-employee/<?= (int)$e['id'] ?>/task-types" class="mt-1">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <?php foreach ($typeLabels as $tv => $tl): ?>
                                    <label class="d-block small"><input type="checkbox" name="task_types[]" value="<?= htmlspecialchars($tv) ?>" <?= ($enabledTypes !== null && in_array($tv, $enabledTypes, true)) ? 'checked' : '' ?>> <?= htmlspecialchars($tl) ?> <code><?= htmlspecialchars($tv) ?></code></label>
                                <?php endforeach; ?>
                                <small class="text-muted d-block">Tick only the types this employee may accept. No boxes ticked = all types allowed.</small>
                                <button class="btn btn-sm btn-outline-primary mt-1" type="submit">Save task types</button>
                            </form>
                        </details>
                    </td>
                    <td class="d-flex gap-1" data-label="Actions">
                        <form method="POST" action="<?= $base ?>/admin/ai-employee/<?= (int)$e['id'] ?>/status">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="status" value="<?= ($e['status'] ?? '') === 'active' ? 'paused' : 'active' ?>">
                            <button class="btn btn-sm btn-outline-primary" type="submit"><?= ($e['status'] ?? '') === 'active' ? 'Pause' : 'Activate' ?></button>
                        </form>
                        <form method="POST" action="<?= $base ?>/admin/ai-employee/<?= (int)$e['id'] ?>/run">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button class="btn btn-sm btn-success" type="submit" <?= ($e['status'] ?? '') !== 'active' ? 'disabled' : '' ?><?= ($e['status'] ?? '') !== 'active' ? ' title="Employee is paused — activate to run tasks"' : '' ?>>Run next</button>
                        </form>
                        <?php if (in_array($e['role'] ?? '', ['ceo_analyst', 'cto_analyst', 'cfo_analyst', 'coo_analyst'], true)): ?>
                            <form method="POST" action="<?= $base ?>/admin/ai-employee/<?= (int)$e['id'] ?>/run-report">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button class="btn btn-sm btn-outline-info" type="submit" title="Queue a snapshot report" <?= ($e['status'] ?? '') !== 'active' ? 'disabled' : '' ?>>Report</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($employees)): ?>
                <tr><td colspan="7" class="text-center text-muted">No AI employees seeded yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

    <div class="card mb-4"><div class="card-header fw-bold">Enqueue Lead Task</div><div class="card-body">
        <form method="POST" action="<?= $base ?>/admin/ai-employee/enqueue-lead" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3">
                <label class="form-label">Employee</label>
                <select aria-label="Employee id" name="employee_id" class="form-select" required>
                    <?php foreach ($employees as $e): ?>
                        <option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['name'] . ' — ' . ($e['role'] ?? 'agent')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Task</label>
                <select aria-label="Type" name="type" class="form-select">
                    <option value="qualify_lead">Qualify lead (AI note)</option>
                    <option value="followup_draft">Draft follow-up (AI msg)</option>
                    <option value="notify_stale">Notify stale lead owner</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Lead ID</label>
                <input aria-label="Lead id" type="number" name="lead_id" class="form-control" required min="1">
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Queue task</button></div>
        </form>
    </div></div>

    <div class="card"><div class="card-header fw-bold">Task Queue</div>
        <div class="table-responsive"><table class="table table-hover mb-0 aps-mcards">
            <thead><tr><th scope="col">#</th><th scope="col">Employee</th><th scope="col">Type</th><th scope="col">Lead</th><th scope="col">Status</th><th scope="col">Created</th><th scope="col">Approval</th><th scope="col">Result</th></tr></thead>
            <tbody>
            <?php $empNames = []; foreach ($employees as $e) { $empNames[(int)$e['id']] = $e['name'] ?? ''; } ?>
            <?php foreach ($queue as $q): ?>
                <tr>
                    <td><?= (int)$q['id'] ?></td>
                    <td data-label="Employee"><?= htmlspecialchars($empNames[(int)$q['employee_id']] ?? ('#' . (int)$q['employee_id'])) ?></td>
                    <td data-label="Type"><?= htmlspecialchars($q['type'] ?? '') ?></td>
                    <td data-label="Lead">
                        <?php if (!empty($q['lead_id'])): ?>
                            <a href="<?= $base ?>/admin/leads/<?= (int)$q['lead_id'] ?>">#<?= (int)$q['lead_id'] ?></a>
                            <?php if (!empty($q['lead_name'])): ?><div class="small text-muted"><?= htmlspecialchars((string)$q['lead_name']) ?></div><?php endif; ?>
                            <?php if (!empty($q['lead_phone'])): ?><div class="small text-muted"><?= htmlspecialchars((string)$q['lead_phone']) ?></div><?php endif; ?>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td data-label="Status"><span class="badge bg-<?= in_array($q['status'], ['done']) ? 'success' : ($q['status'] === 'failed' ? 'danger' : 'warning') ?>"><?= htmlspecialchars($q['status'] ?? '') ?></span></td>
                    <td data-label="Created"><?= htmlspecialchars($q['created_at'] ?? '') ?></td>
                    <td data-label="Approval">
                    <?php $appr = (json_decode((string)($q['payload'] ?? ''), true) ?: [])['_approval'] ?? null; ?>
                    <?php if (($q['status'] ?? '') === 'pending' && !empty($appr['required']) && ($appr['status'] ?? '') === 'pending'): ?>
                        <span class="badge bg-warning text-dark">awaiting approval</span>
                        <div class="d-flex gap-1 mt-1">
                            <form method="POST" action="<?= $base ?>/admin/ai-employee/task/<?= (int)$q['id'] ?>/approve"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><button class="btn btn-sm btn-success" type="submit">Approve</button></form>
                            <form method="POST" action="<?= $base ?>/admin/ai-employee/task/<?= (int)$q['id'] ?>/reject"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
                        </div>
                    <?php elseif (!empty($appr['required'])): ?>
                        <span class="badge bg-<?= ($appr['status'] ?? '') === 'approved' ? 'success' : 'secondary' ?>"><?= htmlspecialchars((string)($appr['status'] ?? '')) ?><?= !empty($appr['by']) ? ' by #' . (int)$appr['by'] : '' ?></span>
                    <?php elseif (($q['status'] ?? '') === 'failed'): ?>
                        <form method="POST" action="<?= $base ?>/admin/ai-employee/task/<?= (int)$q['id'] ?>/retry"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><button class="btn btn-sm btn-outline-warning" type="submit">Retry</button></form>
                    <?php else: ?>
                        <span class="text-muted">—</span>
                    <?php endif; ?>
                    </td>
                    <td data-label="Result">
                    <?php
                        $rawResult = (string) ($q['result'] ?? '');
                        $res = json_decode($rawResult, true);
                        $draftText = '';
                        $draftLabel = '';
                        $draftPhone = '';
                        $isMessageDraft = false;
                        if (is_array($res)) {
                            if (!empty($res['message'])) {
                                $draftText = (string) $res['message'];
                                $draftLabel = 'WhatsApp follow-up draft (not sent)';
                                $isMessageDraft = true;
                            } elseif (!empty($res['note'])) {
                                $draftText = (string) $res['note'];
                                $draftLabel = 'Qualification note';
                            } elseif (!empty($res['draft'])) {
                                $draftText = (string) $res['draft'];
                                $draftLabel = 'Payment reminder draft (not sent)';
                                $isMessageDraft = true;
                            } elseif (!empty($res['reason'])) {
                                $draftText = (string) $res['reason'];
                                $draftLabel = 'Outcome';
                            }
                            $phoneSource = !empty($res['phone']) ? (string) $res['phone'] : (string) ($q['lead_phone'] ?? '');
                            if ($phoneSource !== '') {
                                $draftPhone = preg_replace('/\D+/', '', $phoneSource);
                                if (strlen($draftPhone) === 10) {
                                    $draftPhone = '91' . $draftPhone;
                                }
                            }
                        } else {
                            $phoneSource = (string) ($q['lead_phone'] ?? '');
                            if ($phoneSource !== '') {
                                $draftPhone = preg_replace('/\D+/', '', $phoneSource);
                                if (strlen($draftPhone) === 10) {
                                    $draftPhone = '91' . $draftPhone;
                                }
                            }
                        }
                        $summaryText = (string) preg_replace('/\s+/u', ' ', trim($draftText !== '' ? $draftText : $rawResult));
                        $waUrl = ($isMessageDraft && $draftText !== '' && $draftPhone !== '')
                            ? 'https://wa.me/' . rawurlencode($draftPhone) . '?text=' . rawurlencode($draftText)
                            : '';
                        $copyId = 'ai-draft-' . (int) ($q['id'] ?? 0);
                    ?>
                        <details>
                            <summary><small><?= htmlspecialchars(mb_substr($summaryText, 0, 90)) ?></small></summary>
                            <?php if ($draftText !== ''): ?>
                                <div class="mt-1 small">
                                    <span class="badge bg-info text-dark"><?= htmlspecialchars($draftLabel) ?></span>
                                    <div id="<?= htmlspecialchars($copyId) ?>" class="p-2 mt-1 border rounded bg-light" style="white-space:pre-wrap;word-break:break-word;max-width:420px"><?= htmlspecialchars($draftText) ?></div>
                                    <div class="d-flex gap-1 mt-1 flex-wrap">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-copy-target="<?= htmlspecialchars($copyId) ?>">Copy</button>
                                        <?php if ($waUrl !== ''): ?>
                                            <a class="btn btn-outline-success btn-sm" href="<?= htmlspecialchars($waUrl) ?>" target="_blank" rel="noopener">Open WhatsApp compose</a>
                                        <?php endif; ?>
                                        <?php if (!empty($q['lead_id'])): ?>
                                            <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>/admin/leads/<?= (int) $q['lead_id'] ?>">Open lead</a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($waUrl !== ''): ?><small class="text-muted d-block mt-1">WhatsApp opens with the draft pre-filled — you review and send.</small><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (empty($draftText) && !empty($q['lead_id'])): ?>
                                <div class="mt-1"><a class="btn btn-outline-primary btn-sm" href="<?= $base ?>/admin/leads/<?= (int) $q['lead_id'] ?>">Open lead</a></div>
                            <?php endif; ?>
                            <details class="mt-1"><summary><small>Raw JSON</small></summary><small class="text-muted d-block mt-1" style="white-space:normal;word-break:break-word"><?= htmlspecialchars($rawResult) ?></small></details>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($queue)): ?>
                <tr><td colspan="8" class="text-center text-muted">Queue empty — enqueue a lead task.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>
</div>
<script>
document.addEventListener('click', function (e) {
  var btn = e.target.closest('[data-copy-target]');
  if (!btn) return;
  var el = document.getElementById(btn.getAttribute('data-copy-target') || '');
  if (!el) return;
  var text = el.innerText || el.textContent || '';
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(function () {
      btn.textContent = 'Copied';
      setTimeout(function () { btn.textContent = 'Copy'; }, 1200);
    }).catch(function () { window.prompt('Copy draft:', text); });
  } else {
    window.prompt('Copy draft:', text);
  }
});
</script>
