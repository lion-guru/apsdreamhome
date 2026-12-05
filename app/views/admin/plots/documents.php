<?php
$page_title = $page_title ?? 'Documents';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$plot = $plot ?? [];
$bookings = $bookings ?? [];
$documents = $documents ?? [];
$generated = $generated ?? [];
$plotId = $plot['id'] ?? 0;
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-file-alt text-teal me-2"></i> Documents / Registry Status</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($base) ?>/admin/erp">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($base) ?>/admin/plots">Plots</a></li>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($base) ?>/admin/plots/<?= (int)$plotId ?>">Plot <?= htmlspecialchars($plot['plot_number'] ?? ('#' . $plotId)) ?></a></li>
                    <li class="breadcrumb-item active">Documents</li>
                </ol>
            </nav>
        </div>
        <a href="<?= htmlspecialchars($base) ?>/admin/plots/<?= (int)$plotId ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Plot
        </a>
    </div>

    <!-- Plot summary -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><h5 class="mb-0">Plot Information</h5></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><p class="text-muted mb-1 small">Plot</p><h6><?= htmlspecialchars($plot['plot_number'] ?? '-') ?></h6></div>
                <div class="col-md-3"><p class="text-muted mb-1 small">Colony</p><h6><?= htmlspecialchars($plot['colony_name'] ?? '-') ?></h6></div>
                <div class="col-md-3"><p class="text-muted mb-1 small">Total Price</p><h6>₹<?= number_format((float)($plot['total_price'] ?? 0)) ?></h6></div>
                <div class="col-md-3"><p class="text-muted mb-1 small">Status</p><h6><?= htmlspecialchars(ucfirst($plot['status'] ?? '-')) ?></h6></div>
            </div>
        </div>
    </div>

    <?php if (empty($bookings)): ?>
        <div class="card border-info mb-4" data-static-info>
            <div class="card-body d-flex align-items-start">
                <i class="fas fa-info-circle text-info me-3 mt-1"></i>
                <div>
                    <?php if (in_array(strtolower($plot['status'] ?? ''), ['booked', 'sold'], true)): ?>
                        <strong>Plot is marked <?= htmlspecialchars(ucfirst($plot['status'])) ?> but has no booking or customer linked.</strong>
                        <p class="mb-0 text-muted small">Registry status and documents of the booking customer appear here once a booking is created for this plot. No customer data exists for this plot yet.</p>
                    <?php else: ?>
                        <strong>No bookings found for this plot.</strong>
                        <p class="mb-0 text-muted small">Registry status and documents of the booking customer appear here once a booking is created for this plot.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>

        <!-- Registry status per booking -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Registry / eSign Status (<?= count($bookings) ?>)</h5></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Booking #</th><th>Customer</th><th>Registry</th><th>Registry No.</th><th>Mutation</th><th>Possession</th><th>eSign</th><th>Agreement</th><th>Allotment</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <?php
                        $reg = strtolower($b['registry_status'] ?? '');
                        $regBadge = $reg === 'completed' || $reg === 'done' ? 'success' : ($reg === 'pending' ? 'warning' : 'secondary');
                        $es = strtolower($b['esign_status'] ?? '');
                        $esBadge = $es === 'signed' || $es === 'completed' ? 'success' : ($es === 'pending' ? 'warning' : 'secondary');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($b['booking_number'] ?? ('#' . $b['id'])) ?></td>
                            <td><?= htmlspecialchars($b['customer_name'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-<?= $regBadge ?>"><?= htmlspecialchars(ucfirst($b['registry_status'] ?? 'Not started')) ?></span>
                                <?php if (!empty($b['registry_date'])): ?><br><small class="text-muted"><?= htmlspecialchars($b['registry_date']) ?></small><?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($b['registry_number'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(ucfirst($b['mutation_status'] ?? '-')) ?></td>
                            <td><?= htmlspecialchars(ucfirst($b['possession_status'] ?? '-')) ?></td>
                            <td>
                                <span class="badge bg-<?= $esBadge ?>"><?= htmlspecialchars(ucfirst($b['esign_status'] ?? 'Not sent')) ?></span>
                                <?php if (!empty($b['esign_signed_at'])): ?><br><small class="text-muted"><?= htmlspecialchars($b['esign_signed_at']) ?></small><?php endif; ?>
                            </td>
                            <td><?= !empty($b['agreement_pdf']) ? '<i class="fas fa-check-circle text-success" title="Available"></i>' : '<span class="text-muted">—</span>' ?></td>
                            <td><?= !empty($b['allotment_pdf']) ? '<i class="fas fa-check-circle text-success" title="Available"></i>' : '<span class="text-muted">—</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Uploaded booking documents -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Uploaded Documents (<?= count($documents) ?>)</h5></div>
            <div class="card-body p-0 table-responsive">
                <?php if (empty($documents)): ?>
                    <div class="p-4 text-muted">No documents uploaded for these bookings yet.</div>
                <?php else: ?>
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>Document</th><th>Type</th><th>Number</th><th>Status</th><th>Uploaded</th><th>File</th></tr></thead>
                        <tbody>
                        <?php foreach ($documents as $d): ?>
                            <?php $st = strtolower($d['status'] ?? ''); $badge = $st === 'verified' ? 'success' : ($st === 'rejected' ? 'danger' : 'warning'); ?>
                            <tr>
                                <td><?= htmlspecialchars($d['document_name'] ?? '-') ?><br><small class="text-muted"><?= htmlspecialchars($d['booking_number'] ?? '') ?></small></td>
                                <td><?= htmlspecialchars($d['document_type'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($d['document_number'] ?? '-') ?></td>
                                <td><span class="badge bg-<?= $badge ?>"><?= htmlspecialchars(ucfirst($d['status'] ?? 'pending')) ?></span></td>
                                <td><?= htmlspecialchars($d['created_at'] ?? '-') ?></td>
                                <td>
                                    <?php
                                    $docRoot = defined('APS_ROOT') ? APS_ROOT : dirname(__DIR__, 4);
                                    $localFile = !empty($d['file_path']) ? $docRoot . '/' . ltrim((string)$d['file_path'], '/') : '';
                                    $hasFile = !empty($d['file_url']) || ($localFile !== '' && is_file($localFile));
                                    ?>
                                    <?php if ($hasFile): ?>
                                        <a href="<?= htmlspecialchars($d['file_url'] ?: ($base . '/' . ltrim((string)$d['file_path'], '/'))) ?>" target="_blank" rel="noopener"><i class="fas fa-file-download"></i> View</a>
                                    <?php elseif (!empty($d['file_path'])): ?>
                                        <span class="badge bg-secondary" title="Record exists but file is missing on disk">File pending</span>
                                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Generated documents -->
        <?php if (!empty($generated)): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Generated Documents (<?= count($generated) ?>)</h5></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Title</th><th>Type</th><th>Status</th><th>Generated</th><th>Downloads</th></tr></thead>
                    <tbody>
                    <?php foreach ($generated as $g): ?>
                        <tr>
                            <td><?= htmlspecialchars($g['title'] ?? $g['document_code'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($g['document_type'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(ucfirst($g['status'] ?? '-')) ?></td>
                            <td><?= htmlspecialchars($g['generated_at'] ?? '-') ?></td>
                            <td><?= (int)($g['download_count'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>
