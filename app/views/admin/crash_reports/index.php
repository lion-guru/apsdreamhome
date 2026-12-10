<?php
/**
 * Admin Crash Reports Index
 * @var array $reports
 * @var array $stats
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $platform
 * @var string $errorType
 * @var string $since
 * @var string $title
 */
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="fs-4 mb-0"><i class="fas fa-bug me-2 text-danger"></i>Crash Reports</h1>
        <div class="d-flex gap-2">
            <form method="post" action="<?= BASE_URL ?>/admin/crash-reports/clear-all" onsubmit="return confirm('Delete ALL crash reports?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash me-1"></i>Clear All</button>
            </form>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Total Crashes</div>
                            <div class="fs-4 fw-bold text-danger"><?= number_format($stats['total']) ?></div>
                        </div>
                        <i class="fas fa-bug fa-2x text-danger opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Last 24 Hours</div>
                            <div class="fs-4 fw-bold text-warning"><?= number_format($stats['last_24h']) ?></div>
                        </div>
                        <i class="fas fa-clock fa-2x text-warning opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Last 7 Days</div>
                            <div class="fs-4 fw-bold text-info"><?= number_format($stats['last_7d']) ?></div>
                        </div>
                        <i class="fas fa-calendar fa-2x text-info opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">By Platform</div>
                    <?php foreach ($stats['by_platform'] as $bp): ?>
                        <div class="d-flex justify-content-between">
                            <span><?= htmlspecialchars($bp['platform'] ?? 'unknown') ?></span>
                            <span class="fw-bold"><?= number_format($bp['count']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="<?= BASE_URL ?>/admin/crash-reports" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Platform</label>
                    <select name="platform" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="android" <?= $platform === 'android' ? 'selected' : '' ?>>Android</option>
                        <option value="ios" <?= $platform === 'ios' ? 'selected' : '' ?>>iOS</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Error Type</label>
                    <select name="error_type" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="Exception" <?= $errorType === 'Exception' ? 'selected' : '' ?>>Exception</option>
                        <option value="StateError" <?= $errorType === 'StateError' ? 'selected' : '' ?>>StateError</option>
                        <option value="TypeError" <?= $errorType === 'TypeError' ? 'selected' : '' ?>>TypeError</option>
                        <option value="ArgumentError" <?= $errorType === 'ArgumentError' ? 'selected' : '' ?>>ArgumentError</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Since</label>
                    <input type="date" name="since" class="form-control form-control-sm" value="<?= htmlspecialchars($since) ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter me-1"></i>Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reports Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 aps-mcards">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Time</th>
                            <th>Platform</th>
                            <th>Version</th>
                            <th>Device</th>
                            <th>Error Type</th>
                            <th>Message</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">No crash reports found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reports as $r): ?>
                            <tr>
                                <td><a href="<?= BASE_URL ?>/admin/crash-reports/<?= (int)$r['id'] ?>"><?= (int)$r['id'] ?></a></td>
                                <td class="small" data-label="Time"><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
                                <td data-label="Platform"><span class="badge bg-secondary"><?= htmlspecialchars($r['platform'] ?? 'unknown') ?></span></td>
                                <td class="small" data-label="Version"><?= htmlspecialchars($r['app_version'] ?? '') ?></td>
                                <td class="small" data-label="Device"><?= htmlspecialchars(($r['device_model'] ?? '') . ' / ' . ($r['os_version'] ?? '')) ?></td>
                                <td data-label="Error Type"><span class="badge bg-danger"><?= htmlspecialchars($r['error_type'] ?? 'Unknown') ?></span></td>
                                <td class="small text-truncate" style="max-width: 300px;" data-label="Message" title="<?= htmlspecialchars($r['error_message'] ?? '') ?>"><?= htmlspecialchars(mb_substr($r['error_message'] ?? '', 0, 80)) ?></td>
                                <td data-label="Actions">
                                    <a href="<?= BASE_URL ?>/admin/crash-reports/<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                                    <form method="post" action="<?= BASE_URL ?>/admin/crash-reports/delete/<?= (int)$r['id'] ?>" onsubmit="return confirm('Delete?');" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <nav class="mt-3">
        <ul class="pagination pagination-sm justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= BASE_URL ?>/admin/crash-reports?page=<?= $i ?>&platform=<?= urlencode($platform) ?>&error_type=<?= urlencode($errorType) ?>&since=<?= urlencode($since) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>