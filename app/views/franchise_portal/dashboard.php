<?php
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Franchise Dashboard — APS Dream Home</title>
<link href="<?= BASE_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between flex-wrap gap-2 align-items-center mb-4">
        <div>
            <h3 class="mb-1">Franchise Dashboard</h3>
            <p class="text-muted mb-0"><?= $esc($franchise['name'] ?? 'APS Dream Home') ?><?= !empty($franchise['city']) ? ' · ' . $esc($franchise['city']) : '' ?></p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary btn-sm" href="<?= $esc($base) ?>/franchise/team">My Team</a>
            <a class="btn btn-outline-primary btn-sm" href="<?= $esc($base) ?>/franchise/bookings">Team Bookings</a>
            <a class="btn btn-outline-primary btn-sm" href="<?= $esc($base) ?>/franchise/commissions">Commissions</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/logout">Logout</a>
        </div>
    </div>

    <?php if (!empty($franchise['commission_terms'] ?? '')): ?>
        <div class="alert alert-info"><strong>Commission terms:</strong> <?= $esc($franchise['commission_terms']) ?></div>
    <?php endif; ?>

    <?php if (empty($franchiseId)): ?>
        <div class="alert alert-warning">Your account is not linked to a franchise yet. Please ask the admin desk to link your seat — numbers below are hidden until then.</div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Team members</div><div class="fs-3"><?= (int) ($stats['team'] ?? 0) ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Leads assigned to team</div><div class="fs-3"><?= (int) ($stats['leads'] ?? 0) ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Bookings by team</div><div class="fs-3"><?= (int) ($stats['bookings'] ?? 0) ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Commission paid to team</div><div class="fs-3">₹<?= number_format((float) ($stats['commission_paid'] ?? 0), 0) ?></div>
            <div class="text-muted small"><?= (int) ($stats['commission_entries'] ?? 0) ?> entries (all statuses)</div>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
            <h6 class="mb-3">Recent team leads</h6>
            <?php if (empty($recentLeads)): ?>
                <p class="text-muted small mb-0">No leads assigned to your franchise team yet.</p>
            <?php else: ?>
            <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Lead</th><th>Phone</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($recentLeads as $lead): ?>
                <tr><td><?= $esc($lead['name'] ?? '') ?></td><td><?= $esc($lead['phone'] ?? '') ?></td><td><?= $esc($lead['status'] ?? '') ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
            <?php endif; ?>
        </div></div></div>
        <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
            <h6 class="mb-3">Your franchise team</h6>
            <?php if (empty($team)): ?>
                <p class="text-muted small mb-0">No team members linked yet. Ask the admin desk to link associate/agent seats to your franchise.</p>
            <?php else: ?>
            <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Name</th><th>Role</th><th>Email</th></tr></thead><tbody>
            <?php foreach ($team as $member): ?>
                <tr><td><?= $esc($member['name'] ?? '') ?></td><td><?= $esc($member['role'] ?? '') ?></td><td><?= $esc($member['email'] ?? '') ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
            <?php endif; ?>
            <p class="text-muted small mt-3 mb-0">Figures count only records assigned to your linked team (users with your franchise_id). Commission paid sums ledger entries with status <em>paid</em> for team beneficiaries.</p>
        </div></div></div>
    </div>
</div>
</body>
</html>
