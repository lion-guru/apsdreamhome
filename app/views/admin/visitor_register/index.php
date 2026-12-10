<?php
$entries = $entries ?? [];
$colonies = $colonies ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>
<div class="container-fluid py-4">
    <?php $flashSuccess = $this->getFlash('success'); $flashError = $this->getFlash('error'); ?>
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-clipboard-user me-2 text-primary"></i>Visitor Register</h4>
            <p class="text-muted mb-0">Gate entries today: <?= (int)($today_count ?? 0) ?> · currently inside: <?= (int)($inside_count ?? 0) ?></p>
        </div>
        <form method="GET" action="<?= $base ?>/admin/visitor-register" class="d-flex gap-2">
            <select aria-label="Colony filter" name="colony_id" class="form-select form-select-sm">
                <option value="">All colonies</option>
                <?php foreach ($colonies as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($colony_filter ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Register visitor entry</h6>
        <form method="POST" action="<?= $base ?>/admin/visitor-register/register">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label" for="vname">Visitor name</label><input id="vname" type="text" name="visitor_name" class="form-control" maxlength="120" required></div>
                <div class="col-md-2"><label class="form-label" for="vphone">Phone</label><input id="vphone" type="text" name="visitor_phone" class="form-control" maxlength="30"></div>
                <div class="col-md-3"><label class="form-label" for="vcolony">Colony</label>
                    <select id="vcolony" name="colony_id" class="form-select"><option value="0">Select colony</option>
                    <?php foreach ($colonies as $c): ?><option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'] ?? '') ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label" for="vhost">Host user ID (optional)</label><input id="vhost" type="number" name="host_user_id" class="form-control" min="0"></div>
                <div class="col-md-2"><label class="form-label" for="vpurpose">Purpose</label><input id="vpurpose" type="text" name="purpose" class="form-control" maxlength="255"></div>
                <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">Record entry</button></div>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Entry</th><th scope="col">Visitor</th><th scope="col">Phone</th><th scope="col">Colony</th><th scope="col">Host</th><th scope="col">Purpose</th><th scope="col">Exit</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php if (empty($entries)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No visitor entries recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($entries as $e): ?>
                <tr>
                    <td data-label="Entry"><small><?= htmlspecialchars($e['entry_time'] ?? '') ?></small></td>
                    <td class="fw-semibold" data-label="Visitor"><?= htmlspecialchars($e['visitor_name'] ?? '') ?> <?php if (!empty($e['is_blacklisted'])): ?><span class="badge bg-danger">BLACKLISTED</span><?php endif; ?></td>
                    <td data-label="Phone"><?= htmlspecialchars($e['visitor_phone'] ?? '-') ?></td>
                    <td data-label="Colony"><?= htmlspecialchars($e['colony_name'] ?? '-') ?></td>
                    <td data-label="Host"><?= htmlspecialchars($e['host_name'] ?? '-') ?></td>
                    <td data-label="Purpose"><small><?= htmlspecialchars($e['purpose'] ?? '-') ?></small></td>
                    <td data-label="Exit"><small><?= htmlspecialchars($e['exit_time'] ?? '—') ?></small></td>
                    <td data-label="Action">
                        <div class="d-flex gap-1 flex-wrap">
                        <?php if (($e['status'] ?? '') === 'in'): ?>
                        <form method="POST" action="<?= $base ?>/admin/visitor-register/<?= (int)$e['id'] ?>/checkout">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button class="btn btn-sm btn-outline-success" type="submit">Check out</button>
                        </form>
                        <?php else: ?><span class="badge bg-secondary">out</span><?php endif; ?>
                        <form method="POST" action="<?= $base ?>/admin/visitor-register/<?= (int)$e['id'] ?>/blacklist">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="is_blacklisted" value="<?= !empty($e['is_blacklisted']) ? '0' : '1' ?>">
                            <button class="btn btn-sm <?= !empty($e['is_blacklisted']) ? 'btn-outline-secondary' : 'btn-outline-danger' ?>" type="submit"><?= !empty($e['is_blacklisted']) ? 'Unblock' : 'Blacklist' ?></button>
                        </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
