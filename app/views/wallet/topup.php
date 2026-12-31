<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$balance = (float)($balance ?? 0);
$csrf = htmlspecialchars((string)($csrf_token ?? ($_SESSION['csrf_token'] ?? '')), ENT_QUOTES, 'UTF-8');
$rzKey = htmlspecialchars((string)($razorpay_key_id ?? ''), ENT_QUOTES, 'UTF-8');
$rzConfigured = !empty($razorpay_configured);
?>
<div class="container py-4" style="max-width:900px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="mb-1"><i class="fas fa-wallet me-2 text-success"></i>Wallet Top-up</h3>
      <div class="text-muted">Current balance: <strong>₹<?= number_format($balance, 2) ?></strong></div>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base . (($_SESSION['role'] ?? '') === 'associate' ? '/associate/wallet' : '/wallet') ?>">Back to Wallet</a>
  </div>

  <div id="topupMsg" class="alert d-none" role="alert"></div>

  <div class="row g-3">
    <div class="col-md-6">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-header bg-white"><strong>Option B: Pay Online (Razorpay - verified)</strong></div>
        <div class="card-body">
          <p class="small text-muted">Payment gateway se pay karein. Signature verify hone ke baad hi wallet credit hoga (auto/idempotent).</p>
          <?php if (!$rzConfigured): ?>
            <div class="alert alert-warning small mb-0">Razorpay configured nahi hai. Admin se gateway config karwayein ya Option A use karein.</div>
          <?php else: ?>
            <label class="form-label">Amount (₹)</label>
            <input type="number" min="1" step="1" max="500000" class="form-control mb-3" id="rzAmount" placeholder="Enter amount">
            <button type="button" class="btn btn-primary w-100" id="rzPayBtn" onclick="startRazorpayTopup()">
              <i class="fas fa-lock me-1"></i>Pay Securely via Razorpay
            </button>
            <div class="small text-muted mt-2">You will be charged only by Razorpay checkout; wallet credit happens only after server-side signature verification.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-header bg-white"><strong>Option A: Manual Deposit Request (Admin verification)</strong></div>
        <div class="card-body">
          <p class="small text-muted">UTR/reference submit karein. Ye request pending rahegi aur admin verification ke baad hi wallet credit hoga. Direct self-credit nahi hota.</p>
          <form id="manualTopupForm" onsubmit="event.preventDefault(); submitManualTopup();">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <label class="form-label">Amount (₹)</label>
            <input type="number" name="amount" min="1" step="1" max="500000" class="form-control mb-2" required>
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-select mb-2">
              <option value="upi">UPI</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="cash">Cash</option>
              <option value="cheque">Cheque</option>
            </select>
            <label class="form-label">UTR / Reference (optional)</label>
            <input type="text" name="utr_number" maxlength="100" class="form-control mb-3" placeholder="UTR / Ref no.">
            <button type="submit" class="btn btn-outline-success w-100" id="manualTopupBtn">Submit Deposit Request</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function showTopupMsg(type, msg){ const el=document.getElementById('topupMsg'); el.className='alert alert-'+type; el.textContent=msg; el.classList.remove('d-none'); window.scrollTo({top:0,behavior:'smooth'}); }
function submitManualTopup(){
  const form=document.getElementById('manualTopupForm'); if(!form.reportValidity()) return;
  const btn=document.getElementById('manualTopupBtn'); btn.disabled=true; btn.textContent='Submitting...';
  fetch('<?= $base ?>/wallet/topup', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:new URLSearchParams(new FormData(form))})
    .then(r=>r.json()).then(d=>{
      showTopupMsg(d.success?'success':'danger', d.message || (d.success?'Submitted':'Failed'));
      if(d.success){ form.reset(); }
    }).catch(()=>showTopupMsg('danger','Request failed. Please try again.'))
    .finally(()=>{ btn.disabled=false; btn.textContent='Submit Deposit Request'; });
}
async function startRazorpayTopup(){
  const amount = Number(document.getElementById('rzAmount').value || 0);
  if(!(amount > 0)){ showTopupMsg('warning','Enter a valid amount.'); return; }
  const btn=document.getElementById('rzPayBtn'); btn.disabled=true; btn.textContent='Creating order...';
  try {
    const res = await fetch('<?= $base ?>/wallet/topup/create-order', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({csrf_token:'<?= $csrf ?>', amount:String(amount)})});
    const d = await res.json();
    if(!d.success){ showTopupMsg('danger', d.message || 'Could not create payment order.'); return; }
    const options = {
      key: d.key_id,
      amount: d.amount_paise,
      currency: d.currency || 'INR',
      name: 'APS Dream Home',
      description: 'Wallet Top-up',
      order_id: d.order_id,
      prefill: {name: d.name || '', email: d.email || '', contact: d.phone || ''},
      notes: {purpose:'wallet_topup', wallet_tx_id: d.wallet_tx_id},
      handler: async function (response){
        showTopupMsg('info','Payment received. Verifying and crediting wallet...');
        const vr = await fetch('<?= $base ?>/wallet/topup/verify', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({
          csrf_token:'<?= $csrf ?>',
          razorpay_order_id: response.razorpay_order_id,
          razorpay_payment_id: response.razorpay_payment_id,
          razorpay_signature: response.razorpay_signature,
          wallet_tx_id: String(d.wallet_tx_id)
        })});
        const vd = await vr.json();
        if(vd.success){ showTopupMsg('success', vd.message + (vd.new_balance!==undefined ? (' New balance: ₹'+Number(vd.new_balance).toFixed(2)) : '')); setTimeout(()=>location.href='<?= $base . (($_SESSION['role'] ?? '') === 'associate' ? '/associate/wallet' : '/wallet') ?>', 1200); }
        else { showTopupMsg('danger', vd.message || 'Payment verification failed. If amount was deducted, contact admin with payment ID.'); }
      },
      modal: { ondismiss: function(){ showTopupMsg('warning','Payment cancelled. No wallet credit was made.'); } },
      theme: { color: '#198754' }
    };
    const rzp = new Razorpay(options);
    rzp.on('payment.failed', function(resp){ showTopupMsg('danger', (resp.error && resp.error.description) ? resp.error.description : 'Payment failed. No wallet credit was made.'); });
    rzp.open();
  } catch(e) {
    showTopupMsg('danger','Request failed. Please try again.');
  } finally {
    btn.disabled=false; btn.textContent='Pay Securely via Razorpay';
  }
}
</script>
