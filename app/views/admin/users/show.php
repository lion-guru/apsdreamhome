<?php
$user = is_array($user ?? null) ? $user : [];
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$activeTab = preg_replace('/[^a-z0-9_-]/i', '', (string)($_GET['tab'] ?? 'overview'));
if ($activeTab === '') { $activeTab = 'overview'; }
$csrf = (string)($_SESSION['csrf_token'] ?? '');

$userId = (int)($user['id'] ?? 0);
$name = (string)($user['name'] ?? 'Unknown User');
$email = (string)($user['email'] ?? '');
$customerId = (string)($user['customer_id'] ?? ($userId > 0 ? ('ID: ' . $userId) : ''));
$role = (string)($user['role'] ?? 'user');
$status = strtolower((string)($user['status'] ?? 'inactive'));

$roleColors = ['admin'=>'danger','super_admin'=>'danger','manager'=>'primary','employee'=>'secondary','telecaller'=>'info','associate'=>'warning','agent'=>'success','customer'=>'dark','user'=>'secondary'];
$roleColor = $roleColors[$role] ?? 'secondary';
$statusColor = $status === 'active' ? 'success' : ($status === 'suspended' ? 'danger' : ($status === 'inactive' ? 'secondary' : 'warning'));

$tabs = ['overview' => 'Overview', 'profile' => 'Profile', 'mlm' => 'MLM & Sponsor', 'quick-actions' => 'Actions'];
if (!array_key_exists($activeTab, $tabs)) { $activeTab = 'overview'; }

