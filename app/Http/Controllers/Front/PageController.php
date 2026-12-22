<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Core\Middleware\TenantContext;

/**
 * PageController (Facade)
 * Delegates to focused sub-controllers
 */
class PageController extends BaseController
{
    use TenantAwareTrait;

    // Sub-controller instances
    private \App\Http\Controllers\Front\HomePageController $homePageController;
    private \App\Http\Controllers\Front\PropertyPageController $propertyPageController;
    private \App\Http\Controllers\Front\ContentPageController $contentPageController;
    private \App\Http\Controllers\Front\ToolsPageController $toolsPageController;
    private \App\Http\Controllers\Front\ContactCareerPageController $contactCareerPageController;
    private \App\Http\Controllers\Front\LegalFinancialSystemPageController $legalFinancialSystemPageController;
    private \App\Http\Controllers\Front\MobileSystemPageController $mobileSystemPageController;

    public function __construct()
    {
        parent::__construct();

        // Initialize sub-controllers
        $this->homePageController             = new \App\Http\Controllers\Front\HomePageController();
        $this->propertyPageController         = new \App\Http\Controllers\Front\PropertyPageController();
        $this->contentPageController          = new \App\Http\Controllers\Front\ContentPageController();
        $this->toolsPageController            = new \App\Http\Controllers\Front\ToolsPageController();
        $this->contactCareerPageController    = new \App\Http\Controllers\Front\ContactCareerPageController();
        $this->legalFinancialSystemPageController = new \App\Http\Controllers\Front\LegalFinancialSystemPageController();
        $this->mobileSystemPageController     = new \App\Http\Controllers\Front\MobileSystemPageController();
    }

    // CSRF: inherited BaseController gate. All POST forms served by this
    // controller (inquiry, builder registration, reviews, tenant signup)
    // send tokens; tenantSignup() initializes the session token below.

    /* ============================================================
       HOME & CORE PAGES (delegates to HomePageController)
       ============================================================ */

    public function home()
    {
        return $this->homePageController->home();
    }

    public function threeDTour()
    {
        return $this->homePageController->threeDTour();
    }

    public function about()
    {
        return $this->homePageController->about();
    }

    public function testimonials()
    {
        return $this->homePageController->testimonials();
    }

    public function team()
    {
        return $this->homePageController->team();
    }

    public function gallery()
    {
        return $this->homePageController->gallery();
    }

    public function thankYou()
    {
        return $this->homePageController->thankYou();
    }

    public function comingSoon()
    {
        return $this->homePageController->comingSoon();
    }

    public function vastu()
    {
        return $this->homePageController->vastu();
    }

    public function companyProjects()
    {
        return $this->homePageController->companyProjects();
    }

    /* ============================================================
       PROPERTY PAGES (delegates to PropertyPageController)
       ============================================================ */

    public function properties()
    {
        return $this->propertyPageController->properties();
    }

    public function plots()
    {
        return $this->propertyPageController->plots();
    }

    public function colonyPlots($slug)
    {
        return $this->propertyPageController->colonyPlots($slug);
    }

    public function propertyDetails($id = null)
    {
        return $this->propertyPageController->propertyDetails($id);
    }

    public function buyProperty()
    {
        return $this->propertyPageController->buyProperty();
    }

    public function sellProperty()
    {
        return $this->propertyPageController->sellProperty();
    }

    public function rentProperty()
    {
        return $this->propertyPageController->rentProperty();
    }

    public function investProperty()
    {
        return $this->propertyPageController->investProperty();
    }

    public function listProperty()
    {
        return $this->propertyPageController->listProperty();
    }

    public function handlePropertyListing()
    {
        return $this->propertyPageController->handlePropertyListing();
    }

    public function propertyInterest()
    {
        return $this->propertyPageController->propertyInterest();
    }

    public function propertyInquiry()
    {
        return $this->propertyPageController->propertyInquiry();
    }

    public function inquiry()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $subject = trim($_POST['subject'] ?? '');
            $message = trim($_POST['message'] ?? '');
            $termsConsent = isset($_POST['terms_consent']);

