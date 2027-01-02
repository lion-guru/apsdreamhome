<?php
$pageTitle = $page_title ?? 'Commission Payouts';
$base = $base ?? (defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/'));
$approved = $approved_commissions ?? [];
$history = $payout_history ?? [];
$pendingCount = count($approved);
$totalAmount = array_sum(array_column($approved, 'amount'));
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-money-bill-wave me-2 text-success"></i>Manual Commission Payout (UTR)</h1>
        <a href="<?= htmlspecialchars($base) ?>/admin/commission" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>

    <div class="alert alert-info d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div><strong>Canonical rule:</strong> mark commission paid only after manual bank/UPI transfer is done. UTR/reference is required and will be recorded in payout audit trail.</div>
        <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($base) ?>/admin/payout-batches"><i class="fas fa-layer-group me-1"></i>Open Payout Batches</a>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-left-primary shadow h-100 py-2"><div class="card-body aps-cp-card-body">
                <div class="text-xs fw-bold text-primary text-uppercase mb-1">Approved (Payable)</div>
                <div class="h5 mb-0 fw-bold"><?= number_format($pendingCount) ?></div>
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="card border-left-success shadow h-100 py-2"><div class="card-body aps-cp-card-body">
                <div class="text-xs fw-bold text-success text-uppercase mb-1">Total Payable Amount</div>
                <div class="h5 mb-0 fw-bold">₹<?= number_format((float)$totalAmount, 2) ?></div>
            </div></div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-primary">Approved Commissions</h6>
            <button type="button" class="btn btn-success btn-sm" id="btnMarkPaid" <?= $pendingCount < 1 ? 'disabled' : '' ?>><i class="fas fa-check me-1"></i>Mark Selected Paid (UTR)</button>
        </div>
        <div class="card-body aps-cp-card-body">
            <?php if ($pendingCount < 1): ?>
                <p class="text-muted text-center py-4 mb-0">No approved commissions pending payout.</p>
            <?php else: ?>
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Payout Method</label>
                        <select id="payoutMethod" class="form-select" aria-label="Payout method">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="upi">UPI</option>
                            <option value="cash">Cash</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">UTR / Reference (required)</label>
                        <input id="paymentRef" type="text" class="form-control" placeholder="Enter bank UTR / transaction reference" aria-label="Payment reference">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead><tr>
                            <th scope="col"><input type="checkbox" id="selectAll" class="form-check-input" aria-label="Select all"></th>
                            <th>Associate</th><th>Amount</th><th>Type</th><th>Approved</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($approved as $c): ?>
                            <tr>
                                <td><input type="checkbox" class="form-check-input payout-check" value="<?= (int)($c['id'] ?? 0) ?>" data-amount="<?= (float)($c['amount'] ?? 0) ?>" aria-label="Select commission"></td>
                                <td><?= htmlspecialchars((string)($c['associate_name'] ?? '')) ?><div class="small text-muted"><?= htmlspecialchars((string)($c['associate_email'] ?? '')) ?></div></td>
                                <td><strong>₹<?= number_format((float)($c['amount'] ?? 0), 2) ?></strong></td>
                                <td><?= htmlspecialchars((string)($c['commission_type'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)($c['approved_at'] ?? $c['created_at'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div id="selectedInfo" class="small text-muted"></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-header py-3"><h6 class="m-0 fw-bold text-primary">Recent Paid Payouts</h6></div>
        <div class="card-body aps-cp-card-body">
            <?php if (empty($history)): ?>
                <p class="text-muted mb-0">No payout history.</p>
            <?php else: ?>
                <div class="table-responsive"><table class="table table-sm">
                    <thead><tr><th>Associate</th><th>Amount</th><th>Paid At</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($h['associate_name'] ?? '')) ?></td>
                            <td>₹<?= number_format((float)($h['amount'] ?? 0), 2) ?></td>
                            <td><?= htmlspecialchars((string)($h['payout_date'] ?? '')) ?></td>
                            <td><span class="badge bg-success">Paid</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
(function(){
  const checks=[...document.querySelectorAll('.payout-check')];
  const selectAll=document.getElementById('selectAll');
  const btn=document.getElementById('btnMarkPaid');
  const info=document.getElementById('selectedInfo');
  function refresh(){
    const sel=checks.filter(c=>c.checked);
    const total=sel.reduce((s,c)=>s+parseFloat(c.dataset.amount||'0'),0);
    if(info) info.textContent = sel.length ? `${sel.length} selected — ₹${total.toLocaleString('en-IN')}` : '';
    if(btn) btn.disabled = sel.length===0;
  }
  selectAll?.addEventListener('change', ()=>{ checks.forEach(c=>c.checked=selectAll.checked); refresh(); });
  checks.forEach(c=>c.addEventListener('change', refresh));
  btn?.addEventListener('click', async ()=>{
    const ids=checks.filter(c=>c.checked).map(c=>c.value);
    const ref=(document.getElementById('paymentRef')?.value||'').trim();
    const method=(document.getElementById('payoutMethod')?.value||'bank_transfer');
    if(!ids.length) return;
    if(!ref){ alert('UTR/reference is required.'); return; }
    if(!confirm(`Mark ${ids.length} commission(s) as paid with UTR/reference "${ref}"?`)) return;
    const params=new URLSearchParams();
    ids.forEach(id=>params.append('commission_ids[]', id));
    params.append('payout_method', method);
    params.append('payment_ref', ref);
    params.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>');
    btn.disabled=true;
    try{
      const r=await fetch('<?php echo htmlspecialchars($base) ?>/admin/commission/payout', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'}, body:params.toString()});
      const data=await r.json();
      if(data.success){ location.reload(); } else { alert(data.message || 'Failed'); btn.disabled=false; }
    }catch(e){ alert('Network/server error'); btn.disabled=false; }
  });
})();
</script>
