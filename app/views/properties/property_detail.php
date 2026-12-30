<?php if (!isset($sc)) { $sc = function($k, $d='') { return $GLOBALS['_site_settings_cache'][$k] ?? $d; }; } $phoneRaw = preg_replace('/[^0-9]/', '', $sc('contact_whatsapp', '917007444842')); $phoneDisplay = $sc('contact_phone', '+91 70074 44842'); $emailDisplay = $sc('contact_email', 'info@apsdreamhome.com'); ?>
<?php
// Rendered inside layouts/base.php by Front\PropertyPageController@propertyDetails (render()) —
// do NOT include the layout here: it would print header+footer BEFORE the property content.
$displayTitle = ucfirst(trim((string)($property['title'] ?? '')));
$displayTitle = preg_replace_callback('/\(Block ([A-Za-z0-9_]+)\)/i', static function ($m) {
    return '(Block ' . ucwords(strtolower(str_replace('_', ' ', $m[1]))) . ')';
}, $displayTitle);
$page_title = $displayTitle . ' - APS Dream Home';
?>

<div class="property-detail">
<div class="container-fluid py-4 overflow-hidden">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb glass-breadcrumb p-2 px-3">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-white-50">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/properties" class="text-white-50">Properties</a></li>
            <li class="breadcrumb-item active text-white" aria-current="page"><?= htmlspecialchars($displayTitle) ?></li>
        </ol>
    </nav>

    <h1 class="text-white fw-bold mb-2"><?= htmlspecialchars($displayTitle ?: 'Property') ?></h1>
    <p class="mb-3"><i class="fas fa-shield-alt text-success me-1"></i><span class="text-white-50"><?= __('receipt_footer_rera') ?></span></p>

    <div class="row g-4">
        <!-- Left: Image Gallery & Content -->
        <div class="col-lg-8">
            <!-- Hero Image Section -->
            <div class="glass-card p-2 mb-4 overflow-hidden" data-gallery="property-<?= (int)($property['id'] ?? 0) ?>">
                <div class="position-relative">
                    <?php
                    $heroImg = $property['image'] ?? '';
                    if (empty($heroImg)) {
                        $heroImgSrc = BASE_URL . '/assets/images/placeholder/property.svg';
                    } elseif (strpos($heroImg, 'http') === 0) {
                        $heroImgSrc = $heroImg;
                    } else {
                        $heroImgSrc = BASE_URL . '/' . ltrim($heroImg, '/');
                    }
                    ?>
                    <img src="<?= htmlspecialchars($heroImgSrc) ?>" alt="<?php echo htmlspecialchars($property['title'] ?? ''); ?>" data-caption="<?php echo htmlspecialchars($property['title'] ?? ''); ?>" class="w-100 rounded-lg shadow-2xl property-image" id="main-gallery-image" loading="lazy">

                    <div class="position-absolute top-0 end-0 p-3">
                        <span class="badge bg-primary glass-blur px-3 py-2 fs-6">
                            <?php echo ucfirst($property['property_type'] ?? 'Premium'); ?>
                        </span>
                    </div>
                </div>

                <!-- Thumbnails -->
                <?php if (!empty($property_images) && count($property_images) > 1): ?>
                    <div class="d-flex gap-2 mt-2 px-1 overflow-auto pb-2 scrollbar-hidden" data-gallery="property-<?= (int)($property['id'] ?? 0) ?>-thumbs">
                        <?php foreach ($property_images as $img): ?>
                            <img src="<?= htmlspecialchars(is_array($img) ? ($img['src'] ?? $img['image_path'] ?? '') : $img) ?>" alt="<?php echo htmlspecialchars($property['title'] ?? ''); ?>" data-caption="<?php echo htmlspecialchars($property['title'] ?? ''); ?>" class="rounded cursor-pointer thumbnail-hover" loading="lazy">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Essential Info Bar -->
            <div class="glass-card p-4 mb-4 d-flex flex-wrap justify-content-around text-center gap-3">
                <div>
                    <i class="bi bi-door-open fs-3 text-primary d-block mb-1"></i>
                    <span class="text-white fw-bold d-block"><?php echo ((int)($property['bedrooms'] ?? 0) > 0) ? ((int)$property['bedrooms'] . ' BHK') : '—'; ?></span>
                    <small class="text-white-50 lowercase">Bedrooms</small>
                </div>
                <div class="vr bg-white opacity-25 d-none d-md-block"></div>
                <div>
                    <i class="bi bi-water fs-3 text-info d-block mb-1"></i>
                    <span class="text-white fw-bold d-block"><?php echo ((int)($property['bathrooms'] ?? 0) > 0) ? (int)$property['bathrooms'] : '—'; ?></span>
                    <small class="text-white-50 lowercase">Bathrooms</small>
                </div>
                <div class="vr bg-white opacity-25 d-none d-md-block"></div>
                <div>
                    <i class="bi bi-rulers fs-3 text-warning d-block mb-1"></i>
                    <span class="text-white fw-bold d-block"><?php $propArea = (float)($property['area'] ?? $property['area_sqft'] ?? 0); echo $propArea > 0 ? number_format($propArea) : '—'; ?></span>
                    <small class="text-white-50 lowercase">Sq.Ft Area</small>
                </div>
                <div class="vr bg-white opacity-25 d-none d-md-block"></div>
                <div>
                    <i class="bi bi-compass fs-3 text-success d-block mb-1"></i>
                    <span class="text-white fw-bold d-block"><?php echo !empty($property['facing']) ? ucfirst($property['facing']) : '—'; ?></span>
                    <small class="text-white-50 lowercase">Facing</small>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="glass-card mb-4">
                <ul class="nav nav-tabs nav-fill border-0 p-2" id="propertyTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active text-white border-0 py-3" data-bs-toggle="tab" data-bs-target="#desc">Description</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link text-white border-0 py-3" data-bs-toggle="tab" data-bs-target="#amenities">Amenities</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link text-white border-0 py-3" data-bs-toggle="tab" data-bs-target="#location">Location</button>
                    </li>
                </ul>
                <div class="tab-content p-4 text-white-50" id="propertyTabContent">
                    <div class="tab-pane fade show active" id="desc">
                        <h4 class="text-white h5 mb-3">About this Property</h4>
                        <?php $propDesc = trim((string) ($property['description'] ?? ''));
