<?php
$campaigns = $campaigns ?? [];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-envelope-open-text me-2 text-primary"></i>Nurture Campaigns</h4>
    <p class="text-muted">Configured drip campaigns with live enrollment funnels from the existing drip register. Sending runs through existing campaign machinery.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Campaign</th><th scope="col">Trigger</th><th scope="col">Status</th><th scope="col">Enrolled (recorded)</th><th scope="col">Completed (recorded)</th><th scope="col">Emails sent (recorded)</th><th scope="col">Enrollment breakdown</th></tr></thead>
            <tbody>
            <?php if (empty($campaigns)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No nurture campaigns configured yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($campaigns as $c): ?>
                <tr>
                    <td data-label="Campaign" class="fw-semibold"><?= htmlspecialchars($c['name'] ?? '') ?><?php if (!empty($c['description'])): ?><br><small class="text-muted"><?= htmlspecialchars($c['description']) ?></small><?php endif; ?></td>
                    <td data-label="Trigger"><?= htmlspecialchars(str_replace('_', ' ', (string)($c['trigger_event'] ?? '-'))) ?></td>
                    <td data-label="Status"><span class="badge bg-<?= ($c['status'] ?? '') === 'active' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($c['status'] ?? '-') ?></span></td>
                    <td data-label="Enrolled (recorded)"><?= (int)($c['total_enrolled'] ?? 0) ?></td>
                    <td data-label="Completed (recorded)"><?= (int)($c['total_completed'] ?? 0) ?></td>
                    <td data-label="Emails sent (recorded)"><?= (int)($c['emails_sent'] ?? 0) ?></td>
                    <td data-label="Enrollment breakdown"><small><?= htmlspecialchars(json_encode($c['status_breakdown'] ?? [])) ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