            $errors = [];
            if (empty($name)) $errors[] = 'Name is required';
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
            if (empty($phone)) $errors[] = 'Phone is required';
            if (empty($subject)) $errors[] = 'Subject is required';
            if (empty($message)) $errors[] = 'Message is required';
            if (!isset($_POST['terms_consent'])) $errors[] = 'You must accept the terms and policies';

            if (!empty($errors)) {
                $_SESSION['errors'] = $errors;
                $_SESSION['old_input'] = $_POST;
                $this->redirect(BASE_URL . '/inquiry');
                return;
            }

            try {
                $db = \App\Core\Database::getInstance();
                $stmt = $db->prepare("
                    INSERT INTO inquiries (name, email, phone, subject, message, status, tenant_id, created_at)
                    VALUES (?, ?, ?, ?, ?, 'new', ?, NOW())
                ");
                // NOTE (S449): inquiries.tenant_id is NOT NULL DEFAULT 1, but
                // this used to bind NULL whenever the visitor was on the
                // default tenant -> "Column 'tenant_id' cannot be null"
                // (1048), so the PUBLIC lead form failed for every visitor.
                $tid = (int)$this->tenantId();
                $stmt->execute([
                    $name, $email, $phone, $subject, $message,
                    $tid > 1 ? $tid : 1
                ]);

                $inquiryId = (int)$db->lastInsertId();

                // Dispatch notification for Admin & Sales team
                try {
                    $notifService = new \App\Services\NotificationService($db);
                    $notifService->notify(
                        'inquiry',
                        "New website inquiry from {$name} ({$phone}): " . (strlen($message) > 80 ? substr($message, 0, 80) . '...' : $message),
                        null,
                        "/admin/inquiries/view/{$inquiryId}",
                        "New Website Inquiry: {$name}"
                    );
                    \App\Core\Cache::delete('admin_notify_inquiries_pending');
                    \App\Core\Cache::delete('admin_notify_inquiries_today');
                } catch (\Throwable $ne) {
                    error_log('Inquiry notification error: ' . $ne->getMessage());
                }

                $_SESSION['success'] = 'Your inquiry has been submitted successfully! We will get back to you soon.';
            } catch (\Throwable $e) {
                error_log('Inquiry submission error: ' . $e->getMessage());
                $_SESSION['errors'] = ['Something went wrong. Please try again.'];
            }

            $this->redirect(BASE_URL . '/inquiry');
            return;
        }

