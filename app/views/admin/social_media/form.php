<?php
$page_title = $page_title ?? 'Social Account';
$platforms = $platforms ?? [];
$account = $account ?? null;
$csrf = $_SESSION['csrf_token'] ?? '';
$isEdit = !empty($account);
$selectedPlatform = $isEdit ? (string)($account['platform'] ?? '') : (string)($_GET['platform'] ?? '');
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1"><i class="fas fa-plug me-2"></i><?= $isEdit ? 'Edit' : 'Connect' ?> Social Account</h2>
        <p class="text-muted mb-0">Connect Facebook/Instagram/WhatsApp etc. for lead sync and campaign publishing.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/social-media" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="<?= $isEdit ? BASE_URL . '/admin/social-media/update/' . (int)$account['id'] : BASE_URL . '/admin/social-media/store' ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                    <div class="mb-3">
                        <label class="form-label">Platform</label>
                        <select aria-label="Platform" name="platform" id="platformSelect" class="form-select" <?= $isEdit ? 'disabled' : 'required' ?>>
                            <option value="">Select Platform</option>
                            <?php foreach ($platforms as $key => $label): ?>
                                <option value="<?= htmlspecialchars((string)$key) ?>" <?= ($selectedPlatform === (string)$key) ? 'selected' : '' ?>><?= htmlspecialchars((string)$label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isEdit): ?><input type="hidden" name="platform" value="<?= htmlspecialchars((string)$account['platform']) ?>"><?php endif; ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Account / Page Name</label>
                            <input aria-label="Account name" type="text" name="account_name" class="form-control" value="<?= $isEdit ? htmlspecialchars((string)($account['account_name'] ?? '')) : '' ?>" placeholder="e.g. APS Dream Homes Official" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Platform Account / Page ID</label>
                            <input aria-label="Account id" type="text" name="account_id" class="form-control" value="<?= $isEdit ? htmlspecialchars((string)($account['account_id'] ?? '')) : '' ?>" placeholder="Facebook Page ID / IG Business ID" <?= $isEdit ? 'readonly' : 'required' ?>>
                            <?php if ($isEdit): ?><small class="text-muted">Account ID locked for safety.</small><?php endif; ?>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Account Type</label>
                            <select aria-label="Account type" name="account_type" class="form-select">
                                <option value="business_page" <?= $isEdit && ($account['account_type'] ?? 'business_page') === 'business_page' ? 'selected' : '' ?>>Business Page</option>
                                <option value="personal" <?= $isEdit && ($account['account_type'] ?? '') === 'personal' ? 'selected' : '' ?>>Personal</option>
                                <option value="group" <?= $isEdit && ($account['account_type'] ?? '') === 'group' ? 'selected' : '' ?>>Group</option>
                                <option value="ads_account" <?= $isEdit && ($account['account_type'] ?? '') === 'ads_account' ? 'selected' : '' ?>>Ads Account</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select aria-label="Status" name="status" class="form-select">
                                <option value="connected" <?= $isEdit && ($account['status'] ?? 'connected') === 'connected' ? 'selected' : '' ?>>Connected</option>
                                <option value="expired" <?= $isEdit && ($account['status'] ?? '') === 'expired' ? 'selected' : '' ?>>Expired</option>
                                <option value="revoked" <?= $isEdit && ($account['status'] ?? '') === 'revoked' ? 'selected' : '' ?>>Revoked</option>
                                <option value="error" <?= $isEdit && ($account['status'] ?? '') === 'error' ? 'selected' : '' ?>>Error</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3 mb-3">
                        <label class="form-label">Access Token <small class="text-muted">(long-lived preferred)</small></label>
                        <textarea aria-label="Access token" name="access_token" class="form-control" rows="4" placeholder="Paste platform access token here"><?= $isEdit ? htmlspecialchars((string)($account['access_token'] ?? '')) : '' ?></textarea>
                        <small class="text-muted">Token save hoga system me. Kabhi bhi token chat/log me share mat karo.</small>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Refresh Token (optional)</label>
                            <input aria-label="Refresh token" type="text" name="refresh_token" class="form-control" value="<?= $isEdit ? htmlspecialchars((string)($account['refresh_token'] ?? '')) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Token Expires At (optional)</label>
                            <input aria-label="Token expires at" type="datetime-local" name="token_expires_at" class="form-control" value="<?= $isEdit && !empty($account['token_expires_at']) ? date('Y-m-d\TH:i', strtotime((string)$account['token_expires_at'])) : '' ?>">
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4 flex-wrap">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> <?= $isEdit ? 'Update' : 'Connect' ?> Account</button>
                        <a href="<?= BASE_URL ?>/admin/social-media" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-3 border-info">
            <div class="card-header bg-info text-white"><i class="fas fa-robot me-1"></i> AI / System Setup Assistant</div>
            <div class="card-body small">
                <div class="mb-2"><strong>AI/system khud kya kar sakta hai:</strong></div>
                <ul class="mb-3 ps-3">
                    <li>Config fields check karna (Page ID/token missing etc.).</li>
                    <li>Saved connection ko test/sync karne me help (existing tools/routes se).</li>
                    <li>Campaign publish flow me Facebook/Instagram draft/publish attempt karna (jab token connected ho).</li>
                    <li>Step-by-step guide aur error ka next action batana.</li>
                </ul>
                <div class="mb-2"><strong>Owner ko kya karna hoga (Meta side):</strong></div>
                <ul class="mb-0 ps-3 text-muted">
                    <li>Meta Developer account + app create/approve.</li>
                    <li>Facebook Page / Instagram Business account linking.</li>
                    <li>Permissions/token generate karna.</li>
                    <li>Token yahan paste karna (chat me nahi).</li>
                </ul>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Step-by-step (platform wise)</strong></div>
            <div class="card-body small" id="setupSteps">
                <div class="platform-steps" data-platform="facebook">
                    <div class="fw-semibold mb-1">Facebook / Instagram</div>
                    <ol class="ps-3 mb-2">
                        <li>Meta for Developers me app banao (Business type).</li>
                        <li>Facebook Page connect karo; Instagram ko Business/Professional account bana kar Page se link karo.</li>
                        <li>Graph API permissions lo (page access, posting/lead access as needed).</li>
                        <li>Long-lived Page Access Token generate karo.</li>
                        <li>Yahan Page ID + token paste karke Connect karo.</li>
                        <li>Social Media list me Sync/Test karo; phir campaign me Facebook/Instagram channel use karo.</li>
                    </ol>
                </div>
                <div class="platform-steps" data-platform="whatsapp" style="display:none;">
                    <div class="fw-semibold mb-1">WhatsApp Business</div>
                    <ol class="ps-3 mb-2">
                        <li>Meta Business Manager me WhatsApp Business setup karo.</li>
                        <li>Phone Number ID + access token lo.</li>
                        <li>Template approve karao.</li>
                        <li>Yahan account/token save karo aur WhatsApp Settings/Templates verify karo.</li>
                    </ol>
                </div>
                <div class="platform-steps" data-platform="linkedin" style="display:none;">
                    <div class="fw-semibold mb-1">LinkedIn</div>
                    <ol class="ps-3 mb-2">
                        <li>LinkedIn Developer app banao.</li>
                        <li>Client ID/secret + required permissions lo.</li>
                        <li>Account/page details aur token save karo.</li>
                    </ol>
                </div>
                <div class="platform-steps" data-platform="google" style="display:none;">
                    <div class="fw-semibold mb-1">Google</div>
                    <ol class="ps-3 mb-2">
                        <li>Google Cloud project + API credentials banao.</li>
                        <li>Business Profile/API access configure karo.</li>
                        <li>Token/details yahan save karo.</li>
                    </ol>
                </div>
                <div class="platform-steps" data-platform="twitter" style="display:none;">
                    <div class="fw-semibold mb-1">Twitter / X</div>
                    <ol class="ps-3 mb-2">
                        <li>X Developer app banao.</li>
                        <li>API keys/tokens lo.</li>
                        <li>Account details yahan save karo.</li>
                    </ol>
                </div>
                <div class="text-muted">Note: External app approval/permissions Meta/LinkedIn/Google/X side par owner action se hi hongi. System unko safe tarike se store/use karega.</div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const sel = document.getElementById('platformSelect');
    function sync() {
        const v = (sel && sel.value) || 'facebook';
        document.querySelectorAll('.platform-steps').forEach(function(el){
            el.style.display = (el.getAttribute('data-platform') === v) ? 'block' : 'none';
        });
    }
    if (sel) sel.addEventListener('change', sync);
    sync();
})();
</script>
