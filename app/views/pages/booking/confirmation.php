<?php
require_once __DIR__ . '/../../../Helpers/TranslationHelper.php';
$current_page = $current_page ?? 'booking-confirmation';
$baseUrl = defined('BASE_URL') ? BASE_URL : '';

$statusSteps = [
    ['label' => __('booking_conf_status_submitted', [], 'Booking Submitted'),    'icon' => 'fas fa-file-signature',   'statuses' => ['token_paid']],
    ['label' => __('booking_conf_status_admin', [], 'Admin Confirmation'),   'icon' => 'fas fa-check-circle',     'statuses' => ['token_paid', 'agreement_signed']],
    ['label' => __('booking_conf_status_agreement', [], 'Agreement Signed'),     'icon' => 'fas fa-file-signature',   'statuses' => ['agreement_signed', 'emi_active']],
    ['label' => __('booking_conf_status_payment', [], 'Payment in Progress'),  'icon' => 'fas fa-credit-card',      'statuses' => ['emi_active', 'partially_paid']],
    ['label' => __('booking_conf_status_fully_paid', [], 'Fully Paid'),           'icon' => 'fas fa-check-double',     'statuses' => ['fully_paid', 'registration_done']],
    ['label' => __('booking_conf_status_registration', [], 'Registration Done'),    'icon' => 'fas fa-home',             'statuses' => ['registration_done']],
];

$currentStatus = $booking['status'] ?? 'token_paid';
$currentStep = 0;
foreach ($statusSteps as $i => $step) {
    if (in_array($currentStatus, $step['statuses'])) {
        $currentStep = $i;
        break;
    }
}
?>

