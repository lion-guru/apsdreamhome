<?php
$page_title = $page_title ?? 'Social Media Settings';
$configs = $configs ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$get = fn($k) => htmlspecialchars($configs[$k] ?? '');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-key me-2"></i>Social Media API Settings</h2>
    <a href="<?= BASE_URL ?>/admin/social-media" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Accounts</a>
</div>

<?php if (!empty($meta_configured)): ?>
    <div class="alert alert-success">Facebook auto-post: <strong>configured</strong> (Page ID + token saved). Use the test button below to verify live, then Publish from the Content Queue.</div>
<?php else: ?>
    <div class="alert alert-warning">Facebook auto-post: <strong>not configured yet</strong> — fill Page ID + Page Token below (guide inside the form), save, then Test Connection.</div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Platform API Credentials</h5></div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/admin/social-media/settings/save">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                    <h6 class="text-primary"><i class="fab fa-facebook me-1"></i> Facebook / Instagram</h6>
                    <div class="mb-3">
                        <label class="form-label">App ID</label>
                        <input aria-label="Fb app id" type="text" name="fb_app_id" class="form-control" value="<?= $get('fb_app_id') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">App Secret</label>
                        <input aria-label="Fb app secret" type="password" name="fb_app_secret" class="form-control" value="<?= $get('fb_app_secret') ?>" placeholder="Leave blank to keep existing">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Facebook Page ID (auto-post)</label>
                        <input aria-label="Meta fb page id" type="text" name="meta_fb_page_id" class="form-control" value="<?= $get('meta_fb_page_id') ?>" placeholder="Numeric page ID from Graph API Explorer /me/accounts">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Facebook Page Access Token (auto-post)</label>
                        <input aria-label="Meta fb page token" type="password" name="meta_fb_page_token" class="form-control" value="" placeholder="<?= !empty($meta_configured) ? 'Saved token exists — leave blank to keep it' : 'Paste long-lived page token — treat like a password' ?>" autocomplete="off">
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" id="clearMetaToken" name="clear_meta_token" value="1">
                            <label class="form-check-label small" for="clearMetaToken">Clear the saved page token</label>
                        </div>
                        <div class="form-text">Used by Social Content Queue "Publish now" for Facebook posts. Guide: <code>docs/SOCIAL_AUTOPOST_SETUP.md</code></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Instagram User ID (auto-post, optional)</label>
                        <input aria-label="Meta ig user id" type="text" name="meta_ig_user_id" class="form-control" value="<?= $get('meta_ig_user_id') ?>" placeholder="Numeric IG account ID — after linking IG Business/Creator account to the FB Page">
                        <div class="form-text">Only needed for Instagram auto-post: link the IG Business/Creator account to your Facebook Page first, then paste its numeric ID here. Instagram posts also need a public photo URL on the draft.</div>
                    </div>
                    <details class="mb-3">
                        <summary class="fw-semibold">Token kaise banayein? (5 steps, free)</summary>
                        <ol class="small mt-2 mb-1">
                            <li><b>developers.facebook.com</b> par jao → My Apps → Create App (Business) → naam: APS Marketing.</li>
                            <li><b>Graph API Explorer</b> kholo → apna app chuno → Generate Access Token → permissions: <code>pages_show_list</code>, <code>pages_manage_posts</code>, <code>pages_read_engagement</code>.</li>
                            <li>Query <code>me/accounts</code> chalao → APS Dream Homes page ka <b>id</b> aur token milega.</li>
                            <li>Token ko lamba banao: Access Token Tool se "Extend" dabao (60 din), phir page token dobara lo — ye kabhi expire nahi hota.</li>
                            <li>Page ID + lamba token upar wale boxes me paste karke Save karo, phir neeche Test dabao.</li>
                        </ol>
                        <span class="small text-muted">Poori detail: <code>docs/SOCIAL_AUTOPOST_SETUP.md</code> · Token kisi ko mat bhejo — ye password jaisa hai.</span>
                    </details>
                    <div class="mb-3">
                        <button type="submit" formaction="<?= BASE_URL ?>/admin/social-media/settings/test-meta" formmethod="post" class="btn btn-outline-primary btn-sm"><i class="fas fa-plug me-1"></i>Test Facebook Connection</button>
                        <span class="small text-muted ms-2">Save karne ke baad dabao — page ka naam dikhega to sab sahi hai.</span>
                    </div>

                    <hr>
                    <h6 class="text-info"><i class="fab fa-linkedin me-1"></i> LinkedIn</h6>
                    <div class="mb-3">
                        <label class="form-label">Client ID</label>
                        <input aria-label="Li client id" type="text" name="li_client_id" class="form-control" value="<?= $get('li_client_id') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Client Secret</label>
                        <input aria-label="Li client secret" type="password" name="li_client_secret" class="form-control" value="<?= $get('li_client_secret') ?>" placeholder="Leave blank to keep existing">
                    </div>

                    <hr>
                    <h6 class="text-success"><i class="fab fa-whatsapp me-1"></i> WhatsApp Business</h6>
                    <div class="mb-3">
                        <label class="form-label">Phone Number ID</label>
                        <input aria-label="Wa phone id" type="text" name="wa_phone_id" class="form-control" value="<?= $get('wa_phone_id') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Access Token</label>
                        <input aria-label="Wa token" type="password" name="wa_token" class="form-control" value="<?= $get('wa_token') ?>" placeholder="Leave blank to keep existing">
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Settings</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-warning">
            <div class="card-header bg-warning text-dark"><i class="fas fa-shield-alt me-1"></i> Security Note</div>
            <div class="card-body small">
                <p>API secrets are stored in the <code>site_content</code> table. For production, consider moving these to environment variables or an encrypted vault.</p>
                <p class="mb-0">These credentials are used by the lead sync engine when polling Facebook Lead Gen Forms, LinkedIn, and WhatsApp Business APIs.</p>
            </div>
        </div>
    </div>
</div>
