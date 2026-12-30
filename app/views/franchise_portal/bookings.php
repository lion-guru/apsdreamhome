<?php
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Team Bookings — Franchise Portal</title>
<link href="<?= BASE_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="mb-0">Team Bookings</h3>
        <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/franchise/dashboard">Back to dashboard</a>
    </div>
    <?php if (empty($franchiseId)): ?>
        <div class="alert alert-warning">Your account is not linked to a franchise yet. Please ask the admin desk to link your seat.</div>
    <?php elseif (empty($rows)): ?>
        <div class="alert alert-info">No bookings by your franchise team yet.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Booking</th><th>Plot</th><th>Customer</th><th>Status</th><th>Created</th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td>#<?= (int) $r['id'] ?></td><td><?= $esc($r['plot_number'] ?? '') ?></td><td><?= $esc($r['customer_name'] ?? '') ?></td><td><?= $esc($r['status'] ?? '') ?></td><td><?= $esc($r['created_at'] ?? '') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div></div>
    <?php endif; ?>
</div>
</body>
</html>