// Display polish: "Block CORNER_C" -> "Block Corner C" (machine code from plot sync)
$propDesc = (string)preg_replace_callback('/\bBlock ([A-Za-z0-9]*(?:_[A-Za-z0-9]+)+)\b/', static function ($m) {
    return 'Block ' . ucwords(strtolower(str_replace('_', ' ', (string)($m[1] ?? ''))));
}, $propDesc); ?>
                        <p class="lh-lg"><?= $propDesc !== '' ? nl2br(htmlspecialchars($propDesc)) : 'Detailed information about this plot — including layout plan, documents and availability — is available on enquiry. Please contact our sales team and verify all documents personally before booking or registry.' ?></p>
                    </div>
                    <div class="tab-pane fade" id="amenities">
                        <div class="row g-3">
                            <?php
                            $amenities = isset($property['amenities']) ? explode(',', $property['amenities']) : ['Parking', 'Security', 'Gated Community', 'Swimming Pool', 'CCTV'];
                            foreach ($amenities as $item): ?>
                                <div class="col-6 col-md-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check2-circle text-primary"></i>
                                        <span><?php echo htmlspecialchars(trim((string)$item), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="location">
                        <p><i class="bi bi-geo-alt me-2 text-primary"></i><?php echo htmlspecialchars((string)($property['address'] ?? $property['location'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="rounded-lg overflow-hidden border border-secondary">
                            <!-- Mock Map -->
                            <img src="<?= BASE_URL ?>/assets/images/placeholder/property.svg" alt="Property location map" class="w-100 h-100" loading="lazy">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Pricing & Lead Form -->
        <div class="col-lg-4">
            <div class="sticky-top">
                <!-- Pricing Card -->
                <div class="glass-card p-4 mb-4">
                    <h5 class="text-white-50 small text-uppercase mb-1">Investment Amount</h5>
                                        <h2 class="text-white fw-bold mb-4">₹<?php echo number_format((float)($property['price'] ?? 0)); ?></h2>

                    <div class="d-grid gap-3">
                        <!-- WhatsApp Primary CTA -->
                        <a href="https://wa.me/<?= $phoneRaw ?>?text=<?= urlencode("Hi, I'm interested in " . $property['title'] . " (ID: " . $property['id'] . ") - Price: ₹" . number_format($property['price']) . ". Could you share more details?") ?>" class="btn btn-success btn-lg" target="_blank" rel="noopener">
                            <i class="bi bi-whatsapp me-2"></i>Chat on WhatsApp
                        </a>
                        <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#inquiryModal">
                            <i class="bi bi-chat-dots me-2"></i>Send Inquiry
                        </button>
                        <button class="btn btn-outline-light btn-lg" onclick="shareProperty()">
                            <i class="bi bi-share me-2"></i>Share Property
                        </button>
                        <a href="<?php echo defined('BASE_URL') ? BASE_URL : ''; ?>/pdf/download/brochure/<?php echo (int)($property['id'] ?? 0); ?>" class="btn btn-outline-light btn-lg" target="_blank" rel="noopener">
                            <i class="bi bi-file-pdf me-2"></i>Download Brochure
                        </a>
                        <button type="button" class="btn btn-outline-light btn-lg" onclick="toggleWishlist(this)" data-id="<?php echo (int)($property['id'] ?? 0); ?>">
                            <i class="<?= !empty($is_wishlisted) ? 'fas' : 'far' ?> fa-heart me-2"></i><span class="wishlist-label"><?= !empty($is_wishlisted) ? 'Saved to Wishlist' : 'Add to Wishlist' ?></span>
                        </button>
                    </div>

                    <div class="mt-4 pt-4 border-top border-white border-opacity-10 text-center">
                        <p class="text-white-50 small mb-0">Managed by <strong>APS Dream Home</strong></p>
                    </div>
                </div>

                <!-- Agent / Owner Contact (Lead Capture Wall) -->
                <div class="glass-card p-4">
                    <h5 class="text-white h6 mb-3">Contact Property <?php echo !empty($property['source']) && $property['source'] == 'ai_fetched' ? 'Owner' : 'Specialist'; ?></h5>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="<?= BASE_URL ?>/assets/images/placeholder/hero.svg" class="rounded-circle shadow" alt="Contact person" style="width:72px;height:72px;object-fit:cover;flex:0 0 72px;">
                        <div class="w-100">
                            <h2  class="fs-6 fw-semibold text-white mb-0"><?php echo !empty($property['source']) && $property['source'] == 'ai_fetched' ? 'Verified Owner' : 'APS Sales Team'; ?></h2>

                            <?php if (isset($_SESSION['user_id'])): ?>
                                <!-- Logged In View: Show Contact & Track Lead -->
                                <div class="mt-2" id="revealed-contact" style="display:none">
                                    <h5 class="text-success fw-bold mb-0">
                                        <?php echo !empty($property['owner_contact']) ? htmlspecialchars($property['owner_contact'] ?? '') : htmlspecialchars($phoneDisplay ?? ''); ?>
                                    </h5>
                                    <small class="text-white-50">Verified Number <i class="bi bi-check-circle-fill text-success ms-1"></i></small>
                                </div>
                                <button id="reveal-btn" class="btn btn-sm btn-success mt-2 w-100 fw-bold shadow" onclick="revealContact(<?php echo e($property['id']); ?>)">
                                    <i class="bi bi-eye-fill me-1"></i> Reveal Phone Number
                                </button>
                            <?php else: ?>
                                <!-- Logged Out View: Lead Capture Wall -->
                                <div class="mt-2 position-relative">
                                    <h5 class="text-white-50 fw-bold mb-0">+91 ••••• ••••</h5>
                                    <small class="text-white-50">Owner contact is shown after login. Office: <?= htmlspecialchars($phoneDisplay ?? '') ?></small>
                                </div>
                                <a href="<?php echo defined('BASE_URL') ? BASE_URL : ''; ?>/login?redirect=property/<?php echo $property['id']; ?>" class="btn btn-sm btn-warning mt-3 w-100 fw-bold shadow">
                                    <i class="bi bi-lock-fill me-1"></i> Login to View Contact
                                </a>
                                <small class="text-white-50 d-block mt-2 text-center">(100% Free - Verify you're human)</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <hr class="border-secondary opacity-25">
                        <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#inquiryModal">
                            <i class="bi bi-telephone-inbound me-1"></i>Request Callback
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<style>
    .property-detail { color: #0f172a; }

    .property-detail .glass-breadcrumb {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }
    .property-detail .breadcrumb-item a { color: #475569; text-decoration: none; }
    .property-detail .breadcrumb-item.active { color: #0f172a; }
    .property-detail .breadcrumb-item + .breadcrumb-item::before { color: #94a3b8; }

    .property-detail .glass-card,
    #sharePropertyModal .glass-card,
    #inquiryModal .glass-card,
    #inquiryModal .modal-content {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(2, 6, 23, 0.06);
        color: #0f172a;
    }

    .property-detail .text-white { color: #0f172a !important; }
    .property-detail .text-white-50 { color: #64748b !important; }
    .property-detail .vr { background: #cbd5e1 !important; opacity: 1 !important; }
    .property-detail .border-white { border-color: #e2e8f0 !important; }

    .property-detail .form-control { background: #ffffff; color: #0f172a; border-color: #cbd5e1; }
    .property-detail .form-control::placeholder { color: #94a3b8; }

    .property-detail .btn-outline-light { color: #0f172a; border-color: #cbd5e1; background: transparent; }
    .property-detail .btn-outline-light:hover, .property-detail .btn-outline-light:focus {
        color: #0f172a; background: #f1f5f9; border-color: #94a3b8;
    }

    .property-detail .nav-tabs .nav-link {
        color: #475569 !important;
        border: 0 !important;
    }
    .property-detail .nav-tabs .nav-link:hover { background: #f1f5f9; }
    .property-detail .nav-tabs .nav-link.active {
        background: rgba(41, 98, 255, 0.08) !important;
        border-bottom: 2px solid var(--primary) !important;
        color: var(--primary) !important;
    }

    .property-detail .thumbnail-hover { transition: all 0.2s; border: 2px solid transparent; }
    .property-detail .thumbnail-hover:hover { transform: scale(1.05); border-color: var(--primary); }

    .property-detail .scrollbar-hidden::-webkit-scrollbar { display: none; }
</style>

<script>
    function shareProperty() {
        if (navigator.share) {
            navigator.share({
                title: '<?php echo htmlspecialchars($property['title'] ?? ''); ?>',
                url: window.location.href
            });
        } else {
            navigator.clipboard.writeText(window.location.href);
            alert('Link copied to clipboard!');
        }
    }

    function revealContact(propertyId) {
        document.getElementById('reveal-btn').style.display = 'none';
        document.getElementById('revealed-contact').style.display = 'block';

        // Quietly log this interaction as a Lead using existing Tracking API
        const formData = new FormData();
        formData.append('property_id', propertyId);
        formData.append('interest_type', 'view_contact');
        formData.append('source', 'property_detail_page');

        const baseUrl = '<?php echo defined("BASE_URL") ? BASE_URL : ""; ?>';
        fetch(baseUrl + '/track/interest', {
            method: 'POST',
            body: formData
        }).catch(e => console.log('Lead tracked silently.'));
    }

    function toggleWishlist(btn) {
        var csrfInput = document.querySelector('input[name="csrf_token"]');
        var fd = new FormData();
        fd.append('csrf_token', csrfInput ? csrfInput.value : '');
        fd.append('property_id', btn.getAttribute('data-id'));
        fetch('<?= BASE_URL ?>/user/wishlist/toggle', {method: 'POST', body: fd})
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (!d.success) { alert(d.message || 'Please login to save wishlist'); return; }
                var icon = btn.querySelector('i');
                var label = btn.querySelector('.wishlist-label');
                if (icon) { icon.className = (d.wishlisted ? 'fas' : 'far') + ' fa-heart me-2'; }
                if (label) { label.textContent = d.wishlisted ? 'Saved to Wishlist' : 'Add to Wishlist'; }
            })
            .catch(function() {});
    }
</script>

<!-- Smart Registration Behavior Tracking -->
<script>
(function() {
    var token = getCookie('smart_reg_token');
    if (!token) return;

    function getCookie(name) {
        var v = document.cookie.match('(^|;)\\s*' + name + '\\s*=\\s*([^;]+)');
        return v ? v.pop() : '';
    }

    function track(eventType, eventData) {
        try {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '<?= BASE_URL ?>/api/smart-register/track', true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.send(JSON.stringify({
                token: token,
                event_type: eventType,
                event_data: eventData || null,
                page_url: window.location.href
            }));
        } catch (e) { console.error("Error:", e); }
    }

    // Track property view
    track('property_view', {
        property_id: <?= (int)($property['id'] ?? 0) ?>,
        property_title: <?= json_encode($property['title'] ?? '') ?>,
        property_type: <?= json_encode($property['property_type'] ?? '') ?>,
        price: <?= (int)($property['price'] ?? 0) ?>,
        city: <?= json_encode($property['city'] ?? '') ?>
    });

    // Track "Earn Money" / "List Property" clicks
    document.querySelectorAll('[data-track-earn], [data-track-agent]').forEach(function(el) {
        el.addEventListener('click', function() {
            track('earn_click', { source: 'property_detail' });
        });
    });
})();
</script>

<!-- Inquiry Modal (wired to POST /property/interest) -->
<div class="modal fade" id="inquiryModal" tabindex="-1" aria-labelledby="inquiryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="inquiryModalLabel"><i class="bi bi-chat-dots me-2"></i>Send Inquiry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Interested in <strong><?= htmlspecialchars($property['title'] ?? 'this property') ?></strong>? Share your details and our team will contact you.</p>
                <form id="detailInquiryForm">
                    <?php echo CSRFProtection::csrfField(); ?>
                    <input type="hidden" name="property_id" value="<?= (int)($property['id'] ?? 0) ?>">
                    <input type="hidden" name="source" value="property_detail">
                    <div class="mb-3">
                        <label class="form-label" for="inquiryName">Your Name *</label>
                        <input aria-label="Inquiry name" type="text" class="form-control" id="inquiryName" name="name" required maxlength="255" value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="inquiryPhone">Phone Number *</label>
                        <input aria-label="Inquiry phone" type="tel" class="form-control" id="inquiryPhone" name="phone" required maxlength="20" pattern="[0-9+\-\s]{10,20}" value="<?= htmlspecialchars($_SESSION['user_phone'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="inquiryMessage">Message</label>
                        <textarea aria-label="Message" class="form-control" id="inquiryMessage" name="message" rows="3" maxlength="2000" placeholder="I would like to know more about this property..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" id="inquirySubmitBtn">
                        <i class="bi bi-send me-1"></i>Submit Inquiry
                    </button>
                </form>
                <div id="detailInquirySuccess" class="text-center py-3 d-none">
                    <i class="bi bi-check-circle-fill text-success fs-1 mb-2"></i>
                    <h6 class="fw-bold">Inquiry Sent!</h6>
                    <p class="text-muted small mb-0">Our team will contact you shortly.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
(function() {
    var form = document.getElementById('detailInquiryForm');
    if (!form) return;
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = document.getElementById('inquirySubmitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';
        fetch('<?= BASE_URL ?>/property/interest', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.success) {
                form.classList.add('d-none');
                document.getElementById('detailInquirySuccess').classList.remove('d-none');
                setTimeout(function() {
                    var modal = bootstrap.Modal.getInstance(document.getElementById('inquiryModal'));
                    if (modal) modal.hide();
                }, 2500);
            } else {
                alert((data && data.message) || 'Something went wrong. Please try again.');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-send me-1"></i>Submit Inquiry';
            }
        })
        .catch(function() {
            alert('Network error. Please try again.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-send me-1"></i>Submit Inquiry';
        });
    });
})();
</script>

<script>
// ─────────────────────────────────────────────────────────────────────────────
// SHARE PROPERTY FUNCTIONALITY
// ─────────────────────────────────────────────────────────────────────────────
function shareProperty() {
    const propertyId = <?= (int)($property['id'] ?? 0) ?>;
    const propertyTitle = <?= json_encode($property['title'] ?? '') ?>;
    const propertyPrice = <?= (int)($property['price'] ?? 0) ?>;
    const propertyLocation = <?= json_encode($property['location'] ?? $property['address'] ?? '') ?>;
    const propertyImage = <?= json_encode($heroImgSrc ?? null) ?>;
    const propertyType = <?= json_encode($property['property_type'] ?? '') ?>;
    
    // Get user's referral code if logged in
    let referralCode = '';
    let userName = '';
    let userPhone = '';
    try {
        const branding = JSON.parse(localStorage.getItem('user_branding') || '{}');
        if (branding.display_name) {
            userName = branding.display_name;
        }
        if (branding.phone) {
            userPhone = branding.phone;
        }
        // Fallback to referral code from meta tag or session
        const refMeta = document.querySelector('meta[name="referral-code"]');
        if (refMeta) {
            referralCode = refMeta.getAttribute('content');
        }
    } catch (e) {
        console.warn('Could not read branding from localStorage:', e);
    }
    
    // Build share message
    const propertyUrl = '<?= BASE_URL ?>/property/' + propertyId;
    const referralLink = referralCode ? '<?= BASE_URL ?>/register?ref=' + encodeURIComponent(referralCode) : '';
    
    let shareMessage = '🏡 ' + propertyTitle + '\n\n';
    shareMessage += '💰 Price: ₹' + propertyPrice.toLocaleString('en-IN') + '\n';
    shareMessage += '📍 Location: ' + propertyLocation + '\n\n';
    shareMessage += '🏡 View Property: ' + propertyUrl + '\n';
    if (referralLink) {
        shareMessage += '🔗 Register with my referral: ' + referralLink + '\n';
    }
    shareMessage += '\n📞 Contact: ' + '<?= addslashes($phoneDisplay) ?>' + '\n';
    shareMessage += '🌐 ' + '<?= BASE_URL ?>';
    
    // Generate WhatsApp share link
    const waUrl = 'https://wa.me/?text=' + encodeURIComponent(shareMessage);
    const smsUrl = 'sms:?body=' + encodeURIComponent(shareMessage);
    const emailUrl = 'mailto:?subject=' + encodeURIComponent('Property: ' + propertyTitle) + '&body=' + encodeURIComponent(shareMessage);
    const callUrl = 'tel:<?= addslashes($phoneRaw) ?>';
    const fbUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(propertyUrl);
    const instaUrl = 'https://www.instagram.com/';
    const copyUrl = propertyUrl;

    // Create share modal
    const modalHtml = `
        <div class="modal fade" id="sharePropertyModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content glass-card" style="border: 1px solid rgba(250,204,21,0.3);">
                    <div class="modal-header bg-royal-900 text-white border-0" style="border-radius: 12px 12px 0 0;">
                        <h5 class="modal-title"><i class="fas fa-share-alt me-2"></i>Share Property</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <img src="${propertyImage || '<?= BASE_URL ?>/assets/images/placeholder/property.svg'}" class="img-fluid rounded" alt="${propertyTitle}" style="max-height: 250px; object-fit: cover;">
                            </div>
                            <div class="col-md-7">
                                <h5 class="text-primary fw-bold">${propertyTitle}</h5>
                                <p class="text-muted small mb-1"><i class="bi bi-map-marker-alt me-1"></i>${propertyLocation}</p>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="badge bg-info">${propertyType || 'Property'}</span>
                                    <span class="badge bg-warning text-dark">ID: ${propertyId}</span>
                                </div>
                                <h5 class="text-success fw-bold">₹${propertyPrice.toLocaleString('en-IN')}</h5>
                            </div>
                        </div>
                        <hr class="border-secondary">
                        <h6 class="fw-bold mb-3"><i class="fas fa-share-alt me-2"></i>Share Options</h6>
                        <div class="d-grid gap-2">
                            <a href="${waUrl}" class="btn btn-success btn-lg d-flex align-items-center justify-content-center gap-2" target="_blank" rel="noopener">
                                <i class="fab fa-whatsapp text-white me-2"></i> WhatsApp
                            </a>
                            <a href="sms:?body=${encodeURIComponent(shareMessage)}" class="btn btn-outline-success w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-chat-dots me-2"></i> SMS
                            </a>
                            <a href="mailto:?subject=${encodeURIComponent('Property: ' + propertyTitle)}&body=${encodeURIComponent(shareMessage)}" class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-envelope me-2"></i> Email
                            </a>
                            <a href="tel:<?= addslashes($phoneRaw) ?>" class="btn btn-outline-dark w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-telephone me-2"></i> Call
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(propertyUrl)}" target="_blank" class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="fab fa-facebook me-2"></i> Facebook
                            </a>
                            <a href="https://www.instagram.com/" target="_blank" class="btn btn-outline-dark w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="fab fa-instagram me-2"></i> Instagram
                            </a>
                            <button class="btn btn-outline-info w-100 d-flex align-items-center justify-content-center gap-2" onclick="navigator.clipboard.writeText('${copyUrl.replace(/'/g, "\\'")}').then(() => { alert('Link copied!'); }); event.preventDefault();">
                                <i class="bi bi-link-45deg me-2"></i> Copy Link
                            </button>
                        </div>
                        <hr>
                        <div class="text-center">
                            <img id="qrCodeImg" src="" alt="QR Code" style="max-width: 180px;">
                            <p class="text-muted small mt-2">Scan to open on mobile</p>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Inject modal into body
    const modalContainer = document.createElement('div');
    modalContainer.innerHTML = modalHtml;
    document.body.appendChild(modalContainer.firstElementChild);
    
    const modal = new bootstrap.Modal(document.getElementById('sharePropertyModal'));
    modal.show();
    
    // Generate QR code after modal is shown
    document.getElementById('sharePropertyModal').addEventListener('shown.bs.modal', function() {
        const qrText = '<?= BASE_URL ?>/property/' + propertyId;
        const qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(qrText);
        document.getElementById('qrCodeImg').src = qrApiUrl;
    });
    
    // Clean up modal on hide
    document.getElementById('sharePropertyModal').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
    
    modal.show();
}
</script>