        $this->render('pages/inquiry', [
            'page_title' => 'Contact Us - APS Dream Home',
            'page_description' => 'Contact us for property inquiries and support',
            'current_page' => 'inquiry'
        ]);
    }

    public function getFeaturedProperties()
    {
        return $this->propertyPageController->getFeaturedProperties();
    }

    public function plotsAvailability()
    {
        return $this->propertyPageController->plotsAvailability();
    }

    public function plotMap()
    {
        return $this->propertyPageController->plotMap();
    }

    public function plotConverter()
    {
        return $this->propertyPageController->plotConverter();
    }

    public function plotSizeConverter()
    {
        return $this->propertyPageController->plotSizeConverter();
    }

    public function resell()
    {
        return $this->propertyPageController->resell();
    }

    public function plot()
    {
        return $this->propertyPageController->plot();
    }

    public function resellProperties()
    {
        return $this->propertyPageController->resellProperties();
    }

    public function featuredProperties()
    {
        return $this->propertyPageController->featuredProperties();
    }

    public function colonies()
    {
        return $this->propertyPageController->colonies();
    }

    public function projects()
    {
        return $this->propertyPageController->projects();
    }

    /* ============================================================
       CONTENT PAGES (delegates to ContentPageController)
       ============================================================ */

    public function blog()
    {
        return $this->contentPageController->blog();
    }

    public function blogPost($slug = null)
    {
        return $this->contentPageController->blogPost($slug);
    }

    public function news()
    {
        return $this->contentPageController->news();
    }

    public function reviews()
    {
        return $this->contentPageController->reviews();
    }

    public function documents()
    {
        return $this->contentPageController->documents();
    }

    public function downloadDocument($id)
    {
        return $this->contentPageController->downloadDocument($id);
    }

    public function constructionServices()
    {
        return $this->contentPageController->constructionServices();
    }

    public function interiorDesign()
    {
        return $this->contentPageController->interiorDesign();
    }

    public function galleryProject($projectId = null)
    {
        return $this->contentPageController->galleryProject($projectId);
    }

    public function documentGallery()
    {
        return $this->contentPageController->documentGallery();
    }

    public function downloads()
    {
        return $this->contentPageController->downloads();
    }

    public function faqs()
    {
        return $this->contentPageController->faqs();
    }

    public function faq()
    {
        return $this->contentPageController->faqs();
    }

    public function systemLogSecurityEvent()
    {
        return $this->contentPageController->systemLogSecurityEvent();
    }

    public function systemLaunchSystem()
    {
        return $this->contentPageController->systemLaunchSystem();
    }

    public function systemKycUpload()
    {
        return $this->contentPageController->systemKycUpload();
    }

    /* ============================================================
       TOOLS PAGES (delegates to ToolsPageController)
       ============================================================ */

    public function emiCalculator()
    {
        return $this->toolsPageController->emiCalculator();
    }

    public function stampDutyCalculator()
    {
        return $this->toolsPageController->stampDutyCalculator();
    }

    public function constructionCostEstimator()
    {
        return $this->toolsPageController->constructionCostEstimator();
    }

    public function rentalYieldCalculator()
    {
        return $this->toolsPageController->rentalYieldCalculator();
    }

    public function rentVsBuyCalculator()
    {
        return $this->toolsPageController->rentVsBuyCalculator();
    }

    public function propertyTaxCalculator()
    {
        return $this->toolsPageController->propertyTaxCalculator();
    }

    public function sipVsRealEstateCalculator()
    {
        return $this->toolsPageController->sipVsRealEstateCalculator();
    }

    public function gstCalculator()
    {
        return $this->toolsPageController->gstCalculator();
    }

    public function capitalGainsCalculator()
    {
        return $this->toolsPageController->capitalGainsCalculator();
    }

    public function propertyValuation()
    {
        return $this->toolsPageController->propertyValuation();
    }

    public function neighborhoodAnalysis()
    {
        return $this->toolsPageController->neighborhoodAnalysis();
    }

    public function virtualTour()
    {
        return $this->toolsPageController->virtualTour();
    }

    public function reraLookup()
    {
        return $this->toolsPageController->reraLookup();
    }

    public function titleProtection()
    {
        return $this->toolsPageController->titleProtection();
    }

    public function propertyVerification()
    {
        return $this->toolsPageController->propertyVerification();
    }

    public function insurance()
    {
        return $this->toolsPageController->insurance();
    }

    public function nachMandate()
    {
        return $this->toolsPageController->nachMandate();
    }

    public function agreements()
    {
        return $this->toolsPageController->agreements();
    }

    public function howItWorks()
    {
        return $this->toolsPageController->howItWorks();
    }

    /* ============================================================
       CONTACT & CAREER PAGES (delegates to ContactCareerPageController)
       ============================================================ */

    public function contact()
    {
        return $this->contactCareerPageController->contact();
    }

    public function serviceInterest()
    {
        return $this->contactCareerPageController->serviceInterest();
    }

    public function careers()
    {
        return $this->contactCareerPageController->careers();
    }

    public function careerApply()
    {
        return $this->contactCareerPageController->careerApply();
    }

    public function submitCareerApplication()
    {
        return $this->contactCareerPageController->submitCareerApplication();
    }

    public function careerJobs()
    {
        return $this->contactCareerPageController->careerJobs();
    }

    public function careerJobDetails($id = null)
    {
        return $this->contactCareerPageController->careerJobDetails($id);
    }

    /* ============================================================
       LEGAL, FINANCIAL, SYSTEM PAGES (delegates to LegalFinancialSystemPageController)
       ============================================================ */

    public function terms()
    {
        return $this->legalFinancialSystemPageController->terms();
    }

    public function privacy()
    {
        return $this->legalFinancialSystemPageController->privacy();
    }

    public function disclaimer()
    {
        return $this->legalFinancialSystemPageController->disclaimer();
    }

    public function cancellationPolicy()
    {
        return $this->legalFinancialSystemPageController->cancellationPolicy();
    }

    public function refundPolicy()
    {
        return $this->legalFinancialSystemPageController->refundPolicy();
    }

    public function legalTermsConditions()
    {
        return $this->legalFinancialSystemPageController->legalTermsConditions();
    }

    public function legalDocuments()
    {
        return $this->legalFinancialSystemPageController->legalDocuments();
    }

    public function financialServices()
    {
        return $this->legalFinancialSystemPageController->financialServices();
    }

    public function financialContact()
    {
        return $this->legalFinancialSystemPageController->financialContact();
    }

    public function bank()
    {
        return $this->legalFinancialSystemPageController->bank();
    }

    public function sitemap()
    {
        return $this->legalFinancialSystemPageController->sitemap();
    }

    /* ============================================================
       MOBILE & SYSTEM PAGES (delegates to MobileSystemPageController)
       ============================================================ */

    public function mobileApp()
    {
        return $this->mobileSystemPageController->mobileApp();
    }

    public function createMobileApp()
    {
        return $this->mobileSystemPageController->createMobileApp();
    }

    public function opportunity()
    {
        $viewPath = APP_PATH . '/views/pages/opportunity.php';
        if (file_exists($viewPath)) {
            $this->render('pages/opportunity', [
                'page_title' => 'Opportunity - APS Dream Home',
                'page_description' => 'Explore career and business opportunities with APS Dream Home.',
            ]);
        } else {
            $this->redirect(BASE_URL);
        }
    }
