<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$rows = $pendingTopups ?? [];
$csrf = $_SESSION['csrf_token'] ?? '';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1"><i class="fas fa-hourglass-half me-2 text-warning"></i>Pending Wallet Top-up Requests</h4>
        <div class="text-muted small">Manual deposit requests (Option A). Approve karne par hi wallet credit hoga. Gateway-verified payments (Option B) verify hote hi auto-credit ho jate hain.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= $base ?>/admin/withdrawals" class="btn btn-outline-secondary btn-sm"><i class="fas fa-money-bill-wave me-1"></i>Withdrawals</a>
        <a href="<?= $base ?>/admin/users" class="btn btn-outline-secondary btn-sm"><i class="fas fa-users me-1"></i>Users</a>
    </div>
</div>

<div id="topupAdminMsg" class="alert d-none" role="alert"></div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Pending requests (<?= count($rows) ?>)</span>
        <span class="badge bg-warning text-dark">Pending</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <div class="text-center py-5 text-muted">No pending top-up requests.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">User</th>
                        <th scope="col">Role</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Details</th>
                        <th scope="col" style="min-width:240px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <?php $uid = (int)($r['user_id'] ?? 0); $txId = (int)($r['id'] ?? 0); ?>
                    <tr id="topup-row-<?= $txId ?>">
                        <td><small><?= htmlspecialchars(date('M d, Y H:i', strtotime($r['created_at'] ?? 'now'))) ?></small></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars((string)($r['user_name'] ?? 'User #' . $uid)) ?></div>
                            <small class="text-muted"><?= htmlspecialchars((string)($r['user_phone'] ?? $r['user_email'] ?? '')) ?></small>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($r['user_role'] ?? '')) ?></span></td>
                        <td class="fw-bold text-success">?<?= number_format((float)($r['amount'] ?? 0), 2) ?></td>
                        <td style="max-width:420px">
                            <?php
                                $desc = (string)($r['description'] ?? '');
                                $proof = '';
                                if (preg_match('/\|\s*Proof:\s*([^|]+)/', $desc, $m)) {
                                    $proof = trim($m[1]);
                                }
                                $descShown = trim(preg_replace('/\|\s*Proof:\s*[^|]+/', '', $desc));
                            ?>
                            <small class="text-muted d-block"><?= htmlspecialchars($descShown) ?></small>
                            <?php if ($proof !== ''): ?>
                                <a class="small" href="<?= htmlspecialchars($base . '/' . ltrim($proof, '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                    <i class="fas fa-paperclip me-1"></i>View proof
                                </a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <button type="button" class="btn btn-sm btn-success" onclick="approveTopupAdmin(<?= $uid ?>, <?= $txId ?>, <?= json_encode((float)($r['amount'] ?? 0)) ?>)">Approve</button>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="rejectTopupAdmin(<?= $uid ?>, <?= $txId ?>)">Reject</button>
                                <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/admin/users/<?= $uid ?>/wallet">Wallet</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function showTopupAdminMsg(type,msg){ const el=document.getElementById('topupAdminMsg'); el.className='alert alert-'+type; el.textContent=msg; el.classList.remove('d-none'); window.scrollTo({top:0,behavior:'smooth'}); }
function approveTopupAdmin(userId, txId, amount){
  const note = prompt('Approve top-up request #' + txId + ' for ?' + amount + ' (user #' + userId + ')?\nOptional admin note:', '');
  if (note === null) return;
  if (!confirm('Confirm: credit ?' + amount + ' to user wallet?')) return;
  fetch('<?= $base ?>/admin/users/' + userId + '/wallet/topup/' + txId + '/approve', {
    method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'},
    body:new URLSearchParams({csrf_token:'<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>', note: note || ''})
  }).then(r=>r.json()).then(d=>{
    showTopupAdminMsg(d.success?'success':'danger', d.message || d.error || (d.success?'Approved':'Failed'));
    if(d.success) setTimeout(()=>location.reload(), 700);
  }).catch(()=>showTopupAdminMsg('danger','Request failed'));
}
function rejectTopupAdmin(userId, txId){
  const reason = prompt('Reject top-up request #' + txId + ' (user #' + userId + '). Reason required:', '');
  if (reason === null) return;
  if (!reason.trim()) { showTopupAdminMsg('warning','Rejection reason is required'); return; }
  if (!confirm('Reject this top-up request? No balance will be credited.')) return;
  fetch('<?= $base ?>/admin/users/' + userId + '/wallet/topup/' + txId + '/reject', {
    method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'},
    body:new URLSearchParams({csrf_token:'<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>', reason: reason.trim()})
  }).then(r=>r.json()).then(d=>{
    showTopupAdminMsg(d.success?'success':'danger', d.message || d.error || (d.success?'Rejected':'Failed'));
    if(d.success) setTimeout(()=>location.reload(), 700);
  }).catch(()=>showTopupAdminMsg('danger','Request failed'));
}
</script>
