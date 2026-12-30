<?php
$page_title = $page_title ?? 'Create Campaign';
$page_heading = $page_heading ?? 'Create Marketing Campaign';
$content = $content ?? '';
$templates = $templates ?? [];
$audience_count = $audience_count ?? 0;
ob_start();
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1">Create Marketing Campaign</h2>
            <p class="text-muted mb-0">Draft first, review, then send/schedule. No accidental send on this form.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/marketing-campaigns" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Campaigns
        </a>
    </div>

    <div class="alert alert-info border-0 shadow-sm mb-4">
        <strong><i class="fas fa-lightbulb me-1"></i>Simple flow:</strong>
        <span class="small">1. Name + channel + audience → 2. Write message/template → 3. Save as Draft (recommended) → 4. Open campaign and Send when ready.</span>
    </div>

    <form method="POST" action="<?= BASE_URL ?>/admin/marketing-campaigns/store" id="campaignCreateForm">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header py-3">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2 text-primary"></i>1. Campaign Details</h5>
                    </div>
                    <div class="card-body aps-cp-card-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Campaign Name <span class="text-danger">*</span></label>
                                <input aria-label="Name" type="text" class="form-control" name="name" required maxlength="120" placeholder="e.g. Diwali Plot Offer 2026 - Gorakhpur">
                                <small class="text-muted">Use a clear name (offer + city + month). Avoid "test" unless it's actually a test.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Channel <span class="text-danger">*</span></label>
                                <select aria-label="Type" class="form-select" name="type" id="typeSelect" required onchange="updateFields()">
                                    <option value="email">Email</option>
                                    <option value="sms">SMS</option>
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="facebook">Facebook (needs Meta connection)</option>
                                    <option value="instagram">Instagram (needs Meta connection)</option>
                                    <option value="push">Push Notification (not connected)</option>
                                    <option value="multi">Multi-channel (not connected)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Save Status <span class="text-danger">*</span></label>
                                <select aria-label="Status" class="form-select" name="status" required>
                                    <option value="draft" selected>Draft (recommended - review before sending)</option>
                                    <option value="scheduled">Scheduled (set schedule time below)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Template (optional)</label>
                                <select aria-label="Template id" class="form-select" name="template_id" id="templateSelect" onchange="loadTemplate()">
                                    <option value="">No template - write custom message</option>
                                    <?php foreach ($templates as $t): ?>
                                        <option value="<?= (int)$t['id'] ?>" data-type="<?= htmlspecialchars((string)($t['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-subject="<?= htmlspecialchars((string)($t['subject'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-body="<?= htmlspecialchars((string)($t['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)($t['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars(ucfirst((string)($t['type'] ?? 'template')), ENT_QUOTES, 'UTF-8') ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Schedule Time (optional)</label>
                                <input aria-label="Scheduled at" type="datetime-local" class="form-control" name="scheduled_at" id="scheduledAt">
                                <small class="text-muted">Only needed when status is Scheduled.</small>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Internal Note (optional)</label>
                                <textarea aria-label="Description" class="form-control" name="description" rows="2" placeholder="Internal note: purpose, audience, offer validity etc. (not sent to customers)"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header py-3">
                        <h5 class="mb-0"><i class="fas fa-pen me-2 text-primary"></i>2. Message Content</h5>
                    </div>
                    <div class="card-body aps-cp-card-body">
                        <div class="mb-3" id="subjectGroup">
                            <label class="form-label">Email Subject</label>
                            <input aria-label="Subject" type="text" class="form-control" name="subject" id="subjectField" placeholder="e.g. Premium plots in Gorakhpur - limited offer">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message Body <span class="text-danger">*</span></label>
                            <textarea aria-label="Content" class="form-control" name="content" id="contentField" rows="10" required placeholder="Namaste {{name}},&#10;&#10;Aapke liye {{city}} me property options available hain...&#10;&#10;Details: {{link}}"></textarea>
                            <small class="text-muted">You can use variables: <code>{{name}}</code> <code>{{city}}</code> <code>{{price}}</code> <code>{{location}}</code> <code>{{area}}</code> <code>{{link}}</code></small>
                        </div>
                        <div class="alert alert-light border small mb-0">
                            <strong>Preview tip:</strong> Save as Draft, then open the campaign to review before sending. For SMS/WhatsApp keep message short and clear.
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header py-3">
                        <h5 class="mb-0"><i class="fas fa-users me-2 text-primary"></i>3. Audience</h5>
                    </div>
                    <div class="card-body aps-cp-card-body">
                        <div class="mb-3">
                            <label class="form-label">Estimated Audience (current system)</label>
                            <input type="text" class="form-control" value="<?= number_format((int)$audience_count) ?> users (before filters)" disabled>
                            <small class="text-muted">Actual recipients are calculated when campaign is sent.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">User Role Filter</label>
                            <select aria-label="Audience role" class="form-select" name="audience_role">
                                <option value="">All users</option>
                                <option value="customer">Customers only</option>
                                <option value="associate">Associates</option>
                                <option value="agent">Agents</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">City Filter (optional)</label>
                            <input aria-label="Audience city" type="text" class="form-control" name="audience_city" placeholder="e.g. Gorakhpur">
                        </div>
                        <div class="small text-muted">
                            <i class="fas fa-shield-alt me-1"></i>Safety: this form only saves the campaign. Sending happens from the campaign detail page.
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header py-3">
                        <h5 class="mb-0"><i class="fas fa-sliders-h me-2 text-primary"></i>4. Settings</h5>
                    </div>
                    <div class="card-body aps-cp-card-body">
                        <div class="mb-3">
                            <label class="form-label">Budget (INR)</label>
                            <input aria-label="Budget amount" type="number" min="0" step="0.01" class="form-control" name="budget_amount" placeholder="0.00">
                            <small class="text-muted">Budget record only (no auto spend).</small>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="auto_launch" id="auto_launch" value="1">
                            <label class="form-check-label" for="auto_launch">Auto-launch on schedule (when scheduler runs)</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="track_conversions" id="track_conversions" value="1">
                            <label class="form-check-label" for="track_conversions">Track conversions (basic tracking record)</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="notify_on_complete" id="notify_on_complete" value="1" checked>
                            <label class="form-check-label" for="notify_on_complete">Notify admin on completion/failure</label>
                        </div>
                        <div class="border rounded p-2 bg-light">
                            <div class="small fw-semibold mb-1">Facebook / Instagram setup</div>
                            <div class="small text-muted">
                                1) Meta Developer app banao → 2) Facebook Page / Instagram Business account connect karo → 3) permissions/token lo (Graph API) → 4) Admin me Social Media Integration / config me token save karo → 5) yahan Facebook/Instagram campaign banao aur Send Now.
                                <br><strong>Status:</strong> code path ready, but live posting tabhi hogi jab Meta config connected ho.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body aps-cp-card-body">
                        <div class="fw-semibold mb-2">Before saving</div>
                        <ul class="small text-muted mb-0 ps-3">
                            <li>Name is clear and not a test name.</li>
                            <li>Message has correct offer/details.</li>
                            <li>Audience filter is correct.</li>
                            <li>Use Draft if not 100% ready.</li>
                        </ul>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="fas fa-save me-1"></i> Save Campaign
                </button>
                <a href="<?= BASE_URL ?>/admin/marketing-campaigns" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
function loadTemplate() {
    const sel = document.getElementById('templateSelect');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const subject = opt.dataset.subject || '';
    const body = opt.dataset.body || '';
    const type = opt.dataset.type || '';
    if (subject && document.getElementById('subjectField')) document.getElementById('subjectField').value = subject;
    if (body && document.getElementById('contentField')) document.getElementById('contentField').value = body;
    if (type && document.getElementById('typeSelect')) document.getElementById('typeSelect').value = type;
    updateFields();
}
function updateFields() {
    const type = document.getElementById('typeSelect').value;
    const subjectGroup = document.getElementById('subjectGroup');
    if (subjectGroup) subjectGroup.style.display = (type === 'email' || type === 'multi') ? 'block' : 'none';
}
updateFields();
</script>

<?php
$content = ob_get_clean();
include APP_PATH . '/views/layouts/admin.php';
