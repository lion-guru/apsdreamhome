<?php
$colonies = $colonies ?? [];
$users = $users ?? [];
?>
<div class="container-fluid py-4">
    <a href="<?= BASE_URL ?>/admin/rera-registrations" class="text-decoration-none text-muted small"><i class="fas fa-arrow-left me-1"></i>Desk par wapas</a>
    <h4 class="mt-2 mb-4"><i class="fas fa-landmark me-2"></i>Nayi RERA Application</h4>

    <?php if (empty($colonies)): ?>
        <div class="alert alert-info">Har active colony ke paas pehle se application hai, ya koi active colony nahi hai. Desk par existing application kholein.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <p class="text-muted small">Application banate hi standard document checklist taiyaar ho jayegi — usey process page par legal desk current UP-RERA requirements se match karke adjust kar sakta hai (rows jodna/hataana allowed hai).</p>
        <form method="POST" action="<?= BASE_URL ?>/admin/rera-registrations/store">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="ra_colony">Colony *</label>
                    <select id="ra_colony" name="colony_id" class="form-select" required>
                        <option value="">— Colony chunein —</option>
                        <?php foreach ($colonies as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars((string)$c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ra_authority">Authority</label>
                    <input id="ra_authority" type="text" name="authority" class="form-control" value="UP-RERA">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ra_appno">Application / Acknowledgement No</label>
                    <input id="ra_appno" type="text" name="application_no" class="form-control" placeholder="Authority se mila number (agar mila ho)">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ra_applied">Filed date</label>
                    <input id="ra_applied" type="date" name="applied_date" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ra_assigned">Internal owner (legal/finance team)</label>
                    <select id="ra_assigned" name="assigned_to" class="form-select">
                        <option value="">— Assign baad me —</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars((string)$u['name']) ?> (<?= htmlspecialchars((string)($u['email'] ?? '')) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ra_govtfee">Government fee (₹)</label>
                    <input id="ra_govtfee" type="number" min="0" step="0.01" name="govt_fee_amount" class="form-control" placeholder="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ra_proffee">CA/CS professional fee (₹)</label>
                    <input id="ra_proffee" type="number" min="0" step="0.01" name="professional_fee_amount" class="form-control" placeholder="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ra_cacs">CA/CS naam</label>
                    <input id="ra_cacs" type="text" name="ca_cs_name" class="form-control" placeholder="Agar bahar se CA/CS kar raha hai">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ra_cacs_phone">CA/CS phone</label>
                    <input id="ra_cacs_phone" type="tel" name="ca_cs_phone" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ra_cacs_email">CA/CS email</label>
                    <input id="ra_cacs_email" type="email" name="ca_cs_email" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label" for="ra_notes">Notes</label>
                    <textarea id="ra_notes" name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Application banao + checklist seed karo</button>
            </div>
        </form>
    </div></div>
    <?php endif; ?>
</div>
