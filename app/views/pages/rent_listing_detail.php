<?php
$page_title = $listing['title'] . ' - Rent - APS Dream Home';
$current_page = 'rent';
$listing = $listing ?? [];
$is_logged_in = $is_logged_in ?? !empty($_SESSION['user_id']);
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$listingId = (int)($listing['id'] ?? 0);
$typeLabel = ucfirst((string)($listing['property_type'] ?? ''));
?>

<style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
.rd-hero{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);position:relative;overflow:hidden}
.rd-hero::before{content:'';position:absolute;top:-50%;right:-20%;width:600px;height:600px;background:radial-gradient(circle,rgba(255,255,255,0.08) 0%,transparent 70%);border-radius:50%}
.rd-card{background:#fff;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,0.06);border:none}
.rd-price{font-size:1.9rem;font-weight:800;color:#667eea;line-height:1}
.rd-price small{font-size:0.8rem;font-weight:500;color:#94a3b8}
.rd-meta{display:flex;flex-wrap:wrap;gap:10px}
.rd-meta .chip{background:#f1f5ff;color:#475569;border-radius:10px;padding:6px 12px;font-size:0.82rem;font-weight:600}
.rd-meta .chip i{color:#667eea;margin-right:4px}
.rd-form .form-control{border-radius:10px;border:1.5px solid #e2e8f0;font-size:0.9rem;padding:10px 12px}
.rd-form .form-control:focus{border-color:#667eea;box-shadow:0 0 0 3px rgba(102,126,234,0.12)}
.rd-form .btn-submit{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:10px;font-weight:700;padding:10px 22px}
.rd-form .btn-submit:hover{background:linear-gradient(135deg,#764ba2,#667eea)}
</style>

<!-- Hero -->
<section class="rd-hero py-5 text-white position-relative">
    <div class="container py-3 position-relative">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/rent" class="text-white-50 text-decoration-none">Rent</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page"><?= htmlspecialchars((string)($listing['title'] ?? '')) ?></li>
            </ol>
        </nav>
        <h1 class="h2 fw-bold mb-2"><?= htmlspecialchars((string)($listing['title'] ?? 'Rental Listing')) ?></h1>
        <p class="mb-0 text-white-50">
            <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars((string)($listing['city'] ?? '')) ?>
            <?php if ($typeLabel !== ''): ?><span class="mx-2">·</span><?= htmlspecialchars($typeLabel) ?><?php endif; ?>
        </p>
    </div>
</section>

<div class="container my-4">
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars((string)$flashSuccess, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars((string)$flashError, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="rd-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                    <div class="rd-price">
                        &#8377;<?= number_format((float)($listing['expected_rent'] ?? 0)) ?>
                        <small>/month</small>
                    </div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                        <i class="fas fa-shield-alt me-1"></i>Desk-verified listing
                    </span>
                </div>

                <div class="rd-meta mb-4">
                    <span class="chip"><i class="fas fa-home"></i><?= htmlspecialchars($typeLabel ?: 'Rental') ?></span>
                    <span class="chip"><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars((string)($listing['city'] ?? '')) ?></span>
                    <?php if (!empty($listing['area_sqft'])): ?>
                        <span class="chip"><i class="fas fa-vector-square"></i><?= number_format((float)$listing['area_sqft']) ?> sqft</span>
                    <?php endif; ?>
                    <?php if (!empty($listing['created_at'])): ?>
                        <span class="chip"><i class="fas fa-calendar-alt"></i>Listed <?= htmlspecialchars(date('M j, Y', strtotime((string)$listing['created_at']))) ?></span>
                    <?php endif; ?>
                </div>

                <h5 class="fw-bold mb-2">About this property</h5>
                <p class="text-muted mb-4">
                    <?= nl2br(htmlspecialchars((string)($listing['description'] ?? 'No description provided for this listing.'))) ?>
                </p>

                <div class="alert alert-light border mb-0 small text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Rent, availability and visit scheduling are confirmed by our rental desk after you enquire.
                    This listing was verified by the APS desk before appearing here.
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="rd-card p-4">
                <h5 class="fw-bold mb-3"><i class="fas fa-paper-plane me-2 text-primary"></i>Enquire about this rental</h5>
                <?php if ($is_logged_in): ?>
                    <form method="POST" action="<?= BASE_URL ?>/rent/listing/<?= $listingId ?>/enquire" class="rd-form">
                        <?php echo CSRFProtection::csrfField(); ?>
                        <div class="mb-3">
                            <label for="enquiry-message" class="form-label small fw-semibold text-muted">Message (optional)</label>
                            <textarea id="enquiry-message" name="message" rows="3" maxlength="500" class="form-control"
                                      placeholder="Preferred move-in date, family size, any questions..."></textarea>
                        </div>
                        <p class="small text-muted mb-3">
                            We share your name and contact details on file with the rental desk.
                            City, type and budget (&#8377;<?= number_format((float)($listing['expected_rent'] ?? 0)) ?>/month) are taken from this listing.
                        </p>
                        <button type="submit" class="btn btn-submit w-100">
                            <i class="fas fa-paper-plane me-2"></i>Send Enquiry
                        </button>
                    </form>
                <?php else: ?>
                    <form method="POST" action="<?= BASE_URL ?>/rent/listing/<?= $listingId ?>/enquire" class="rd-form">
                        <?php echo CSRFProtection::csrfField(); ?>
                        <div class="mb-2">
                            <label for="enquiry-name" class="form-label small fw-semibold text-muted">Your name *</label>
                            <input id="enquiry-name" type="text" name="name" maxlength="255" required class="form-control" placeholder="Full name">
                        </div>
                        <div class="mb-2">
                            <label for="enquiry-phone" class="form-label small fw-semibold text-muted">Phone *</label>
                            <input id="enquiry-phone" type="tel" name="phone" maxlength="50" required class="form-control" placeholder="10-digit mobile number">
                        </div>
                        <div class="mb-2">
                            <label for="enquiry-email" class="form-label small fw-semibold text-muted">Email (optional)</label>
                            <input id="enquiry-email" type="email" name="email" maxlength="255" class="form-control" placeholder="you@example.com">
                        </div>
                        <div class="mb-3">
                            <label for="enquiry-message" class="form-label small fw-semibold text-muted">Message (optional)</label>
                            <textarea id="enquiry-message" name="message" rows="3" maxlength="500" class="form-control"
                                      placeholder="Preferred move-in date, family size, any questions..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-submit w-100">
                            <i class="fas fa-paper-plane me-2"></i>Send Enquiry
                        </button>
                    </form>
                    <p class="small text-muted mt-3 mb-0">
                        Already a customer? <a href="<?= BASE_URL ?>/login">Log in</a> so your enquiry is tracked in your account.
                        New here? <a href="<?= BASE_URL ?>/register">Create an account</a> in a minute.
                    </p>
                <?php endif; ?>
            </div>

            <div class="rd-card p-4 mt-4">
                <h6 class="fw-bold mb-3">Rental desk</h6>
                <p class="small text-muted mb-2">
                    <i class="fas fa-phone me-2 text-primary"></i>Call us for availability and site visits.
                </p>
                <a href="<?= BASE_URL ?>/rent" class="btn btn-sm btn-outline-primary rounded-3">
                    <i class="fas fa-arrow-left me-1"></i>Back to all rentals
                </a>
            </div>
        </div>
    </div>
</div>
