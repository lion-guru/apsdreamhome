<?php
$services = $services ?? [];
$myEnquiries = $my_enquiries ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$statusCls = ['pending' => 'warning', 'in_review' => 'primary', 'responded' => 'success', 'closed' => 'secondary'];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Legal Services</h4>
    <p class="text-muted">Property legal assistance available through our legal desk partners. Submit an enquiry below and track its status — our legal desk responds through its own channels.</p>

    <div class="row g-3 mb-4">
        <?php if (empty($services)): ?>
            <div class="col-12"><div class="alert alert-info mb-0">No legal services are listed right now. Please check again later.</div></div>
        <?php endif; ?>
        <?php foreach ($services as $s): ?>
            <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="mb-2"><?= htmlspecialchars($s['title'] ?? '') ?></h6>
                <?php if (!empty($s['description'])): ?><p class="small text-muted"><?= htmlspecialchars($s['description']) ?></p><?php endif; ?>
                <?php $feats = json_decode((string)($s['features'] ?? ''), true); if (is_array($feats) && !empty($feats)): ?>
                    <ul class="small mb-0"><?php foreach ($feats as $f): ?><li><?= htmlspecialchars((string)$f) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
            </div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Submit a legal enquiry</h6>
        <form method="POST" action="<?= BASE_URL ?>/user/legal-enquiry/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label" for="ls_service">Service</label>
                    <select id="ls_service" name="legal_service_id" class="form-select" required>
                        <option value="">Select service</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['title'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label" for="ls_subject">Subject</label><input id="ls_subject" type="text" name="subject" class="form-control" maxlength="200" placeholder="e.g. Agreement review for my plot" required></div>
                <div class="col-md-4"><label class="form-label" for="ls_date">Preferred date (optional)</label><input id="ls_date" type="date" name="preferred_date" class="form-control" min="<?= date('Y-m-d') ?>"></div>
                <div class="col-md-12"><label class="form-label" for="ls_message">Details</label><textarea id="ls_message" name="message" class="form-control" rows="3" maxlength="2000" placeholder="Briefly describe what you need help with."></textarea></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Submit enquiry</button></div>
            </div>
        </form>
    </div></div>

    <?php if (!empty($myEnquiries)): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">My enquiries</h6>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Submitted</th><th scope="col">Service</th><th scope="col">Subject</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($myEnquiries as $e): ?>
                <tr>
                    <td><small><?= htmlspecialchars($e['created_at'] ?? '') ?></small></td>
                    <td><?= htmlspecialchars($e['service_title'] ?? 'General') ?></td>
                    <td><?= htmlspecialchars($e['subject'] ?? '') ?></td>
                    <td><span class="badge bg-<?= $statusCls[$e['status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($e['status'] ?? '')))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <?php endif; ?>
</div>
