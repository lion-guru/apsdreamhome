<?php
/** NRI investment desk — buyer self-service (FIRC + passport KYC). */
$bookings = $bookings ?? [];
$records = $records ?? [];
$flash_ok = $_SESSION['flash_success'] ?? '';
$flash_err = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
$e = function ($v) { return htmlspecialchars((string)($v ?? '')); };
$badge = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="fw-bold mb-1"><i class="fas fa-globe me-2"></i>My NRI Desk</h2>
                <p class="text-muted mb-0">FIRC + passport KYC for your cross-border investment (RBI/FEMA)</p>
            </div>
            <a href="<?= BASE_URL ?>/user/documents" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Documents</a>
        </div>

        <?php if ($flash_ok !== ''): ?><div class="alert alert-success"><?= $e($flash_ok) ?></div><?php endif; ?>
        <?php if ($flash_err !== ''): ?><div class="alert alert-danger"><?= $e($flash_err) ?></div><?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card shadow-sm"><div class="card-body">
                    <h5 class="fw-bold mb-3">Submit / Update Compliance</h5>
                    <?php if (empty($bookings)): ?>
                        <p class="text-muted">No bookings on your account yet.</p>
                    <?php else: ?>
                    <form method="POST" action="<?= BASE_URL ?>/user/nri-desk/save" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                        <div class="mb-2"><label class="form-label small">Booking *</label>
                            <select aria-label="Booking id" name="booking_id" class="form-select" required>
                                <?php foreach ($bookings as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= $e($b['booking_number'] ?? '') ?> — Plot <?= $e($b['plot_number'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6"><label class="form-label small">Country of residence *</label><input aria-label="Country of residence" type="text" name="country_of_residence" class="form-control" required maxlength="100" placeholder="e.g. UAE"></div>
                            <div class="col-md-6"><label class="form-label small">Passport number *</label><input aria-label="Passport number" type="text" name="passport_number" class="form-control" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label small">Visa type</label><input aria-label="Visa type" type="text" name="visa_type" class="form-control" maxlength="50" placeholder="e.g. Employment"></div>
                            <div class="col-md-6"><label class="form-label small">Bank account</label>
                                <select aria-label="Bank account type" name="bank_account_type" class="form-select"><option>NRE</option><option>NRO</option><option>FCNR</option></select>
                            </div>
                            <div class="col-12"><label class="form-label small">FIRC number (from your bank)</label><input aria-label="Firc number" type="text" name="firc_number" class="form-control" maxlength="100"></div>
                            <div class="col-md-6"><label class="form-label small">FIRC document (pdf/doc/txt ≤5MB)</label><input aria-label="Firc doc" type="file" name="firc_doc" class="form-control" accept=".pdf,.doc,.docx,.csv,.txt"></div>
                            <div class="col-md-6"><label class="form-label small">Passport scan (pdf/doc/txt ≤5MB)</label><input aria-label="Passport doc" type="file" name="passport_doc" class="form-control" accept=".pdf,.doc,.docx,.csv,.txt"></div>
                            <div class="col-12 form-check mt-2"><input aria-label="Fema declaration signed" type="checkbox" name="fema_declaration_signed" value="1" class="form-check-input" id="femaBox"><label class="form-check-label small" for="femaBox">I confirm, after checking with my bank (AD Category-I) / advisor, that these funds comply with FEMA for property purchase in India.</label>
                            <div class="form-text">Tick only after that bank/advisor check — this records your confirmation; it is not legal or FEMA advice from us. Desk verification covers documents received/matching only and is not FEMA clearance.</div></div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-paper-plane me-1"></i>Submit for Verification</button>
                    </form>
                    <?php endif; ?>
                </div></div>
            </div>
            <div class="col-lg-7">
                <h5 class="fw-bold mb-3">My Submissions</h5>
                <?php if (empty($records)): ?>
                    <div class="card border-0 bg-light"><div class="card-body text-center py-5">
                        <i class="fas fa-passport fa-3x text-muted mb-3"></i>
                        <h6 class="text-muted">No submissions yet</h6>
                    </div></div>
                <?php else: foreach ($records as $r): ?>
                    <div class="card shadow-sm mb-3"><div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong><?= $e($r['booking_number'] ?? '') ?> · <?= $e($r['country_of_residence'] ?? '') ?></strong>
                            <span class="badge bg-<?= $badge[$r['verification_status']] ?? 'secondary' ?>"><?= $e($r['verification_status'] ?? '') ?></span>
                        </div>
                        <div class="small text-muted mt-1"><?= $e($r['bank_account_type'] ?? '') ?> · FIRC <?= $e($r['firc_number'] ?? '—') ?> · FEMA <?= !empty($r['fema_declaration_signed']) ? 'signed' : 'pending' ?></div>
                    </div></div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100"><div class="card-body">
                    <h5 class="fw-bold mb-2"><i class="fas fa-clock me-2"></i>Live Clocks — IST &amp; Your Country</h5>
                    <p class="small text-muted">Shown from your browser clock only — nothing is sent to or stored by the server.</p>
                    <div class="mb-3">
                        <label for="nri-tz-select" class="form-label small">Your country / timezone</label>
                        <select id="nri-tz-select" class="form-select" aria-label="Your country timezone">
                            <option value="">My device timezone (auto-detected)</option>
                            <option value="Asia/Dubai">UAE — Dubai</option>
                            <option value="Asia/Qatar">Qatar — Doha</option>
                            <option value="Asia/Riyadh">Saudi Arabia — Riyadh</option>
                            <option value="Asia/Kuwait">Kuwait — Kuwait City</option>
                            <option value="Asia/Muscat">Oman — Muscat</option>
                            <option value="Asia/Bahrain">Bahrain — Manama</option>
                            <option value="Asia/Singapore">Singapore</option>
                            <option value="Asia/Kuala_Lumpur">Malaysia — Kuala Lumpur</option>
                            <option value="America/New_York">USA — Eastern (New York)</option>
                            <option value="America/Chicago">USA — Central (Chicago)</option>
                            <option value="America/Denver">USA — Mountain (Denver)</option>
                            <option value="America/Los_Angeles">USA — Pacific (Los Angeles)</option>
                            <option value="America/Toronto">Canada — Eastern (Toronto)</option>
                            <option value="America/Vancouver">Canada — Pacific (Vancouver)</option>
                            <option value="Europe/London">UK — London</option>
                            <option value="Europe/Paris">Europe — Paris / Berlin</option>
                            <option value="Australia/Sydney">Australia — Sydney</option>
                            <option value="Pacific/Auckland">New Zealand — Auckland</option>
                            <option value="Africa/Johannesburg">South Africa — Johannesburg</option>
                            <option value="Asia/Kolkata">India — IST (Kolkata)</option>
                        </select>
                        <div class="form-text">Times refresh every second using your browser's timezone data (Intl.DateTimeFormat).</div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6"><div class="border rounded p-3 bg-light h-100">
                            <div class="small text-muted">India — IST (Asia/Kolkata)</div>
                            <div id="nri-ist-clock" class="fw-bold">—</div>
                        </div></div>
                        <div class="col-md-6"><div class="border rounded p-3 bg-light h-100">
                            <div class="small text-muted" id="nri-visitor-tz-label">Your timezone: —</div>
                            <div id="nri-visitor-clock" class="fw-bold">—</div>
                        </div></div>
                    </div>
                    <p class="small text-muted mb-0 mt-2">Handy for scheduling calls with the desk, your bank, or a legal advisor. Confirm office hours locally before calling.</p>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100"><div class="card-body">
                    <h5 class="fw-bold mb-2"><i class="fas fa-calculator me-2"></i>Currency Converter — Your Own Rate</h5>
                    <p class="small text-muted">This page has <strong>no live or built-in exchange rate</strong>. Type the rate yourself (for example, the rate quoted by your bank) and the result below is just amount × your rate, labelled as an estimate.</p>
                    <div class="row g-2">
                        <div class="col-md-4"><label for="nri-fx-amount" class="form-label small">Amount you send *</label>
                            <input id="nri-fx-amount" type="number" min="0" step="any" inputmode="decimal" class="form-control" placeholder="e.g. 1000">
                        </div>
                        <div class="col-md-4"><label for="nri-fx-code" class="form-label small">Currency code</label>
                            <select id="nri-fx-code" class="form-select" aria-label="Foreign currency code">
                                <option>AED</option><option>USD</option><option>GBP</option><option>EUR</option><option>AUD</option>
                                <option>CAD</option><option>SGD</option><option>NZD</option><option>QAR</option><option>SAR</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label for="nri-fx-rate" class="form-label small">Your exchange rate *</label>
                            <input id="nri-fx-rate" type="number" min="0" step="any" inputmode="decimal" class="form-control" placeholder="1 unit = ? INR">
                        </div>
                    </div>
                    <div class="form-text">Rate meaning: <strong>1 unit of the currency above = the INR figure you enter</strong>.</div>
                    <button type="button" id="nri-fx-calc" class="btn btn-outline-primary mt-3"><i class="fas fa-calculator me-1"></i>Calculate estimate</button>
                    <div id="nri-fx-result" class="alert alert-light border mt-3 mb-2" aria-live="polite">Enter an amount and your own rate to see the estimate.</div>
                    <div id="nri-fx-formula" class="small text-muted">Formula: INR estimate = foreign amount × your entered rate.</div>
                    <p class="small text-warning mb-0 mt-2"><i class="fas fa-triangle-exclamation me-1"></i>Estimate only — not a live rate and not a bank quote. Confirm the applicable rate, fees, and amount actually credited with your bank / AD Category-I bank before sending funds.</p>
                </div></div>
            </div>
        </div>

        <div class="card shadow-sm mt-4"><div class="card-body">
            <h5 class="fw-bold mb-2"><i class="fas fa-list-check me-2"></i>PoA / FEMA Checklist — General Information</h5>
            <div class="alert alert-warning small mb-3">General information only — not legal, tax, or FEMA advice. Rules depend on your residence status, country of execution, account type, and source of funds. Verify current requirements with your bank (AD Category-I bank in India), a Chartered Accountant, and/or a legal advisor before acting or sending funds.</div>
            <div class="row g-4">
                <div class="col-md-6">
                    <h6 class="fw-bold">Power of Attorney (PoA) — topics to prepare</h6>
                    <ul class="small mb-0">
                        <li>Choose a trusted holder in India and agree the exact scope in writing (e.g. registration, payments, possession, utilities) — limit it to what is needed.</li>
                        <li>Get the PoA drafted with legal advice, including validity period and how it can be revoked.</li>
                        <li>If signed abroad, ask what is needed in that country — notarisation, apostille (Hague Convention), and/or consular attestation — this varies by country.</li>
                        <li>Ask whether the executed PoA needs to be registered or otherwise stamped/recognised in India, and send the originals securely as advised.</li>
                        <li>Keep signed copies, courier/acknowledgement records, and the holder's KYC together; tell your bank and the desk who is authorised.</li>
                        <li>Know the revocation process and inform every party in writing if the PoA is withdrawn or expires.</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold">FEMA / remittance — topics to confirm with your bank</h6>
                    <ul class="small mb-0">
                        <li>Remit through legitimate banking channels and keep the remittance advice for every transfer.</li>
                        <li>Collect the FIRC / e-FIRC from your bank after credit and upload it above so amount and purpose can be matched to your booking.</li>
                        <li>Confirm with your bank which account type applies to you (NRE / NRO / FCNR) — permitted credits and repatriation differ.</li>
                        <li>Ask your bank/legal advisor to confirm current FEMA conditions for purchase, holding, and any repatriation proportionate to your residence status and source of funds — do not assume from older circulars or other buyers' cases.</li>
                        <li>Keep passport, visa/residence proof, and address proof consistent across your bank KYC and this desk's submission.</li>
                        <li>Retain bank statements showing source of funds alongside FIRC/FEMA declaration — the desk or bank may ask for them during verification.</li>
                    </ul>
                </div>
            </div>
        </div></div>

        <script>
        (function () {
            var tzSelect = document.getElementById('nri-tz-select');
            var istEl = document.getElementById('nri-ist-clock');
            var visitorEl = document.getElementById('nri-visitor-clock');
            var visitorLabel = document.getElementById('nri-visitor-tz-label');
            function deviceTz() {
                try { return Intl.DateTimeFormat().resolvedOptions().timeZone || 'Asia/Kolkata'; }
                catch (e) { return 'Asia/Kolkata'; }
            }
            function formatIn(tz, date) {
                return new Intl.DateTimeFormat(undefined, {
                    timeZone: tz, weekday: 'short', day: '2-digit', month: 'short', year: 'numeric',
                    hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true, timeZoneName: 'short'
                }).format(date);
            }
            function tick() {
                var now = new Date();
                var visitorTz = (tzSelect && tzSelect.value) ? tzSelect.value : deviceTz();
                try { istEl.textContent = formatIn('Asia/Kolkata', now); } catch (e) { istEl.textContent = now.toString(); }
                try { visitorEl.textContent = formatIn(visitorTz, now); } catch (e) { visitorEl.textContent = now.toString(); visitorTz = visitorTz + ' (unsupported here)'; }
                visitorLabel.textContent = 'Your timezone: ' + visitorTz;
            }
            if (tzSelect && istEl && visitorEl) { tzSelect.addEventListener('change', tick); tick(); setInterval(tick, 1000); }

            var amountEl = document.getElementById('nri-fx-amount');
            var rateEl = document.getElementById('nri-fx-rate');
            var codeEl = document.getElementById('nri-fx-code');
            var calcBtn = document.getElementById('nri-fx-calc');
            var resultEl = document.getElementById('nri-fx-result');
            var formulaEl = document.getElementById('nri-fx-formula');
            function fmtNum(n) {
                try { return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
                catch (e) { return n.toFixed(2); }
            }
            function trimNum(n) {
                try { return n.toLocaleString(undefined, { maximumFractionDigits: 6 }); }
                catch (e) { return String(n); }
            }
            function calcFx() {
                if (!amountEl || !rateEl || !resultEl) { return; }
                var amt = parseFloat(amountEl.value);
                var rate = parseFloat(rateEl.value);
                var code = codeEl ? codeEl.value : '';
                if (!isFinite(amt) || !isFinite(rate) || amt < 0 || rate < 0) {
                    resultEl.textContent = 'Enter a valid amount and your own exchange rate (both zero or more) to see the estimate.';
                    formulaEl.textContent = 'Formula: INR estimate = foreign amount × your entered rate.';
                    return;
                }
                var inr = amt * rate;
                resultEl.textContent = 'Estimate: ' + code + ' ' + fmtNum(amt) + ' × ' + trimNum(rate) + ' INR (your entered rate) = INR ' + fmtNum(inr) + '.';
                formulaEl.textContent = 'Formula used: ' + fmtNum(amt) + ' × ' + trimNum(rate) + ' = ' + fmtNum(inr) + ' INR (estimate from your rate only — no live rate fetched).';
            }
            if (amountEl && rateEl) {
                amountEl.addEventListener('input', calcFx);
                rateEl.addEventListener('input', calcFx);
                if (codeEl) { codeEl.addEventListener('change', calcFx); }
                if (calcBtn) { calcBtn.addEventListener('click', calcFx); }
                calcFx();
            }
        })();
        </script>
    </div>