<div class="container py-4">

    <!-- Success Banner -->
    <div class="alert alert-success py-4 mb-3 text-center">
        <i class="fas fa-check-circle fa-3x mb-2"></i>
        <h3 class="fw-bold mb-1"><?= __('booking_conf_heading', [], 'Booking Confirmed!') ?></h3>
        <p class="mb-0">
            <?= __('booking_conf_success_prefix', [], 'Your booking request for') ?> <strong><?= __('booking_conf_success_plot', [], 'Plot') ?> <?= htmlspecialchars($booking['plot_number'] ?? '') ?></strong>
            <?= __('booking_conf_success_suffix', [], 'has been submitted successfully.') ?>
        </p>
        <div class="mt-3">
            <span class="badge bg-dark fs-6">
                <i class="fas fa-hashtag me-1"></i><?= htmlspecialchars($booking['booking_number'] ?? 'N/A') ?>
            </span>
        </div>
    </div>

    <!-- Non-Refundable Token Legal Alert (Master Deed Clause 2.1 & 2.9) -->
    <div class="alert alert-danger py-3 mb-4 shadow-sm border-start border-4 border-danger" role="alert" style="background-color: #fff8f8;">
        <div class="d-flex align-items-start">
            <i class="fas fa-exclamation-triangle fa-2x text-danger me-3 mt-1 flex-shrink-0"></i>
            <div>
                <h5 class="alert-heading fw-bold mb-1 text-danger">
                    टोकन बुकिंग राशि गैर-वापसी योग्य है (Token Booking Amount is Strictly Non-Refundable)
                </h5>
                <p class="mb-1 text-dark small" style="line-height: 1.5;">
                    त्रि-पक्षीय मास्टर लीगल डीड (Tripartite Master Deed) की धारा <strong>2.1 एवं 2.9</strong> के अनुसार, इस प्लॉट के लिए जमा की गई टोकन बुकिंग राशि (<strong>₹<?= number_format((float)($booking['booking_amount'] ?? 51000)) ?></strong>) पूर्णतः <strong>नॉन-रिफंडेबल (गैर-वापसी योग्य / वापस नहीं होगी)</strong> है। किसी भी परिस्थिति या रद्दीकरण की दशा में टोकन राशि वापस नहीं की जाएगी।
                </p>
                <div class="small text-muted">
                    <i class="fas fa-info-circle me-1"></i> आवंटन एवं प्लॉट रजिस्ट्री की प्रक्रिया जारी रखने हेतु 15 दिनों के भीतर अनिवार्य 25% आवंटन राशि जमा करना आवश्यक है।
                </div>
            </div>
        </div>
    </div>

    <!-- 360° Quick Actions Bar -->
    <div class="card aps-cp-card mb-4" style="border-left: 4px solid #198754;">
        <div class="card-body aps-cp-card-body">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <h2  class="fs-6 fw-semibold fw-bold mb-0 me-3"><i class="fas fa-link me-1"></i> 360° Quick Links:</h2>
                <?php 
                $bookingId = $booking['id'] ?? 0;
                $plotId = $booking['plot_id'] ?? 0;
                $customerId = $booking['customer_id'] ?? 0;
                ?>
                <a href="<?= $baseUrl ?>/user/bookings/<?= $bookingId ?>" class="btn btn-sm btn-outline-success active" title="Booking Details">
                    <i class="fas fa-file-contract me-1"></i> My Booking
                </a>
                <?php if ($plotId): ?>
                    <a href="<?= $baseUrl ?>/plots/<?= $plotId ?>/detail" class="btn btn-sm btn-outline-primary" title="View Plot">
                        <i class="fas fa-th me-1"></i> Plot
                    </a>
                <?php endif; ?>
                <a href="<?= $baseUrl ?>/user/profile" class="btn btn-sm btn-outline-info" title="My Profile">
                    <i class="fas fa-user me-1"></i> Profile
                </a>
                <a href="<?= $baseUrl ?>/user/bookings/<?= $bookingId ?>#paymentSchedule" class="btn btn-sm btn-outline-dark" title="EMI & Payment Schedule">
                    <i class="fas fa-calendar-check me-1"></i> EMI Schedule
                </a>
                <a href="<?= $baseUrl ?>/user/bookings/<?= $bookingId ?>#documents" class="btn btn-sm btn-outline-dark" title="Documents">
                    <i class="fas fa-file-alt me-1"></i> Documents
                </a>
                <a href="<?= $baseUrl ?>/booking/<?= $bookingId ?>/receipt" class="btn btn-sm btn-outline-secondary" title="Download Receipt" target="_blank">
                    <i class="fas fa-download me-1"></i> Receipt
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- Left: Booking Progress + Details -->
        <div class="col-lg-8">

            <!-- Status Timeline -->
            <div class="aps-cp-card mb-4">
                <div class="aps-cp-card-header">
                    <span><i class="fas fa-clock me-2"></i><?= __('booking_conf_progress', [], 'Booking Progress') ?></span>
                </div>
                <div class="aps-cp-card-body">
                    <div class="position-relative">
                        <div class="position-absolute"></div>
                        <?php foreach ($statusSteps as $i => $step): ?>
                        <div class="position-relative pb-3">
                            <div class="position-absolute rounded-circle d-flex align-items-center justify-content-center">
                            </div>
                            <div class="<?= $i <= $currentStep ? '' : 'opacity-50' ?>">
                                <i class="<?= e($step['icon']) ?> me-1"></i>
                                <strong><?= e($step['label']) ?></strong>
                                <?php if ($i === $currentStep): ?>
                                    <span class="badge bg-primary ms-2"><?= __('booking_conf_current', [], 'Current') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Booking Details -->
            <div class="aps-cp-card mb-4">
                <div class="aps-cp-card-header">
                    <span><i class="fas fa-info-circle me-2"></i><?= __('booking_conf_details', [], 'Booking Details') ?></span>
                </div>
                <div class="aps-cp-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('booking_conf_number', [], 'Booking Number') ?></small>
                            <strong><?= htmlspecialchars($booking['booking_number'] ?? '—') ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('booking_conf_date', [], 'Booking Date') ?></small>
                            <strong><?= htmlspecialchars($booking['booking_date'] ?? '—') ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('booking_conf_status', [], 'Status') ?></small>
                            <span class="badge bg-primary"><?= ucfirst(str_replace('_', ' ', $booking['status'] ?? '')) ?></span>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('booking_conf_plot', [], 'Plot') ?></small>
                            <strong><?= htmlspecialchars($booking['plot_number'] ?? '') ?> — <?= htmlspecialchars($booking['colony_name'] ?? '') ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('booking_conf_area', [], 'Area') ?></small>
                            <strong><?= number_format($booking['area_sqft'] ?? 0) ?> sqft</strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('booking_conf_dimensions', [], 'Dimensions') ?></small>
                            <strong><?= htmlspecialchars($booking['dimension_label'] ?? '—') ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">टोकन बुकिंग राशि (Token Amount Paid)</small>
                            <strong class="fs-6 text-success">₹<?= number_format((float)($booking['booking_amount'] ?? 51000)) ?></strong>
                            <span class="badge bg-danger ms-1" style="font-size:0.75rem;">Non-Refundable (वापस नहीं होगी)</span>
                        </div>
                        <div class="col-12">
                            <small class="text-muted d-block"><?= __('booking_conf_total_amount', [], 'Total Amount') ?></small>
                            <strong class="fs-5 text-primary">₹<?= number_format($booking['total_plot_value'] ?? 0) ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EMI Schedule (if applicable) -->
            <?php if (!empty($schedule)): ?>
            <div class="aps-cp-card mb-4">
                <div class="aps-cp-card-header">
                    <span><i class="fas fa-calendar-alt me-2"></i><?= __('booking_conf_payment_schedule', [], 'Payment Schedule') ?></span>
                </div>
                <div class="aps-cp-card-body">
                    <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col"><?= __('booking_conf_th_due_date', [], 'Due Date') ?></th>
                                <th scope="col" class="text-end"><?= __('booking_conf_th_amount', [], 'Amount') ?></th>
                                <th scope="col" class="text-center"><?= __('booking_conf_th_status', [], 'Status') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedule as $inst): ?>
                            <tr>
                                <td><?= (int)$inst['installment_no'] ?></td>
                                <td><?= htmlspecialchars($inst['due_date'] ?? '') ?></td>
                                <td class="text-end">₹<?= number_format((float)$inst['amount']) ?></td>
                                <td class="text-center">
                                    <?php
                                    $statusClass = match($inst['status'] ?? 'pending') {
                                        'paid'    => 'success',
                                        'overdue' => 'danger',
                                        default   => 'warning',
                                    };
                                    ?>
                                    <span class="badge bg-<?= e($statusClass) ?>"><?= ucfirst(e($inst['status'] ?? 'pending')) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th scope="col" colspan="2"><?= __('booking_conf_totals', [], 'Totals') ?></th>
                                <th scope="col" class="text-end">₹<?= number_format($totalPaid + $totalPending) ?></th>
                                <th scope="col"></th>
                            </tr>
                        </tfoot>
                    </table></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right: What's Next + Actions -->
        <div class="col-lg-4">

            <!-- What's Next -->
            <div class="aps-cp-card mb-4">
                <div class="aps-cp-card-header">
                    <span><i class="fas fa-list-check me-2"></i><?= __('booking_conf_whats_next', [], "What's Next") ?></span>
                </div>
                <div class="aps-cp-card-body">
                    <ol class="list-unstyled mb-0">
                        <li class="mb-3 d-flex">
                            <span class="badge bg-success rounded-circle me-2 flex-shrink-0"><i class="fas fa-check"></i></span>
                            <div>
                                <strong>1. <?= __('booking_conf_step1_title', [], 'Token Registration') ?></strong>
                                <small class="d-block text-muted">₹<?= number_format((float)($booking['booking_amount'] ?? 51000)) ?> Non-Refundable Token recorded under Master Deed Sec 2.1.</small>
                            </div>
                        </li>
                        <li class="mb-3 d-flex">
                            <span class="badge bg-warning text-dark rounded-circle me-2 flex-shrink-0">2</span>
                            <div>
                                <strong>2. 15-Day Mandatory 25% Payment</strong>
                                <?php 
                                $totalVal = (float)($booking['total_plot_value'] ?? 0);
                                $tokenVal = (float)($booking['booking_amount'] ?? 51000);
                                $bal25 = max(0, ($totalVal * 0.25) - $tokenVal);
                                ?>
                                <small class="d-block text-danger fw-semibold">Pay balance ₹<?= number_format($bal25) ?> within 15 calendar days to confirm plot allotment.</small>
                            </div>
                        </li>
                        <li class="mb-3 d-flex">
                            <span class="badge bg-primary rounded-circle me-2 flex-shrink-0">3</span>
                            <div>
                                <strong>3. <?= __('booking_conf_step3_title', [], 'Sign Master Agreement') ?></strong>
                                <small class="d-block text-muted">Sign Tripartite Registered Agreement & 4 Corner Pillar Demarcation.</small>
                            </div>
                        </li>
                        <li class="mb-3 d-flex">
                            <span class="badge bg-primary rounded-circle me-2 flex-shrink-0">4</span>
                            <div>
                                <strong>4. <?= __('booking_conf_step4_title', [], 'Registry & Possession') ?></strong>
                                <small class="d-block text-muted">Sub-Registrar office registry & immediate physical possession handover.</small>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="aps-cp-card mb-4">
                <div class="aps-cp-card-body d-grid gap-2">
                    <a href="<?= $baseUrl ?>/user/dashboard" class="btn btn-primary">
                        <i class="fas fa-tachometer-alt me-1"></i><?= __('booking_conf_my_dashboard', [], 'My Dashboard') ?>
                    </a>
                    <a href="<?= $baseUrl ?>/plots/browse" class="btn btn-outline-primary">
                        <i class="fas fa-search me-1"></i><?= __('booking_conf_browse', [], 'Browse More Plots') ?>
                    </a>
                    <?php if (!empty($booking['plot_number'])): ?>
                    <a href="<?= $baseUrl ?>/plots/<?= $booking['plot_id'] ?? 0 ?>/detail" class="btn btn-outline-secondary">
                        <i class="fas fa-eye me-1"></i><?= __('booking_conf_view_detail', [], 'View Plot Detail') ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Contact -->
            <div class="aps-cp-card">
                <div class="aps-cp-card-body text-center">
                    <i class="fas fa-headset fa-2x text-primary mb-2"></i>
                    <h6 class="fw-bold"><?= __('booking_conf_need_help', [], 'Need Help?') ?></h6>
                    <p class="small text-muted mb-2"><?= __('booking_conf_help_desc', [], 'Our team is here to assist you.') ?></p>
                    <a href="tel:+919277121112" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-phone me-1"></i>+91 92771 21112
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
