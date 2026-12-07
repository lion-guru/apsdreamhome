<?php
$leads = $leads ?? [];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<h3 class="fw-bold mb-3">My Leads</h3>
<div class="card"><div class="card-body p-0">
    <?php if (empty($leads)): ?>
        <p class="text-muted p-3 mb-0">No leads submitted yet. <a href="<?= BASE_URL ?>/channel-partner/dashboard">Submit your first lead</a>.</p>
    <?php else: ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th scope="col">Lead</th><th scope="col">Phone</th><th scope="col">Email</th><th scope="col">Interest</th><th scope="col">Budget</th><th scope="col">Status</th><th scope="col">Submitted</th></tr></thead>
        <tbody>
        <?php foreach ($leads as $lead): ?>
            <tr>
                <td><?= $esc($lead['referred_name'] ?? 'Lead') ?></td>
                <td><?= $esc($lead['referred_phone'] ?? '—') ?></td>
                <td><?= $esc($lead['referred_email'] ?? '—') ?></td>
                <td><?= $esc($lead['lead_interest'] ?? '—') ?></td>
                <td><?= !empty($lead['lead_budget']) ? '₹' . number_format((float) $lead['lead_budget'], 2) : '—' ?></td>
                <td><span class="badge bg-secondary"><?= $esc(ucfirst((string) ($lead['status'] ?? 'pending'))) ?></span></td>
                <td><?= $esc($lead['created_at'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div></div>
