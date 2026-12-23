<?php
/**
 * Admin desk for wallet activation packages.
 * Routes: GET /admin/activation-packages, POST .../save, POST .../toggle
 */
$packages = $packages ?? [];
$base = defined('BASE_URL') ? BASE_URL : '/apsdreamhome';
$csrf = htmlspecialchars((string)($_SESSION['csrf_token'] ?? ($csrf_token ?? '')), ENT_QUOTES, 'UTF-8');

// Consume flash messages (the admin layout would otherwise render them after
// this content; consuming here keeps exactly one render).
$flashSuccess = $_SESSION['success'] ?? null;
unset($_SESSION['success']);
$flashError = $_SESSION['error'] ?? null;
unset($_SESSION['error']);
$flashInfo = $_SESSION['info'] ?? null;
unset($_SESSION['info']);
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="mb-0"><i class="fas fa-wallet me-2"></i>Wallet Activation Packages</h4>
        <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/listing-settings">
            <i class="fas fa-cog me-1"></i>Listing Settings
        </a>
    </div>

    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars((string)$flashSuccess, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($flashError !== null): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars((string)$flashError, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($flashInfo !== null): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-info-circle me-2"></i><?= htmlspecialchars((string)$flashInfo, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="alert alert-info">
        <i class="fas fa-info-circle me-1"></i>
        <strong>Honest note:</strong> prices and referral percentages here drive the wallet activation
        purchase pages (customer, associate, agent and auth wallet activation). Changing a price
        <strong>does not</strong> change existing purchases &mdash; each purchase stores its own
        <code>amount_paid</code> at the time of payment. Packages cannot be deleted because purchases
        reference them; deactivating hides a package from purchase pages but keeps its history.
        The slug is generated once from the name and is not changed afterwards.
        Effective referral payout is clamped to L1 + L2 &le; 30% at display/purchase time.
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-box me-1"></i>Existing packages</span>
            <span class="badge bg-secondary"><?= count($packages) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Slug</th>
                        <th scope="col">Price</th>
                        <th scope="col">Referral L1</th>
                        <th scope="col">Referral L2</th>
                        <th scope="col">Active</th>
                        <th scope="col">Sort</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($packages)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No wallet activation packages found for this tenant yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($packages as $pkg): ?>
                        <?php
                        $pkgId = (int)($pkg['id'] ?? 0);
                        $isActive = ((int)($pkg['is_active'] ?? 0)) === 1;
                        $pkgName = (string)($pkg['name'] ?? '');
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($pkgName, ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($pkg['description'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars((string)$pkg['description'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td><code><?= htmlspecialchars((string)($pkg['slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td>&#8377;<?= number_format((float)($pkg['price'] ?? 0), 2) ?></td>
                            <td><?= number_format((float)($pkg['referral_pct_l1'] ?? 0), 2) ?>%</td>
                            <td><?= number_format((float)($pkg['referral_pct_l2'] ?? 0), 2) ?>%</td>
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int)($pkg['sort_order'] ?? 0) ?></td>
                            <td class="text-nowrap">
                                <form method="POST" action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/activation-packages/toggle" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="id" value="<?= $pkgId ?>">
                                    <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                        <i class="fas <?= $isActive ? 'fa-toggle-off' : 'fa-toggle-on' ?> me-1"></i><?= $isActive ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="8" class="bg-light">
                                <details>
                                    <summary class="text-primary" role="button">
                                        <i class="fas fa-edit me-1"></i>Edit <?= htmlspecialchars($pkgName, ENT_QUOTES, 'UTF-8') ?>
                                    </summary>
                                    <form method="POST" action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/activation-packages/save" class="row g-2 mt-1">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <input type="hidden" name="id" value="<?= $pkgId ?>">
                                        <div class="col-md-4">
                                            <label class="form-label small mb-0" for="name-<?= $pkgId ?>">Name</label>
                                            <input id="name-<?= $pkgId ?>" type="text" name="name" class="form-control form-control-sm" maxlength="100" required
                                                   value="<?= htmlspecialchars($pkgName, ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-0" for="price-<?= $pkgId ?>">Price (&#8377;)</label>
                                            <input id="price-<?= $pkgId ?>" type="number" step="0.01" min="0" max="1000000000" name="price" class="form-control form-control-sm" required
                                                   value="<?= htmlspecialchars((string)($pkg['price'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-0" for="l1-<?= $pkgId ?>">Referral L1 (%)</label>
                                            <input id="l1-<?= $pkgId ?>" type="number" step="0.01" min="0" max="100" name="referral_pct_l1" class="form-control form-control-sm"
                                                   placeholder="keep <?= htmlspecialchars((string)($pkg['referral_pct_l1'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                   value="<?= htmlspecialchars((string)($pkg['referral_pct_l1'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-0" for="l2-<?= $pkgId ?>">Referral L2 (%)</label>
                                            <input id="l2-<?= $pkgId ?>" type="number" step="0.01" min="0" max="100" name="referral_pct_l2" class="form-control form-control-sm"
                                                   placeholder="keep <?= htmlspecialchars((string)($pkg['referral_pct_l2'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                   value="<?= htmlspecialchars((string)($pkg['referral_pct_l2'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label small mb-0" for="sort-<?= $pkgId ?>">Sort order</label>
                                            <input id="sort-<?= $pkgId ?>" type="number" step="1" name="sort_order" class="form-control form-control-sm"
                                                   value="<?= (int)($pkg['sort_order'] ?? 0) ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small mb-0" for="desc-<?= $pkgId ?>">Description (optional)</label>
                                            <input id="desc-<?= $pkgId ?>" type="text" name="description" class="form-control form-control-sm" maxlength="2000"
                                                   value="<?= htmlspecialchars((string)($pkg['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small mb-0" for="features-<?= $pkgId ?>">Features (JSON, optional &mdash; blank keeps current)</label>
                                            <textarea id="features-<?= $pkgId ?>" name="features" rows="2" class="form-control form-control-sm font-monospace" maxlength="20000"><?= htmlspecialchars((string)($pkg['features'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>Save changes</button>
                                            <span class="small text-muted ms-2">Blank referral fields keep the current values. Active state is changed only by the toggle button.</span>
                                        </div>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-plus me-1"></i>New package</div>
        <div class="card-body">
            <form method="POST" action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/activation-packages/save" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="col-md-4">
                    <label class="form-label small mb-0" for="new-name">Name</label>
                    <input id="new-name" type="text" name="name" class="form-control form-control-sm" maxlength="100" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0" for="new-price">Price (&#8377;)</label>
                    <input id="new-price" type="number" step="0.01" min="0" max="1000000000" name="price" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0" for="new-l1">Referral L1 (%)</label>
                    <input id="new-l1" type="number" step="0.01" min="0" max="100" name="referral_pct_l1" class="form-control form-control-sm" placeholder="default 20">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0" for="new-l2">Referral L2 (%)</label>
                    <input id="new-l2" type="number" step="0.01" min="0" max="100" name="referral_pct_l2" class="form-control form-control-sm" placeholder="default 5">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0" for="new-sort">Sort order</label>
                    <input id="new-sort" type="number" step="1" name="sort_order" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-6">
                    <label class="form-label small mb-0" for="new-desc">Description (optional)</label>
                    <input id="new-desc" type="text" name="description" class="form-control form-control-sm" maxlength="2000">
                </div>
                <div class="col-md-6">
                    <label class="form-label small mb-0" for="new-features">Features (JSON, optional &mdash; e.g. {"emi_payment":true})</label>
                    <textarea id="new-features" name="features" rows="2" class="form-control form-control-sm font-monospace" maxlength="20000">{}</textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1"></i>Create package</button>
                    <span class="small text-muted ms-2">New packages start active. Slug is generated from the name automatically.</span>
                </div>
            </form>
        </div>
    </div>
</div>
