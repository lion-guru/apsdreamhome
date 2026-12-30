<?php
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$settings = $settings ?? [];
$isConfigured = $isConfigured ?? ($is_configured ?? false);
$whatsappLiveStatus = $whatsapp_live_status ?? null;
$liveOk = is_array($whatsappLiveStatus) && !empty($whatsappLiveStatus['success']);
$liveMessage = is_array($whatsappLiveStatus) ? (string) ($whatsappLiveStatus['message'] ?? '') : '';
$messageCount = $messageCount ?? 0;
$webhookUrl = rtrim($base, '/') . '/api/communication/whatsapp-webhook';
?>

<div class="container-fluid px-4">
    <h4 class="mb-4"><i class="fab fa-whatsapp me-2 text-success"></i>WhatsApp Settings</h4>

    <?php if ($isConfigured && $liveOk): ?>
        <div class="alert alert-success">
            <strong><i class="fas fa-signal me-1"></i>WhatsApp: Connected (live-checked)</strong> — Token saved hai aur Meta ne abhi accept kiya hai, messages ja sakte hain.
            <span class="d-block mt-1">Messages logged: <strong><?= (int) ($messageCount ?? 0) ?> total</strong> • Is mahine: <strong><?= (int) ($sentThisMonth ?? 0) ?></strong> • Last sent: <strong><?= htmlspecialchars((string) ($lastSentAt ?? 'kabhi nahi'), ENT_QUOTES, 'UTF-8') ?></strong></span>
            <span class="small d-block mt-1">Meta per template message charge karta hai — ye count hi aapka andaz kharcha batayega. Bina template approve kiye marketing message nahi jayega.</span>
        </div>
    <?php elseif ($isConfigured): ?>
        <div class="alert alert-danger">
            <strong><i class="fas fa-exclamation-triangle me-1"></i>WhatsApp: Saved, lekin Meta reject kar raha hai</strong> — Token saved hai isliye pehle "Active" dikhta tha, lekin live check fail hai. Tab tak WhatsApp messages nahi jayenge.
            <?php if ($liveMessage !== ''): ?>
                <span class="d-block mt-1 small">Meta: <?= htmlspecialchars($liveMessage, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <span class="d-block mt-1 small">Fix: aps-system ka naya system token banao aur yahan paste karke Save karo. Token expired/invalid hone par yahi hal dikhega.</span>
            <span class="d-block mt-1">Messages logged: <strong><?= (int) ($messageCount ?? 0) ?> total</strong> • Is mahine: <strong><?= (int) ($sentThisMonth ?? 0) ?></strong> • Last sent: <strong><?= htmlspecialchars((string) ($lastSentAt ?? 'kabhi nahi'), ENT_QUOTES, 'UTF-8') ?></strong></span>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <strong><i class="fas fa-pause-circle me-1"></i>WhatsApp: Inactive</strong> — setup baaki hai (Phone Number ID + Access Token chahiye).
            <span class="d-block mt-1">Messages logged: <strong><?= (int) ($messageCount ?? 0) ?> total</strong> • Is mahine: <strong><?= (int) ($sentThisMonth ?? 0) ?></strong> • Last sent: <strong><?= htmlspecialchars((string) ($lastSentAt ?? 'kabhi nahi'), ENT_QUOTES, 'UTF-8') ?></strong></span>
            <span class="small d-block mt-1">Setup complete hone tak koi message nahi jayega aur koi paisa nahi lagega.</span>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">API Configuration</h5>
                </div>
                <div class="card-body aps-cp-card-body">
                    <form method="post" action="<?php echo e($base); ?>/admin/whatsapp/settings">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="mb-3">
                            <label class="form-label">Phone Number ID <span class="text-danger">*</span></label>
                            <input aria-label="Whatsapp phone number id" type="text" name="whatsapp_phone_number_id" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['whatsapp_phone_number_id'] ?? $_ENV['WHATSAPP_PHONE_NUMBER_ID'] ?? ''); ?>"
                                   placeholder="e.g. 123456789012345">
                            <div class="form-text">Meta Business WhatsApp Phone Number ID</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Access Token <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input aria-label="Whatsapp access token" type="password" name="whatsapp_access_token" class="form-control" id="waToken"
                                       value=""
                                       placeholder="<?php echo !empty($settings['whatsapp_access_token']) ? 'Saved: ••••' . htmlspecialchars(substr((string)$settings['whatsapp_access_token'], -4)) . ' — leave blank to keep' : 'Long-lived access token'; ?>">
                                <button class="btn btn-outline-secondary" type="button" onclick="const t=document.getElementById('waToken'); t.type=t.type==='password'?'text':'password'" aria-label="WhatsApp"><i class="fas fa-eye"></i></button>
                            </div>
                            <div class="form-text">Paste your permanent/long-lived Meta access token</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Business Account ID</label>
                            <input aria-label="Whatsapp business account id" type="text" name="whatsapp_business_account_id" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['whatsapp_business_account_id'] ?? $_ENV['WHATSAPP_BUSINESS_ACCOUNT_ID'] ?? ''); ?>"
                                   placeholder="e.g. 123456789012345">
                            <div class="form-text">Meta WhatsApp Business Account ID (for template sync)</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Webhook Verify Token</label>
                            <input aria-label="Whatsapp webhook verify token" type="password" name="whatsapp_webhook_verify_token" class="form-control"
                                   value=""
                                   placeholder="<?php echo !empty($settings['whatsapp_webhook_verify_token'] ?? $_ENV['WHATSAPP_WEBHOOK_VERIFY_TOKEN'] ?? '') ? 'Saved: ••••' . htmlspecialchars(substr((string)($settings['whatsapp_webhook_verify_token'] ?? $_ENV['WHATSAPP_WEBHOOK_VERIFY_TOKEN']), -4)) . ' — leave blank to keep' : 'Webhook verify token'; ?>">
                            <div class="form-text">Set this same token in Meta App Dashboard webhook settings</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Commerce Catalog ID</label>
                            <input aria-label="Whatsapp catalog id" type="text" name="whatsapp_catalog_id" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['whatsapp_catalog_id'] ?? $_ENV['WHATSAPP_CATALOG_ID'] ?? ''); ?>"
                                   placeholder="Meta Commerce Manager catalog ID">
                            <div class="form-text">Required for Single Product and Multi-Product (product_list) messages</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Cloud API Version</label>
                            <input aria-label="Whatsapp api version" type="text" name="whatsapp_api_version" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['whatsapp_api_version'] ?? $_ENV['WHATSAPP_API_VERSION'] ?? 'v21.0'); ?>"
                                   placeholder="v21.0">
                            <div class="form-text">Meta Graph API version (v21.0 or higher)</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Meta App Secret (Webhook HMAC)</label>
                            <input aria-label="Whatsapp app secret" type="password" name="whatsapp_app_secret" class="form-control" value=""
                                   placeholder="<?php echo !empty($settings['whatsapp_app_secret']) ? 'Saved: ••••' . htmlspecialchars(substr((string)$settings['whatsapp_app_secret'], -4)) . ' — leave blank to keep' : 'Meta App Secret'; ?>">
                            <div class="form-text">Enables X-Hub-Signature-256 verification on incoming webhooks (recommended)</div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Save Settings
                        </button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-paper-plane me-1"></i> Test Message</h5>
                </div>
                <div class="card-body aps-cp-card-body">
                    <form method="post" action="<?php echo e($base); ?>/admin/whatsapp/test">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="mb-3">
                            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input aria-label="Test phone" type="text" name="test_phone" class="form-control" placeholder="+919XXXXXXXXX" required>
                            <div class="form-text">Include country code (e.g. +919XXXXXXXXX)</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea aria-label="Test message" name="test_message" class="form-control" rows="2" placeholder="Leave blank to use default test message"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <i class="fab fa-whatsapp me-1"></i> Send Test Message
                        </button>
                    </form>
                    <?php if (!$isConfigured): ?>
                        <div class="alert alert-info mt-3 mb-0 py-2">
                            <i class="fas fa-info-circle me-1"></i> No API credentials configured. Test messages will be <strong>logged to the database</strong> but not actually sent.
                        </div>
                    <?php elseif (!$liveOk): ?>
                        <div class="alert alert-warning mt-3 mb-0 py-2">
                            <i class="fas fa-exclamation-triangle me-1"></i> Saved token abhi Meta par reject ho raha hai — test message fail hoga. Pehle naya token save karo.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-1"></i> Status</h5>
                </div>
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="me-3">
                            <?php if ($isConfigured && $liveOk): ?>
                                <span class="badge bg-success fs-6"><i class="fas fa-check-circle me-1"></i> Connected (live)</span>
                            <?php elseif ($isConfigured): ?>
                                <span class="badge bg-warning text-dark fs-6"><i class="fas fa-exclamation-triangle me-1"></i> Saved · Meta rejected</span>
                            <?php else: ?>
                                <span class="badge bg-secondary fs-6"><i class="fas fa-times-circle me-1"></i> Disconnected</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="table-responsive"><table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted">Messages Logged:</td>
                            <td class="text-end fw-bold"><?php echo e($messageCount); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">API Version:</td>
                            <td class="text-end"><?php echo htmlspecialchars($settings['whatsapp_api_version'] ?? $_ENV['WHATSAPP_API_VERSION'] ?? 'v21.0'); ?></td>
                        </tr>
                    </table></div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="mb-1 fw-bold"><i class="fas fa-box-open me-1 text-success"></i> Catalog &amp; Carousel Sender</h6>
                        <div class="text-muted small">Select active plots and build a Multi-Product (<code>product_list</code>) or Interactive Carousel WhatsApp message (dry-run by default).</div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?php echo e($base); ?>/admin/whatsapp/hub" class="btn btn-sm btn-outline-secondary">Workflow Hub</a>
                        <a href="<?php echo e($base); ?>/admin/whatsapp/catalog-send" class="btn btn-sm btn-outline-success"><i class="fas fa-paper-plane me-1"></i> Open Sender</a>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-link me-1"></i> Webhook URL</h5>
                </div>
                <div class="card-body aps-cp-card-body">
                    <p class="text-muted small mb-2">Set this URL in your Meta App Dashboard &rarr; WhatsApp &rarr; Configuration &rarr; Webhook:</p>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($webhookUrl ?? ''); ?>" readonly onclick="this.select()">
                        <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(this.previousElementSibling.value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',2000)">
                            Copy
                        </button>
                    </div>
                    <div class="mt-2 small text-muted">
                        <?php $waVerifyToken = trim((string) ($settings['whatsapp_webhook_verify_token'] ?? $_ENV['WHATSAPP_WEBHOOK_VERIFY_TOKEN'] ?? '')); ?>
                        <strong>Verify Token:</strong> <code><?= $waVerifyToken !== '' ? '••••' . htmlspecialchars(substr($waVerifyToken, -4), ENT_QUOTES, 'UTF-8') : 'not set' ?></code>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-list me-1"></i> Quick Links</h5>
                </div>
                <div class="card-body py-2">
                    <a href="<?php echo e($base); ?>/admin/whatsapp/templates" class="btn btn-outline-primary btn-sm w-100 mb-2">
                        <i class="fas fa-layer-group me-1"></i> Manage Templates
                    </a>
                    <a href="https://developers.facebook.com/docs/whatsapp/cloud-api" target="_blank" class="btn btn-outline-info btn-sm w-100 mb-2">
                        <i class="fas fa-external-link-alt me-1"></i> Meta Cloud API Docs
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