$registeredAt = !empty($user['created_at']) ? date('M d, Y h:i A', strtotime((string)$user['created_at'])) : 'N/A';
$lastLoginRaw = (string)($user['last_login_at'] ?? '');
$lastLogin = $lastLoginRaw !== '' ? date('M d, Y h:i A', strtotime($lastLoginRaw)) : 'Never';
$lastLoginShort = $lastLoginRaw !== '' ? date('M d', strtotime($lastLoginRaw)) : 'Never';
$walletBalance = (float)($user['wallet_balance'] ?? 0);
$propertyCount = (int)($user['property_count'] ?? 0);
$bookingCount = (int)($user['booking_count'] ?? 0);
$commissionCount = (int)($user['commission_count'] ?? 0);
$commissionTotal = (float)($user['commission_total'] ?? 0);
$directReferrals = (int)($user['direct_referrals'] ?? 0);
$avatarUrl = (string)($user['profile_image'] ?? '');
$avatarInitial = strtoupper(substr($name !== '' ? $name : 'U', 0, 1));
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div class="d-flex align-items-center gap-3">
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/users" class="text-decoration-none text-muted" title="Back to users"><i class="fas fa-arrow-left fa-lg"></i></a>
        <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
             style="width:56px;height:56px;background:linear-gradient(135deg,#0d6efd,#6f42c1);font-size:1.25rem;overflow:hidden;">
            <?php if ($avatarUrl !== ''): ?>
                <img src="<?= htmlspecialchars($base . $avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" style="width:56px;height:56px;object-fit:cover;">
            <?php else: ?>
                <?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </div>
        <div>
            <h4 class="mb-0"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h4>
            <div class="small text-muted">
                <?= htmlspecialchars($email !== '' ? $email : 'No email', ENT_QUOTES, 'UTF-8') ?>
                <span class="mx-1">&middot;</span>
                <span><?= htmlspecialchars($customerId, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="mt-1 d-flex gap-1 flex-wrap">
                <span class="badge bg-<?= $roleColor ?>"><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="badge bg-<?= $statusColor ?>"><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/users/<?= $userId ?>/edit" class="btn btn-outline-primary btn-sm"><i class="fas fa-edit me-1"></i>Edit</a>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/users/<?= $userId ?>/wallet" class="btn btn-outline-success btn-sm"><i class="fas fa-wallet me-1"></i>Wallet</a>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/users/<?= $userId ?>/commissions" class="btn btn-outline-info btn-sm"><i class="fas fa-coins me-1"></i>Commissions</a>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/users/<?= $userId ?>/team" class="btn btn-outline-warning btn-sm"><i class="fas fa-users me-1"></i>Team</a>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/users/<?= $userId ?>/activity-log" class="btn btn-outline-secondary btn-sm"><i class="fas fa-history me-1"></i>Activity</a>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4">
    <?php foreach ($tabs as $key => $label): ?>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === $key ? 'active' : '' ?>" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/users/<?= $userId ?>?tab=<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
    </li>
    <?php endforeach; ?>
</ul>

<?php if ($activeTab === 'overview'): ?>
<!-- OVERVIEW TAB -->
<div class="row g-4">
    <!-- Stats -->
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-primary text-white h-100">
            <div class="card-body text-center"><i class="fas fa-building fa-2x mb-2 opacity-75"></i><h3 class="mb-0"><?= $propertyCount ?></h3><small>Properties</small></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-success text-white h-100">
            <div class="card-body text-center"><i class="fas fa-calendar-check fa-2x mb-2 opacity-75"></i><h3 class="mb-0"><?= $bookingCount ?></h3><small>Bookings</small></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-info text-white h-100">
            <div class="card-body text-center"><i class="fas fa-wallet fa-2x mb-2 opacity-75"></i><h3 class="mb-0">₹<?= number_format($walletBalance, 2) ?></h3><small>Wallet</small></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm bg-warning text-dark h-100">
            <div class="card-body text-center"><i class="fas fa-clock fa-2x mb-2 opacity-75"></i><h3 class="mb-0"><?= htmlspecialchars($lastLoginShort, ENT_QUOTES, 'UTF-8') ?></h3><small>Last Login</small></div>
        </div>
    </div>

    <!-- Info Cards -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-info-circle me-2"></i>Account Info</h2></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><td class="text-muted" style="width:40%;">Phone</td><td><?= htmlspecialchars((string)($user['phone'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">City</td><td><?= htmlspecialchars((string)($user['city'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">Address</td><td><?= htmlspecialchars((string)($user['address'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">Registered</td><td><?= htmlspecialchars($registeredAt, ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">Method</td><td><?= htmlspecialchars(ucfirst((string)($user['registration_method'] ?? 'N/A')), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">KYC Status</td><td><span class="badge bg-<?= (($user['kyc_status'] ?? '') === 'verified') ? 'success' : 'warning' ?>"><?= htmlspecialchars(ucfirst((string)($user['kyc_status'] ?? 'pending')), ENT_QUOTES, 'UTF-8') ?></span></td></tr>
                    <tr><td class="text-muted">Last Login</td><td><?= htmlspecialchars($lastLogin, ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">Login Count</td><td><?= (int)($user['login_count'] ?? 0) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-link me-2"></i>Referral &amp; Sponsor</h2></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><td class="text-muted" style="width:40%;">Referral Code</td><td><code class="fs-6"><?= htmlspecialchars((string)($user['referral_code'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></code></td></tr>
                    <tr><td class="text-muted">Referred By</td><td><?= htmlspecialchars((string)($user['referred_by_name'] ?? ($user['referred_by'] ?? 'None')), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">Sponsor</td><td><?= htmlspecialchars((string)($user['sponsor_name'] ?? ($user['sponsor_id'] ?? 'None')), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">MLM Position</td><td><?= htmlspecialchars(ucfirst((string)($user['mlm_position'] ?? 'N/A')), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">MLM Rank</td><td><?= htmlspecialchars(ucfirst((string)($user['mlm_rank'] ?? 'Associate')), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">Onboarding Track</td><td><?= htmlspecialchars(ucfirst((string)($user['onboarding_track'] ?? 'N/A')), ENT_QUOTES, 'UTF-8') ?></td></tr>
                    <tr><td class="text-muted">Direct Referrals</td><td><?= $directReferrals ?></td></tr>
                    <tr><td class="text-muted">Commission Entries</td><td><?= $commissionCount ?> <span class="text-muted">(₹<?= number_format($commissionTotal, 2) ?>)</span></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab === 'profile'): ?>
<!-- PROFILE TAB -->
<div class="row g-4">
    <!-- Avatar Section -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-user-circle me-2"></i>Profile Picture</h2></div>
            <div class="card-body text-center">
                <div class="mb-3">
                    <?php if ($avatarUrl !== ''): ?>
                        <img src="<?= htmlspecialchars($base . $avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" class="rounded-circle border" style="width: 120px; height: 120px; object-fit: cover;" id="avatarPreview">
                    <?php else: ?>
                        <div id="avatarFallback" class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto" style="width: 120px; height: 120px; font-size: 3rem;">
                            <?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <img src="" alt="Avatar" class="rounded-circle border d-none" style="width: 120px; height: 120px; object-fit: cover;" id="avatarPreview">
                    <?php endif; ?>
                </div>

                <form id="avatarForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3 text-start">
                        <label class="form-label" for="avatarInput">Upload New Avatar</label>
                        <input aria-label="Avatar" type="file" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" id="avatarInput" required>
                        <div class="form-text">Max 5MB. JPG, PNG, WebP, GIF</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill" id="uploadAvatarBtn"><i class="fas fa-upload me-1"></i>Upload</button>
                        <?php if ($avatarUrl !== ''): ?>
                        <button type="button" class="btn btn-outline-danger flex-fill" onclick="deleteAvatar()"><i class="fas fa-trash me-1"></i>Delete</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Profile Edit Section -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-3"><i class="fas fa-user-edit me-2"></i>Edit Profile</h5>
                <form id="profileForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Name</label><input aria-label="Name" type="text" class="form-control" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input aria-label="Email" type="email" class="form-control" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input aria-label="Phone" type="tel" inputmode="tel" autocomplete="tel" class="form-control" name="phone" value="<?= htmlspecialchars((string)($user['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="col-md-6"><label class="form-label">City</label><input aria-label="City" type="text" class="form-control" name="city" value="<?= htmlspecialchars((string)($user['city'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select aria-label="Role" class="form-select" name="role">
                                <?php foreach (['admin','super_admin','manager','employee','telecaller','associate','agent','customer','user'] as $r): ?>
                                <option value="<?= htmlspecialchars($r, ENT_QUOTES, 'UTF-8') ?>" <?= $role === $r ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($r), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select aria-label="Status" class="form-select" name="status">
                                <?php foreach (['active','inactive','suspended'] as $s): ?>
                                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($s), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">New Password (leave blank to keep)</label><input aria-label="Password" type="text" class="form-control" name="password" placeholder="Min 6 chars" autocomplete="off"></div>
                        <div class="col-12"><label class="form-label">Address</label><textarea aria-label="Address" class="form-control" name="address" rows="2"><?= htmlspecialchars((string)($user['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
                    </div>
                    <div class="mt-3"><button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Changes</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    if (typeof showLoader === 'function') showLoader();
    const fd = new FormData(this);
    fetch(<?= json_encode($base . '/admin/users/' . $userId . '/update') ?>, {
        method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest'}, body: new URLSearchParams(fd)
    }).then(r => r.json()).then(d => {
        if (d.success) { if (typeof showToast === 'function') showToast('Updated!', 'success'); location.reload(); }
        else { if (typeof showToast === 'function') showToast(d.message || 'Failed', 'danger'); }
    }).catch(() => { if (typeof showToast === 'function') showToast('Network error', 'danger'); })
      .finally(() => { if (typeof hideLoader === 'function') hideLoader(); });
});

// Avatar Upload
document.getElementById('avatarForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fileInput = document.getElementById('avatarInput');
    const file = fileInput ? fileInput.files[0] : null;
    if (!file) { if (typeof showToast === 'function') showToast('Select a file', 'warning'); return; }

    const btn = document.getElementById('uploadAvatarBtn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Uploading...'; }

    const fd = new FormData(this);
    fetch(<?= json_encode($base . '/admin/users/' . $userId . '/avatar') ?>, {
        method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest'}, body: fd
    }).then(r => r.json()).then(d => {
        if (d.success) {
            if (typeof showToast === 'function') showToast('Avatar uploaded!', 'success');
            const preview = document.getElementById('avatarPreview');
            const fallback = document.getElementById('avatarFallback');
            if (preview && d.avatar_url) {
                preview.src = d.avatar_url + '?t=' + Date.now();
                preview.classList.remove('d-none');
            }
            if (fallback) fallback.classList.add('d-none');
        } else {
            if (typeof showToast === 'function') showToast(d.message || 'Failed', 'danger');
        }
    }).catch(() => { if (typeof showToast === 'function') showToast('Network error', 'danger'); })
      .finally(() => {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload'; }
      });
});

function deleteAvatar() {
    if (!confirm('Delete avatar?')) return;
    if (typeof showLoader === 'function') showLoader();
    fetch(<?= json_encode($base . '/admin/users/' . $userId . '/avatar/delete') ?>, {
        method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
        body: 'csrf_token=' + encodeURIComponent(<?= json_encode($csrf) ?>)
    }).then(r => r.json()).then(d => {
        if (d.success) {
            if (typeof showToast === 'function') showToast('Avatar deleted', 'success');
            location.reload();
        } else {
            if (typeof showToast === 'function') showToast(d.message || 'Failed', 'danger');
        }
    }).catch(() => { if (typeof showToast === 'function') showToast('Network error', 'danger'); })
      .finally(() => { if (typeof hideLoader === 'function') hideLoader(); });
}
</script>

<?php elseif ($activeTab === 'mlm'): ?>
<!-- MLM & SPONSOR TAB -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-exchange-alt me-2"></i>Change Sponsor / Referrer</h2></div>
            <div class="card-body">
                <p class="text-muted small">Changes sponsor in: users, mlm_profiles, associates, mlm_network_tree, network_tree (5 tables).</p>
                <form id="sponsorForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label" for="newSponsorId">New Sponsor User ID</label>
                        <input id="newSponsorId" aria-label="New sponsor id" type="number" class="form-control" name="new_sponsor_id" required min="1" placeholder="Enter user ID">
                        <div class="form-text">Use the sponsor's user ID (not associate ID).</div>
                    </div>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-exchange-alt me-2"></i>Change Sponsor</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-code me-2"></i>Change Referral Code</h2></div>
            <div class="card-body">
                <p class="text-muted small">Updates: users.referral_code + mlm_profiles.referral_code.</p>
                <form id="referralForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label" for="newReferralCode">New Referral Code</label>
                        <input id="newReferralCode" aria-label="New referral code" type="text" class="form-control" name="new_referral_code" required minlength="3" maxlength="20" value="<?= htmlspecialchars((string)($user['referral_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <button type="submit" class="btn btn-info"><i class="fas fa-code me-2"></i>Change Code</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const sponsorForm = document.getElementById('sponsorForm');
    if (sponsorForm) {
        sponsorForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const run = function () {
                if (typeof showLoader === 'function') showLoader();
                fetch(<?= json_encode($base . '/admin/users/' . $userId . '/change-sponsor') ?>, {
                    method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest'}, body: new URLSearchParams(new FormData(form))
                })
                .then(r => r.json())
                .then(d => {
                    if (typeof showToast === 'function') showToast(d.message || d.error || 'Done', d.success ? 'success' : 'danger');
                    if (d.success) location.reload();
                })
                .catch(() => { if (typeof showToast === 'function') showToast('Error', 'danger'); })
                .finally(() => { if (typeof hideLoader === 'function') hideLoader(); });
            };
            if (typeof apsConfirm === 'function') {
                apsConfirm('Change sponsor? This updates 5 tables.').then(function(ok) { if (ok) run(); });
            } else if (confirm('Change sponsor? This updates 5 tables.')) {
                run();
            }
        });
    }

    const referralForm = document.getElementById('referralForm');
    if (referralForm) {
        referralForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (typeof showLoader === 'function') showLoader();
            fetch(<?= json_encode($base . '/admin/users/' . $userId . '/change-referral') ?>, {
                method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest'}, body: new URLSearchParams(new FormData(this))
            })
            .then(r => r.json())
            .then(d => {
                if (typeof showToast === 'function') showToast(d.message || d.error || 'Done', d.success ? 'success' : 'danger');
                if (d.success) location.reload();
            })
            .catch(() => { if (typeof showToast === 'function') showToast('Error', 'danger'); })
            .finally(() => { if (typeof hideLoader === 'function') hideLoader(); });
        });
    }
})();
</script>

<?php elseif ($activeTab === 'quick-actions'): ?>
<!-- QUICK ACTIONS TAB -->
<div class="row g-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <i class="fas fa-key fa-3x text-warning mb-3"></i>
                <h5>Reset Password</h5>
                <p class="text-muted small">Set a new password for this user.</p>
                <button onclick="resetPassword()" class="btn btn-warning">Reset Password</button>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <i class="fas fa-<?= $status === 'active' ? 'ban' : 'check' ?> fa-3x text-<?= $status === 'active' ? 'secondary' : 'success' ?> mb-3"></i>
                <h5><?= $status === 'active' ? 'Deactivate' : 'Activate' ?></h5>
                <p class="text-muted small">Toggle user account status.</p>
                <button onclick="toggleStatus()" class="btn btn-<?= $status === 'active' ? 'secondary' : 'success' ?>"><?= $status === 'active' ? 'Deactivate' : 'Activate' ?></button>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <i class="fas fa-times-circle fa-3x text-danger mb-3"></i>
                <h5>Deactivate (Soft Delete)</h5>
                <p class="text-muted small">Sets status to inactive. Data preserved.</p>
                <button onclick="softDeleteUser()" class="btn btn-danger">Soft Delete</button>
            </div>
        </div>
    </div>
</div>
<script>
function resetPassword() {
    const pw = prompt('Enter new password (min 6 chars):');
    if (!pw || pw.length < 6) { if (typeof showToast === 'function') showToast('Password too short', 'info'); return; }
    fetch(<?= json_encode($base . '/admin/users/' . $userId . '/update') ?>, {
        method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
        body: 'csrf_token=' + encodeURIComponent(<?= json_encode($csrf) ?>) + '&password=' + encodeURIComponent(pw)
    }).then(r => r.json()).then(d => {
        if (typeof showToast === 'function') showToast(d.message || 'Done', d.success ? 'success' : 'danger');
        if (d.success) location.reload();
    }).catch(() => { if (typeof showToast === 'function') showToast('Error', 'danger'); });
}
function toggleStatus() {
    const newStatus = <?= json_encode($status === 'active' ? 'inactive' : 'active') ?>;
    fetch(<?= json_encode($base . '/admin/users/' . $userId . '/update') ?>, {
        method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
        body: 'csrf_token=' + encodeURIComponent(<?= json_encode($csrf) ?>) + '&status=' + encodeURIComponent(newStatus)
    }).then(r => r.json()).then(d => {
        if (typeof showToast === 'function') showToast(d.message || 'Done', d.success ? 'success' : 'danger');
        if (d.success) location.reload();
    }).catch(() => { if (typeof showToast === 'function') showToast('Error', 'danger'); });
}
function softDeleteUser() {
    const run = function () {
        if (typeof showLoader === 'function') showLoader();
        fetch(<?= json_encode($base . '/admin/users/' . $userId . '/soft-delete') ?>, {
            method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
            body: 'csrf_token=' + encodeURIComponent(<?= json_encode($csrf) ?>)
        }).then(r => r.json()).then(d => {
            if (typeof showToast === 'function') showToast(d.message || 'Done', d.success ? 'success' : 'danger');
            if (d.success) location.reload();
        }).catch(() => { if (typeof showToast === 'function') showToast('Error', 'danger'); })
          .finally(() => { if (typeof hideLoader === 'function') hideLoader(); });
    };
    if (typeof apsConfirm === 'function') {
        apsConfirm('Deactivate this user? They will no longer be able to login.').then(function(ok) { if (ok) run(); });
    } else if (confirm('Deactivate this user? They will no longer be able to login.')) {
        run();
    }
}
</script>
<?php endif; ?>
