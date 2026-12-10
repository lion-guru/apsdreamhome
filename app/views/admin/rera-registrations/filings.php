<?php
$filings = $filings ?? [];
$colonies = $colonies ?? [];
$users = $users ?? [];
$filingTypes = $filing_types ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid py-4">
    <a href="<?= BASE_URL ?>/admin/rera-registrations" class="text-decoration-none text-muted small"><i class="fas fa-arrow-left me-1"></i>Desk par wapas</a>
    <h4 class="mt-2 mb-4"><i class="fas fa-calendar-check me-2"></i>RERA Filings Calendar</h4>
    <p class="text-muted small">Renewal, quarterly updates aur annual filings ki due dates yahi track hongi. Desk par 30 din me due walon ka alert dikhta hai. Asal deadline current UP-RERA rules se legal desk confirm kare — ye calendar sirf tracking hai.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold mb-3">Nayi filing jodo</h6>
        <form method="POST" action="<?= BASE_URL ?>/admin/rera-registrations/filings/store" class="row g-2">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label small" for="f_colony">Colony *</label>
                <select id="f_colony" name="colony_id" class="form-select" required>
                    <option value="">— Chunein —</option>
                    <?php foreach ($colonies as $c): ?><option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars((string)$c['name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-2"><label class="form-label small" for="f_type">Type</label>
                <select id="f_type" name="filing_type" class="form-select">
                    <?php foreach ($filingTypes as $k => $label): ?><option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($label) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-3"><label class="form-label small" for="f_title">Title</label><input id="f_title" type="text" name="title" class="form-control" placeholder="e.g. Q3 quarterly progress report"></div>
            <div class="col-md-2"><label class="form-label small" for="f_due">Due date</label><input id="f_due" type="date" name="due_date" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small" for="f_assign">Assigned</label>
                <select id="f_assign" name="assigned_to" class="form-select"><option value="">— Koi nahi —</option>
                <?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars((string)$u['name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-10"><input aria-label="Notes" type="text" name="notes" class="form-control" placeholder="Notes (optional)"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-plus me-1"></i>Jodo</button></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 aps-mcards">
                <thead class="table-dark"><tr>
                    <th scope="col">Colony</th><th scope="col">Type</th><th scope="col">Title</th><th scope="col">Due</th><th scope="col">Status</th><th scope="col" style="min-width:230px">Filed mark karein</th><th scope="col"></th>
                </tr></thead>
                <tbody>
                <?php if (empty($filings)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Abhi koi filing record nahi hai.</td></tr>
                <?php endif; ?>
                <?php foreach ($filings as $f): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string)$f['colony_name']) ?></strong></td>
                        <td><?= htmlspecialchars($filingTypes[$f['filing_type']] ?? $f['filing_type']) ?></td>
                        <td><?= htmlspecialchars((string)$f['title']) ?></td>
                        <td><?= htmlspecialchars((string)($f['due_date'] ?? '—')) ?>
                            <?php if ($f['status'] === 'pending' && !empty($f['due_date']) && $f['due_date'] < date('Y-m-d')): ?><span class="badge bg-danger ms-1">Overdue</span><?php endif; ?>
                        </td>
                        <td><span class="badge bg-<?= $f['status'] === 'filed' ? 'success' : 'warning' ?>"><?= htmlspecialchars(ucfirst((string)$f['status'])) ?></span></td>
                        <td>
                            <?php if ($f['status'] !== 'filed'): ?>
                            <form method="POST" action="<?= BASE_URL ?>/admin/rera-registrations/filings/<?= (int)$f['id'] ?>/filed" class="d-flex gap-1">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input aria-label="Filed date" type="date" name="filed_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                <input aria-label="Reference number" type="text" name="reference_no" class="form-control form-control-sm" placeholder="Ref no">
                                <button type="submit" class="btn btn-sm btn-success text-nowrap">Filed</button>
                            </form>
                            <?php else: ?>
                                <span class="small text-muted"><?= htmlspecialchars((string)($f['filed_date'] ?? '')) ?> · <?= htmlspecialchars((string)($f['reference_no'] ?? '')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="<?= BASE_URL ?>/admin/rera-registrations/filings/<?= (int)$f['id'] ?>/delete" onsubmit="return confirm('Ye filing hata dein?');">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div></div>
</div>
