<?php
$app = $app ?? null;
$docs = $docs ?? [];
$queries = $queries ?? [];
$filings = $filings ?? [];
$users = $users ?? [];
$stages = $stages ?? [];
$docStatuses = $doc_statuses ?? ['pending', 'received', 'verified', 'not_required'];
$filingTypes = $filing_types ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
if (!$app) { return; }
$docDone = 0;
foreach ($docs as $d) { if (in_array($d['status'], ['received', 'verified'], true)) { $docDone++; } }
$self = BASE_URL . '/admin/rera-registrations/' . (int)$app['id'];
?>
<div class="container-fluid py-4">
    <a href="<?= BASE_URL ?>/admin/rera-registrations" class="text-decoration-none text-muted small"><i class="fas fa-arrow-left me-1"></i>Desk par wapas</a>
    <div class="d-flex justify-content-between align-items-center mt-2 mb-4 flex-wrap gap-2">
        <h4 class="m-0"><i class="fas fa-landmark me-2"></i><?= htmlspecialchars((string)$app['colony_name']) ?> — RERA Process</h4>
        <div>
            <span class="badge bg-primary fs-6"><?= htmlspecialchars($stages[$app['stage']] ?? $app['stage']) ?></span>
            <a class="btn btn-outline-secondary btn-sm ms-2" href="<?= BASE_URL ?>/admin/rera-registrations/guide"><i class="fas fa-book-open me-1"></i>Guide</a>
        </div>
    </div>

    <!-- Application details -->
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold mb-3">Application details</h6>
        <form method="POST" action="<?= $self ?>/update">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="p_stage">Stage</label>
                    <select id="p_stage" name="stage" class="form-select">
                        <?php foreach ($stages as $k => $label): ?>
                            <option value="<?= htmlspecialchars($k) ?>" <?= $app['stage'] === $k ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Registered stage neeche wale registered form se hi set hota hai.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="p_auth">Authority</label>
                    <input id="p_auth" type="text" name="authority" class="form-control" value="<?= htmlspecialchars((string)$app['authority']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="p_appno">Application / Ack. No</label>
                    <input id="p_appno" type="text" name="application_no" class="form-control" value="<?= htmlspecialchars((string)($app['application_no'] ?? '')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="p_applied">Filed date</label>
                    <input id="p_applied" type="date" name="applied_date" class="form-control" value="<?= htmlspecialchars((string)($app['applied_date'] ?? '')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="p_govtfee">Govt fee (₹)</label>
                    <input id="p_govtfee" type="number" min="0" step="0.01" name="govt_fee_amount" class="form-control" value="<?= htmlspecialchars((string)($app['govt_fee_amount'] ?? '')) ?>">
                    <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="p_govtpaid" name="govt_fee_paid" value="1" <?= !empty($app['govt_fee_paid']) ? 'checked' : '' ?>><label class="form-check-label" for="p_govtpaid">Govt fee paid (challan docs me lagayein)</label></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="p_proffee">CA/CS fee (₹)</label>
                    <input id="p_proffee" type="number" min="0" step="0.01" name="professional_fee_amount" class="form-control" value="<?= htmlspecialchars((string)($app['professional_fee_amount'] ?? '')) ?>">
                    <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="p_profpaid" name="professional_fee_paid" value="1" <?= !empty($app['professional_fee_paid']) ? 'checked' : '' ?>><label class="form-check-label" for="p_profpaid">Professional fee paid</label></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="p_assigned">Internal owner</label>
                    <select id="p_assigned" name="assigned_to" class="form-select">
                        <option value="">— Koi nahi —</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= (int)($app['assigned_to'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$u['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="p_cacs">CA/CS naam</label>
                    <input id="p_cacs" type="text" name="ca_cs_name" class="form-control" value="<?= htmlspecialchars((string)($app['ca_cs_name'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="p_cacs_phone">CA/CS phone</label>
                    <input id="p_cacs_phone" type="tel" name="ca_cs_phone" class="form-control" value="<?= htmlspecialchars((string)($app['ca_cs_phone'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="p_cacs_email">CA/CS email</label>
                    <input id="p_cacs_email" type="email" name="ca_cs_email" class="form-control" value="<?= htmlspecialchars((string)($app['ca_cs_email'] ?? '')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="p_notes">Notes</label>
                    <textarea id="p_notes" name="notes" class="form-control" rows="2"><?= htmlspecialchars((string)($app['notes'] ?? '')) ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>Save</button>
        </form>
    </div></div>

    <!-- Mark registered -->
    <?php if ($app['stage'] !== 'registered'): ?>
    <div class="card border-0 shadow-sm mb-4 border-success"><div class="card-body">
        <h6 class="fw-bold mb-2"><i class="fas fa-certificate me-1 text-success"></i>Registered mark karein (authority se number milne par)</h6>
        <p class="text-muted small mb-3">Yahan sirf <strong>asal number jo UP-RERA ne diya ho</strong> daalein — yehi number colonies par public dikhega aur <code>rera_projects</code> registry me jayega. Andaze se number kabhi na daalein.</p>
        <form method="POST" action="<?= $self ?>/register">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" for="r_number">Registered number *</label><input id="r_number" type="text" name="registered_number" class="form-control" required placeholder="Asli number authority se mila hua"></div>
                <div class="col-md-2"><label class="form-label" for="r_state">State code</label><input id="r_state" type="text" name="state_code" class="form-control" value="UP"></div>
                <div class="col-md-3"><label class="form-label" for="r_regdate">Registration date</label><input id="r_regdate" type="date" name="registered_date" class="form-control"></div>
                <div class="col-md-3"><label class="form-label" for="r_valid">Validity (expiry) date</label><input id="r_valid" type="date" name="validity_date" class="form-control"></div>
                <div class="col-md-4"><label class="form-label" for="r_builder">Builder name</label><input id="r_builder" type="text" name="builder_name" class="form-control" value="APS Dream Homes Private Limited"></div>
                <div class="col-md-4"><label class="form-label" for="r_license">Builder license (agar ho)</label><input id="r_license" type="text" name="builder_license" class="form-control"></div>
                <div class="col-md-4"><label class="form-label" for="r_ptype">Project type</label>
                    <select id="r_ptype" name="project_type" class="form-select"><option>Residential Plotted</option><option>Residential Apartments</option><option>Commercial</option></select></div>
                <div class="col-md-6"><label class="form-label" for="r_city">City</label><input id="r_city" type="text" name="city" class="form-control" value="Gorakhpur"></div>
                <div class="col-md-6"><label class="form-label" for="r_district">District</label><input id="r_district" type="text" name="district" class="form-control" value="Gorakhpur"></div>
            </div>
            <button type="submit" class="btn btn-success mt-3"><i class="fas fa-check me-1"></i>Registered save karo</button>
        </form>
    </div></div>
    <?php else: ?>
    <div class="alert alert-success">
        <strong>Registered:</strong> <?= htmlspecialchars((string)$app['registered_number']) ?>
        (Reg. <?= htmlspecialchars((string)($app['registered_date'] ?? '—')) ?> · Validity <?= htmlspecialchars((string)($app['validity_date'] ?? '—')) ?>)
        — ye number colonies par sync ho chuka hai.
    </div>
    <?php endif; ?>

    <!-- Documents checklist -->
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold m-0">Document checklist</h6>
            <span class="badge bg-secondary"><?= $docDone ?>/<?= count($docs) ?> ready</span>
        </div>
        <p class="text-muted small">Har document ki sthiti yahi track karein. File optional hai — PDF/JPG/PNG/WebP, max 5MB, yahi save hogi (dark store, download sirf login ke baad).</p>
        <div class="table-responsive"><table class="table table-sm align-middle">
            <thead><tr><th scope="col" style="min-width:200px">Document</th><th scope="col">Status</th><th scope="col">Zimmedar</th><th scope="col">Due</th><th scope="col">File</th><th scope="col">Remarks</th><th scope="col"></th></tr></thead>
            <tbody>
            <?php foreach ($docs as $d): ?>
                <tr>
                    <form method="POST" enctype="multipart/form-data" action="<?= BASE_URL ?>/admin/rera-registrations/documents/<?= (int)$d['id'] ?>/update">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <td class="fw-semibold"><?= htmlspecialchars((string)$d['doc_title']) ?></td>
                        <td>
                            <select aria-label="Document status" name="status" class="form-select form-select-sm">
                                <?php foreach ($docStatuses as $s): ?>
                                    <option value="<?= htmlspecialchars($s) ?>" <?= $d['status'] === $s ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $s))) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input aria-label="Responsible" type="text" name="responsible" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($d['responsible'] ?? '')) ?>" placeholder="Legal / CA / CS naam"></td>
                        <td><input aria-label="Due date" type="date" name="due_date" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($d['due_date'] ?? '')) ?>"></td>
                        <td class="small">
                            <?php if (!empty($d['file_path'])): ?>
                                <a href="<?= BASE_URL ?>/admin/rera-registrations/documents/<?= (int)$d['id'] ?>/download"><?= htmlspecialchars((string)($d['file_name'] ?? 'Download')) ?></a><br>
                            <?php endif; ?>
                            <input aria-label="Document file" type="file" name="doc_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        </td>
                        <td><input aria-label="Remarks" type="text" name="remarks" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($d['remarks'] ?? '')) ?>"></td>
                        <td class="text-nowrap">
                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                        </td>
                    </form>
                    <td>
                        <form method="POST" action="<?= BASE_URL ?>/admin/rera-registrations/documents/<?= (int)$d['id'] ?>/delete" onsubmit="return confirm('Ye document row hatayein?');">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <form method="POST" enctype="multipart/form-data" action="<?= $self ?>/documents/add" class="row g-2 mt-2 border-top pt-3">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-4"><input aria-label="New document title" type="text" name="doc_title" class="form-control" placeholder="Naya document ka naam *" required></div>
            <div class="col-md-3"><input aria-label="Responsible" type="text" name="responsible" class="form-control" placeholder="Zimmedar (Legal/CA/CS)"></div>
            <div class="col-md-2"><input aria-label="Due date" type="date" name="due_date" class="form-control"></div>
            <div class="col-md-3"><input aria-label="File" type="file" name="doc_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp"></div>
            <div class="col-12"><button type="submit" class="btn btn-outline-primary btn-sm"><i class="fas fa-plus me-1"></i>Document jodo</button></div>
        </form>
    </div></div>

    <!-- Queries -->
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold mb-3">Authority queries / aapatti log</h6>
        <?php if (empty($queries)): ?>
            <p class="text-muted small">Abhi koi query record nahi hai.</p>
        <?php endif; ?>
        <?php foreach ($queries as $q): ?>
            <form method="POST" action="<?= BASE_URL ?>/admin/rera-registrations/queries/<?= (int)$q['id'] ?>/update" class="border rounded p-3 mb-3">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="redirect_to" value="/admin/rera-registrations/<?= (int)$app['id'] ?>">
                <div class="mb-2"><strong>Query:</strong> <?= htmlspecialchars((string)$q['query_text']) ?>
                    <span class="badge bg-<?= $q['status'] === 'open' ? 'danger' : ($q['status'] === 'replied' ? 'warning' : 'success') ?> ms-2"><?= htmlspecialchars(ucfirst((string)$q['status'])) ?></span></div>
                <div class="row g-2">
                    <div class="col-md-2"><label class="form-label small" for="q<?= (int)$q['id'] ?>_recv">Received</label><input id="q<?= (int)$q['id'] ?>_recv" type="date" name="received_date" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($q['received_date'] ?? '')) ?>" readonly></div>
                    <div class="col-md-2"><label class="form-label small" for="q<?= (int)$q['id'] ?>_due">Reply due</label><input id="q<?= (int)$q['id'] ?>_due" type="date" name="reply_due_date" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($q['reply_due_date'] ?? '')) ?>"></div>
                    <div class="col-md-2"><label class="form-label small" for="q<?= (int)$q['id'] ?>_rep">Replied date</label><input id="q<?= (int)$q['id'] ?>_rep" type="date" name="replied_date" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($q['replied_date'] ?? '')) ?>"></div>
                    <div class="col-md-2"><label class="form-label small" for="q<?= (int)$q['id'] ?>_st">Status</label>
                        <select id="q<?= (int)$q['id'] ?>_st" name="status" class="form-select form-select-sm">
                            <?php foreach (['open', 'replied', 'closed'] as $s): ?>
                                <option value="<?= $s ?>" <?= $q['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="col-md-4"><label class="form-label small" for="q<?= (int)$q['id'] ?>_note">Reply notes</label><input id="q<?= (int)$q['id'] ?>_note" type="text" name="reply_notes" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($q['reply_notes'] ?? '')) ?>"></div>
                </div>
                <button type="submit" class="btn btn-sm btn-primary mt-2">Save</button>
            </form>
            <form method="POST" action="<?= BASE_URL ?>/admin/rera-registrations/queries/<?= (int)$q['id'] ?>/delete" class="mb-3" onsubmit="return confirm('Ye query hata dein?');">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="redirect_to" value="/admin/rera-registrations/<?= (int)$app['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>Query hatao</button>
            </form>
        <?php endforeach; ?>

        <form method="POST" action="<?= $self ?>/queries/add" class="border-top pt-3">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small" for="nq_text">Nayi query / aapatti *</label><textarea id="nq_text" name="query_text" class="form-control" rows="2" required placeholder="Authority ne kya poocha / kya aapatti uthayi"></textarea></div>
                <div class="col-md-3"><label class="form-label small" for="nq_recv">Received date</label><input id="nq_recv" type="date" name="received_date" class="form-control"></div>
                <div class="col-md-3"><label class="form-label small" for="nq_due">Reply due date</label><input id="nq_due" type="date" name="reply_due_date" class="form-control"></div>
            </div>
            <button type="submit" class="btn btn-outline-danger btn-sm mt-2"><i class="fas fa-plus me-1"></i>Query jodo</button>
        </form>
    </div></div>

    <!-- Filings for this colony -->
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold mb-3">Is colony ki filings (renewal / quarterly / annual)</h6>
        <?php if (empty($filings)): ?>
            <p class="text-muted small">Abhi koi filing record nahi hai.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th scope="col">Type</th><th scope="col">Title</th><th scope="col">Due</th><th scope="col">Status</th><th scope="col">Filed</th><th scope="col">Ref</th></tr></thead>
                <tbody>
                <?php foreach ($filings as $f): ?>
                    <tr>
                        <td><?= htmlspecialchars($filingTypes[$f['filing_type']] ?? $f['filing_type']) ?></td>
                        <td><?= htmlspecialchars((string)$f['title']) ?></td>
                        <td><?= htmlspecialchars((string)($f['due_date'] ?? '—')) ?></td>
                        <td><span class="badge bg-<?= $f['status'] === 'filed' ? 'success' : 'warning' ?>"><?= htmlspecialchars(ucfirst((string)$f['status'])) ?></span></td>
                        <td><?= htmlspecialchars((string)($f['filed_date'] ?? '—')) ?></td>
                        <td><?= htmlspecialchars((string)($f['reference_no'] ?? '—')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
        <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/admin/rera-registrations/filings"><i class="fas fa-calendar-check me-1"></i>Filings calendar kholein</a>
    </div></div>
</div>
