<?php
/**
 * Customer Ownership Desk (read-only).
 * @var int $root_id
 * @var int $direct_count
 * @var array $direct_customers
 * @var array $duplicate_phones
 * @var array $duplicate_emails
 * @var int $bookings_without_split
 * @var int $split_mismatch
 * @var array $recent_claims
 */
$root_id = $root_id ?? 0;
$direct_count = $direct_count ?? 0;
$direct_customers = $direct_customers ?? [];
$duplicate_phones = $duplicate_phones ?? [];
$duplicate_emails = $duplicate_emails ?? [];
$bookings_without_split = $bookings_without_split ?? 0;
$split_mismatch = $split_mismatch ?? 0;
$recent_claims = $recent_claims ?? [];
$base = BASE_URL ?? '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="fas fa-sitemap me-2"></i>Customer Ownership Desk</h2>
            <p class="text-muted mb-0">
                Read-only health view of customer attribution and team integrity.
                Root sponsor: <?= $root_id > 0 ? '#' . (int)$root_id . ' (APS0001)' : 'not found' ?>
            </p>
        </div>
        <a href="<?= $base ?>/admin/dashboard" class="btn btn-outline-secondary">
            <i class="fas fa-gauge-high me-1"></i> Dashboard
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Direct customers (company root)</div>
                    <div class="fs-3 fw-bold"><?= (int)$direct_count ?></div>
                    <div class="small text-muted">इन्हें claim कराया जा सकता है</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Duplicate phone groups</div>
                    <div class="fs-3 fw-bold"><?= count($duplicate_phones) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Bookings without a split</div>
                    <div class="fs-3 fw-bold <?= $bookings_without_split > 0 ? 'text-danger' : '' ?>"><?= (int)$bookings_without_split ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Split total mismatches</div>
                    <div class="fs-3 fw-bold <?= $split_mismatch > 0 ? 'text-danger' : '' ?>"><?= (int)$split_mismatch ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Direct customers (latest 20)</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Email</th><th>Joined</th></tr></thead>
                <tbody>
                <?php foreach ($direct_customers as $c): ?>
                    <tr>
                        <td><?= (int)$c['id'] ?></td>
                        <td><?= htmlspecialchars((string)($c['name'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($c['phone'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($c['email'] ?? '')) ?></td>
                        <td class="text-muted small"><?= htmlspecialchars((string)($c['created_at'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$direct_customers): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">कोई direct customer नहीं</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Duplicate phone groups (top 20)</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Phone</th><th>Accounts</th><th>Members</th></tr></thead>
                <tbody>
                <?php foreach ($duplicate_phones as $d): ?>
                    <tr>
                        <td><code><?= htmlspecialchars((string)$d['match_key']) ?></code></td>
                        <td><?= (int)$d['hits'] ?></td>
                        <td class="small"><?= htmlspecialchars((string)$d['members']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$duplicate_phones): ?>
                    <tr><td colspan="3" class="text-center text-muted py-3">कोई duplicate नहीं</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Duplicate email groups (top 20)</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Email</th><th>Accounts</th><th>Members</th></tr></thead>
                <tbody>
                <?php foreach ($duplicate_emails as $d): ?>
                    <tr>
                        <td><code><?= htmlspecialchars((string)$d['match_key']) ?></code></td>
                        <td><?= (int)$d['hits'] ?></td>
                        <td class="small"><?= htmlspecialchars((string)$d['members']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$duplicate_emails): ?>
                    <tr><td colspan="3" class="text-center text-muted py-3">कोई duplicate नहीं</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Recent sponsor claims (from company root)</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>#</th><th>User</th><th>Description</th><th>New sponsor</th><th>IP</th><th>When</th></tr></thead>
                <tbody>
                <?php foreach ($recent_claims as $row): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td>#<?= (int)$row['user_id'] ?></td>
                        <td class="small"><?= htmlspecialchars((string)($row['description'] ?? '')) ?></td>
                        <td class="small"><code><?= htmlspecialchars((string)($row['new_values'] ?? '')) ?></code></td>
                        <td class="small"><?= htmlspecialchars((string)($row['ip_address'] ?? '')) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars((string)($row['created_at'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recent_claims): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">कोई claim नहीं</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
