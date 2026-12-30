<?php
$page_title = $page_title ?? 'Plot Details - ' . ($plot['plot_number'] ?? '');
$active_page = 'plots';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$plotId = $plot['id'] ?? 0;
$priceHistory = $priceHistory ?? [];
$bookings = $bookings ?? [];
$history = $history ?? [];
$siteVisits = $siteVisits ?? [];
$documents = $documents ?? [];
?>

<style>
    .nav-tabs .nav-link {
        border: none;
        color: #64748b;
        font-weight: 500;
        padding: 12px 20px;
        border-radius: 8px 8px 0 0;
        margin-right: 4px;
    }
    .nav-tabs .nav-link.active {
        background: linear-gradient(135deg, #0d9488, #14b8a6);
        color: #fff;
    }
    .nav-tabs .nav-link:hover:not(.active) {
        background: #f1f5f9;
        color: #1e293b;
    }
    .tab-content { padding: 24px 0; }
    .badge-status {
        font-size: 0.75rem;
        padding: 0.375rem 0.75rem;
    }
    .action-btns .btn { margin-right: 8px; margin-bottom: 8px; }
    .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; }
    .detail-item { background: #f8fafc; padding: 16px; border-radius: 8px; border: 1px solid #e2e8f0; }
    .detail-label { font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
    .detail-value { font-size: 1.1rem; font-weight: 600; color: #1e293b; }
    .card-glass { background: rgba(255,255,255,0.9); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); border-radius: 16px; box-shadow: 0 8px 32px rgba(31,38,135,0.07); }
    .table-responsive { border-radius: 8px; overflow: hidden; }
    .table thead th { background: #f8fafc; font-weight: 600; color: #475569; }
    .table tbody tr:hover { background: #f8fafc; }
    .badge-plot { font-size: 0.7rem; padding: 0.25rem 0.5rem; }
    .status-indicator { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 8px; }
    @media (max-width: 768px) {
        .table-responsive { overflow-x: auto !important; }
        .table-responsive:has(> .kv-table) { border: 0 !important; }
        .table-responsive .kv-table { min-width: 0 !important; width: 100% !important; }
        .table-responsive .kv-table th,
        .table-responsive .kv-table td { white-space: normal !important; overflow-wrap: anywhere; }
        .table-responsive .kv-table th { width: 42%; }
    }
</style>
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2><i class="fas fa-th text-teal me-2"></i> Plot Details: <?= htmlspecialchars($plot['plot_number'] ?? '') ?></h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/erp">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/plots">Plots</a></li>
                            <li class="breadcrumb-item active"><?= htmlspecialchars($plot['plot_number'] ?? 'Detail') ?></li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <a href="<?= BASE_URL ?>/admin/plots" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Plots
                    </a>
                    <a href="<?= BASE_URL ?>/admin/plots/<?= $plot['id'] ?? 0 ?>/edit" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit Plot
                    </a>
                    <a href="<?= BASE_URL ?>/admin/mlm-realestate/bookings?plot_id=<?= $plot['id'] ?? 0 ?>" class="btn btn-info text-white">
                        <i class="fas fa-book"></i> Bookings
                    </a>
                </div>
            </div>

            <!-- 360° Quick Actions Bar -->
            <div class="card aps-cp-card mb-4" style="border-left: 4px solid #0d6efd;">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <h2  class="fs-6 fw-semibold fw-bold mb-0 me-3"><i class="fas fa-link me-1"></i> 360° Quick Links:</h2>
                        <?php 
                        $plotId = $plot['id'] ?? 0;
                        $hasBooking = !empty($bookings);
                        $currentBooking = $hasBooking ? $bookings[0] : null;
                        $customerId = $currentBooking['customer_id'] ?? 0;
                        $associateId = $currentBooking['associate_id'] ?? 0;
                        ?>
                        <a href="<?= BASE_URL ?>/admin/plots/<?= $plotId ?>" class="btn btn-sm btn-outline-primary active" title="Plot Info">
                            <i class="fas fa-info-circle me-1"></i> Plot Info
                        </a>
                        <?php if ($hasBooking && $currentBooking): ?>
                            <a href="<?= BASE_URL ?>/admin/bookings/<?= $currentBooking['id'] ?>" class="btn btn-sm btn-outline-success" title="Current Booking & Customer">
                                <i class="fas fa-file-contract me-1"></i> Booking: <?= htmlspecialchars($currentBooking['booking_number'] ?? '#' . $currentBooking['id']) ?>
                            </a>
                            <a href="<?= BASE_URL ?>/admin/users/<?= $customerId ?>" class="btn btn-sm btn-outline-info" title="View Customer Profile">
                                <i class="fas fa-user me-1"></i> Customer
                            </a>
                            <?php if ($associateId): ?>
                                <a href="<?= BASE_URL ?>/admin/users/<?= $associateId ?>" class="btn btn-sm btn-outline-warning" title="View Associate Details">
                                    <i class="fas fa-user-tie me-1"></i> Associate
                                </a>
                            <?php endif; ?>
                            <a href="<?= BASE_URL ?>/admin/bookings/<?= $currentBooking['id'] ?>#payment-receipts" class="btn btn-sm btn-outline-secondary" title="Payment receipts on booking detail">
                                <i class="fas fa-print me-1"></i> Receipts
                            </a>
                        <?php else: ?>
                            <span class="text-muted small">No active booking for this plot</span>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/admin/plots/<?= $plotId ?>/emi-schedule" class="btn btn-sm btn-outline-dark" title="EMI Schedule">
                            <i class="fas fa-calendar-check me-1"></i> EMI Schedule
                        </a>
                        <a href="<?= BASE_URL ?>/admin/plots/<?= $plotId ?>/documents" class="btn btn-sm btn-outline-dark" title="Document/Registry Status">
                            <i class="fas fa-file-alt me-1"></i> Documents
                        </a>
                    </div>
                </div>
            </div>


            <div class="row">
                <!-- Basic Info -->
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header aps-cp-card-header"><h5 class="mb-0">Basic Information</h5></div>
                        <div class="card-body aps-cp-card-body">
                            <div class="table-responsive"><table class="table table-bordered kv-table">
                                <tr><th scope="col" >Plot Number</th><td><?= htmlspecialchars($plot['plot_number'] ?? '') ?></td></tr>
                                <tr><th scope="col">Block / Sector</th><td><?= htmlspecialchars($plot['block'] ?? '') ?> <?= !empty($plot['sector']) ? '/ Sector ' . htmlspecialchars($plot['sector'] ?? '') : '' ?></td></tr>
                                <tr><th scope="col">Type</th><td><?= ucfirst(htmlspecialchars($plot['plot_type'] ?? 'residential')) ?></td></tr>
                                <tr><th scope="col">Status</th><td>
                                    <span class="badge bg-<?= ($plot['status'] ?? '') === 'available' ? 'success' : (($plot['status'] ?? '') === 'booked' ? 'warning' : (($plot['status'] ?? '') === 'sold' ? 'danger' : 'secondary')) ?> fs-6">
                                        <?= ucfirst(htmlspecialchars($plot['status'] ?? 'available')) ?>
                                    </span>
                                </td></tr>
                                <tr><th scope="col">Colony</th><td><?= htmlspecialchars($plot['colony_name'] ?? '') ?></td></tr>
                                <tr><th scope="col">Location</th><td><?= htmlspecialchars(($plot['state_name'] ?? '') . (!empty($plot['district_name']) ? ', ' . $plot['district_name'] : '')) ?></td></tr>
                            </table></div>
                        </div>
                    </div>
                </div>

                <!-- Dimensions & Area -->
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header aps-cp-card-header"><h5 class="mb-0">Dimensions & Area</h5></div>
                        <div class="card-body aps-cp-card-body">
                            <div class="table-responsive"><table class="table table-bordered kv-table">
                                <tr><th scope="col" >Dimensions</th>
                                    <td>
                                        <?php if (!empty($plot['dimension_label'])): ?>
                                            <span class="badge bg-primary fs-6 px-3 py-2"><?= htmlspecialchars($plot['dimension_label'] ?? '') ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not set</span>
                                        <?php endif; ?>
                                        <?php if (!empty($plot['width_ft']) && !empty($plot['length_ft'])): ?>
                                            <span class="text-muted ms-2">(<?= floatval($plot['width_ft']) ?>ft × <?= floatval($plot['length_ft']) ?>ft)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr><th scope="col">Area (sqft)</th><td><strong><?= number_format($plot['area_sqft'] ?? 0) ?></strong> sqft</td></tr>
                                <tr><th scope="col">Area (sqm)</th><td><?= number_format($plot['area_sqm'] ?? 0, 2) ?> sqm</td></tr>
                                <tr><th scope="col">Frontage / Depth</th><td><?= ($plot['frontage_ft'] ?? 0) > 0 ? floatval($plot['frontage_ft']) . ' ft' : 'N/A' ?> / <?= ($plot['depth_ft'] ?? 0) > 0 ? floatval($plot['depth_ft']) . ' ft' : 'N/A' ?></td></tr>
                                <tr><th scope="col">Road Width</th><td><?= ($plot['road_width_ft'] ?? 0) > 0 ? floatval($plot['road_width_ft']) . ' ft' : 'N/A' ?></td></tr>
                                <tr><th scope="col">Facing</th><td><?= htmlspecialchars(ucfirst($plot['facing'] ?? 'N/A')) ?></td></tr>
                            </table></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pricing Card -->
            <!-- S272: Land Source (Gata–Kisan) strip -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-mountain"></i> Zameen Source (Gata–Kisan)</h5>
                    <a href="<?= BASE_URL ?>/admin/land-plot-link?colony_id=<?= (int)($plot['colony_id'] ?? 0) ?>" class="btn btn-sm btn-outline-success">Link Desk</a>
                </div>
                <div class="card-body aps-cp-card-body">
                    <?php $land = $land ?? ['parcel' => null, 'holdings' => [], 'deal' => null, 'gata' => '']; ?>
                    <?php if (empty($land['parcel']) && empty($land['gata'])): ?>
                        <p class="text-muted mb-0">Is plot ka koi gata linked nahi — <a href="<?= BASE_URL ?>/admin/plots/<?= (int)($plot['id'] ?? 0) ?>/edit">edit plot</a> ya Link Desk se jodo.</p>
                    <?php else: ?>
                        <div class="table-responsive"><table class="table table-bordered kv-table mb-0">
                            <tr><th scope="col" style="width:220px">Gata / Khasra</th><td><strong><?= htmlspecialchars($land['parcel']['khasra_no'] ?? $land['gata']) ?></strong><?= !empty($land['parcel']['village']) ? ' <span class="text-muted">(' . htmlspecialchars($land['parcel']['village']) . ')</span>' : '' ?></td></tr>
                            <tr><th scope="col">Kisan (owner)</th><td><?= htmlspecialchars($land['parcel']['owner_name'] ?? '— darj nahi —') ?><?= !empty($land['parcel']['owner_phone']) ? ' <span class="text-muted">' . htmlspecialchars($land['parcel']['owner_phone']) . '</span>' : '' ?></td></tr>
                            <tr><th scope="col">Rakba</th><td><?= number_format((float)($land['parcel']['area_acres'] ?? 0), 2) ?> acre / <?= number_format((float)($land['parcel']['area_bigha'] ?? 0), 2) ?> bigha <span class="text-muted">(mutation: <?= htmlspecialchars($land['parcel']['mutation_status'] ?? '—') ?>)</span></td></tr>
                            <tr><th scope="col">Kisan hissa + payment</th><td class="small">
                                <?php if (empty($land['holdings'])): ?><span class="text-muted">—</span><?php endif; ?>
                                <?php foreach (($land['holdings'] ?? []) as $h): ?>
                                    <div><?= htmlspecialchars($h['farmer_name'] ?? ('#' . ($h['farmer_id'] ?? 0))) ?> · <?= htmlspecialchars($h['land_area'] ?? '') ?> <?= htmlspecialchars($h['land_area_unit'] ?? '') ?> · <?= htmlspecialchars($h['acquisition_status'] ?? '') ?> · <?= htmlspecialchars($h['payment_status'] ?? '') ?> ₹<?= number_format((float)($h['payment_received'] ?? 0), 0) ?></div>
                                <?php endforeach; ?>
                            </td></tr>
                            <tr><th scope="col">Colony deal</th><td class="small">
                                <?php if (empty($land['deal'])): ?><span class="text-muted">—</span><?php else: ?>
                                    Paid ₹<?= number_format((float)($land['deal']['advance_paid'] ?? 0), 0) ?> · Baki ₹<?= number_format((float)($land['deal']['balance_amount'] ?? 0), 0) ?> · <?= htmlspecialchars($land['deal']['status'] ?? '') ?> · <?= htmlspecialchars($land['deal']['registration_number'] ?? '—') ?>
                                <?php endif; ?>
                            </td></tr>
                        </table></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-rupee-sign"></i> Pricing</h5>
                    <?php if (!empty($plot['negotiated_price']) && $plot['negotiated_price'] != $plot['total_price']): ?>
                        <span class="badge bg-warning text-dark fs-6">Negotiated Price Active</span>
                    <?php endif; ?>
                </div>
                <div class="card-body aps-cp-card-body">
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <div class="text-muted small">Base Price/sqft</div>
                            <div class="fs-5 fw-bold">₹<?= number_format(floatval($plot['base_price_per_sqft'] ?? $plot['price_per_sqft'] ?? 0), 2) ?></div>
                        </div>
                        <div class="col-md-3 text-center">
                            <div class="text-muted small">Current Price/sqft</div>
                            <div class="fs-5 fw-bold">₹<?= number_format(floatval($plot['price_per_sqft'] ?? 0), 2) ?></div>
                        </div>
                        <div class="col-md-3 text-center">
                            <div class="text-muted small">Total Price</div>
                            <div class="fs-4 fw-bold text-primary">₹<?= number_format(intval($plot['total_price'] ?? 0)) ?></div>
                        </div>
                        <div class="col-md-3 text-center">
                            <div class="text-muted small">Negotiated / Deal Price</div>
                            <div class="fs-5 fw-bold <?= !empty($plot['negotiated_price']) && $plot['negotiated_price'] != $plot['total_price'] ? 'text-success' : 'text-muted' ?>">
                                <?= !empty($plot['negotiated_price']) ? '₹' . number_format(intval($plot['negotiated_price'])) : '—' ?>
                            </div>
                            <?php if (!empty($plot['price_override_reason'])): ?>
                                <div class="text-muted small mt-1"><em><?= htmlspecialchars($plot['price_override_reason'] ?? '') ?></em></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Price History -->
            <?php $priceHistory = $priceHistory ?? []; if (!empty($priceHistory)): ?>
            <div class="card mb-4">
                <div class="card-header aps-cp-card-header"><h5 class="mb-0"><i class="fas fa-history"></i> Price Change History</h5></div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table table-striped">
                        <thead><tr><th scope="col">Date</th><th scope="col">Old Price</th><th scope="col">New Price</th><th scope="col">Change Type</th><th scope="col">Reason</th><th scope="col">Changed By</th></tr></thead>
                        <tbody>
                            <?php foreach ($priceHistory as $ph): ?>
                            <tr>
                                <td><?= date('d M Y H:i', strtotime($ph['created_at'] ?? 'now')) ?></td>
                                <td>₹<?= number_format(intval($ph['old_price'] ?? 0)) ?></td>
                                <td>₹<?= number_format(intval($ph['new_price'] ?? 0)) ?></td>
                                <td><span class="badge bg-info"><?= htmlspecialchars($ph['change_type'] ?? 'override') ?></span></td>
                                <td><?= htmlspecialchars($ph['reason'] ?? '') ?></td>
                                <td><?= htmlspecialchars($ph['changed_by_name'] ?? 'Admin') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Features -->
            <?php if (!empty($plot['description']) || ($plot['corner_plot'] ?? false) || ($plot['park_facing'] ?? false)): ?>
            <div class="card mb-4">
                <div class="card-header aps-cp-card-header"><h5 class="mb-0">Features & Description</h5></div>
                <div class="card-body aps-cp-card-body">
                    <div class="mb-3">
                        <?php if ($plot['corner_plot'] ?? false): ?>
                            <span class="badge bg-primary me-2 fs-6">Corner Plot</span>
                        <?php endif; ?>
                        <?php if ($plot['park_facing'] ?? false): ?>
                            <span class="badge bg-success me-2 fs-6">Park Facing</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($plot['description'])): ?>
                        <p><?= nl2br(htmlspecialchars($plot['description'] ?? '')) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Related Bookings -->
            <?php $bookings = $bookings ?? []; if (!empty($bookings)): ?>
            <div class="card mb-4">
                <div class="card-header aps-cp-card-header"><h5 class="mb-0"><i class="fas fa-book"></i> Related Bookings</h5></div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table table-striped">
                        <thead><tr><th scope="col">Booking #</th><th scope="col">Customer</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($bookings as $bk): ?>
                            <tr>
                                <td><a href="<?= BASE_URL ?>/admin/mlm-realestate/bookings/<?= $bk['id'] ?>">#<?= $bk['id'] ?></a></td>
                                <td><?= htmlspecialchars($bk['customer_name'] ?? 'N/A') ?></td>
                                <td>₹<?= number_format(intval($bk['amount'] ?? $bk['total_amount'] ?? 0)) ?></td>
                                <td><span class="badge bg-<?= $bk['status'] === 'confirmed' ? 'success' : ($bk['status'] === 'pending' ? 'warning' : 'secondary') ?>"><?= htmlspecialchars($bk['status'] ?? '') ?></span></td>
                                <td><?= htmlspecialchars($bk['booking_date'] ?? $bk['created_at'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Status History -->
            <?php $history = $history ?? []; if (!empty($history)): ?>
            <div class="card mb-4">
                <div class="card-header aps-cp-card-header"><h5 class="mb-0">Status History</h5></div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table table-striped">
                        <thead><tr><th scope="col">Date</th><th scope="col">Old Status</th><th scope="col">New Status</th><th scope="col">Changed By</th><th scope="col">Reason</th></tr></thead>
                        <tbody>
                            <?php foreach ($history as $h): ?>
                            <tr>
                                <td><?= date('d M Y H:i', strtotime($h['created_at'])) ?></td>
                                <td><?= htmlspecialchars($h['old_status'] ?? '') ?></td>
                                <td><?= htmlspecialchars($h['new_status'] ?? '') ?></td>
                                <td><?= htmlspecialchars($h['changed_by_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($h['change_reason'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
