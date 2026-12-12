<style>
/* Mobile card-view: keep dark theme (global .aps-mcards cards are white) */
@media (max-width: 768px) {
    .table-dark.aps-mcards tbody tr { background: #212529; border-color: #495057; color: #fff; }
    .table-dark.aps-mcards tbody td[data-label]::before { color: #adb5bd; }
}
</style>
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-8">
            <h2 ><i class="fas fa-money-check-alt me-2"></i> Payout Batches</h2>
            <p >Commission payout management with approval workflow</p>
        </div>
        <div class="col-4 text-end">
            <a href="<?= BASE_URL ?>/admin/payout-batches/create" class="btn btn-success"><i class="fas fa-plus me-1"></i> New Batch</a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <?php
        $statusConfig = [
            'draft'             => ['icon' => 'fa-edit', 'color' => '#6c757d'],
            'pending_approval'  => ['icon' => 'fa-clock', 'color' => '#ffc107'],
            'approved'          => ['icon' => 'fa-check', 'color' => '#28a745'],
            'processing'        => ['icon' => 'fa-spinner', 'color' => '#17a2b8'],
            'completed'         => ['icon' => 'fa-check-double', 'color' => '#20c997'],
            'rejected'          => ['icon' => 'fa-times', 'color' => '#dc3545'],
        ];
        ?>
        <?php foreach ($statusConfig as $sKey => $sCfg): ?>
            <div class="col-md-2">
                <div class="card">
                    <div class="card-body text-center py-2">
                        <h4 ><?= $stats[$sKey]['count'] ?? 0 ?></h4>
                        <small ><?= str_replace('_', ' ', $sKey) ?></small>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Filters -->
    <div class="mb-3">
        <a href="<?= BASE_URL ?>/admin/payout-batches" class="btn btn-sm <?= empty($status_filter) ? 'btn-success' : 'btn-outline-secondary' ?>">All</a>
        <?php foreach ($statusConfig as $sKey => $sCfg): ?>
            <a href="<?= BASE_URL ?>/admin/payout-batches?status=<?= $sKey ?>" class="btn btn-sm <?= $status_filter === $sKey ? 'btn-success' : 'btn-outline-secondary' ?>"><?= str_replace('_', ' ', ucfirst($sKey)) ?></a>
        <?php endforeach; ?>
    </div>

    <!-- Batch List -->
    <div class="card">
        <div class="card-body p-0">
            <?php if (empty($items)): ?>
                <div class="text-center p-5">
                    <i class="fas fa-inbox fa-3x"></i>
                    <h5 >No payout batches found</h5>
                    <a href="<?= BASE_URL ?>/admin/payout-batches/create" class="btn btn-success mt-2"><i class="fas fa-plus me-1"></i> Create First Batch</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 aps-mcards">
                        <thead>
                            <tr >
                                <th scope="col" >#</th>
                                <th scope="col" >Name</th>
                                <th scope="col" >Type</th>
                                <th scope="col" >Period</th>
                                <th scope="col" >Entries</th>
                                <th scope="col" >Total (₹)</th>
                                <th scope="col" >Status</th>
                                <th scope="col" >Created By</th>
                                <th scope="col" >Date</th>
                                <th scope="col" >Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr >
                                    <td><?= $item['id'] ?></td>
                                    <td data-label="Name"><strong ><?= htmlspecialchars($item['batch_name'] ?? '') ?></strong></td>
                                    <td data-label="Type"><span class="badge bg-info"><?= ucfirst($item['batch_type']) ?></span></td>
                                    <td data-label="Period">
                                        <?php if ($item['period_from'] && $item['period_to']): ?>
                                            <small><?= date('d M', strtotime($item['period_from'])) ?> - <?= date('d M Y', strtotime($item['period_to'])) ?></small>
                                        <?php else: ?>
                                            <small >No period</small>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Entries"><strong><?= number_format($item['total_entries']) ?></strong></td>
                                    <td data-label="Total (₹)" >₹<?= number_format((float)$item['total_amount']) ?></td>
                                    <td data-label="Status">
                                        <?php
                                        $sc = $statusConfig[$item['status']] ?? ['color' => '#6c757d'];
                                        ?>
                                        <span class="badge">
                                            <?= str_replace('_', ' ', ucfirst($item['status'])) ?>
                                        </span>
                                    </td>
                                    <td data-label="Created By"><small><?= htmlspecialchars($item['created_by_name'] ?? 'Admin') ?></small></td>
                                    <td data-label="Date"><small><?= date('d M H:i', strtotime($item['created_at'])) ?></small></td>
                                    <td data-label="Action">
                                        <a href="<?= BASE_URL ?>/admin/payout-batches/<?= $item['id'] ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="d-flex justify-content-between align-items-center p-3">
                        <small >Page <?= $page ?> of <?= $total_pages ?></small>
                        <div>
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <a href="<?= BASE_URL ?>/admin/payout-batches?status=<?= $status_filter ?>&page=<?= $i ?>"
                                   class="btn btn-sm <?= $i === $page ? 'btn-success' : 'btn-outline-secondary' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
