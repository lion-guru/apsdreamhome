<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$balance = (float)($balance ?? 0);
$csrf = htmlspecialchars((string)($csrf_token ?? ($_SESSION['csrf_token'] ?? '')), ENT_QUOTES, 'UTF-8');
$rzKey = htmlspecialchars((string)($razorpay_key_id ?? ''), ENT_QUOTES, 'UTF-8');
$rzConfigured = !empty($razorpay_configured);
$pendingTopups = is_array($pendingTopups ?? null) ? $pendingTopups : [];
$recentTopups = is_array($recentTopups ?? null) ? $recentTopups : [];
$companyUpi = is_array($companyUpi ?? null) ? $companyUpi : null;
$companyBank = is_array($companyBank ?? null) ? $companyBank : null;
$upiId = $companyUpi['upi_id'] ?? (\App\Services\PaymentAccountConfig::upiId());
$upiName = $companyUpi['merchant_name'] ?? (\App\Services\PaymentAccountConfig::upiDisplayName());
$upiUri = 'upi://pay?pa=' . rawurlencode((string)$upiId) . '&pn=' . rawurlencode((string)$upiName) . '&cu=INR';
$qrSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=' . rawurlencode($upiUri);
$bankName = $companyBank['bank_name'] ?? '';
$bankAccountName = $companyBank['account_name'] ?? '';
$bankAccountNo = $companyBank['account_number'] ?? '';
$bankIfsc = $companyBank['ifsc'] ?? '';
$bankBranch = $companyBank['branch'] ?? '';
$hasBank = ($bankName !== '' || $bankAccountNo !== '');
?>
<div class="container py-4" style="max-width:980px">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h3 class="mb-1"><i class="fas fa-wallet me-2 text-success"></i>Wallet Top-up</h3>
      <div class="text-muted">Current balance: <strong>₹<?= number_format($balance, 2) ?></strong></div>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base . (($_SESSION['role'] ?? '') === 'associate' ? '/associate/wallet' : '/wallet') ?>">Back to Wallet</a>
  </div>

  <div id="topupMsg" class="alert d-none" role="alert"></div>

  <div class="alert alert-info border-0 shadow-sm">
    <div class="fw-semibold mb-1"><i class="fas fa-info-circle me-1"></i>Kaise kaam karta hai</div>
    <ol class="mb-0 ps-3 small">
      <li>Neeche diye company UPI/Bank account me QR scan ya transfer karein.</li>
      <li>Payment ke baad isi page par <strong>UTR / Transaction reference</strong> aur (optional) screenshot submit karein.</li>
      <li>Request <strong>Pending</strong> rahegi. Admin/Accounts verification ke baad hi wallet balance credit hoga.</li>
      <li>Razorpay option use karne par verified payment auto-credit hota hai.</li>
    </ol>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-header bg-white"><strong><i class="fas fa-qrcode me-2 text-success"></i>Pay to Company Account (QR / Bank)</strong></div>
        <div class="card-body">
          <div class="border rounded-3 p-3 mb-3 bg-light">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
              <div>
                <div class="small text-muted text-uppercase fw-bold">Company UPI ID</div>
                <div class="fs-6 fw-semibold text-break" id="companyUpiId"><?= htmlspecialchars((string)$upiId, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="small text-muted"><?= htmlspecialchars((string)$upiName, ENT_QUOTES, 'UTF-8') ?></div>
              </div>
              <button type="button" class="btn btn-outline-success btn-sm" onclick="copyUpiId()"><i class="fas fa-copy me-1"></i>Copy UPI</button>
            </div>
            <div class="mt-3 d-flex gap-3 align-items-center flex-wrap">
              <img src="<?= htmlspecialchars($qrSrc, ENT_QUOTES, 'UTF-8') ?>" alt="UPI QR code" width="180" height="180" class="rounded border bg-white p-1" loading="lazy">
              <div class="small text-muted">
                <div class="fw-semibold text-dark mb-1">QR scan karein</div>
                <div>PhonePe / GPay / Paytm / kisi bhi UPI app se scan karke payment karein.</div>
                <a class="btn btn-sm btn-success mt-2" href="<?= htmlspecialchars($upiUri, ENT_QUOTES, 'UTF-8') ?>">Open UPI App</a>
              </div>
            </div>
          </div>

          <div class="border rounded-3 p-3 bg-white">
            <div class="small text-muted text-uppercase fw-bold mb-2">Bank Transfer Details</div>
            <?php if ($hasBank): ?>
              <div class="row g-2 small">
                <div class="col-5 text-muted">Account Name</div><div class="col-7 fw-semibold text-break"><?= htmlspecialchars((string)$bankAccountName, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="col-5 text-muted">Bank</div><div class="col-7 fw-semibold"><?= htmlspecialchars((string)$bankName, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="col-5 text-muted">Account No.</div><div class="col-7 fw-semibold text-break"><?= htmlspecialchars((string)$bankAccountNo, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="col-5 text-muted">IFSC</div><div class="col-7 fw-semibold"><?= htmlspecialchars((string)$bankIfsc, ENT_QUOTES, 'UTF-8') ?></div>
                <?php if ($bankBranch !== ''): ?><div class="col-5 text-muted">Branch</div><div class="col-7 fw-semibold"><?= htmlspecialchars((string)$bankBranch, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
              </div>
            <?php else: ?>
              <div class="text-muted small">Bank details configured nahi hain. Accounts desk / admin se company bank details confirm karein, phir transfer karke UTR submit karein.</div>
            <?php endif; ?>
          </div>

          <div class="small text-muted mt-3">
            <i class="fas fa-shield-alt me-1 text-success"></i>Payment company account me bhejne ke baad hi UTR submit karein. Galat/fake UTR par request reject ho sakti hai.
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white"><strong>Option A: Submit Deposit Request (Admin verification)</strong></div>
        <div class="card-body">
          <p class="small text-muted mb-3">Payment karne ke baad details bharein. UTR/Ref number se admin/accounts verify karega, phir wallet credit hoga.</p>
          <form id="manualTopupForm" enctype="multipart/form-data" onsubmit="event.preventDefault(); submitManualTopup();">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <label class="form-label">Amount (₹) <span class="text-danger">*</span></label>
            <input type="number" name="amount" min="1" step="1" max="500000" class="form-control mb-2" required placeholder="e.g. 51000">
            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
            <select name="payment_method" id="manualMethod" class="form-select mb-2" onchange="toggleUtrRequired()">
              <option value="upi">UPI / QR Scan</option>
              <option value="bank_transfer">Bank Transfer (NEFT/RTGS/IMPS)</option>
              <option value="cash">Cash</option>
              <option value="cheque">Cheque</option>
            </select>
            <label class="form-label">UTR / Transaction Reference No. <span class="text-danger" id="utrReqMark">*</span></label>
            <input type="text" name="utr_number" id="manualUtr" maxlength="100" class="form-control mb-2" placeholder="UPI UTR / bank ref / cheque no." required>
            <div class="form-text mb-2" id="utrHelp">UPI/Bank transfer ke liye UTR zaroori hai. Ye admin verification me use hoga.</div>
            <label class="form-label">Payment Screenshot / Proof (optional)</label>
            <input type="file" name="payment_proof" id="manualProof" class="form-control mb-3" accept="image/jpeg,image/png,image/webp,application/pdf">
            <div class="form-text mb-3">JPG/PNG/WEBP/PDF, max 5 MB. Screenshot dene se approval fast hota hai.</div>
            <button type="submit" class="btn btn-success w-100" id="manualTopupBtn"><i class="fas fa-paper-plane me-1"></i>Submit Deposit Request</button>
          </form>
        </div>
      </div>

      <div class="card shadow-sm border-0">
        <div class="card-header bg-white"><strong>Option B: Pay Online (Razorpay - verified)</strong></div>
        <div class="card-body">
          <p class="small text-muted">Gateway se pay karein. Signature verify hone ke baad hi wallet credit hoga (auto/idempotent).</p>
          <?php if (!$rzConfigured): ?>
            <div class="alert alert-warning small mb-0">Razorpay configured nahi hai. Admin se gateway config karwayein ya Option A use karein.</div>
          <?php else: ?>
            <label class="form-label">Amount (₹)</label>
            <input type="number" min="1" step="1" max="500000" class="form-control mb-3" id="rzAmount" placeholder="Enter amount">
            <button type="button" class="btn btn-primary w-100" id="rzPayBtn" onclick="startRazorpayTopup()">
              <i class="fas fa-lock me-1"></i>Pay Securely via Razorpay
            </button>
            <div class="small text-muted mt-2">Wallet credit only after server-side signature verification.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm border-0 mt-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
      <strong><i class="fas fa-clock me-2 text-warning"></i>My Deposit Requests</strong>
      <span class="small text-muted">Pending requests admin/accounts verify karte hain</span>
    </div>
    <div class="card-body p-0">
      <?php if (empty($recentTopups)): ?>
        <div class="p-4 text-center text-muted small">Abhi koi deposit request nahi hai.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm mb-0 align-middle">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentTopups as $t): ?>
                <?php
                  $st = strtolower((string)($t['status'] ?? 'pending'));
                  $badge = 'bg-secondary';
                  $label = ucfirst($st);
                  if ($st === 'pending') { $badge = 'bg-warning text-dark'; $label = 'Pending verification'; }
                  elseif ($st === 'completed') { $badge = 'bg-success'; $label = 'Approved / Credited'; }
                  elseif ($st === 'failed') { $badge = 'bg-danger'; $label = 'Rejected / Failed'; }
                  elseif ($st === 'cancelled') { $badge = 'bg-secondary'; $label = 'Cancelled'; }
                ?>
                <tr>
                  <td class="small"><?= htmlspecialchars(date('d M Y, h:i A', strtotime((string)($t['created_at'] ?? 'now')))) ?></td>
                  <td class="fw-semibold">₹<?= number_format((float)($t['amount'] ?? 0), 2) ?></td>
                  <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($label) ?></span></td>
                  <td class="small text-muted text-break" style="max-width:420px">
                    <?php
                      $desc = (string)($t['description'] ?? '');
                      $hasProof = (bool)preg_match('/\|\s*Proof:\s*[^|]+/', $desc);
                      $descShown = trim(preg_replace('/\|\s*Proof:\s*[^|]+/', '', $desc));
                    ?>
                    <div><?= htmlspecialchars($descShown) ?></div>
                    <?php if ($hasProof): ?><span class="badge bg-light text-dark border mt-1"><i class="fas fa-paperclip me-1"></i>Proof attached</span><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function showTopupMsg(type, msg){ const el=document.getElementById('topupMsg'); el.className='alert alert-'+type; el.textContent=msg; el.classList.remove('d-none'); window.scrollTo({top:0,behavior:'smooth'}); }
function copyUpiId(){
  const v=document.getElementById('companyUpiId')?.textContent?.trim()||'';
  if(!v) return;
  navigator.clipboard?.writeText(v).then(()=>showTopupMsg('success','UPI ID copied: '+v)).catch(()=>{
    const ta=document.createElement('textarea'); ta.value=v; document.body.appendChild(ta); ta.select(); try{document.execCommand('copy'); showTopupMsg('success','UPI ID copied: '+v);}catch(e){showTopupMsg('warning','Copy failed. UPI ID: '+v);} ta.remove();
  });
}
function toggleUtrRequired(){
  const method=document.getElementById('manualMethod').value;
  const utr=document.getElementById('manualUtr');
  const mark=document.getElementById('utrReqMark');
  const help=document.getElementById('utrHelp');
  const needs = (method==='upi' || method==='bank_transfer');
  utr.required = needs;
  mark.style.display = needs ? '' : 'none';
  help.textContent = needs ? 'UPI/Bank transfer ke liye UTR zaroori hai. Ye admin verification me use hoga.' : 'Cash/Cheque ke liye reference optional hai (receipt/cheque no. ho to daalein).';
}
toggleUtrRequired();
function submitManualTopup(){
  const form=document.getElementById('manualTopupForm'); if(!form.reportValidity()) return;
  const btn=document.getElementById('manualTopupBtn'); btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner fa-spin me-1"></i>Submitting...';
  const fd=new FormData(form);
  fetch('<?= $base ?>/wallet/topup', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:fd})
    .then(async r=>{ let d; try{ d=await r.json(); } catch(e){ throw new Error('Invalid server response'); } return d; })
    .then(d=>{
      showTopupMsg(d.success?'success':'danger', d.message || (d.success?'Submitted':'Failed'));
      if(d.success){ form.reset(); toggleUtrRequired(); setTimeout(()=>window.location.reload(), 1200); }
    }).catch((e)=>showTopupMsg('danger', e && e.message ? e.message : 'Request failed. Please try again.'))
    .finally(()=>{ btn.disabled=false; btn.innerHTML='<i class="fas fa-paper-plane me-1"></i>Submit Deposit Request'; });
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
