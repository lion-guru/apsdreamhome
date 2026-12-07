<?php
$bookings = $bookings ?? [];
$selected = $selected ?? null;
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Will Draft Helper</h4>
    <p class="text-muted">Prepares a draft succession note from your booking's nominee details. This is a starting draft only — a legally valid will needs advocate review and execution formalities. Nothing is filed or sent from here.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/will-draft" class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label" for="booking_id">Your booking</label>
                <select id="booking_id" name="booking_id" class="form-select" required>
                    <option value="">Select booking</option>
                    <?php foreach ($bookings as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= !empty($selected) && (int)$selected['id'] === (int)$b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?><?= !empty($b['colony_name']) ? ' · ' . htmlspecialchars($b['colony_name']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary" type="submit">Prepare draft</button></div>
        </form>
        <?php if (empty($bookings)): ?><p class="text-muted small mt-2 mb-0">You have no bookings yet — a will draft needs a property booking to reference.</p><?php endif; ?>
    </div></div>

    <?php if ($selected): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Draft succession note</h6>
            <button class="btn btn-sm btn-outline-secondary" type="button" onclick="window.print()">Print</button>
        </div>
        <pre class="border rounded p-3 bg-light mb-0" style="white-space:pre-wrap">DRAFT — FOR REVIEW WITH YOUR ADVOCATE BEFORE EXECUTION

I, <?= htmlspecialchars($selected['customer_name'] ?? 'Property Owner') ?>, owner of booking <?= htmlspecialchars($selected['booking_number'] ?? '') ?> (Plot <?= htmlspecialchars($selected['plot_number'] ?? '') ?>, <?= htmlspecialchars($selected['colony_name'] ?? '') ?>), hereby record my succession wishes for this property interest:

Nominee: <?= htmlspecialchars($selected['nominee_name'] ?? '— not recorded —') ?> (<?= htmlspecialchars($selected['nominee_relation'] ?? 'relation not recorded') ?>)
<?php if (!empty($selected['guardian_name'])): ?>Guardian (for minor nominee): <?= htmlspecialchars($selected['guardian_name']) ?>
<?php endif; ?>
This draft summarises the nominee details currently recorded with the company for the above booking. It does not by itself constitute a legally valid will. Please have the final will drafted by your advocate, executed with witnesses/notarisation as applicable, and keep the original in safe custody.

Signature: ______________________    Date: ______________</pre>
        <p class="text-muted small mt-3 mb-0">Nominee details on this page come from your booking record. To change nominee/guardian, use the nominee update option in your booking/passbook pages, then regenerate this draft. Please also have your advocate confirm what legal effect the company's recorded nominee has versus succession/title under your final will.</p>
    </div></div>
    <?php endif; ?>
</div>
