<?php
$isPartner = (($_SESSION['role'] ?? '') === 'channel_partner');
$flashSuccess = method_exists($this, 'getFlash') ? $this->getFlash('success') : null;
$flashError = method_exists($this, 'getFlash') ? $this->getFlash('error') : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Channel Partner Portal - APS Dream Home', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="<?= BASE_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/fonts/fontawesome/css/all.min.css" rel="stylesheet">
    <style>body{background:#f8fafc;font-family:'Inter',system-ui,sans-serif}</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/channel-partner/dashboard"><i class="fas fa-handshake me-2"></i>APS Partner Portal</a>
        <?php if ($isPartner): ?>
        <div class="navbar-nav ms-auto flex-row gap-3">
            <a class="nav-link text-white" href="<?= BASE_URL ?>/channel-partner/dashboard">Dashboard</a>
            <a class="nav-link text-white" href="<?= BASE_URL ?>/channel-partner/leads">My Leads</a>
            <form method="POST" action="<?= BASE_URL ?>/channel-partner/logout" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="nav-link btn btn-link text-white border-0 p-0">Logout</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</nav>
<div class="container py-4">
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php echo $content ?? ''; ?>
</div>
<script src="<?= BASE_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
