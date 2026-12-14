<?php
/**
 * Legal Approval — human-only workflow surface.
 * GET renders; every state change is a CSRF POST handled by LegalApprovalController.
 */
$base   = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$items  = $items ?? [];
$pages  = $pages ?? [];
$officer = $officer ?? [];
$counts = $counts ?? ['draft' => 0, 'pending' => 0, 'published' => 0];

$esc = static function ($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$badge = static function (string $status) use ($esc): string {
    $map = [
        'draft' => ['bg-secondary', 'Draft'],
        'pending' => ['bg-warning text-dark', 'Pending review'],
        'published' => ['bg-success', 'Published'],
    ];
    $pair = $map[$status] ?? ['bg-light text-dark', $status];
    return '<span class="badge ' . $pair[0] . '">' . $esc($pair[1]) . '</span>';
};
?>
<div class="container-fluid px-4 py-3">
    <?php $flashSuccess = $this->getFlash('success'); ?>
    <?php $flashError = $this->getFlash('error'); ?>
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= $esc($flashSuccess) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?= $esc($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="fas fa-gavel me-2 text-warning"></i>Legal Approval</h2>
            <div class="text-muted small">Draft → pending → published · human approval only · no AI publishes legal text</div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/admin/legal-pages"><i class="fas fa-file-alt me-1"></i>Legal Pages</a>
            <a class="btn btn-outline-info btn-sm" href="<?= $base ?>/admin/pages"><i class="fas fa-newspaper me-1"></i>All CMS Pages</a>
        </div>
    </div>

    <div class="alert alert-warning small mb-4" role="alert">
        <i class="fas fa-shield-alt me-2"></i>
        <strong>Honest scope:</strong> saving a draft or officer details never changes a live page. Publishing is an explicit admin action, snapshots the previous page into <code>page_versions</code>, and is refused while owner placeholders remain. Grievance Officer details saved here are an <em>admin draft</em> — no public page reads them yet. RERA status is colony-wise; verify at up-rera.in or the legal desk (+91 70074 44842) — no RERA number is guessed here.
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2"><div class="card text-center py-3 border-0 shadow-sm h-100"><div class="h3 mb-0 text-secondary"><?= (int)($counts['draft'] ?? 0) ?></div><div class="small text-muted">Draft</div></div></div>
        <div class="col-6 col-md-2"><div class="card text-center py-3 border-0 shadow-sm h-100"><div class="h3 mb-0 text-warning"><?= (int)($counts['pending'] ?? 0) ?></div><div class="small text-muted">Pending review</div></div></div>
        <div class="col-6 col-md-2"><div class="card text-center py-3 border-0 shadow-sm h-100"><div class="h3 mb-0 text-success"><?= (int)($counts['published'] ?? 0) ?></div><div class="small text-muted">Published</div></div></div>
        <div class="col-12 col-md-6"><div class="card border-0 shadow-sm h-100 py-3 px-3"><div class="small text-muted mb-1">Source drafts</div><div class="small"><code>docs/legal/</code> · owner + legal desk approve before anything is pasted into a draft here.</div></div></div>
    </div>

    <!-- Approval queue -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold bg-white"><i class="fas fa-list-check me-2 text-primary"></i>Approval Queue</div>
        <div class="card-body">
            <?php if (empty($items)): ?>
                <p class="text-muted mb-0">No drafts yet. Use the form below to start one — the live CMS pages are untouched until a human approves.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 aps-mcards">
                    <thead><tr><th>#</th><th>Title / target</th><th>Status</th><th>Submitted</th><th>Approved</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $id = (int)($item['id'] ?? 0);
                        $status = (string)($item['status'] ?? 'draft');
                        $placeholders = $item['placeholders'] ?? [];
                        $placeholders = is_array($placeholders) ? $placeholders : [];
                        ?>
                        <tr>
                            <td class="text-muted">#<?= $id ?></td>
                            <td data-label="Title / target">
                                <div class="fw-semibold"><?= $esc($item['title'] ?? '') ?></div>
                                <div class="small text-muted">/<?= $esc($item['slug'] ?? '') ?> · page #<?= (int)($item['page_id'] ?? 0) ?></div>
                                <?php if (!empty($item['note'])): ?><div class="small text-muted fst-italic"><?= $esc($item['note']) ?></div><?php endif; ?>
                                <?php if (!empty($placeholders)): ?>
                                    <div class="small text-danger mt-1"><i class="fas fa-exclamation-circle me-1"></i>Placeholder(s): <?= $esc(implode(' ', array_map('strval', $placeholders))) ?> — publish blocked</div>
                                <?php endif; ?>
                                <?php if (!empty($item['return_reason'])): ?>
                                    <div class="small text-warning mt-1">Returned: <?= $esc($item['return_reason']) ?></div>
                                <?php endif; ?>
                                <details class="mt-1"><summary class="small text-primary">View draft text</summary><pre class="bg-light p-2 mt-1 small" style="white-space:pre-wrap;max-height:220px;overflow:auto"><?= $esc($item['content'] ?? '') ?></pre></details>
                            </td>
                            <td data-label="Status"><?= $badge($status) ?></td>
                            <td class="small text-muted" data-label="Submitted">
                                <?php if (!empty($item['submitted_at'])): ?>
                                    <?= $esc($item['submitted_at']) ?><br>admin #<?= (int)($item['submitted_by'] ?? 0) ?>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td class="small text-muted" data-label="Approved">
                                <?php if (!empty($item['approved_at'])): ?>
                                    <?= $esc($item['approved_at']) ?><br>admin #<?= (int)($item['approved_by'] ?? 0) ?>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td class="text-end" data-label="Actions">
                                <div class="d-flex justify-content-end gap-1 flex-wrap">
                                    <?php if ($status === 'draft'): ?>
                                        <form method="POST" action="<?= $base ?>/admin/legal-approval/<?= $id ?>/submit" class="m-0">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                                            <details class="mb-1 text-start">
                                                <summary class="small text-primary">Edit before submit</summary>
                                                <input type="text" name="title" class="form-control form-control-sm my-1" maxlength="180" value="<?= $esc($item['title'] ?? '') ?>" aria-label="Draft title">
                                                <textarea name="content" rows="6" class="form-control form-control-sm my-1" aria-label="Draft content"><?= $esc($item['content'] ?? '') ?></textarea>
                                            </details>
                                            <button type="submit" class="btn btn-sm btn-outline-primary" onclick="return confirm('Submit #<?= $id ?> for review? The live page will NOT change.');"><i class="fas fa-paper-plane me-1"></i>Submit</button>
                                        </form>
                                        <form method="POST" action="<?= $base ?>/admin/legal-approval/<?= $id ?>/delete" class="m-0">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete draft #<?= $id ?>?');"><i class="fas fa-trash me-1"></i>Delete</button>
                                        </form>
                                    <?php elseif ($status === 'pending'): ?>
                                        <form method="POST" action="<?= $base ?>/admin/legal-approval/<?= $id ?>/publish" class="m-0">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                                            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('APPROVE AND PUBLISH #<?= $id ?> to the live page? This overwrites public content (a version snapshot is saved).');"><i class="fas fa-check me-1"></i>Approve &amp; publish</button>
                                        </form>
                                        <form method="POST" action="<?= $base ?>/admin/legal-approval/<?= $id ?>/return" class="m-0 d-flex gap-1">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                                            <input type="text" name="reason" maxlength="300" placeholder="Reason" class="form-control form-control-sm" style="width:110px" aria-label="Return reason">
                                            <button type="submit" class="btn btn-sm btn-outline-warning">Return</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-muted">Published — kept as history</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- New draft -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header fw-bold bg-white"><i class="fas fa-file-plus me-2 text-primary"></i>Start a Draft</div>
                <div class="card-body">
                    <div class="alert alert-light small border mb-3">Paste content from an owner-approved source in <code>docs/legal/</code>. Save here only queues it — the live page stays as-is until a human publishes.</div>
                    <form method="POST" action="<?= $base ?>/admin/legal-approval/draft">
                        <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                        <div class="mb-3">
                            <label for="la_page" class="form-label small fw-semibold">Target live page</label>
                            <select class="form-select form-select-sm" id="la_page" name="page_id" required>
                                <option value="">— choose a page —</option>
                                <?php foreach ($pages as $page): ?>
                                    <option value="<?= (int)($page['id'] ?? 0) ?>"><?= $esc($page['title'] ?? '') ?> (/<?= $esc($page['slug'] ?? '') ?>) · <?= $esc($page['status'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="la_title" class="form-label small fw-semibold">Title</label>
                            <input type="text" class="form-control form-control-sm" id="la_title" name="title" maxlength="180" placeholder="Leave blank to reuse the page title">
                        </div>
                        <div class="mb-3">
                            <label for="la_content" class="form-label small fw-semibold">Draft content (HTML allowed)</label>
                            <textarea class="form-control form-control-sm" id="la_content" name="content" rows="9" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="la_note" class="form-label small fw-semibold">Review note</label>
                            <input type="text" class="form-control form-control-sm" id="la_note" name="note" maxlength="400" placeholder="Source, approver, what changed">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i>Save draft</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Grievance Officer -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header fw-bold bg-white d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-user-shield me-2 text-info"></i>Grievance Officer</span>
                    <span class="badge bg-secondary">admin draft · not public</span>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning small">Prefilled from the owner-supplied details plus the owner-delegated 2026-12-08 suggestions (designation, address, hours, SLAs). These are <strong>admin-draft, not legally reviewed and not published</strong> — verify them before any publication. Saved values in this form win over the defaults.</div>
                    <?php
                    $officerFields = [
                        'name' => 'Name',
                        'phone' => 'Phone',
                        'email' => 'Email',
                        'designation' => 'Designation',
                        'address' => 'Postal address',
                        'hours' => 'Working hours',
                        'acknowledgement_sla' => 'Acknowledgement SLA',
                        'resolution_sla' => 'Resolution SLA',
                    ];
                    ?>
                    <form method="POST" action="<?= $base ?>/admin/legal-approval/grievance-officer">
                        <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                        <?php foreach ($officerFields as $key => $label): ?>
                            <div class="mb-2">
                                <label class="form-label small mb-0" for="la_off_<?= $esc($key) ?>"><?= $esc($label) ?></label>
                                <input type="text" class="form-control form-control-sm" id="la_off_<?= $esc($key) ?>" name="<?= $esc($key) ?>" maxlength="300" value="<?= $esc($officer[$key] ?? '') ?>" placeholder="Verify before publishing">
                            </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-outline-primary btn-sm mt-2"><i class="fas fa-save me-1"></i>Save officer details</button>
                        <?php if (!empty($officer['updated_at'])): ?>
                            <div class="small text-muted mt-2">Last saved: <?= $esc($officer['updated_at']) ?> by admin #<?= (int)($officer['updated_by'] ?? 0) ?></div>
                        <?php endif; ?>
                    </form>
                    <hr>
                    <div class="small text-muted">Owner-supplied draft source: <code>docs/legal/GRIEVANCE_OFFICER.md</code> (repo docs, not published on the web)</div>
                </div>
            </div>
        </div>
    </div>
</div>
