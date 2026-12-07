<?php
$bookings = $bookings ?? [];
$letter = $letter ?? null;
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">RERA Complaint Helper</h4>
    <p class="text-muted">Step-by-step help to file a complaint with your state RERA authority when a builder commitment is not met. This page prepares your letter — filing happens on the state RERA portal.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6>How to file (typical process)</h6>
        <ol class="mb-0">
            <li>Keep ready: booking agreement, payment receipts, and your communication proof (emails/letters). Your <a href="<?= BASE_URL ?>/user/documents">documents</a> and <a href="<?= BASE_URL ?>/user/emi-tracker">payment history</a> are in your portal.</li>
            <li>Open your state RERA website's complaint/grievance section and register as a complainant.</li>
            <li>Fill project and booking details exactly as they appear in your agreement (use the project RERA number shown below when available).</li>
            <li>Describe the issue and the relief sought (possession, refund, interest, delivery of documents).</li>
            <li>Upload the documents, submit, and note the complaint number for tracking hearings/orders.</li>
        </ol>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Generate complaint letter draft</h6>
        <form method="GET" action="<?= BASE_URL ?>/user/rera-complaint">
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label" for="booking_id">Booking</label>
                    <select id="booking_id" name="booking_id" class="form-select" required>
                        <option value="">Select booking</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= (($_GET['booking_id'] ?? '') === (string)($b['id'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?><?= !empty($b['colony_name']) ? ' · ' . htmlspecialchars($b['colony_name']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label" for="issue">Issue (what went wrong)</label><input id="issue" type="text" name="issue" class="form-control" maxlength="2000" required value="<?= htmlspecialchars($_GET['issue'] ?? '') ?>" placeholder="e.g. Possession delayed beyond agreed date"></div>
                <div class="col-md-4"><label class="form-label" for="relief">Relief sought</label><input id="relief" type="text" name="relief" class="form-control" maxlength="1000" value="<?= htmlspecialchars($_GET['relief'] ?? '') ?>" placeholder="e.g. Possession with delay interest"></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Generate letter draft</button></div>
            </div>
        </form>
    </div></div>

    <?php if ($letter): $b = $letter['booking']; ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Complaint letter draft (review before filing)</h6>
            <button class="btn btn-sm btn-outline-secondary" type="button" onclick="window.print()">Print</button>
        </div>
        <pre class="mb-0" style="white-space:pre-wrap">To
The Real Estate Regulatory Authority
<?= htmlspecialchars(trim(($b['state'] ?? '') . ' RERA')) ?>

Date: <?= htmlspecialchars($letter['date']) ?>

From:
<?= htmlspecialchars($letter['customer_name']) ?>
<?= htmlspecialchars($letter['customer_email']) ?> <?= htmlspecialchars($letter['customer_phone']) ?>

Subject: Complaint regarding booking <?= htmlspecialchars($b['booking_number'] ?? '') ?> — <?= htmlspecialchars($b['colony_name'] ?? 'project') ?><?= !empty($b['rera_display']) ? ' (RERA No: ' . htmlspecialchars($b['rera_display']) . ')' : '' ?>

Respected Sir/Madam,

I booked a plot/property in the above project (Booking No: <?= htmlspecialchars($b['booking_number'] ?? '') ?>, booked on <?= htmlspecialchars($b['created_at'] ?? '') ?>).

Issue: <?= htmlspecialchars($letter['issue']) ?>

Relief sought: <?= htmlspecialchars($letter['relief'] !== '' ? $letter['relief'] : 'Kindly direct the respondent to complete commitments as per the agreement and applicable law.') ?>

Supporting documents (agreement, payment receipts, communications) are enclosed with the online filing.

Yours faithfully,
<?= htmlspecialchars($letter['customer_name']) ?></pre>
        <p class="text-muted small mt-3 mb-0">This draft is generated only from your own booking details above. Verify project/RERA details against your agreement before filing, and file only on your state RERA's official portal.</p>
    </div></div>
    <?php endif; ?>
</div>
