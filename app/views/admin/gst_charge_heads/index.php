<?php
$heads = $heads ?? [];
$statuses = $statuses ?? [];
$configured_count = (int) ($configured_count ?? 0);
$total_count = (int) ($total_count ?? 0);
$saved = $saved ?? null;
$error = $error ?? null;
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$isStatusSelected = static fn($status, $value): string => ((string)($status ?? '') === (string)$value) ? 'selected' : '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-percentage me-2 text-primary"></i>GST Charge-Head Configuration</h4>
            <p class="text-muted mb-0">Configure GST treatment <strong>per charge head</strong>, not one global rate. <strong>No tax rate is active until owner/CA saves it.</strong></p>
        </div>
        <span class="badge bg-warning text-dark fs-6">CA / Owner sign-off required</span>
    </div>

    <?php if ($saved): ?><div class="alert alert-success"><?= $esc($saved) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $esc($error) ?></div><?php endif; ?>

    <div class="alert alert-warning border-0 shadow-sm">
        <strong>Safety boundary:</strong> This desk does not give tax advice and does not invent GST rates. Every head defaults to
        <strong>Not configured</strong>. Save only after CA/legal confirms the head is taxable/exempt/non-taxable and the rate.
    </div>

    <div class="row g-4">
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <strong>Charge heads</strong>
                    <span class="badge bg-<?= $configured_count > 0 ? 'success' : 'secondary' ?>"><?= $configured_count ?> of <?= $total_count ?> configured</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= $esc($base) ?>/admin/gst/charge-heads/save">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                <tr>
                                    <th scope="col">Charge head</th>
                                    <th scope="col" class="text-center">Status</th>
                                    <th scope="col" class="text-center">GST rate (%)</th>
                                    <th scope="col">Guidance (not tax advice)</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($heads as $slug => $h): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= $esc($h['label']) ?></td>
                                        <td class="text-center">
                                            <select class="form-select form-select-sm" name="status_<?= $esc($slug) ?>">
                                                <?php foreach ($statuses as $val => $lbl): ?>
                                                    <option value="<?= $esc($val) ?>" <?= $isStatusSelected($h['status'] ?? null, $val) ?>><?= $esc($lbl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <div class="input-group input-group-sm">
                                                <input class="form-control" name="rate_<?= $esc($slug) ?>" value="<?= $esc($h['rate'] ?? '') ?>" placeholder="0.00" inputmode="decimal">
                                                <span class="input-group-text">%</span>
                                            </div>
                                            <div class="form-text">
                                                Rate required only for <strong>Taxable</strong>.
                                            </div>
                                        </td>
                                        <td><small class="text-muted"><?= $esc($h['note']) ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save GST charge-head config</button>
                            <a class="btn btn-outline-secondary" href="<?= $esc($base) ?>/admin/gst/charge-heads">Reset form</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Default positions</strong></div>
                <div class="card-body small">
                    <ul class="mb-2 list-unstyled">
                        <li><span class="badge bg-secondary me-2">Non-taxable</span> Land / Plot sale</li>
                        <li><span class="badge bg-secondary me-2">Exempt</span> EMI interest</li>
                        <li><span class="badge bg-secondary me-2">Non-taxable</span> Govt charges</li>
                        <li><span class="badge bg-warning text-dark me-2">Taxable candidate</span> Development / infra</li>
                        <li><span class="badge bg-warning text-dark me-2">Taxable candidate</span> PLC / amenities</li>
                        <li><span class="badge bg-warning text-dark me-2">Taxable candidate</span> Construction service</li>
                        <li><span class="badge bg-warning text-dark me-2">Taxable candidate</span> Maintenance / service fee</li>
                        <li><span class="badge bg-warning text-dark me-2">Taxable candidate</span> Processing / convenience fee</li>
                        <li><span class="badge bg-warning text-dark me-2">Taxable candidate</span> Late fee / penalty</li>
                    </ul>
                    <div class="alert alert-info mb-0"><strong>Remember:</strong> defaults shown here are starting positions only. CA/legal must confirm before saving.</div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>How it is used</strong></div>
                <div class="card-body small">
                    <ol class="mb-0">
                        <li>Owner/CA confirms each head + rate here.</li>
                        <li>Invoices/receipts show GST only on configured taxable heads.</li>
                        <li>Land/plot and govt charges stay non-GST unless CA says otherwise.</li>
                        <li>EMI interest/penalty/processing are split heads; GST applies only where configured.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