public function becomeAssociate()
    {
        $isLoggedIn = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'associate';
        $loggedInReferralCode = $isLoggedIn ? ($_SESSION['referral_code'] ?? null) : null;
        if ($isLoggedIn && empty($loggedInReferralCode) && !empty($_SESSION['user_id'])) {
            try {
                $db = \App\Core\Database\Database::getInstance()->getConnection();
                $stmt = $db->prepare("SELECT referral_code FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([(int)$_SESSION['user_id']]);
                $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                $loggedInReferralCode = $row['referral_code'] ?? null;
            } catch (\Throwable $e) {
                error_log('PageController::becomeAssociate referral lookup failed: ' . $e->getMessage());
            }
        }
        $companyCode = getenv('COMPANY_REFERRAL_CODE') ?: 'APSREF';
        $referral_code = trim($_GET['ref'] ?? '') ?: ($loggedInReferralCode ?: $companyCode);

        $this->render('pages/become_associate', [
            'page_title' => __('assoc_page_title'),
            'page_description' => __('assoc_page_desc', [], 'Become an Associate - APS Dream Home'),
            'current_page' => 'become_associate',
            'isLoggedIn' => $isLoggedIn,
            'loggedInReferralCode' => $loggedInReferralCode,
            'referral_code' => $referral_code,
            'companyCode' => $companyCode,
        ]);
    }
    /* ============================================================
       MISCELLANEOUS PUBLIC PAGES
       ============================================================ */

    public function builderRegistration()
    {
        $viewPath = APP_PATH . '/views/pages/builder_registration.php';
        if (file_exists($viewPath)) {
            $this->render('pages/builder_registration', [
                'page_title' => 'Builder Registration - APS Dream Home',
                'page_description' => 'Register as a builder with APS Dream Home.',
            ]);
        } else {
            $this->redirect(BASE_URL);
        }
    }

    public function navigation()
    {
        $this->render('pages/navigation', [
            'page_title' => __('nav_page_title', 'Navigation - APS Dream Homes'),
            'page_description' => __('nav_page_desc', 'Navigate through all pages of APS Dream Homes website'),
            'current_page' => 'navigation'
        ]);
    }

    public function underConstruction()
    {
        $viewPath = APP_PATH . '/views/pages/under_construction.php';
        if (file_exists($viewPath)) {
            $base = defined('BASE_URL') ? BASE_URL : '/apsdreamhome';
            extract(['base' => $base], EXTR_SKIP);
            include $viewPath;
        } else {
            $this->redirect(BASE_URL);
        }
    }

    public function customerReviews()
    {
        $viewPath = APP_PATH . '/views/pages/customer_reviews.php';
        if (!file_exists($viewPath)) {
            $this->redirect(BASE_URL);
            return;
        }

        // Real reviews from the live property_reviews table (approved only).
        // Never fabricate counts - an empty desk renders an honest empty state.
        $reviews = [];
        $stats = ['total' => 0, 'avg' => 0, 'happy' => 0];
        try {
            $db = \App\Core\Database\Database::getInstance();
            $tid = \App\Core\Middleware\TenantContext::getId();
            $tidSql = $tid > 1 ? " AND pr.tenant_id = ?" : "";
            $tidParams = $tid > 1 ? [$tid] : [];
            $rows = $db->fetchAll(
                "SELECT pr.id, pr.rating, pr.review_text AS text, pr.helpful_count, pr.created_at,\n"
                . "       COALESCE(u.name, 'Anonymous') AS name,\n"
                . "       COALESCE(p.title, 'APS Dream Home') AS property,\n"
                . "       pr.anonymous\n"
                . "FROM property_reviews pr\n"
                . "LEFT JOIN users u ON u.id = pr.customer_id\n"
                . "LEFT JOIN properties p ON p.id = pr.property_id\n"
                . "WHERE pr.status = 'approved'" . $tidSql . "\n"
                . "ORDER BY pr.created_at DESC",
                $tidParams
            ) ?: [];
            foreach ($rows as $r) {
                $r['name'] = !empty($r['anonymous']) ? 'Verified Buyer' : ($r['name'] ?? 'Anonymous');
                $reviews[] = $r;
            }
            $s = $db->fetchOne(
                "SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS avg_rating,\n"
                . "       SUM(CASE WHEN rating >= 4 THEN 1 ELSE 0 END) AS happy\n"
                . "FROM property_reviews\n"
                . "WHERE status = 'approved'" . ($tid > 1 ? " AND tenant_id = ?" : ""),
                $tid > 1 ? [$tid] : []
            );
            $stats = [
                'total' => (int)($s['total'] ?? 0),
                'avg' => round((float)($s['avg_rating'] ?? 0), 1),
                'happy' => (int)($s['happy'] ?? 0),
            ];
        } catch (\Throwable $e) {
            error_log('customerReviews error: ' . $e->getMessage());
        }

        $satisfaction = $stats['total'] > 0 ? (int)round(($stats['happy'] / $stats['total']) * 100) : 0;
        $this->render('pages/customer_reviews', [
            'page_title' => 'Customer Reviews - APS Dream Home',
            'page_description' => 'Read what our customers say about APS Dream Home.',
            'reviews' => $reviews,
            'avg_rating' => $stats['avg'],
            'total_reviews' => $stats['total'],
            'happy_users' => $stats['total'],
            'satisfaction' => $satisfaction,
        ]);
    }

    public function analytics()
    {
        $this->render('pages/analytics', [
            'page_title' => __('analytics_title', [], 'Analytics - APS Dream Home'),
            'page_description' => __('analytics_desc', [], 'Analytics Dashboard - APS Dream Home'),
            'current_page' => 'analytics'
        ]);
    }

    public function pricing()
    {
        // Route retired: no longer a SaaS plans page (would confuse plot buyers).
        $this->redirect(BASE_URL . '/colonies');
    }

    public function offers()
    {
        $festivalService = new \App\Services\FestivalOfferService();
        $offers = $festivalService->getActiveCustomerOffers();

        $this->render('pages/offers', [
            'page_title'       => 'त्योहार व विशेष ऑफर्स — Special Festival Booking Offers | APS Dream Home',
            'page_description' => 'Explore current festival discounts, plot booking concessions, promo codes, and special gifts on your dream property.',
            'offers'           => $offers,
            'current_page'     => 'offers',
        ]);
    }

    /* ============================================================
       LANGUAGE SWITCHER
       ============================================================ */

    public function setLanguage($lang = '')
    {
        $allowed = ['en', 'hi'];
        $lang = strtolower(trim($lang));

        if (!in_array($lang, $allowed, true)) {
            $lang = 'en';
        }

        $_SESSION['locale'] = $lang;

        $referer = $_SERVER['HTTP_REFERER'] ?? BASE_URL;
        if (!filter_var($referer, FILTER_VALIDATE_URL)) {
            $referer = BASE_URL;
        }

        $this->redirect($referer);
    }

    /* ============================================================
       LEGACY METHODS - Kept for backward compatibility
       ============================================================ */

    protected function loadPageContent(string $slug): array
    {
        $pageTitle = '';
        $pageContent = '';
        try {
            $stmt = $this->db->prepare("SELECT title, content FROM pages WHERE slug = ? AND status = 'published' LIMIT 1");
            $stmt->execute([$slug]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                $pageTitle = $row['title'];
                $pageContent = $row['content'];
            }
        } catch (\Throwable $e) {
            error_log('PageController loadPageContent: ' . $e->getMessage());
        }
        return [$pageTitle, $pageContent];
    }

    public function newsView($id) {
        try {
            $id = (int)$id;
            $stmt = $this->db->prepare("SELECT * FROM blog_posts WHERE id = ? AND status = 'published' LIMIT 1");
            $stmt->execute([$id]);
            $post = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$post) { header('Location: ' . BASE_URL . '/news'); exit; }
            $this->render('pages/news_detail', ['post' => $post]);
        } catch (\Throwable $e) {
            error_log('PageController newsView: ' . $e->getMessage());
            header('Location: ' . BASE_URL . '/news'); exit;
        }
    }

    public function userPropertyDetail($id) {
        $base = defined('BASE_URL') ? BASE_URL : '/apsdreamhome';
        try {
            $id = (int)$id;
            // MERGED 2026-12-05: user_properties is the single owner-listing table
            // (resell_properties merged into it). Its lifecycle statuses are
            // pending/verified/approved/rejected/sold — the old status='active'
            // check matched NO row, so every approved listing redirected away.
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare("SELECT * FROM user_properties WHERE id = ? AND status IN ('verified','approved') AND (expires_at IS NULL OR expires_at > NOW()) AND tenant_id = ? LIMIT 1");
            $stmt->execute([$id, $tid > 0 ? $tid : 1]);
            $property = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$property) { header('Location: ' . $base . '/resell'); exit; }
            // Map user_properties fields onto the detail view's resell names.
            // user_properties.name is the POSTER's personal name (the
            // list-property form asks for "your name"), not a property
            // title — build the title from type + location and keep the
            // poster name only as owner_name.
            $meta = json_decode((string)($property['metadata'] ?? ''), true);
            $isAgriLand = is_array($meta) && (($meta['subtype'] ?? '') === 'agricultural_land');
            $typeLabel = $isAgriLand ? 'Agricultural Land' : ucfirst((string)($property['property_type'] ?? ''));
            $locLabel = trim((string)($property['location'] ?? ($property['city_name'] ?? '')));
            $property['title'] = ($typeLabel !== '' ? $typeLabel : 'Property') . ($locLabel !== '' ? ' in ' . $locLabel : '');
            $property['asking_price'] = $property['price'] ?? 0;
            $property['owner_name'] = $property['name'] ?? '';
            $property['owner_phone'] = $property['phone'] ?? '';
            $property['owner_email'] = $property['email'] ?? '';
            $imgs = [];
            if (!empty($property['image'])) { $imgs[] = $property['image']; }
            if (is_array($meta) && !empty($meta['images']) && is_array($meta['images'])) { $imgs = array_merge($imgs, $meta['images']); }
            $property['images'] = array_values(array_filter($imgs));
            if ($isAgriLand) {
                $property['property_type'] = 'Agricultural Land';
            }
            $this->render('pages/resell_property_detail', ['property' => $property]);
        } catch (\Throwable $e) {
            error_log('PageController userPropertyDetail: ' . $e->getMessage());
            header('Location: ' . $base . '/properties'); exit;
        }
    }
