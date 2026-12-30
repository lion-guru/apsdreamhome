<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="fab fa-whatsapp me-2 text-success"></i>WhatsApp Broadcast</h1>
            <p class="text-muted mb-0">Send WhatsApp messages safely to the right audience. Test first, then broadcast.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= BASE_URL ?>/admin/whatsapp/hub" class="btn btn-outline-secondary btn-sm">WhatsApp Hub</a>
            <a href="<?= BASE_URL ?>/admin/whatsapp/templates" class="btn btn-outline-secondary btn-sm">Templates</a>
            <a href="<?= BASE_URL ?>/admin/whatsapp/settings" class="btn btn-outline-secondary btn-sm">Settings</a>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= htmlspecialchars($message_type ?? 'info') ?>"><?= htmlspecialchars($message ?? '') ?></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="mb-0">1) Compose & Send</h5></div>
                <div class="card-body aps-cp-card-body">
                    <form method="POST" action="<?= BASE_URL ?>/admin/whatsapp-broadcast" id="waBroadcastForm">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Send Mode</label>
                                <select aria-label="Send mode" name="send_mode" id="sendMode" class="form-select">
                                    <option value="send">Broadcast to audience</option>
                                    <option value="test">Test to one number (recommended first)</option>
                                </select>
                                <small class="text-muted">Test mode sends only to “Test Phone Number”.</small>
                            </div>
                            <div class="col-md-6" id="testPhoneWrap">
                                <label class="form-label">Test Phone Number</label>
                                <input aria-label="Test phone" type="text" name="test_phone" id="testPhone" class="form-control" placeholder="+919XXXXXXXXX">
                                <small class="text-muted">Use your own number for first check.</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Audience <span class="text-danger">*</span></label>
                                <select aria-label="Audience" name="audience" id="audienceSelect" class="form-select">
                                    <option value="all_customers">All Customers/Users (with phone)</option>
                                    <option value="all_leads">All Leads (with phone)</option>
                                    <option value="all_associates">All Associates (with phone)</option>
                                    <option value="recent_inquiries">Recent Inquiries (last 30 days)</option>
                                    <option value="custom">Custom phone numbers</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Approved Template (optional)</label>
                                <select aria-label="Template name" name="template_name" id="templateName" class="form-select">
                                    <option value="">-- Plain Message --</option>
                                    <?php if (!empty($templates)): foreach ($templates as $t): ?>
                                        <option value="<?= htmlspecialchars($t['template_name'] ?? '') ?>"><?= htmlspecialchars($t['template_name'] ?? '') ?> (<?= htmlspecialchars($t['language'] ?? 'en') ?>)</option>
                                    <?php endforeach; endif; ?>
                                </select>
                                <small class="text-muted">Template messages usually have better delivery for business-initiated WhatsApp.</small>
                            </div>

                            <div class="col-12" id="customPhonesWrap" style="display:none;">
                                <label class="form-label">Phone Numbers (one per line / comma separated)</label>
                                <textarea aria-label="Custom phones" name="custom_phones" id="customPhones" class="form-control" rows="4" placeholder="+9198XXXXXXXX&#10;+9197XXXXXXXX"></textarea>
                                <small class="text-muted">Numbers are normalized/deduped. Invalid numbers are skipped.</small>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Message <span class="text-danger">*</span> <span class="text-muted small" id="msgCount">(0 chars)</span></label>
                                <textarea aria-label="Message" name="message" id="waMessage" class="form-control" rows="6" required placeholder="Namaste {{name}},&#10;APS Dream Homes me aapke liye suitable plot options available hain.&#10;Call/WhatsApp: +91XXXXXXXXXX"></textarea>
                                <div class="d-flex justify-content-between flex-wrap gap-2 mt-1">
                                    <small class="text-muted">Tip: clear offer + location + CTA. Avoid spammy ALL CAPS.</small>
                                    <small class="text-muted">Personalization supported by system: <code>{{name}}</code> (where available)</small>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 flex-wrap mt-3">
                            <button type="submit" class="btn btn-success" id="sendBtn">
                                <i class="fab fa-whatsapp me-1"></i><span id="sendBtnText">Send Broadcast</span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="previewBtn"><i class="fas fa-eye me-1"></i>Preview</button>
                            <span class="small text-muted align-self-center">Safety limit: max 250 unique numbers per send (test mode exempt).</span>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-3 border-success">
                <div class="card-header bg-white"><h5 class="mb-0">2) Conversion Tracking (manual/WhatsApp)</h5></div>
                <div class="card-body aps-cp-card-body small">
                    <div class="mb-2">WhatsApp broadcast abhi direct send hai (campaign_recipient token auto-create nahi hota). Tracking ke liye:</div>
                    <ol class="mb-2 ps-3">
                        <li>Marketing Campaign open karo → <strong>Conversion Tracking</strong> panel me “Create tracked link” se recipient/token banao.</li>
                        <li>Recipients table se <strong>Copy conversion link</strong> lo aur WhatsApp message CTA me paste karo.</li>
                        <li>Click/open/conversion events campaign report me dikhenge (migration applied).</li>
                    </ol>
                    <a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>/admin/marketing-campaigns"><i class="fas fa-bullseye me-1"></i>Open Campaign Tracking</a>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="mb-0">3) AI Draft Helper (local, no external API)</h5></div>
                <div class="card-body aps-cp-card-body">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label small">Goal</label>
                            <select id="aiGoal" class="form-select form-select-sm">
                                <option value="lead_followup">Lead follow-up</option>
                                <option value="site_visit">Site visit invite</option>
                                <option value="offer">Offer / promotion</option>
                                <option value="payment_reminder">Payment reminder</option>
                                <option value="booking_update">Booking update</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Tone</label>
                            <select id="aiTone" class="form-select form-select-sm">
                                <option value="friendly">Friendly</option>
                                <option value="professional">Professional</option>
                                <option value="urgent">Urgent (polite)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Language</label>
                            <select id="aiLang" class="form-select form-select-sm">
                                <option value="hinglish">Hinglish</option>
                                <option value="hindi">Hindi</option>
                                <option value="english">English</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">City/Project</label>
                            <input id="aiCity" class="form-control form-control-sm" placeholder="Gorakhpur / Suryoday Colony">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small">Offer / Key detail</label>
                            <input id="aiOffer" class="form-control form-control-sm" placeholder="e.g. limited plots, site visit this Sunday, EMI available">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">CTA number/link</label>
                            <input id="aiCta" class="form-control form-control-sm" placeholder="+91XXXXXXXXXX / website link">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3 flex-wrap">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="aiGenerate"><i class="fas fa-wand-magic-sparkles me-1"></i>Generate Draft</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="aiShorten">Shorten</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="aiFormal">Make Professional</button>
                    </div>
                    <small class="text-muted d-block mt-2">Ye AI helper local template logic se draft banata hai (no external API). Real LLM/AI integration baad me connect kar sakte hain.</small>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h6 class="mb-0"><i class="fas fa-users me-1"></i>Audience Snapshot</h6></div>
                <div class="card-body aps-cp-card-body">
                    <?php $stats = $stats ?? []; ?>
                    <div class="d-flex justify-content-between small mb-1"><span>Customers/Users (with phone)</span><strong><?= (int)($stats['customers'] ?? 0) ?></strong></div>
                    <div class="d-flex justify-content-between small mb-1"><span>Leads (with phone)</span><strong><?= (int)($stats['leads'] ?? 0) ?></strong></div>
                    <div class="d-flex justify-content-between small mb-1"><span>Associates (with phone)</span><strong><?= (int)($stats['associates'] ?? 0) ?></strong></div>
                    <div class="d-flex justify-content-between small mb-2"><span>Recent inquiries (30 days)</span><strong><?= (int)($stats['recent_inquiries'] ?? 0) ?></strong></div>
                    <div class="alert alert-warning small mb-0">Large broadcast se pehle <strong>Test mode</strong> use karo. Duplicates auto-remove honge, invalid numbers skip honge.</div>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h6 class="mb-0"><i class="fas fa-shield-alt me-1"></i>Setup / Safety Checklist</h6></div>
                <div class="card-body aps-cp-card-body">
                    <ul class="small text-muted ps-3 mb-2">
                        <li>WhatsApp provider/config connected ho (Settings check).</li>
                        <li>Template approved ho (business-initiated messages ke liye better).</li>
                        <li>Opt-in/consent audience ko hi message bhejo.</li>
                        <li>Pehle test number par send karo.</li>
                        <li>Message me clear identity + opt-out/help line ho.</li>
                    </ul>
                    <div class="small">Config pages: <a href="<?= BASE_URL ?>/admin/whatsapp/settings">Settings</a> · <a href="<?= BASE_URL ?>/admin/whatsapp/templates">Templates</a></div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white"><h6 class="mb-0"><i class="fas fa-robot me-1"></i>AI yahan kaise help karega</h6></div>
                <div class="card-body aps-cp-card-body">
                    <ul class="small text-muted ps-3 mb-0">
                        <li><strong>Message draft:</strong> goal/audience ke hisaab se Hinglish/Hindi/English draft.</li>
                        <li><strong>Personalization:</strong> name/city/project/offer auto-fill.</li>
                        <li><strong>Best time suggestion:</strong> past response data ke basis par send window.</li>
                        <li><strong>Reply handling:</strong> incoming WhatsApp replies ko lead status me classify.</li>
                        <li><strong>Follow-up:</strong> no-reply leads ke liye next reminder draft.</li>
                        <li><strong>Spam/quality check:</strong> risky words, length, missing CTA warn kare.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const audience = document.getElementById('audienceSelect');
    const customWrap = document.getElementById('customPhonesWrap');
    const sendMode = document.getElementById('sendMode');
    const testPhoneWrap = document.getElementById('testPhoneWrap');
    const testPhone = document.getElementById('testPhone');
    const msg = document.getElementById('waMessage');
    const msgCount = document.getElementById('msgCount');
    const sendBtn = document.getElementById('sendBtn');
    const sendBtnText = document.getElementById('sendBtnText');
    const form = document.getElementById('waBroadcastForm');

    function syncUi() {
        const isCustom = audience && audience.value === 'custom';
        const isTest = sendMode && sendMode.value === 'test';
        if (customWrap) customWrap.style.display = isCustom ? 'block' : 'none';
        if (testPhoneWrap) testPhoneWrap.style.display = isTest ? 'block' : 'none';
        if (testPhone) testPhone.required = isTest;
        if (audience) audience.required = !isTest;
        if (sendBtnText) sendBtnText.textContent = isTest ? 'Send Test Message' : 'Send Broadcast';
    }
    function updateCount() {
        if (!msg || !msgCount) return;
        msgCount.textContent = '(' + msg.value.length + ' chars)';
    }

    if (audience) audience.addEventListener('change', syncUi);
    if (sendMode) sendMode.addEventListener('change', syncUi);
    if (msg) msg.addEventListener('input', updateCount);
    syncUi(); updateCount();

    const previewBtn = document.getElementById('previewBtn');
    if (previewBtn) previewBtn.addEventListener('click', function() {
        const text = (msg && msg.value || '').trim();
        alert(text ? text : 'Message empty hai.');
    });

    if (form) form.addEventListener('submit', function(e) {
        const isTest = sendMode && sendMode.value === 'test';
        const text = (msg && msg.value || '').trim();
        if (!text) { e.preventDefault(); alert('Message required hai.'); return; }
        if (isTest) {
            if (!testPhone || !testPhone.value.trim()) { e.preventDefault(); alert('Test phone number required hai.'); return; }
            if (!confirm('Test WhatsApp message bhejna hai?')) e.preventDefault();
            return;
        }
        const label = audience.options[audience.selectedIndex] ? audience.options[audience.selectedIndex].text : 'selected audience';
        if (!confirm('Broadcast bhejna hai?\nAudience: ' + label + '\n\nTip: pehle test mode use karna best hai.')) e.preventDefault();
    });

    function setMsg(v) { if (!msg) return; msg.value = v; updateCount(); msg.focus(); }
    function current() {
        return {
            goal: (document.getElementById('aiGoal')||{}).value || 'lead_followup',
            tone: (document.getElementById('aiTone')||{}).value || 'friendly',
            lang: (document.getElementById('aiLang')||{}).value || 'hinglish',
            city: ((document.getElementById('aiCity')||{}).value || 'Gorakhpur').trim(),
            offer: ((document.getElementById('aiOffer')||{}).value || 'limited plots available').trim(),
            cta: ((document.getElementById('aiCta')||{}).value || '+91 92771 21112').trim()
        };
    }
    function gen() {
        const c = current();
        const name = '{{name}}';
        const city = c.city || 'aapke area';
        const offer = c.offer || 'details available';
        const cta = c.cta || 'reply karein';
        const map = {
            hinglish: {
                lead_followup: `Namaste ${name},\nAPS Dream Homes se baat ho rahi hai. ${city} me ${offer}.\nAgar aap interested ho to site visit/call schedule kar sakte hain.\nContact: ${cta}\nReply STOP for opt-out.`,
                site_visit: `Namaste ${name},\n${city} me site visit plan ho raha hai. ${offer}.\nAapka preferred time batayein, hum visit arrange kar denge.\nContact: ${cta}`,
                offer: `Namaste ${name},\nAPS Dream Homes: ${city} me ${offer}.\nLimited availability hai. Details ke liye reply karein.\nContact: ${cta}`,
                payment_reminder: `Namaste ${name},\nYeh APS Dream Homes se friendly reminder hai. ${offer}.\nKripya payment/details confirm karne ke liye contact karein: ${cta}`,
                booking_update: `Namaste ${name},\nAapki booking/property update (${city}): ${offer}.\nKoi sawal ho to reply karein.\nContact: ${cta}`
            },
            hindi: {
                lead_followup: `नमस्ते ${name},\nAPS Dream Homes की ओर से संदेश। ${city} में ${offer}।\nयदि आप रुचि रखते हैं तो साइट विज़िट/कॉल शेड्यूल कर सकते हैं।\nसंपर्क: ${cta}`,
                site_visit: `नमस्ते ${name},\n${city} में साइट विज़िट का समय तय किया जा सकता है। ${offer}।\nकृपया अपना सुविधाजनक समय बताएं।\nसंपर्क: ${cta}`,
                offer: `नमस्ते ${name},\nAPS Dream Homes: ${city} में ${offer}।\nविवरण के लिए उत्तर दें।\nसंपर्क: ${cta}`,
                payment_reminder: `नमस्ते ${name},\nयह APS Dream Homes की ओर से विनम्र रिमाइंडर है। ${offer}।\nकृपया संपर्क करें: ${cta}`,
                booking_update: `नमस्ते ${name},\nआपकी बुकिंग/प्रॉपर्टी अपडेट (${city}): ${offer}।\nसंपर्क: ${cta}`
            },
            english: {
                lead_followup: `Hello ${name},\nThis is APS Dream Homes. We have ${offer} in ${city}.\nIf you're interested, we can schedule a site visit or call.\nContact: ${cta}\nReply STOP to opt out.`,
                site_visit: `Hello ${name},\nWe can arrange a site visit in ${city}. ${offer}.\nPlease share your preferred time.\nContact: ${cta}`,
                offer: `Hello ${name},\nAPS Dream Homes: ${offer} in ${city}.\nReply for details.\nContact: ${cta}`,
                payment_reminder: `Hello ${name},\nThis is a friendly reminder from APS Dream Homes. ${offer}.\nPlease contact us: ${cta}`,
                booking_update: `Hello ${name},\nBooking/property update (${city}): ${offer}.\nFor any questions, reply to this message.\nContact: ${cta}`
            }
        };
        let out = (map[c.lang] && map[c.lang][c.goal]) ? map[c.lang][c.goal] : map.hinglish.lead_followup;
        if (c.tone === 'professional') out = out.replace('Namaste', 'Namaste').replace('Hello', 'Hello');
        if (c.tone === 'urgent') out += (c.lang === 'english' ? '\nPlease respond today so we can assist you.' : '\nKripya aaj hi reply karein taki hum aapki help kar saken.');
        return out;
    }

    document.getElementById('aiGenerate')?.addEventListener('click', function(){ setMsg(gen()); });
    document.getElementById('aiShorten')?.addEventListener('click', function(){
        const t = (msg && msg.value || '').trim();
        if (!t) return setMsg(gen());
        const lines = t.split(/\n+/).map(s=>s.trim()).filter(Boolean);
        setMsg(lines.slice(0, 4).join('\n'));
    });
    document.getElementById('aiFormal')?.addEventListener('click', function(){
        const t = (msg && msg.value || '').trim();
        if (!t) return setMsg(gen());
        setMsg(t.replace(/^(Hi|Hey)\b/gi, 'Hello').replace(/\bpls\b/gi, 'please').replace(/\bu\b/gi, 'you'));
    });
})();
</script>
