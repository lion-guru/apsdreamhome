<?php
$summary = $summary ?? [];
$missingReraColonies = $missing_rera_colonies ?? [];
$reraPending = $rera_pending ?? [];
$overdueDeadlines = $overdue_deadlines ?? [];
$dueSoonDeadlines = $due_soon_deadlines ?? [];
$expiringDocs = $expiring_docs ?? [];
$pendingNocs = $pending_nocs ?? [];
$pendingBuilders = $pending_builders ?? [];
$suggestions = $suggestions ?? [];
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$badge = static function (string $p): string {
    return match (strtolower($p)) {
        'critical' => 'danger',
        'high' => 'warning text-dark',
        'medium' => 'primary',
        default => 'secondary',
    };
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-scale-balanced me-2 text-primary"></i>Legal AI Desk <span class="badge bg-info text-dark">Advisory</span></h4>
            <p class="text-muted mb-0">Lawyer-type assistant for the legal desk: pending RERA/NOC/GDA/authority work, reminders, and draft suggestions. <strong>AI draft only — human lawyer/legal desk must review before any filing, notice, or publish.</strong></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/legal/ec-tracker">EC/RERA Tracker</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/rera-registrations">RERA Registrations</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/legal/deadlines">Legal Deadlines</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/legal/documents">Legal Documents</a>
        </div>
    </div>

    <div class="alert alert-warning border-0 shadow-sm">
        <strong>Safety boundary:</strong> This desk does not give final legal advice, does not invent RERA/NOC/GDA numbers, and does not publish legal documents. It only surfaces pending work and drafts suggestions for the legal team.
    </div>

    <div class="row g-3 mb-4">
        <?php
        $cards = [
            ['label' => 'Missing RERA (colonies)', 'value' => $summary['missing_rera_colonies'] ?? 0, 'color' => 'danger'],
            ['label' => 'RERA applications pending', 'value' => $summary['rera_applications_pending'] ?? 0, 'color' => 'warning text-dark'],
            ['label' => 'Deadlines overdue', 'value' => $summary['deadlines_overdue'] ?? 0, 'color' => 'danger'],
            ['label' => 'Deadlines due (30 days)', 'value' => $summary['deadlines_due_soon'] ?? 0, 'color' => 'primary'],
            ['label' => 'Docs expiring (30 days)', 'value' => $summary['documents_expiring'] ?? 0, 'color' => 'warning text-dark'],
            ['label' => 'NOC pending', 'value' => $summary['noc_pending'] ?? 0, 'color' => 'secondary'],
            ['label' => 'Builder applications pending', 'value' => $summary['builder_pending'] ?? 0, 'color' => 'secondary'],
            ['label' => 'GDA/Authority deadlines (due)', 'value' => $summary['gda_authority_pending'] ?? 0, 'color' => 'warning text-dark'],
        ];
        foreach ($cards as $c): ?>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
                <div class="small text-muted"><?= $esc($c['label']) ?></div>
                <div class="fs-4 fw-bold"><?= (int) $c['value'] ?></div>
                <span class="badge bg-<?= $esc($c['color']) ?>"><?= ((int)$c['value'] > 0) ? 'Action needed' : 'Clear' ?></span>
            </div></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><strong>AI suggestions / next actions</strong> <span class="text-muted small">(rule-based, review required)</span></div>
        <div class="card-body">
            <?php foreach ($suggestions as $s): ?>
                <div class="border rounded p-3 mb-2">
                    <span class="badge bg-<?= $esc($badge((string)($s['priority'] ?? 'medium'))) ?> me-2"><?= $esc(strtoupper((string)($s['priority'] ?? 'medium'))) ?></span>
                    <strong><?= $esc($s['title'] ?? '') ?></strong>
                    <div class="small text-muted mt-1"><?= $esc($s['body'] ?? '') ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Colonies missing RERA / pending verification</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Colony</th><th>Location</th><th>Status</th><th>RERA</th></tr></thead>
                    <tbody>
                    <?php foreach ($missingReraColonies as $r): ?>
                        <tr>
                            <td><?= $esc($r['name'] ?? '') ?></td>
                            <td class="small"><?= $esc(trim(($r['city'] ?? '') . ' ' . ($r['state'] ?? ''))) ?></td>
                            <td><span class="badge bg-secondary"><?= $esc($r['status'] ?? '-') ?></span></td>
                            <td><span class="badge bg-danger">Missing / pending</span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($missingReraColonies)): ?><tr><td colspan="4" class="text-muted text-center py-3">No missing RERA colony found.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>RERA applications pending</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>App</th><th>Colony</th><th>Stage</th><th>Authority</th><th>Assigned</th></tr></thead>
                    <tbody>
                    <?php foreach ($reraPending as $r): ?>
                        <tr>
                            <td><?= $esc($r['application_no'] ?? ('#' . ($r['id'] ?? ''))) ?></td>
                            <td class="small"><?= $esc($r['colony_name'] ?? '-') ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $esc($r['stage'] ?? 'pending') ?></span></td>
                            <td class="small"><?= $esc($r['authority'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['assigned_to'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($reraPending)): ?><tr><td colspan="5" class="text-muted text-center py-3">No pending RERA application.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Overdue / due-soon legal deadlines</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Title</th><th>Type</th><th>Due</th><th>Owner</th><th>State</th></tr></thead>
                    <tbody>
                    <?php foreach (array_merge($overdueDeadlines, $dueSoonDeadlines) as $r): ?>
                        <tr>
                            <td><?= $esc($r['title'] ?? '') ?></td>
                            <td class="small"><?= $esc($r['legal_type'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['deadline_date'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['assigned_to'] ?? '-') ?></td>
                            <td><span class="badge bg-<?= ($r['_bucket'] ?? '') === 'overdue' ? 'danger' : 'warning text-dark' ?>"><?= $esc($r['_bucket'] ?? '') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($overdueDeadlines) && empty($dueSoonDeadlines)): ?><tr><td colspan="5" class="text-muted text-center py-3">No overdue/due-soon deadline.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Expiring legal documents</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Title</th><th>Type</th><th>Entity</th><th>Expiry</th></tr></thead>
                    <tbody>
                    <?php foreach ($expiringDocs as $r): ?>
                        <tr>
                            <td><?= $esc($r['title'] ?? '') ?></td>
                            <td class="small"><?= $esc($r['document_type'] ?? '-') ?></td>
                            <td class="small"><?= $esc(($r['entity_type'] ?? '-') . ' #' . ($r['entity_id'] ?? '-')) ?></td>
                            <td class="small"><?= $esc($r['expiry_date'] ?? $r['expires_at'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($expiringDocs)): ?><tr><td colspan="4" class="text-muted text-center py-3">No expiring document in next 30 days.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Pending NOC requests</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>ID</th><th>Booking</th><th>Plot</th><th>Purpose</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($pendingNocs as $r): ?>
                        <tr>
                            <td>#<?= (int) ($r['id'] ?? 0) ?></td>
                            <td><?= $esc($r['booking_id'] ?? '-') ?></td>
                            <td><?= $esc($r['plot_id'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['purpose'] ?? '-') ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $esc($r['status'] ?? 'pending') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pendingNocs)): ?><tr><td colspan="5" class="text-muted text-center py-3">No pending NOC request.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Builder onboarding pending (KYC/legal)</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Firm</th><th>Contact</th><th>Missing</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($pendingBuilders as $r): ?>
                        <tr>
                            <td><?= $esc($r['firm_name'] ?? '') ?></td>
                            <td class="small"><?= $esc(($r['contact_person'] ?? '') . ' ' . ($r['phone'] ?? '')) ?></td>
                            <td class="small"><?= empty($r['_missing_docs']) ? '<span class="badge bg-success">Docs present</span>' : $esc(implode(', ', $r['_missing_docs'])) ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $esc($r['status'] ?? 'pending') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pendingBuilders)): ?><tr><td colspan="4" class="text-muted text-center py-3">No pending builder application.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><strong>AI draft helper (copy, then lawyer review)</strong></div>
        <div class="card-body">
            <p class="small text-muted">Templates are starting drafts only. Replace placeholders, verify facts, and get legal desk/lawyer approval before use. No auto-send/publish.</p>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">RERA/NOC follow-up reminder (draft)</label>
                    <textarea class="form-control form-control-sm" rows="8" readonly>Subject: RERA/NOC document pending - action required

Dear Legal Desk / Owner,

The following item is pending verification:
- Project/Colony: [NAME]
- Pending item: [RERA number / NOC / authority approval]
- Current status: Pending verification
- Required proof: [registration certificate / NOC / filing receipt]
- Responsible person: [NAME]
- Due date: [DATE]

Please share the verified document/number. Do not publish or mark verified until proof is received.

Regards,
APS Dream Home Legal Desk</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">GDA/Authority compliance checklist (draft)</label>
                    <textarea class="form-control form-control-sm" rows="8" readonly>GDA/Authority compliance checklist (verify with lawyer):
- Authority name (GDA/LDA/other): [FILL]
- Project/colony: [FILL]
- Application/file number: [FILL]
- Approval/NOC status: [PENDING/RECEIVED]
- Required documents: layout plan, land title chain, NOC, fee receipt, affidavit, map approval
- Responsible person: [FILL]
- Due date / hearing date: [FILL]
- Evidence file location: [FILL]
- Next follow-up date: [FILL]
- Lawyer verification: [NAME + DATE]</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Customer legal status reply (draft)</label>
                    <textarea class="form-control form-control-sm" rows="8" readonly>Dear [Customer Name],

Thank you for contacting APS Dream Home.

Current legal/document status for [Project/Plot]: [PENDING VERIFICATION / AVAILABLE ON REQUEST / UNDER REVIEW].
We cannot share a final legal claim until the concerned document is verified by our legal desk.

Next update expected by: [DATE]
Contact: [Legal desk contact]

This message is an administrative status update, not legal advice.

Regards,
APS Dream Home Team</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
