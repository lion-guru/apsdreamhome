<?php
$bookings = $bookings ?? [];
$types = $types ?? [];
$letter = $letter ?? null;
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-file-contract me-2 text-primary"></i>Legal Notice Generator</h4>
    <p class="text-muted">Drafts are composed from live booking data and saved to legal documents only when you submit. Dispatch (registered post/email) is manual — nothing is sent from here.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/legal-notices" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label" for="booking_id">Booking</label>
                <select id="booking_id" name="booking_id" class="form-select" required>
                    <option value="">Select booking</option>
                    <?php foreach ($bookings as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (($_GET['booking_id'] ?? '') === (string)($b['id'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?><?= !empty($b['colony_name']) ? ' · ' . htmlspecialchars($b['colony_name']) : '' ?><?= !empty($b['customer_name']) ? ' · ' . htmlspecialchars($b['customer_name']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label" for="notice_type">Notice type</label>
                <select id="notice_type" name="notice_type" class="form-select" required>
                    <option value="">Select type</option>
                    <?php foreach ($types as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key) ?>" <?= ($notice_type ?? '') === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Preview notice</button></div>
        </form>
    </div></div>

    <?php if ($letter): ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Notice preview</h6>
            <button class="btn btn-sm btn-outline-secondary" type="button" onclick="window.print()">Print</button>
        </div>
        <pre class="border rounded p-3 bg-light" style="white-space:pre-wrap"><?= htmlspecialchars($letter) ?></pre>
        <form method="POST" action="<?= BASE_URL ?>/admin/legal-notices/generate" class="mt-3">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="booking_id" value="<?= (int)($_GET['booking_id'] ?? 0) ?>">
            <input type="hidden" name="notice_type" value="<?= htmlspecialchars($notice_type ?? '') ?>">
            <button class="btn btn-success btn-sm" type="submit" onclick="return confirm('Save this notice to legal documents? Dispatch remains manual.')">Save to legal documents</button>
        </form>
    </div></div>
    <?php endif; ?>
</div>
