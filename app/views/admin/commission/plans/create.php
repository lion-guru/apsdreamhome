<?php
$csrf_token = $_SESSION['csrf_token'] ?? '';
$base = defined('BASE_URL') ? BASE_URL : '';
$ranks = [
    ['Associate', 1, 5.00, 2.00, 0.00, 0.00, 0.00, 0.00, 1000000],
    ['Sr. Associate', 2, 7.00, 3.00, 2.00, 5.00, 0.00, 0.00, 3500000],
    ['BDM', 3, 10.00, 4.00, 3.00, 8.00, 1.00, 0.00, 7000000],
    ['Sr. BDM', 4, 12.00, 5.00, 4.00, 10.00, 2.00, 1.00, 15000000],
    ['Vice President', 5, 15.00, 6.00, 5.00, 12.00, 3.00, 2.00, 30000000],
    ['President', 6, 18.00, 7.00, 6.00, 15.00, 4.00, 3.00, 50000000],
    ['Site Manager', 7, 20.00, 8.00, 7.00, 18.00, 5.00, 5.00, 999999999],
];
$activePlanName = $activePlanName ?? null;
?>
<style>
.cp-card{background:#1a1f36;border:1px solid #2a2f4a;border-radius:12px;color:#e0e0e0;margin-bottom:1.5rem}
.cp-card-header{background:linear-gradient(135deg,#141829,#1e2340);padding:1rem 1.5rem;border-bottom:1px solid #2a2f4a;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem}
.cp-card-body{padding:1.5rem}
.cp-input{background:#0f1225;border:1px solid #2a2f4a;border-radius:8px;color:#e0e0e0;padding:8px 12px;width:100%;font-size:.85rem}
.cp-input:focus{border-color:#4f8cff;outline:none;box-shadow:0 0 0 2px #4f8cff33}
.cp-label{color:#aeb8d0;font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px;display:block;font-weight:600}
.cp-help{color:#7183a8;font-size:.7rem;margin-top:3px;line-height:1.35}
.cp-help b{color:#9fb4e8;font-weight:600}
.cp-step{display:flex;align-items:center;gap:.75rem;margin:1.5rem 0 .9rem}
.cp-step:first-of-type{margin-top:.5rem}
.cp-step .n{background:linear-gradient(135deg,#4f8cff,#6366f1);color:#fff;font-weight:700;font-size:.8rem;width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.cp-step h6{margin:0;font-size:.88rem;color:#dbe4ff;text-transform:none;letter-spacing:0}
.cp-step p{margin:2px 0 0;font-size:.72rem;color:#7183a8}
.cp-note{border-left:3px solid #4f8cff;background:#161c34;border-radius:8px;padding:.75rem 1rem;font-size:.78rem;color:#b9c6e8;margin:1rem 0;line-height:1.5}
.cp-note strong{color:#8fbaff}
.cp-note .ex{color:#ffd166;font-weight:600}
.cp-mini{background:#12172b;border:1px solid #2a2f4a;border-radius:10px;padding:.75rem .9rem;font-size:.72rem;color:#9aa9cf}
.cp-mini .t{color:#7f95d6;text-transform:uppercase;font-size:.68rem;letter-spacing:.5px;font-weight:700;margin-bottom:.4rem}
.cp-mini b{color:#ffd166}
.cp-btn{padding:9px 20px;border-radius:8px;font-size:.85rem;font-weight:500;border:none;cursor:pointer;transition:all .2s;display:inline-flex;align-items:center;gap:.35rem;text-decoration:none}
.cp-btn-primary{background:linear-gradient(135deg,#4f8cff,#6366f1);color:#fff}
.cp-btn-primary:hover{transform:translateY(-1px);box-shadow:0 4px 15px #4f8cff44}
.cp-btn-outline{background:transparent;border:1px solid #4f8cff44;color:#4f8cff}
.rank-table th{background:#1e2340;color:#aeb8d0;font-size:.66rem;text-transform:uppercase;padding:8px 10px;border:none}
.rank-table th small{display:block;font-size:.62rem;color:#7183a8;text-transform:none;letter-spacing:0;font-weight:400;margin-top:2px}
.rank-table td{padding:8px 10px;border-top:1px solid #1e2340;vertical-align:middle}
.rank-table input{background:#0f1225;border:1px solid #2a2f4a;border-radius:6px;color:#e0e0e0;padding:6px 8px;width:100%;font-size:.82rem;text-align:right}
.rank-table input:focus{border-color:#4f8cff;outline:none}
@media (max-width: 1200px){ .cp-side{position:static !important;width:100% !important} }
.cp-ai-chip{background:#1e2440;border:1px solid #2a2f4a;color:#cbd5ff;border-radius:14px;padding:5px 10px;font-size:.68rem;cursor:pointer;transition:all .2s}
.cp-ai-chip:hover{border-color:#4f8cff;background:#242c52}
.cp-ai-card{border:1px solid #4f8cff44;box-shadow:0 0 22px #4f8cff14}
.cp-ai-flash{background:#ffd166 !important;color:#1a1a1a !important;border-color:#ffd166 !important;transition:background 1.2s ease}
.cp-ai-msg{border-radius:10px;padding:.5rem .7rem;font-size:.78rem;line-height:1.45}
.cp-ai-msg-user{background:#3b4a8f;color:#e9ebff;align-self:flex-end}
.cp-ai-msg-ai{background:#12172b;border:1px solid #2a2f4a;color:#cdd6f4;align-self:flex-start}
.cp-ai-msg-error{border-color:#ff6b6b66;color:#ffb8b8}
</style>

<div class="row g-3">
<div class="col-xl-9">
<div class="cp-card">
    <div class="cp-card-header">
        <div>
            <h5 class="m-0"><i class="fas fa-layer-group me-2 text-primary"></i>Create Commission Plan</h5>
            <div class="small text-muted mt-1">Association salaries, bonuses aur GBV ka poora rules-book. Yahaan jo banao, wahi saare bookings pe panna (payout) ke liye engine use karega.</div>
        </div>
        <a href="<?= $base ?>/admin/commission-plans" class="cp-btn cp-btn-outline"><i class="fas fa-arrow-left"></i>Plans List</a>
    </div>
    <div class="cp-card-body">

        <!-- How it works strip -->
        <div class="cp-note">
            <strong>Yeh page kya karta hai?</strong> Yahan aap ek <strong>compensation plan</strong> define karte hain — yani "Company plot sale pe associate ko kitna commission, kis rank par kitna override, kab bonus dena hai" ka rule-sheet.
            <div class="mt-1"><strong>Sachchai:</strong> is page se banaya plan <code>mlm_plan_levels</code> me save hota hai — engine ka Direct % slab hamesha <code>mlm_rank_benefits</code> se aata hai, isliye yahan slab edit se <em>live payout nahi badlega</em>. Track A/B/C, royalty, G1/G2 overrides aur Global Cap plan snapshot se aate hain (engine update); slab drift Plans list page par live coherence card me dikhayi dega.</div>
            <div class="d-flex flex-wrap gap-3 mt-2" style="font-size:.74rem">
                <div><b>1.</b> Create — plan pehle <b>draft</b> banta hai, kuch payouts nahi padte</div>
                <div><b>2.</b> Review — niche ka table edit karke numbers set karo</div>
                <div><b>3.</b> Activate — Plans List page se <i class="fas fa-power-off"></i> dabao, plan live ho jata hai (Track/Cap/BV rules isi se aate hain; slab live-payout alag foundation se)</div>
            </div>
        </div>

        <form method="POST" action="<?= $base ?>/admin/commission-plans/store">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <!-- STEP 1: Identity -->
            <div class="cp-step"><div class="n">1</div><div><h6>Plan ki pehchan (identity)</h6><p>Plan ko naam do — code bhi do, kyunki engine code se payouts audit karega.</p></div></div>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="cp-label" for="cp-name">Plan Name *</label>
                    <input id="cp-name" aria-label="Plan name" type="text" name="plan_name" class="cp-input" required placeholder="e.g. Standard Commission Plan v1">
                    <div class="cp-help">Display name. e.g. <b>“Standard Commission Plan v1”</b> — khud April 2026 update identify ho jayegi.</div>
                </div>
                <div class="col-md-2">
                    <label class="cp-label" for="cp-code">Plan Code *</label>
                    <input id="cp-code" aria-label="Plan code" type="text" name="plan_code" class="cp-input" required placeholder="e.g. STD" maxlength="20" style="text-transform:uppercase">
                    <div class="cp-help">Unique code (uppercase). e.g. <b>STD</b>, <b>2026-RE</b>. Engine logs isi se book karta hai.</div>
                </div>
                <div class="col-md-2">
                    <label class="cp-label" for="cp-type">Plan Type</label>
                    <select id="cp-type" aria-label="Plan type" name="plan_type" class="cp-input">
                        <option value="hybrid" selected>Hybrid (recommended)</option>
                        <option value="unilevel">Unilevel</option>
                        <option value="binary">Binary</option>
                        <option value="matrix">Matrix</option>
                    </select>
                    <div class="cp-help"><b>Hybrid</b> = direct sale + team override, dono pay. Neeche ka rank table ishi ke liye calibrate hai.</div>
                </div>
                <div class="col-md-2">
                    <label class="cp-label" for="cp-effective">Effective Date</label>
                    <input id="cp-effective" aria-label="Effective date" type="date" name="effective_date" class="cp-input" value="<?= date('Y-m-d') ?>">
                    <div class="cp-help">Plan kab se lagoo? Activate se pehle change ho sakta hai.</div>
                </div>
                <div class="col-md-3">
                    <label class="cp-label" for="cp-desc">Description (why this plan)</label>
                    <input id="cp-desc" aria-label="Description" type="text" name="description" class="cp-input" placeholder="e.g. April 2026 revision — slab rates +1%">
                    <div class="cp-help">Ek line — versions ke beech kya badla, futuro ke liye notes.</div>
                </div>
            </div>

            <!-- STEP 2: Payout controls -->
            <div class="cp-step"><div class="n">2</div><div><h6>Har ₹ sale ka budget kaise katega (Payout Controls)</h6><p>Ye 8 numbers decide karte hain ki company sale se kitna budget commission ke liye degi — associate-level math neeche Step 3 me hai.</p></div></div>

            <div class="cp-note" style="border-left-color:#ffd166">
                <strong>Socho kaise:</strong> Plot ₹15,00,000 me becha. Company <span class="ex">Global Cap <?= (float)($planCap ?? 20.0) ?>%</span> se zyada commission nahi de sakti — yani ₹<?= number_format((1500000 * (float)($planCap ?? 20.0)) / 100, 0) ?> ke andar direct + team + bonuses poore fit hone chahiye. Baaki numbers usi budget ke beech split ke rules hain.
            </div>

            <div class="row g-3 mb-2">
                <div class="col-md-2">
                    <label class="cp-label" for="cp-cap">Global Cap % — sabse bada lock</label>
                    <input id="cp-cap" aria-label="Global cap percent" type="number" name="global_cap_pct" class="cp-input" value="20" step="0.5" min="0" max="100">
                    <div class="cp-help"><b>Max</b> jo company ek sale se de sakti hai (direct + team + bonuses sab). Default 20% = ₹1,00,000/₹5,00,000.</div>
                </div>
                <div class="col-md-2">
                    <label class="cp-label" for="cp-ta">Track A % — slab difference</label>
                    <input id="cp-ta" aria-label="Track A percent" type="number" name="track_a_pct" class="cp-input" value="15" step="0.5" min="0" max="100">
                    <div class="cp-help">Seller ko direct commission usi rank slab se milta hai; uska <b>upar wala 20%</b> upper-level ke liye differential hai.</div>
                </div>
                <div class="col-md-2">
                    <label class="cp-label" for="cp-tb">Track B % — roll-up override</label>
                    <input id="cp-tb" aria-label="Track B percent" type="number" name="track_b_pct" class="cp-input" value="3" step="0.5" min="0" max="100">
                    <div class="cp-help"><b>Team ke downline</b> sale pe aapko milta hai override — slab diff ke baad ka slice.</div>
                </div>
                <div class="col-md-2">
                    <label class="cp-label" for="cp-tc">Track C % — milestone bonus</label>
                    <input id="cp-tc" aria-label="Track C percent" type="number" name="track_c_pct" class="cp-input" value="2" step="0.5" min="0" max="100">
                    <div class="cp-help">Rank targets (GBV) cross karne par milta hai onetime booster — 3.0 = ₹1,50,000/₹15,00,000 ke paanch.</div>
                </div>
                <div class="col-md-2">
                    <label class="cp-label" for="cp-rp">Royalty Pool % — company fund</label>
                    <input id="cp-rp" aria-label="Royalty pool percent" type="number" name="royalty_pool_pct" class="cp-input" value="2" step="0.5" min="0" max="100">
                    <div class="cp-help"><b>Company-funded</b> pool poore network me distribute hota hai har month — ₹2/₹100 revenue company ke royalty fund me.</div>                </div>
                <div class="col-md-1">
                    <label class="cp-label" for="cp-g1">Override G1 % — peer match</label>
                    <input id="cp-g1" aria-label="Override Gen1" type="number" name="same_level_override_gen1" class="cp-input" value="2" step="0.5" min="0">
                    <div class="cp-help"><b>Gen-1</b> (aapke direct recruit ne) usi rank par pahuncha to match override pay hoga.</div>
                </div>
                <div class="col-md-1">
                    <label class="cp-label" for="cp-g2">Override G2 %</label>
                    <input id="cp-g2" aria-label="Override Gen2" type="number" name="same_level_override_gen2" class="cp-input" value="1" step="0.5" min="0">
                    <div class="cp-help"><b>Gen-2</b> same-rank override — kam depth, isliye default half.</div>
                </div>
            </div>

            <!-- STEP 3: Rank levels -->
            <div class="cp-step"><div class="n">3</div><div><h6>Rank ke hisaab se commission slabs (auto-created defaults)</h6><p>Associate → Site Manager tak ki hierarchy. Inko edit karna matlab poori company ki payout seedha badlega — defaults safe hain, pichle plans ka experiment inhe override karne ke liye hi hain.</p></div></div>

            <div class="cp-note">
                <strong>GBV seedha Samjhein:</strong> monthly sales volume (Group BV). “1,00,00,000” matlab ₹1 crore. Rank wahi milta hai jab <b>GBV threshold</b> cross ho — payout slabs bhi waise hi level up hote hain.
                <div class="mt-1"><strong>Har column kya hai:</strong> Direct % = apni sale par • Team % = team ki sales par override (slab diff) • Level Bonus = naya rank pakadne par • Matching % = personal recruiter match • Leadership % = senior-slab ladder hota jaata hai • Performance % = monthly target hit par • GBV = rank hold karne ki minimum monthly volume</div>
            </div>

            <div style="overflow-x:auto;margin-bottom:1rem;border:1px solid #2a2f4a;border-radius:10px">
                <table class="table rank-table m-0">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Rank</th>
                            <th scope="col">Direct %<small>apni sale par</small></th>
                            <th scope="col">Team %<small>team sales differential</small></th>
                            <th scope="col">Level Bonus<small>rank promote bonus</small></th>
                            <th scope="col">Matching %<small>personal recruit match</small></th>
                            <th scope="col">Leadership %<small>senior slab ladder</small></th>
                            <th scope="col">Performance %<small>monthly target hit</small></th>
                            <th scope="col">GBV Threshold <small>monthly volume hold</small></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ranks as $i => $r): ?>
                        <tr>
                            <td><?= $r[1] ?><input type="hidden" name="levels[<?= $i ?>][1]" value="<?= $r[1] ?>"></td>
                            <td><b><?= $r[0] ?></b><input type="hidden" name="levels[<?= $i ?>][0]" value="<?= htmlspecialchars($r[0]) ?>"></td>
                            <td><input type="number" aria-label="Direct commission % for <?= htmlspecialchars($r[0]) ?>" name="levels[<?= $i ?>][2]" value="<?= $r[2] ?>" step="0.5" min="0" max="100" title="Direct sale commission at this rank"></td>
                            <td><input type="number" aria-label="Team commission % for <?= htmlspecialchars($r[0]) ?>" name="levels[<?= $i ?>][3]" value="<?= $r[3] ?>" step="0.5" min="0" max="100" title="Override on team sales at this rank"></td>
                            <td><input type="number" aria-label="Level bonus % for <?= htmlspecialchars($r[0]) ?>" name="levels[<?= $i ?>][4]" value="<?= $r[4] ?>" step="0.5" min="0" max="100" title="Bonus when first achieving this rank"></td>
                            <td><input type="number" aria-label="Matching bonus % for <?= htmlspecialchars($r[0]) ?>" name="levels[<?= $i ?>][5]" value="<?= $r[5] ?>" step="0.5" min="0" max="100" title="Matching bonus on personally sponsored sales"></td>
                            <td><input type="number" aria-label="Leadership bonus % for <?= htmlspecialchars($r[0]) ?>" name="levels[<?= $i ?>][6]" value="<?= $r[6] ?>" step="0.5" min="0" max="100" title="Leadership differential at this rank"></td>
                            <td><input type="number" aria-label="Performance bonus % for <?= htmlspecialchars($r[0]) ?>" name="levels[<?= $i ?>][7]" value="<?= $r[7] ?>" step="0.5" min="0" max="100" title="Bonus on hitting monthly performance target"></td>
                            <td><input type="number" aria-label="Monthly GBV threshold for <?= htmlspecialchars($r[0]) ?>" name="levels[<?= $i ?>][8]" value="<?= $r[8] ?>" step="100000" min="0" title="Minimum monthly group sales volume to hold this rank"></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- LIVE PREVIEW (advisory, unsaved form values) -->
            <div class="cp-card" id="livePreviewPanel" style="margin-bottom:.5rem;border:1px solid #312e81;box-shadow:0 0 0 1px #1e2440">
                <div class="cp-card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div>
                            <h6 class="m-0"><i class="fas fa-chart-simple me-2 text-primary"></i>Live Distribution Preview <span class="badge" style="background:#312e81;color:#c7d2fe;font-size:.58rem">ADVISORY</span></h6>
                            <div class="small text-muted">Save karne se pehle hi dikh jaata hai — jo numbers aap badalne ja rahe ho unka asar. Exact payout MLM engine karta hai (Activate ke baad).</div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="small text-muted">Sale ₹</span>
                            <input type="number" id="pvSale" class="cp-input" style="width:150px;font-weight:600" value="1500000" step="100000" min="0" aria-label="Preview sale amount">
                            <select id="pvRank" class="cp-input" style="width:165px" aria-label="Selling rank"></select>
                            <a href="<?= $base ?>/admin/commission-plans/calculator" class="cp-btn cp-btn-outline" style="padding:7px 12px;font-size:.75rem"><i class="fas fa-external-link-alt"></i>Full Calculator</a>
                        </div>
                    </div>
                    <div style="overflow-x:auto">
                        <table class="table rank-table m-0" id="pvTable" aria-label="Live distribution by rank">
                            <thead>
                                <tr>
                                    <th scope="col">Rank<small>as selling rank in this slab</small></th>
                                    <th scope="col">Direct %</th>
                                    <th scope="col">Team %</th>
                                    <th scope="col">Level Bonus</th>
                                    <th scope="col">Matching %</th>
                                    <th scope="col">Leadership %</th>
                                    <th scope="col">Performance %</th>
                                    <th scope="col">Row Total</th>
                                    <th scope="col">₹ on this sale</th>
                                </tr>
                            </thead>
                            <tbody id="pvBody"><tr><td colspan="9" class="text-center text-muted">Loading…</td></tr></tbody>
                        </table>
                    </div>
                    <div class="d-flex flex-wrap gap-4 mt-2" style="font-size:.78rem">
                        <div>Selling rank payout: <b id="pvSellerPay" class="text-warning">₹0</b> (<span id="pvSellerPct">0%</span>)</div>
                        <div>Upline slab differential: <b id="pvUplinePay" class="text-info">₹0</b> · chain = top slab (<span id="pvTopSlab"><?= (float)($planCap ?? 20.0) ?>%</span>) by construction</div>
                        <div>Row-cost vs cap: <b id="pvCapStatus" class="text-info">—</b> <span class="text-muted">(rows above Global Cap = engine clamps, not an error)</span></div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap align-items-center">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fas fa-save"></i>Create Draft Plan (v1)</button>
                <a href="<?= $base ?>/admin/commission-plans" class="cp-btn cp-btn-outline"><i class="fas fa-times"></i>Cancel</a>
                <span class="small text-muted">Plan draft banta hai — confirm ke baad <b>Activate</b> karna plan list page se.</span>
            </div>
        </form>
    </div>
</div>
</div>

<!-- SIDE: worked example -->
<div class="col-xl-3">
    <div class="cp-mini cp-side cp-ai-card mb-3" style="position:sticky;top:1rem" id="aiCoachCard">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="t m-0"><i class="fas fa-wand-magic-sparkles me-1"></i>AI Plan Coach <span class="badge" style="background:#312e81;color:#c7d2fe;font-size:.58rem">FREE</span></div>
            <button class="btn btn-sm btn-outline-secondary py-0 px-1" id="aiCoachToggle" type="button" aria-label="Toggle AI panel"><i class="fas fa-chevron-down" id="aiCoachToggleIcon"></i></button>
        </div>
        <div id="aiCoachBody">
            <p class="small mb-2" style="color:#9aa9cf">Form bharte waqt kisi bhi question ko puchho — ya poora plan AI se design karwa lo. Jawab Hinglish me, WhatsApp-style. Lahza expect karo (max 15s).</p>
            <div class="d-flex flex-wrap gap-1 mb-2" id="aiCoachChips">
                <button type="button" class="cp-ai-chip" data-q="Poora plan design karo — balanced safe starter, company ke liye." data-mode="design">✨ Design my plan</button>
                <button type="button" class="cp-ai-chip" data-q="GBV kya hai aur kaise decide karein? Site Manager kaise banta hai?">GBV kya hai</button>
                <button type="button" class="cp-ai-chip" data-q="Global Cap <?= (float)($planCap ?? 20.0) ?>% sahi hai ya kam karu? Explain karo company perspective se.">Global Cap explain</button>
                <button type="button" class="cp-ai-chip" data-q="Track A, B, C ka difference samjhao with an example sale of ₹15,00,000.">A/B/C samjhao</button>
                <button type="button" class="cp-ai-chip" data-q="Mere current numbers review karo — kya sahi hai, kya risky hai?">Check my numbers</button>
            </div>
            <div id="aiCoachThread" class="d-flex flex-column gap-2 mb-2" style="max-height:260px;overflow-y:auto;min-height:36px"></div>
            <div class="input-group input-group-sm">
                <input type="text" id="aiCoachInput" class="form-control" placeholder="e.g. 'Track B 3 se 4 karna risky hai kya?'" aria-label="Ask AI plan coach" autocomplete="off">
                <button class="btn btn-primary" id="aiCoachSend" type="button" aria-label="Ask AI"><i class="fas fa-paper-plane"></i></button>
            </div>
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mt-2">
                <button class="btn btn-sm btn-success" id="aiCoachApply" type="button" style="display:none"><i class="fas fa-wand-magic-sparkles me-1"></i>Apply to form</button>
                <button class="btn btn-sm btn-outline-secondary ms-auto" id="aiCoachReset" type="button"><i class="fas fa-rotate-left me-1"></i>Reset chat</button>
            </div>
        </div>
    </div>
    <div class="cp-mini mb-3">
        <div class="t"><i class="fas fa-calculator me-1"></i>Live example — kaise calculate hoga?</div>
        <div class="mb-2"><b>Sale ₹15,00,000</b> — seller <b>Sr. Associate</b> rank pe hai (7% direct):</div>
        <div style="padding-left:.5rem;border-left:2px solid #2a2f4a">
            Direct commission (7%) → <b>₹1,05,000</b><br>
            Team override 3% (Track B) → team ne kiya<br>
            Agar seller VP tha (15%) to ladder choti hai<br>
            Whole-budget cap <?= (float)($planCap ?? 20.0) ?>% (&#8377;<?= number_format(1500000 * (float)($planCap ?? 20.0) / 100, 0) ?>) kabhi nahi todhne ka rule embedded hai

            Promotion se matching/performance bonus Step 3 ke slabs me se aata hai
        </div>
        <div class="mt-2"><b>GBV 1,00,00,000</b> = ₹1 crore/month — <b>Site Manager</b> rank yahi par hota hai — sab kuch isi table me dala ja sakta hai.</div>
    </div>

    <div class="cp-mini">
        <div class="t"><i class="fas fa-stream me-1"></i>Plan banne ke baad ka flow</div>
        <ol class="mb-0" style="padding-left:1.1rem;line-height:1.7">
            <li><b>Create</b> — plan <code>draft</code> v1 ke roop me save hota hai</li>
            <li><b>Review</b> — Plans List me deta dekho, edit karo jiya to</li>
            <li><b>Activate</b> — <i class="fas fa-power-off"></i> button, plan live ho jayega</li>
            <li><b>Effective</b> — engine snapshot leke isi plan se payouts calculate karta hai</li>
        </ol>
        <div class="mt-2" style="color:#7183a8">Active plan hamesha latest <code>version</code> ka hota hai. Sab purane draft version ki update ke liye Plans List → Edit.</div>
    </div>

    <div class="cp-mini mt-3">
        <div class="t"><i class="fas fa-triangle-exclamation me-1"></i>Yaad rakhein</div>
        <ul class="mb-0" style="padding-left:1.1rem;line-height:1.7">
            <li>Draft plan <b>koi commission nahi dega</b> — activate zaroori hai</li>
            <li>Activating kisi dusre plan ko deactivate karta hai</li>
            <li>Error hoga to plan banega nahi — <code>commission_plan_audit</code> me log ho jayega</li>
        </ul>
    </div>
</div>
</div>

<script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
(function(){
    var base = <?= json_encode(defined('BASE_URL') ? BASE_URL : '') ?>;
    var toggle = document.getElementById('aiCoachToggle');
    var toggleIcon = document.getElementById('aiCoachToggleIcon');
    var body = document.getElementById('aiCoachBody');
    var thread = document.getElementById('aiCoachThread');
    var input = document.getElementById('aiCoachInput');
    var sendBtn = document.getElementById('aiCoachSend');
    var applyBtn = document.getElementById('aiCoachApply');
    var resetBtn = document.getElementById('aiCoachReset');
    var chips = document.getElementById('aiCoachChips');

    if (!thread || !input || !sendBtn) { return; }

    var isOpen = true;
    var suggestion = null;

    toggle.addEventListener('click', function(){
        isOpen = !isOpen;
        body.style.display = isOpen ? '' : 'none';
        toggleIcon.className = isOpen ? 'fas fa-chevron-down' : 'fas fa-chevron-right';
    });

    function csrfToken(){
        var f = document.querySelector('input[name="csrf_token"]');
        return f ? f.value : '';
    }

    function collectState(){
        var state = {};
        var named = document.querySelectorAll('[name]');
        var levels = [];
        for (var i = 0; i < named.length; i++) {
            var el = named[i];
            var n = el.name;
            if (!n || n === 'csrf_token') { continue; }
            if (n.indexOf('levels[') === 0) {
                var m = n.match(/levels\[(\d+)\]\[(\d+)\]/);
                if (m) {
                    var ri = parseInt(m[1], 10), ci = parseInt(m[2], 10);
                    if (!levels[ri]) { levels[ri] = []; }
                    levels[ri][ci] = el.value;
                }
            } else {
                state[n] = (el.value || '').substring(0, 200);
            }
        }
        if (levels.length) { state.levels = levels; }
        return state;
    }

    function addMsg(role, text, isError){
        var div = document.createElement('div');
        div.className = 'cp-ai-msg ' + (role === 'user' ? 'cp-ai-msg-user' : 'cp-ai-msg-ai') + (isError ? ' cp-ai-msg-error' : '');
        div.textContent = text;
        thread.appendChild(div);
        thread.scrollTop = thread.scrollHeight;
    }

    function flashApplied(el){
        if (!el) { return; }
        el.classList.add('cp-ai-flash');
        window.setTimeout(function(){ el.classList.remove('cp-ai-flash'); }, 1600);
    }

    function ask(message, mode){
        var msg = (message || '').trim();
        if (!msg) { return; }
        addMsg('user', msg, false);
        sendBtn.disabled = true;
        var fd = new URLSearchParams({
            message: msg,
            mode: mode || 'chat',
            state: JSON.stringify(collectState()),
            csrf_token: csrfToken()
        });
        fetch(base + '/admin/commission-plans/ai-coach', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(resp){
            return resp.json().then(function(json){ return { status: resp.status, json: json }; });
        }).then(function(r){
            sendBtn.disabled = false;
            var json = r.json || {};
            if (json.success && json.suggestion) {
                suggestion = json.suggestion;
                applyBtn.style.display = '';
                addMsg('ai', 'Design toh ho gaya! Numbers ready hain — "Apply to form" dabo. Phir form review karke Create karo.', false);
            } else if (json.success && json.answer) {
                addMsg('ai', json.answer, false);
            } else {
                addMsg('ai', json.error || 'Kuch gadbad hui. Dobara try karo.', true);
            }
        }).catch(function(){
            sendBtn.disabled = false;
            addMsg('ai', 'AI se connect nahi ho pa raha. Har field ke neeche help text hai — wahan se padho.', true);
        });
    }

    sendBtn.addEventListener('click', function(){
        var v = input.value; input.value = ''; ask(v, 'chat');
    });
    input.addEventListener('keydown', function(e){
        if (e.key === 'Enter') { e.preventDefault(); var v = input.value; input.value = ''; ask(v, 'chat'); }
    });

    chips.addEventListener('click', function(e){
        var btn = e.target.closest('.cp-ai-chip');
        if (!btn) { return; }
        var q = btn.getAttribute('data-q');
        var mode = btn.getAttribute('data-mode') || 'chat';
        ask(q, mode);
    });

    applyBtn.addEventListener('click', function(){
        if (!suggestion) { return; }
        var changed = [];
        var simpleKeys = ['global_cap_pct','track_a_pct','track_b_pct','track_c_pct','royalty_pool_pct','same_level_override_gen1','same_level_override_gen2','plan_name','plan_type','effective_date','description'];
        for (var s = 0; s < simpleKeys.length; s++) {
            var k = simpleKeys[s];
            if (suggestion[k] === undefined) { continue; }
            var el = document.querySelector('[name="' + k + '"]');
            if (el) { el.value = suggestion[k]; changed.push(el); }
        }
        if (Array.isArray(suggestion.levels)) {
            suggestion.levels.forEach(function(row, i){
                if (!Array.isArray(row)) { return; }
                for (var j = 2; j <= 8; j++) {
                    var v = row[j];
                    var cell = document.querySelector('[name="levels[' + i + '][' + j + ']"]');
                    if (cell) { cell.value = v; changed.push(cell); }
                }
            });
        }
        changed.forEach(flashApplied);
        applyBtn.style.display = 'none';
        addMsg('ai', changed.length + ' fields update ho gayi hain. Review karke tabhi "Create Draft Plan" karo — values badal ke ho sakti hain.', false);
    });

    resetBtn.addEventListener('click', function(){
        thread.innerHTML = '';
        suggestion = null;
        applyBtn.style.display = 'none';
    });
})();
</script>

<script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
(function(){
    var form = document.querySelector('form[action*="commission-plans/store"]');
    if (!form) { return; }
    var saleEl = document.getElementById('pvSale');
    var rankEl = document.getElementById('pvRank');
    var tbody = document.getElementById('pvBody');
    if (!saleEl || !rankEl || !tbody) { return; }

    var rankNames = ['Associate', 'Sr. Associate', 'BDM', 'Sr. BDM', 'Vice President', 'President', 'Site Manager'];
    rankNames.forEach(function(n, i){
        var o = document.createElement('option');
        o.value = String(i);
        o.textContent = n;
        rankEl.appendChild(o);
    });
    rankEl.value = '0';

    function getNum(name){
        var el = form.querySelector('[name="' + name + '"]');
        return el ? (parseFloat(el.value) || 0) : 0;
    }
    function cell(i, j){ return getNum('levels[' + i + '][' + j + ']'); }
    function fmt(n){ return new Intl.NumberFormat('en-IN', { style:'currency', currency:'INR', maximumFractionDigits: 0 }).format(Math.round(n)); }

    function recalc(){
        var amount = parseFloat(saleEl.value) || 0;
        var seller = parseInt(rankEl.value, 10) || 0;
        var cap = getNum('global_cap_pct');
        if (cap <= 0) { cap = 20; }

        var rows = [];
        var overCap = 0;
        for (var i = 0; i < 7; i++) {
            var d = cell(i, 2), t = cell(i, 3), lb = cell(i, 4), m = cell(i, 5), l = cell(i, 6), p = cell(i, 7);
            var tot = d + t + lb + m + l + p;
            var amt = amount * tot / 100;
            var over = tot > cap;
            if (over) { overCap++; }
            rows.push({ i:i, d:d, t:t, lb:lb, m:m, l:l, p:p, tot:tot, amt:amt, over:over });
        }

        var html = rows.map(function(r){
            var dim = r.i < seller ? ' class="text-muted"' : '';
            var totCell = r.over
                ? '<td class="text-info">' + r.tot.toFixed(1) + '% <span class="badge" style="background:#312e81;color:#c7d2fe;font-size:.58rem">clamp</span></td>'
                : '<td>' + r.tot.toFixed(1) + '%</td>';
            return '<tr' + dim + '>'
                + '<td><strong>' + rankNames[r.i] + '</strong></td>'
                + '<td>' + r.d.toFixed(1) + '</td>'
                + '<td>' + r.t.toFixed(1) + '</td>'
                + '<td>' + r.lb.toFixed(1) + '</td>'
                + '<td>' + r.m.toFixed(1) + '</td>'
                + '<td>' + r.l.toFixed(1) + '</td>'
                + '<td>' + r.p.toFixed(1) + '</td>'
                + totCell
                + '<td>' + fmt(r.amt) + '</td>'
                + '</tr>';
        }).join('');
        tbody.innerHTML = html;

        // Selling-rank payout = its own row (all components)
        var sellerRow = rows[seller];
        document.getElementById('pvSellerPay').textContent = fmt(sellerRow.amt);
        document.getElementById('pvSellerPct').textContent = sellerRow.tot.toFixed(1) + '%';

        // Upline direct differential chain = top slab − junior slab sums = top slab
        var diff = 0;
        for (var k = 1; k < 7; k++) { diff += Math.max(0, cell(k, 2) - cell(k - 1, 2)); }
        document.getElementById('pvUplinePay').textContent = fmt(amount * diff / 100);
        document.getElementById('pvTopSlab').textContent = cell(6, 2).toFixed(1) + '%';

        var status = document.getElementById('pvCapStatus');
        if (overCap === 0) {
            status.textContent = 'All rows within cap';
            status.className = 'text-success fw-bold';
        } else {
            status.textContent = overCap + ' rows above cap -> clamped to ' + cap.toFixed(1) + '%';
            status.className = 'text-info fw-bold';
        }
    }

    var debounce = null;
    function queue(){ clearTimeout(debounce); debounce = setTimeout(recalc, 140); }
    form.addEventListener('input', queue);
    form.addEventListener('change', queue);
    saleEl.addEventListener('input', recalc);
    rankEl.addEventListener('change', recalc);

    recalc();
})();
</script>