private function getPlans()
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY sort_order ASC");
            $stmt->execute();
            $plans = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            return $plans ?: [];
        } catch (\Throwable $e) {
            error_log('PageController::getPlans Error: ' . $e->getMessage());
            return [];
        }
    }

    public function saasHome()
    {
        $plans = $this->getPlans();
        
        $this->render('pages/saas_home', [
            'page_title' => 'APS CRM — All-in-One Business Platform',
            'page_description' => 'APS CRM & ERP - the engine behind APS Dream Home townships in Uttar Pradesh. CRM, ERP, Accounting, Legal, AI in one platform.',
            'plans' => $plans
        ]);
    }

    public function tenantSignup() {
        // Initialize session CSRF token for cold anonymous visits: the
        // view echoes $_SESSION['csrf_token'] and the POST is now
        // Base-gate validated (override removed).
        $this->getCsrfToken();
        $viewPath = APP_PATH . '/views/pages/tenant_signup.php';
        if (file_exists($viewPath)) {
            include $viewPath;
        } else {
            header('Location: ' . BASE_URL . '/pricing'); exit;
        }
    }

    public function aiChatbotPage()
    {
        return $this->toolsPageController->aiChatbotPage();
    }

    /* ============================================================
       PAGES WHOSE CHILD CONTROLLERS DELEGATE BACK HERE
       (AIController / ContactController / UserDashboardController
        all call parent::<method>() — these implementations were
        missing, so every one of those routes 500'd)
       ============================================================ */

    /**
     * WhatsApp chat landing page.
     * GET /whatsapp-chat
     */
    public function whatsappChat()
    {
        $this->render('pages/whatsapp_chat', [
            'page_title'      => 'WhatsApp Chat - APS Dream Home',
            'page_description' => 'Chat with our team on WhatsApp.',
            'extraHead'       => '',
        ]);
    }

    /**
     * AI property suggestions (personalised recommendations).
     * GET /user-ai-suggestions
     */
    public function userAiSuggestions()
    {
        $this->render('pages/user_ai_suggestions', [
            'page_title'      => 'AI Suggestions - APS Dream Home',
            'page_description' => 'Personalised property suggestions powered by AI.',
            'extraHead'       => '',
        ]);
    }

    /**
     * Schedule a meeting page.
     * GET /schedule-meeting
     */
    public function scheduleMeeting()
    {
        $this->render('pages/schedule_meeting', [
            'page_title'      => 'Schedule a Meeting - APS Dream Home',
            'page_description' => 'Book a meeting with our sales team.',
        ]);
    }

    /**
     * Handle the schedule-meeting form submit.
     * POST /schedule-meeting
     */
    public function handleScheduleMeeting()
    {
        $name    = trim((string)($_POST['name'] ?? ''));
        $email   = trim((string)($_POST['email'] ?? ''));
        $phone   = trim((string)($_POST['phone'] ?? ''));
        $date    = trim((string)($_POST['preferred_date'] ?? $_POST['date'] ?? ''));
        $time    = trim((string)($_POST['preferred_time'] ?? $_POST['time'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));

        if ($name === '' || ($email === '' && $phone === '')) {
            $_SESSION['error'] = 'Please provide your name and a contact detail.';
            $this->redirect(BASE_URL . '/schedule-meeting');
            return;
        }

        try {
            $db = \App\Core\Database\Database::getInstance();
            // NOTE: inquiries uses `type` (not inquiry_type) and has no
            // `source` column. `type` is ENUM(property,project,general) -
            // 'meeting' is not a valid value and made this insert fail.
            $postedBy = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            $db->insert('inquiries', [
                'tenant_id'    => \App\Core\Middleware\TenantContext::getId(),
                'name'         => $name,
                'email'        => $email,
                'phone'        => $phone,
                'subject'      => 'Meeting request',
                'message'      => trim('Meeting request - preferred: ' . ($date ?: '-') . ' ' . ($time ?: '-') . "\n" . $message),
                'type'         => 'general',
                'status'       => 'new',
                'is_read'      => 0,
                'priority'     => 'medium',
                'posted_by'    => $postedBy,
                'posted_by_type' => $postedBy !== null ? 'customer' : null,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
            $meetingInquiryId = (int)$db->lastInsertId();
            try {
                $notifService = new \App\Services\NotificationService($db);
                $notifService->notify('inquiry', "New meeting request from {$name} ({$phone}).", null, "/admin/inquiries/view/{$meetingInquiryId}", "New Meeting Request: {$name}");
                \App\Core\Cache::delete('admin_notify_inquiries_pending');
            } catch (\Throwable $ne) {
                error_log('[PageController::handleScheduleMeeting notify] ' . $ne->getMessage());
            }
            $_SESSION['success'] = 'Meeting request received. We will call you back shortly.';
        } catch (\Throwable $e) {
            error_log('[PageController::handleScheduleMeeting] ' . $e->getMessage());
            $_SESSION['error'] = 'Could not save your request. Please try again.';
        }

        $this->redirect(BASE_URL . '/schedule-meeting');
    }

    /**
     * User profile edit page.
     * GET|POST /user/edit-profile
     *
     * NOTE: pages/user/edit_profile.php is self-contained — it performs its own
     * profile/password handling and reads the `users` row itself. The
     * controller only needs to render it.
     */
    public function userEditProfile()
    {
        $uid = (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['auser'] ?? 0);
        if ($uid <= 0) {
            $this->redirect(BASE_URL . '/login');
            return;
        }

        $this->render('pages/user/edit_profile', [
            'page_title' => 'Edit Profile - APS Dream Home',
        ]);
    }

    /**
     * User investments page (UserDashboardController delegates here).
     * GET /user/investments
     */
    public function userInvestments()
    {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid <= 0) {
            $this->redirect(BASE_URL . '/login');
            return;
        }

        $db = \App\Core\Database\Database::getInstance();
        $investments = [];
        try {
            // NOTE: the table is `investments` (no `customer_investments`);
            // investment_plans exposes plan_name / expected_return_pct.
            $investments = $db->fetchAll(
                "SELECT ci.*, ip.plan_name, ip.expected_return_pct, ip.min_amount, ip.max_amount
                 FROM investments ci
                 LEFT JOIN investment_plans ip ON ip.id = ci.plan_id
                 WHERE ci.user_id = ? AND ci.tenant_id = ?
                 ORDER BY ci.id DESC",
                [$uid, \App\Core\Middleware\TenantContext::getId()]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[PageController::userInvestments] ' . $e->getMessage());
        }

        $this->render('pages/user/investments', [
            'page_title'   => 'My Investments - APS Dream Home',
            'investments'  => $investments,
            'extraHead'    => '',
        ]);
    }

    /**
     * Public SEO page: Vedic astrology & property guidance.
     * Renders the staged astrology view with live active colonies.
     */
    public function astrology()
    {
        $db = \App\Core\Database\Database::getInstance();
        $colonies = [];
        try {
            $colonies = $db->fetchAll(
                "SELECT name, slug, location, image_path, starting_price FROM colonies
                 WHERE is_active = 1 AND tenant_id = ?
                 ORDER BY name",
                [\App\Core\Middleware\TenantContext::getId()]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[PageController::astrology] ' . $e->getMessage());
        }
        $this->render('pages/astrology', [
            'page_title'       => 'Astrology & Property - APS Dream Home',
            'page_description' => 'Explore how Vedic astrology influences property selection and investment timing in Gorakhpur townships.',
            'colonies'         => $colonies,
        ]);
    }
}