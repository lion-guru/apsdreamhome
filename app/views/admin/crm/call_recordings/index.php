<?php
$page_title = 'Call Recordings';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Call Recordings</h1>
    </div>
    <div class="row mb-3">
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Total</strong><div><?= (int)$stats['total'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Completed</strong><div><?= (int)$stats['completed'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Leads</strong><div><?= (int)$stats['leads'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Seconds</strong><div><?= (int)$stats['total_seconds'] ?></div></div></div></div>
    </div>
    <form method="get" action="<?= BASE_URL ?>/admin/crm/call-recordings" class="mb-3">
        <div class="row g-2">
            <div class="col-md-3"><input aria-label="Lead id" type="number" name="lead_id" class="form-control" placeholder="Lead ID" value="<?= htmlspecialchars($_GET['lead_id'] ?? '') ?>"></div>
            <div class="col-md-3"><input aria-label="Search" type="text" name="search" class="form-control" placeholder="Search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"></div>
            <div class="col-md-3"><button type="submit" class="btn btn-primary">Filter</button></div>
        </div>
    </form>
    <div class="card">
        <div class="card-body">
            <table class="table table-striped aps-mcards">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Lead</th>
                        <th scope="col">Agent</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Status</th>
                        <th scope="col">Duration</th>
                        <th scope="col">Response</th>
                        <th scope="col">Created</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= (int)$item['id'] ?></td>
                        <td data-label="Lead"><?= htmlspecialchars($item['lead_name'] ?? '') ?></td>
                        <td data-label="Agent"><?= htmlspecialchars($item['agent_name'] ?? '') ?></td>
                        <td data-label="Phone"><?= htmlspecialchars($item['phone'] ?? '') ?></td>
                        <td data-label="Status"><?= htmlspecialchars($item['status'] ?? '') ?></td>
                        <td data-label="Duration"><?= (int)($item['duration_seconds'] ?? 0) ?></td>
                        <td data-label="Response"><?= htmlspecialchars($item['customer_response'] ?? '') ?></td>
                        <td data-label="Created"><?= htmlspecialchars($item['created_at'] ?? '') ?></td>
                        <td data-label="Action"><a href="<?= BASE_URL ?>/admin/crm/call-recordings/show/<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline-primary">Play</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
