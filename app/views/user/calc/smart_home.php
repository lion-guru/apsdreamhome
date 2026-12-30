<?php
$catalog = $catalog ?? [];
$myDevices = $my_devices ?? [];
$byCat = [];
foreach ($catalog as $d) {
    $byCat[strtolower((string)($d['category'] ?? 'smart'))][] = $d;
}
$statusCls = ['online' => 'success', 'offline' => 'secondary', 'configuring' => 'warning text-dark', 'fault' => 'danger'];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Smart Home</h4>
    <p class="text-muted">Device catalogue and what is installed on your booked plots. Interested in any device? Send an interest request below and our desk will contact you to discuss installation and pricing — no charge is made from this page.</p>

    <?php $flashSuccess = $this->getFlash('success'); $flashError = $this->getFlash('error'); ?>
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (!empty($myDevices)): ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Installed on my plots</h6>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th scope="col">Device</th><th scope="col">Category</th><th scope="col">Location</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($myDevices as $d): ?>
                <tr><td class="fw-semibold"><?= htmlspecialchars($d['name'] ?? '') ?></td><td><?= htmlspecialchars($d['category'] ?? '-') ?></td><td><?= htmlspecialchars($d['location'] ?? '-') ?></td><td><span class="badge bg-<?= $statusCls[strtolower((string)($d['status'] ?? 'offline'))] ?? 'secondary' ?>"><?= htmlspecialchars($d['status'] ?? '-') ?></span></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <?php endif; ?>

    <?php if (empty($catalog)): ?>
        <div class="alert alert-info">No smart-home devices are catalogued yet.</div>
    <?php endif; ?>
    <?php foreach ($byCat as $cat => $items): ?>
        <h6 class="mt-4 mb-2 text-uppercase text-muted"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $cat))) ?></h6>
        <div class="row g-3">
            <?php foreach ($items as $d): ?>
                <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <h6 class="mb-1"><?= htmlspecialchars($d['name'] ?? '') ?></h6>
                    <small class="text-muted d-block mb-2"><?= htmlspecialchars($d['manufacturer'] ?? '') ?><?= !empty($d['model']) ? ' · ' . htmlspecialchars($d['model']) : '' ?> · <?= htmlspecialchars(strtoupper((string)($d['protocol'] ?? ''))) ?></small>
                    <?php if (!empty($d['description'])): ?><p class="small mb-2"><?= htmlspecialchars($d['description']) ?></p><?php endif; ?>
                    <form method="POST" action="<?= BASE_URL ?>/user/smart-home/interest" class="row g-1 align-items-end">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="device_id" value="<?= (int) ($d['id'] ?? 0) ?>">
                        <div class="col-6"><input aria-label="Preferred date" type="date" name="preferred_date" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>"></div>
                        <div class="col-6"><button type="submit" class="btn btn-outline-primary btn-sm w-100"><i class="fas fa-paper-plane me-1"></i>I'm interested</button></div>
                    </form>
                </div></div></div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
