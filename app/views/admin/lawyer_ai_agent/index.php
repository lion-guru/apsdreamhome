<?php
$summary = $summary ?? [];
$missing_rera_colonies = $missing_rera_colonies ?? [];
$rera_pending = $rera_pending ?? [];
$overdue_deadlines = $overdue_deadlines ?? [];
$due_soon_deadlines = $due_soon_deadlines ?? [];
$gda_deadlines = $gda_deadlines ?? [];
$expiring_docs = $expiring_docs ?? [];
$pending_nocs = $pending_nocs ?? [];
$pending_builders = $pending_builders ?? [];
$suggestions = $suggestions ?? [];
$knowledge = $knowledge ?? [];
$rag = $rag ?? ['available' => false, 'label' => 'RAG status unavailable', 'detail' => ''];
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$badge = static fn(string $p): string => match (strtolower($p)) {
    'critical' => 'danger', 'high' => 'warning text-dark', 'medium' => 'primary', default => 'secondary'
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-gavel me-2 text-primary"></i>Lawyer AI Agent <span class="badge bg-info text-dark">Advisory</span></h4>
            <p class="text-muted mb-0">Lawyer-type assistant for legal desk: pending RERA/NOC/GDA/authority work, reminders, and draft suggestions. <strong>AI draft only — human lawyer/legal desk must review before any filing, notice, or publish.</strong></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/legal/ec-tracker">EC/RERA Tracker</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/legal/deadlines">Legal Deadlines</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/legal/documents">Legal Documents</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/legal/noc">NOC Registry</a>
        </div>
        <span class="badge bg-<?= ((int)($summary['total_pending'] ?? 0) > 0) ? 'danger' : 'success' ?> fs-6"><?= (int)($summary['total_pending'] ?? 0) ?> pending item(s)</span>
    </div>

    <div class="alert alert-warning border-0 shadow-sm"><strong>Safety boundary:</strong> This desk does not give final legal advice, does not invent RERA/NOC/GDA numbers, and does not publish legal documents. It only surfaces pending work and drafts suggestions for the legal team.</div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="small text-muted mb-2"><strong>End-to-end workflow</strong> (advisory only; legal desk/lawyer/owner confirms before action)</div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/owner-actions"><i class="fas fa-clipboard-check me-1"></i>Owner Action Center</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/legal/ai-desk"><i class="fas fa-scale-balanced me-1"></i>Legal AI Desk</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/legal/ec-tracker"><i class="fas fa-file-contract me-1"></i>RERA/EC Tracker</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/legal/deadlines"><i class="fas fa-clock me-1"></i>Legal Deadlines</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $esc($base) ?>/admin/noc-registry"><i class="fas fa-stamp me-1"></i>NOC Registry</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $esc($base) ?>/admin/ca-ai-agent"><i class="fas fa-user-tie me-1"></i>CA AI Agent</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $esc($base) ?>/admin/gst/charge-heads"><i class="fas fa-percentage me-1"></i>GST Charge-Heads</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $esc($base) ?>/admin/erp"><i class="fas fa-tachometer-alt me-1"></i>ERP</a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php
        $cards = [
            ['label' => 'Missing RERA (colonies)', 'value' => $summary['missing_rera_colonies'] ?? 0, 'color' => 'danger'],
            ['label' => 'RERA applications pending', 'value' => $summary['rera_applications_pending'] ?? 0, 'color' => 'warning text-dark'],
            ['label' => 'Deadlines overdue', 'value' => $summary['deadlines_overdue'] ?? 0, 'color' => 'danger'],
            ['label' => 'Deadlines due (30 days)', 'value' => $summary['deadlines_due_soon'] ?? 0, 'color' => 'primary'],
            ['label' => 'GDA/Authority pending', 'value' => $summary['gda_authority_pending'] ?? 0, 'color' => 'warning text-dark'],
            ['label' => 'Docs expiring (30 days)', 'value' => $summary['documents_expiring'] ?? 0, 'color' => 'warning text-dark'],
            ['label' => 'NOC pending', 'value' => $summary['noc_pending'] ?? 0, 'color' => 'secondary'],
            ['label' => 'Builder pending', 'value' => $summary['builder_pending'] ?? 0, 'color' => 'secondary'],
        ];
        foreach ($cards as $c): ?>
        <div class="col-md-3 col-sm-6"><div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
            <div class="small text-muted"><?= $esc($c['label']) ?></div>
            <div class="fs-4 fw-bold"><?= (int) $c['value'] ?></div>
            <span class="badge bg-<?= $esc($c['color']) ?>"><?= ((int)$c['value'] > 0) ? 'Action needed' : 'Clear' ?></span>
        </div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div><strong>AI suggestions / next actions</strong> <span class="text-muted small">(rule-based, review required)</span></div>
            <span class="badge bg-<?= !empty($rag['available']) ? 'success' : 'warning text-dark' ?>"><?= $esc($rag['label'] ?? 'RAG') ?></span>
        </div>
        <div class="card-body">
            <div class="small text-muted mb-3"><strong>Knowledge source:</strong> <?= $esc($rag['detail'] ?? '') ?> <a href="<?= $esc($base) ?>/admin/ai-hub">AI Hub/RAG</a> · <a href="<?= $esc($base) ?>/admin/ai-training">AI Training</a></div>
            <?php foreach ($suggestions as $s): ?>
                <div class="border rounded p-3 mb-2">
                    <span class="badge bg-<?= $esc($badge((string)($s['priority'] ?? 'medium'))) ?> me-2"><?= $esc(strtoupper((string)($s['priority'] ?? 'medium'))) ?></span>
                    <strong><?= $esc($s['title'] ?? '') ?></strong>
                    <div class="small text-muted mt-1"><?= $esc($s['body'] ?? '') ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><strong>Role knowledge pack (Lawyer/Legal)</strong> <span class="text-muted small">(general workflow guidance; verify with legal desk/lawyer and official records)</span></div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach ($knowledge as $pack): ?>
                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-semibold mb-2"><?= $esc($pack['title'] ?? '') ?></div>
                            <ul class="small text-muted mb-0 ps-3">
                                <?php foreach (($pack['items'] ?? []) as $item): ?>
                                    <li class="mb-1"><?= $esc($item) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Colonies missing RERA / pending verification</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Colony</th><th>Location</th><th>Status</th><th>RERA</th></tr></thead>
                    <tbody>
                    <?php foreach ($missing_rera_colonies as $r): ?>
                        <tr>
                            <td><?= $esc($r['name'] ?? '') ?></td>
                            <td class="small"><?= $esc(trim(($r['city'] ?? '') . ' ' . ($r['state'] ?? ''))) ?></td>
                            <td><span class="badge bg-secondary"><?= $esc($r['status'] ?? '-') ?></span></td>
                            <td><span class="badge bg-danger">Missing / pending</span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($missing_rera_colonies)): ?><tr><td colspan="4" class="text-muted text-center py-3">No missing RERA colony found.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>RERA applications pending</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>App</th><th>Colony</th><th>Stage</th><th>Authority</th><th>Assigned</th></tr></thead>
                    <tbody>
                    <?php foreach ($rera_pending as $r): ?>
                        <tr>
                            <td><?= $esc($r['application_no'] ?? ('#' . ($r['id'] ?? ''))) ?></td>
                            <td class="small"><?= $esc($r['colony_name'] ?? '-') ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $esc($r['stage'] ?? 'pending') ?></span></td>
                            <td class="small"><?= $esc($r['authority'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['assigned_to'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rera_pending)): ?><tr><td colspan="5" class="text-muted text-center py-3">No pending RERA application.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Overdue / due-soon legal deadlines</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Title</th><th>Type</th><th>Due</th><th>Owner</th><th>State</th></tr></thead>
                    <tbody>
                    <?php foreach (array_merge($overdue_deadlines, $due_soon_deadlines) as $r): ?>
                        <tr>
                            <td><?= $esc($r['title'] ?? '') ?></td>
                            <td class="small"><?= $esc($r['legal_type'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['deadline_date'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['assigned_to'] ?? '-') ?></td>
                            <td><span class="badge bg-<?= ($r['_bucket'] ?? '') === 'overdue' ? 'danger' : 'warning text-dark' ?>"><?= $esc($r['_bucket'] ?? '') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($overdue_deadlines) && empty($due_soon_deadlines)): ?><tr><td colspan="5" class="text-muted text-center py-3">No overdue/due-soon deadline.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>GDA/Authority pending deadlines</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Title</th><th>Type</th><th>Due</th><th>Owner</th></tr></thead>
                    <tbody>
                    <?php foreach ($gda_deadlines as $r): ?>
                        <tr>
                            <td><?= $esc($r['title'] ?? '') ?></td>
                            <td class="small"><?= $esc($r['legal_type'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['deadline_date'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['assigned_to'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($gda_deadlines)): ?><tr><td colspan="4" class="text-muted text-center py-3">No GDA/Authority deadline pending.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Expiring legal documents</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Title</th><th>Type</th><th>Entity</th><th>Expiry</th></tr></thead>
                    <tbody>
                    <?php foreach ($expiring_docs as $r): ?>
                        <tr>
                            <td><?= $esc($r['title'] ?? '') ?></td>
                            <td class="small"><?= $esc($r['document_type'] ?? '-') ?></td>
                            <td class="small"><?= $esc(($r['entity_type'] ?? '-') . ' #' . ($r['entity_id'] ?? '-')) ?></td>
                            <td class="small"><?= $esc($r['expiry_date'] ?? $r['expires_at'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($expiring_docs)): ?><tr><td colspan="4" class="text-muted text-center py-3">No expiring document in next 30 days.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Pending NOC requests</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>ID</th><th>Booking</th><th>Plot</th><th>Purpose</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($pending_nocs as $r): ?>
                        <tr>
                            <td>#<?= (int) ($r['id'] ?? 0) ?></td>
                            <td><?= $esc($r['booking_id'] ?? '-') ?></td>
                            <td><?= $esc($r['plot_id'] ?? '-') ?></td>
                            <td class="small"><?= $esc($r['purpose'] ?? '-') ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $esc($r['status'] ?? 'pending') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pending_nocs)): ?><tr><td colspan="5" class="text-muted text-center py-3">No pending NOC request.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Builder onboarding pending (KYC/legal)</strong></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Firm</th><th>Contact</th><th>Missing docs</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($pending_builders as $r): ?>
                        <tr>
                            <td><?= $esc($r['firm_name'] ?? '') ?></td>
                            <td class="small"><?= $esc(($r['contact_person'] ?? '') . ' ' . ($r['phone'] ?? '')) ?></td>
                            <td class="small"><?= empty($r['_missing_docs']) ? '<span class="badge bg-success">Docs present</span>' : $esc(implode(', ', $r['_missing_docs'])) ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $esc($r['status'] ?? 'pending') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pending_builders)): ?><tr><td colspan="4" class="text-muted text-center py-3">No pending builder application.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>AI draft helper (copy, then lawyer review)</strong></div>
                <div class="card-body">
                    <p class="small text-muted">Templates are starting drafts only. Replace placeholders, verify facts, and get legal desk/lawyer approval before use. No auto-send/publish.</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">RERA/NOC follow-up reminder (draft)</label>
                            <textarea class="form-control form-control-sm" rows="7" readonly>Subject: RERA/NOC document pending - action required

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
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">GDA/Authority compliance checklist (draft)</label>
                            <textarea class="form-control form-control-sm" rows="7" readonly>GDA/Authority compliance checklist (verify with lawyer):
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
