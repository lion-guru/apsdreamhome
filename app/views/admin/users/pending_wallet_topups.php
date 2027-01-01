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

<!-- Approve Topup Modal -->
<div class="modal fade" id="approveTopupModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title"><i class="fas fa-check-circle text-success me-2"></i>Approve Deposit / Top-up</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div id="approveTopupMsg" class="alert d-none mb-3"></div>
    <div class="small text-muted mb-2">Request: <strong id="approveTopupLabel"></strong></div>
    <input type="hidden" id="approveTopupUserId">
    <input type="hidden" id="approveTopupTxId">
    <div class="row g-2">
      <div class="col-md-6 mb-2"><label class="form-label small">Received Mode</label>
        <select id="approveTopupMode" class="form-select form-select-sm">
          <option value="">Auto-detect from request</option>
          <option value="cash">Cash</option>
          <option value="bank_transfer">Bank Transfer</option>
          <option value="upi">UPI</option>
          <option value="cheque">Cheque</option>
          <option value="online_gateway">Online Gateway</option>
        </select>
      </div>
      <div class="col-md-6 mb-2"><label class="form-label small">Bank/UTR/Cheque Ref</label><input id="approveTopupRef" class="form-control form-control-sm" placeholder="UTR / slip / cheque no"></div>
    </div>
    <div class="mb-2"><label class="form-label small">Deposited To / Cash Location</label><input id="approveTopupDepositedTo" class="form-control form-control-sm" placeholder="Company bank / cash drawer / teller"></div>
    <div class="mb-2"><label class="form-label small">Admin Note</label><input id="approveTopupNote" class="form-control form-control-sm" placeholder="Optional verification note"></div>
    <div class="alert alert-warning py-2 small mb-0">Approve karne par real wallet balance credit hoga. Ref/mode cashbook audit me jayega.</div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="button" class="btn btn-success" id="approveTopupBtn" onclick="submitApproveTopupAdmin()">Approve & Credit</button>
  </div>
</div></div></div>

<script>
function showTopupAdminMsg(type,msg){ const el=document.getElementById('topupAdminMsg'); el.className='alert alert-'+type; el.textContent=msg; el.classList.remove('d-none'); window.scrollTo({top:0,behavior:'smooth'}); }
function approveTopupAdmin(userId, txId, amount){
  document.getElementById('approveTopupUserId').value = userId;
  document.getElementById('approveTopupTxId').value = txId;
  document.getElementById('approveTopupLabel').textContent = '#' + txId + ' / user #' + userId + ' / ₹' + amount;
  document.getElementById('approveTopupMode').value = '';
  document.getElementById('approveTopupRef').value = '';
  document.getElementById('approveTopupDepositedTo').value = '';
  document.getElementById('approveTopupNote').value = '';
  const msg=document.getElementById('approveTopupMsg'); msg.className='alert d-none mb-3'; msg.textContent='';
  bootstrap.Modal.getOrCreateInstance(document.getElementById('approveTopupModal')).show();
}
function submitApproveTopupAdmin(){
  const userId = document.getElementById('approveTopupUserId').value;
  const txId = document.getElementById('approveTopupTxId').value;
  const mode = document.getElementById('approveTopupMode').value;
  const ref = document.getElementById('approveTopupRef').value.trim();
  const depositedTo = document.getElementById('approveTopupDepositedTo').value.trim();
  const note = document.getElementById('approveTopupNote').value.trim();
  if (['bank_transfer','upi','cheque','online_gateway'].includes(mode) && !ref) {
    const msg=document.getElementById('approveTopupMsg'); msg.className='alert alert-warning mb-3'; msg.textContent='Bank/UTR/cheque reference required for selected mode.'; return;
  }
  if (!confirm('Confirm: approve this deposit and credit wallet?')) return;
  const btn=document.getElementById('approveTopupBtn'); btn.disabled=true; btn.textContent='Processing...';
  fetch('<?= $base ?>/admin/users/' + userId + '/wallet/topup/' + txId + '/approve', {
    method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'},
    body:new URLSearchParams({csrf_token:'<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>', note: note || '', received_mode: mode, bank_ref: ref, deposited_to: depositedTo})
  }).then(r=>r.json()).then(d=>{
    showTopupAdminMsg(d.success?'success':'danger', d.message || d.error || (d.success?'Approved':'Failed'));
    if(d.success) setTimeout(()=>location.reload(), 700);
    else { btn.disabled=false; btn.textContent='Approve & Credit'; }
  }).catch(()=>{ showTopupAdminMsg('danger','Request failed'); btn.disabled=false; btn.textContent='Approve & Credit'; });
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
