<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use Exception;
use PDO;

/**
 * PropertyPageController
 * Property-related pages (properties, plots, property details, buy/sell/rent/invest, list property, property interest, inquiry, featured properties, plot map, plot converter, resell)
 */
class PropertyPageController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function properties()
    {
        $featured_properties = [];
        $total = 0;
        $totalPages = 1;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 12;
        $locations = [];

        // Filter form (pages/properties.php) — every control is honored here.
        // `properties.type` is free text (live data: land/commercial), so the
        // friendly UI options are mapped onto the stored vocabulary below.
        // Rentals have their own marketplace page at /rent.
        $q = trim((string)($_GET['q'] ?? ''));
        $type = strtolower(trim((string)($_GET['type'] ?? '')));
        $listing = strtolower(trim((string)($_GET['listing'] ?? '')));
        $location = trim((string)($_GET['location'] ?? ''));
        $sort = strtolower(trim((string)($_GET['sort'] ?? 'newest')));
        $bedrooms = (int)($_GET['bedrooms'] ?? 0);
        $bathrooms = (int)($_GET['bathrooms'] ?? 0);
        $furnished = strtolower(trim((string)($_GET['furnished'] ?? '')));
        $minPrice = trim((string)($_GET['min_price'] ?? ''));
        $maxPrice = trim((string)($_GET['max_price'] ?? ''));
        $areaMin = trim((string)($_GET['area_min'] ?? ''));
        $areaMax = trim((string)($_GET['area_max'] ?? ''));
        $priceChip = trim((string)($_GET['price'] ?? ''));
        // Home hero search sends `budget` (under_5l … above_50l) instead of min/max.
        $budget = strtolower(trim((string)($_GET['budget'] ?? '')));

        $where = ["p.status = 'active'", "p.deleted_at IS NULL"];
        $params = [];
        try {
            $tid = (int)TenantContext::getId();
            if ($tid > 1) { $where[] = "p.tenant_id = ?"; $params[] = $tid; }
        } catch (\Throwable $e) { /* tenant context optional on public pages */ }
        if ($q !== '') {
            $where[] = "(p.title LIKE ? OR p.location LIKE ? OR p.city LIKE ?)";
            $params[] = "%{$q}%"; $params[] = "%{$q}%"; $params[] = "%{$q}%";
        }
        if (in_array($type, ['plot', 'house', 'flat', 'shop', 'farmhouse', 'villa', 'land', 'commercial', 'residential'], true)) {
            // Map friendly UI options onto the stored free-text vocabulary
            // (live data: `land` for plots, `commercial` for shops/offices).
            $typeGroups = [
                'plot' => ['land', 'plot', 'residential plot'],
                'land' => ['land', 'plot', 'residential plot'],
                'house' => ['house', 'residential', 'villa', 'flat', 'apartment'],
                'flat' => ['flat', 'apartment', 'residential'],
                'villa' => ['villa', 'house', 'residential'],
                'shop' => ['commercial', 'shop', 'office'],
                'commercial' => ['commercial', 'shop', 'office'],
                'farmhouse' => ['farmhouse', 'agricultural'],
                // Home hero's "Residential" option: plots are residential plots too.
                'residential' => ['land', 'plot', 'residential plot', 'house', 'residential', 'flat', 'apartment', 'villa'],
            ];
            // Every allowed $type above is a key of $typeGroups.
            $tokens = $typeGroups[$type];
            $where[] = 'LOWER(p.type) IN (' . implode(',', array_fill(0, count($tokens), '?')) . ')';
            foreach ($tokens as $token) { $params[] = $token; }
        }
        // Rentals have their own marketplace at /rent (user_properties + desk listings).
        if ($listing === 'rent') {
            $this->redirect('/rent');
            return;
        }
        if ($location === 'Other') {
            // Home hero's "Other" option = any city outside the curated list.
            $knownCities = ['Gorakhpur', 'Lucknow', 'Kushinagar', 'Varanasi', 'Ayodhya'];
            $placeholders = implode(',', array_fill(0, count($knownCities), '?'));
            $where[] = "(p.city IS NULL OR p.city NOT IN ({$placeholders}))";
            foreach ($knownCities as $city) { $params[] = $city; }
        } elseif ($location !== '') {
            $where[] = "p.city = ?";
            $params[] = $location;
        }
        if ($bedrooms > 0) { $where[] = "p.bedrooms >= ?"; $params[] = $bedrooms; }
        if ($bathrooms > 0) { $where[] = "p.bathrooms >= ?"; $params[] = $bathrooms; }
        if ($furnished !== '') {
            // No dedicated column: `features` is free text from the listing form.
            $furnishedMap = [
                'unfurnished' => '%unfurnished%',
                'semi-furnished' => '%semi%furnish%',
                'fully-furnished' => '%furnish%',
            ];
            if (isset($furnishedMap[$furnished])) {
                $where[] = "p.features LIKE ?";
                $params[] = $furnishedMap[$furnished];
            }
        }
        // Quick price chips from the nav/footer (?price=0-50 in lakh, ?price=100+).
        if ($priceChip !== '' && !is_numeric($minPrice) && !is_numeric($maxPrice) && preg_match('/^(\d+)(?:-(\d+))?(\+)?$/', $priceChip, $m)) {
            $minPrice = (string)((float)$m[1] * 100000);
            if (!empty($m[2])) { $maxPrice = (string)((float)$m[2] * 100000); }
        }
        // Home hero budget buckets (only when no explicit min/max/price chip).
        $budgetMaxExclusive = false;
        if ($budget !== '' && !is_numeric($minPrice) && !is_numeric($maxPrice)) {
            $budgetMap = [
                'under_5l' => [null, 500000],
                '5_10l' => [500000, 1000000],
                '10_20l' => [1000000, 2000000],
                '20_50l' => [2000000, 5000000],
                'above_50l' => [5000000, null],
            ];
            if (isset($budgetMap[$budget])) {
                [$bucketMin, $bucketMax] = $budgetMap[$budget];
                if ($bucketMin !== null) { $minPrice = (string)$bucketMin; }
                if ($bucketMax !== null) { $maxPrice = (string)$bucketMax; $budgetMaxExclusive = true; }
            }
        }
        if (is_numeric($minPrice)) { $where[] = "p.price >= ?"; $params[] = (float)$minPrice; }
        if (is_numeric($maxPrice)) { $where[] = 'p.price ' . ($budgetMaxExclusive ? '<' : '<=') . ' ?'; $params[] = (float)$maxPrice; }
        if (is_numeric($areaMin)) { $where[] = "p.area_sqft >= ?"; $params[] = (float)$areaMin; }
        if (is_numeric($areaMax)) { $where[] = "p.area_sqft <= ?"; $params[] = (float)$areaMax; }

        $sortMap = [
            'newest' => 'p.created_at DESC',
            'oldest' => 'p.created_at ASC',
            'price_low' => 'p.price ASC',
            'price_high' => 'p.price DESC',
            'area_large' => 'p.area_sqft DESC',
        ];
        $orderBy = $sortMap[$sort] ?? $sortMap['newest'];
        $whereSql = implode(' AND ', $where);

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM properties p WHERE {$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();
            $totalPages = max(1, (int)ceil($total / $perPage));
            $page = min($page, $totalPages);
            $offset = ($page - 1) * $perPage;

            $stmt = $this->db->prepare("
                SELECT p.*, pi.image_path as primary_image
                FROM properties p
                LEFT JOIN property_images pi ON pi.property_id = p.id AND pi.is_primary = 1
                WHERE {$whereSql}
                ORDER BY {$orderBy} LIMIT {$perPage} OFFSET {$offset}
            ");
            $stmt->execute($params);
            $allProperties = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            foreach ($allProperties as $prop) {
                $featured_properties[] = [
                    'id' => $prop['id'],
                    'title' => $prop['title'],
                    'location' => $prop['city'] . ', ' . ($prop['state'] ?? ''),
                    'city' => $prop['city'],
                    'price' => $prop['price'],
                    'slug' => $prop['slug'] ?? strtolower(str_replace(' ', '-', $prop['title'])),
                    'type' => ucfirst($prop['type'] ?? 'Residential'),
                    'status' => 'Available',
                    'total_area' => $prop['area_sqft'] ?? null,
                    'description' => $prop['description'] ?? null,
                    'image' => $prop['primary_image'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            error_log("Properties page error: " . $e->getMessage());
        }

        try {
            $locRows = $this->db->fetchAll("SELECT DISTINCT city AS loc FROM properties WHERE status = 'active' AND city IS NOT NULL AND city <> '' ORDER BY city");
            $locations = array_column($locRows ?: [], 'loc');
        } catch (\Throwable $e) { $locations = []; }

        // Verified owner/associate/agent listings live on the unified /resell page
        // (user_properties; resell merged in 2026-12-05) — surface their count here.
        $verifiedUserCount = 0;
        try {
            $tid = (int)TenantContext::getId();
            $row = $this->db->fetchOne("SELECT COUNT(*) AS c FROM user_properties WHERE tenant_id = ? AND status IN ('verified','approved')", [$tid > 0 ? $tid : 1]);
            $verifiedUserCount = (int)($row['c'] ?? 0);
        } catch (\Throwable $e) { /* banner is optional */ }

        $this->render('pages/properties', [
            'page_title' => 'Properties - APS Dream Home',
            'page_description' => 'Browse our premium properties for sale.',
            'properties' => $featured_properties,
            'total' => $total,
            'totalPages' => $totalPages,
            'page' => $page,
            'locations' => $locations,
            'verified_user_count' => $verifiedUserCount,
        ]);
    }

    public function plots()
    {
        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $colonies = $this->db->fetchAll("
            SELECT c.*, d.name as district_name, s.name as state_name,
                (SELECT COUNT(*) FROM plots p WHERE p.colony_id = c.id AND p.status = 'available'{$tidSql}) as available_plots
            FROM colonies c
            LEFT JOIN districts d ON c.district_id = d.id
            LEFT JOIN states s ON d.state_id = s.id
            WHERE c.is_active = 1
            ORDER BY c.name
        ", $params);

        $this->render('pages/plots', [
            'page_title' => 'Available Plots - APS Dream Home',
            'page_description' => 'Browse available residential and commercial plots for sale.',
            'colonies' => $colonies,
        ]);
    }

    public function colonyPlots($slug)
    {
        $colony = $this->db->fetchOne("
            SELECT c.*, d.name as district_name, s.name as state_name
            FROM colonies c
            LEFT JOIN districts d ON c.district_id = d.id
            LEFT JOIN states s ON d.state_id = s.id
            WHERE c.slug = ? AND c.is_active = 1
        ", [$slug]);

        if (!$colony) {
            $this->redirect('/plots');
            return;
        }

        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND p.tenant_id = ?" : "";
        $params = [$colony['id']];
        if ($tid > 1) $params[] = $tid;

        $plots = $this->db->fetchAll("
            SELECT p.*, c.name as colony_name
            FROM plots p
            JOIN colonies c ON p.colony_id = c.id
            WHERE p.colony_id = ? AND p.status = 'available'{$tidSql}
            ORDER BY p.plot_number
        ", $params) ?: [];

        $this->render('pages/colony_plots', [
            'page_title' => 'Plots in ' . $colony['name'] . ' - APS Dream Home',
            'page_description' => 'Available plots in ' . $colony['name'] . '.',
            'colony' => $colony,
            'plots' => $plots,
        ]);
    }

    public function propertyDetails($id = null)
    {
        $property = null;
        if ($id) {
            $property = $this->db->fetchOne("
                SELECT p.*, pi.image_path as image
                FROM properties p
                LEFT JOIN property_images pi ON pi.property_id = p.id AND pi.is_primary = 1
                WHERE p.id = ? AND p.status = 'active' AND p.deleted_at IS NULL LIMIT 1
            ", [$id]);
        }

        if (!$property) {
            $this->render('pages/404', [
                'page_title' => 'Property Not Found',
                'page_description' => 'The requested property could not be found.',
            ]);
            return;
        }

        // Get similar properties
        $similar = $this->db->fetchAll("
            SELECT p.*, pi.image_path as image
            FROM properties p
            LEFT JOIN property_images pi ON pi.property_id = p.id AND pi.is_primary = 1
            WHERE p.id != ? AND p.status = 'active' AND p.deleted_at IS NULL
           
            AND (p.city = ? OR p.type = ?)
            ORDER BY p.created_at DESC LIMIT 4
        ", [$property['id'], $property['city'], $property['type']]) ?: [];

        // Get recent testimonials
        $testimonials = [];
        try {
            $stmt = $this->db->prepare("SELECT * FROM testimonials WHERE status = 'approved' ORDER BY created_at DESC LIMIT 3");
            $stmt->execute();
            $testimonials = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            // fallback
        }

        $isWishlisted = false;
        $wishUserId = (int)($_SESSION['user_id'] ?? 0);
        if ($wishUserId > 0) {
            try {
                $wtid = (int)$this->tenantId();
                $wStmt = $this->db->prepare("SELECT id FROM wishlists WHERE user_id = ? AND property_id = ?" . ($wtid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1");
                $wStmt->execute($wtid > 1 ? [$wishUserId, (int)$property['id'], $wtid] : [$wishUserId, (int)$property['id']]);
                $isWishlisted = (bool)$wStmt->fetchColumn();
            } catch (\Throwable $e) { /* wishlist state is optional UI */ }
        }

        $this->render('properties/property_detail', [
            'page_title' => $property['title'] . ' - APS Dream Home',
            'page_description' => $property['description'] ?? 'View property details',
            'property' => $property,
            'similar_properties' => $similar,
            'testimonials' => $testimonials,
            'is_wishlisted' => $isWishlisted,
        ]);
    }

    /**
     * GET /user/wishlist — the logged-in customer's saved properties.
     */
    public function wishlistPage()
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        $items = [];
        try {
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare("
                SELECT p.*, pi.image_path AS image, w.created_at AS saved_at
                FROM wishlists w
                JOIN properties p ON p.id = w.property_id
                LEFT JOIN property_images pi ON pi.property_id = p.id AND pi.is_primary = 1
                WHERE w.user_id = ?" . ($tid > 1 ? " AND w.tenant_id = ?" : "") . "
                AND p.status = 'active' AND p.deleted_at IS NULL
                ORDER BY w.id DESC
            ");
            $stmt->execute($tid > 1 ? [$userId, $tid] : [$userId]);
            $items = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('PropertyPageController::wishlistPage: ' . $e->getMessage());
        }
        $this->layout = 'layouts/customer';
        $this->render('pages/user/wishlist', [
            'page_title' => 'My Wishlist - APS Dream Home',
            'page_description' => 'Properties you have saved',
            'items' => $items,
        ]);
    }

    /**
     * POST /user/wishlist/toggle — add/remove property from the logged-in
     * user's wishlist. This controller skips the global CSRF gate
     * (skipCsrfProtection), so the token is verified explicitly here.
     */
    public function toggleWishlist()
    {
        header('Content-Type: application/json');
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Please login to save wishlist']);
            exit;
        }
        $token = (string)($_POST['csrf_token'] ?? '');
        if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            exit;
        }
        $propertyId = (int)($_POST['property_id'] ?? 0);
        if ($propertyId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid property']);
            exit;
        }
        $tid = (int)$this->tenantId();
        $exStmt = $this->db->prepare("SELECT id FROM wishlists WHERE user_id = ? AND property_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1");
        $exStmt->execute($tid > 1 ? [$userId, $propertyId, $tid] : [$userId, $propertyId]);
        if ($exStmt->fetchColumn()) {
            $this->db->prepare("DELETE FROM wishlists WHERE user_id = ? AND property_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""))->execute($tid > 1 ? [$userId, $propertyId, $tid] : [$userId, $propertyId]);
            echo json_encode(['success' => true, 'wishlisted' => false]);
            exit;
        }
        $this->db->execute("INSERT INTO wishlists (user_id, property_id, tenant_id) VALUES (?, ?, ?)", [$userId, $propertyId, $tid > 0 ? $tid : 1]);
        echo json_encode(['success' => true, 'wishlisted' => true]);
        exit;
    }

    public function buyProperty()
    {
        $this->render('pages/buy', [
            'page_title' => 'Buy Property - APS Dream Home',
            'page_description' => 'Find your dream property to buy.',
        ]);
    }

    public function sellProperty()
    {
        $this->render('pages/sell', [
            'page_title' => 'Sell Property - APS Dream Home',
            'page_description' => 'Sell your property with confidence.',
        ]);
    }

    public function rentProperty()
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 12;
        $offset = ($page - 1) * $perPage;
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'location' => trim($_GET['location'] ?? ''),
            'type' => $_GET['type'] ?? '',
            'bedrooms' => (int)($_GET['bedrooms'] ?? 0),
            'min_price' => (int)($_GET['min_price'] ?? 0),
            'max_price' => (int)($_GET['max_price'] ?? 0),
            'furnished' => trim($_GET['furnished'] ?? ''),
        ];

        $directListings = [];

        try {
            $where = "WHERE listing_type = 'rent' AND status IN ('verified','approved')";
            $params = [];

            // Same tenant pattern as properties()/plots(): scope when a tenant
            // is resolved, never a hardcoded tenant id.
            $tid = (int)TenantContext::getId();
            if ($tid > 1) {
                $where .= " AND tenant_id = ?";
                $params[] = $tid;
            }

            if ($filters['q']) {
                $where .= " AND (name LIKE ? OR description LIKE ? OR location LIKE ?)";
                $q = "%{$filters['q']}%";
                $params = array_merge($params, [$q, $q, $q]);
            }
            if ($filters['location']) {
                $where .= " AND location LIKE ?";
                $params[] = "%{$filters['location']}%";
            }
            if ($filters['type']) {
                $where .= " AND property_type = ?";
                $params[] = $filters['type'];
            }
            if ($filters['bedrooms'] > 0) {
                $where .= " AND bedrooms >= ?";
                $params[] = $filters['bedrooms'];
            }
            if ($filters['min_price'] > 0) {
                $where .= " AND price >= ?";
                $params[] = $filters['min_price'];
            }
            if ($filters['max_price'] > 0) {
                $where .= " AND price <= ?";
                $params[] = $filters['max_price'];
            }
            if (in_array($filters['furnished'], ['unfurnished', 'semi-furnished', 'furnished'], true)) {
                $where .= " AND furnished = ?";
                $params[] = $filters['furnished'];
            }

            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM user_properties {$where}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $stmt = $this->db->prepare("SELECT * FROM user_properties {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}");
            $stmt->execute($params);
            $properties = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            // Stats cover every rental surface on this page: verified
            // user_properties rentals plus desk-approved direct listings.
            $statsSql = "SELECT COUNT(*) as total, MIN(price) as min_price, MAX(price) as max_price, AVG(price) as avg_price FROM (
                SELECT price FROM user_properties WHERE listing_type = 'rent' AND status IN ('verified','approved')" . ($tid > 1 ? " AND tenant_id = ?" : "") . "
                UNION ALL
                SELECT expected_rent AS price FROM rental_listings WHERE status = 'approved'" . ($tid > 1 ? " AND tenant_id = ?" : "") . "
            ) rent_union";
            $statsParams = $tid > 1 ? [$tid, $tid] : [];
            $statsStmt = $this->db->prepare($statsSql);
            $statsStmt->execute($statsParams);
            $stats = $statsStmt->fetch(\PDO::FETCH_ASSOC) ?: ['total' => 0, 'min_price' => 0, 'max_price' => 0, 'avg_price' => 0];

            // Desk-approved direct owner listings (rental_listings) have no
            // public surface of their own on this page without this section.
            $directSql = "SELECT id, title, city, property_type, area_sqft, expected_rent, description, created_at
                          FROM rental_listings
                          WHERE status = 'approved'";
            $directParams = [];
            if ($tid > 1) {
                $directSql .= " AND tenant_id = ?";
                $directParams[] = $tid;
            }
            $directSql .= " ORDER BY created_at DESC LIMIT 12";
            $directListings = $this->db->fetchAll($directSql, $directParams) ?: [];
        } catch (\Throwable $e) {
            error_log("rentProperty error: " . $e->getMessage());
            $total = 0;
            $properties = [];
            $stats = ['total' => 0, 'min_price' => 0, 'max_price' => 0, 'avg_price' => 0];
            $directListings = [];
        }

        $this->render('pages/rent', [
            'page_title' => 'Rent Property - APS Dream Home',
            'page_description' => 'Find properties to rent.',
            'properties' => $properties,
            'total' => $total,
            'page' => $page,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'stats' => $stats,
            'filters' => $filters,
            'direct_listings' => $directListings,
            'is_logged_in' => !empty($_SESSION['user_id']),
        ]);
    }

    /**
     * Public detail page for a desk-approved direct owner rental listing.
     * Only approved rows of the resolved tenant are visible; anything else
     * is a friendly 404 (never a stack trace, never owner PII).
     */
    public function rentalListingDetail($id)
    {
        $listing = $this->findApprovedRentalListing((int)$id);

        if (!$listing) {
            $this->renderError(
                'Rental listing not found',
                'This rental listing may have been removed, is awaiting desk verification, or is not available on this site.',
                404
            );
            return;
        }

        $this->render('pages/rent_listing_detail', [
            'page_title' => $listing['title'] . ' - Rent - APS Dream Home',
            'page_description' => mb_substr(trim((string)($listing['description'] ?? '')), 0, 160) ?: 'Rental property listing.',
            'listing' => $listing,
            'is_logged_in' => !empty($_SESSION['user_id']),
        ]);
    }

    /**
     * Enquiry POST for a direct owner rental listing. Logged-in customers
     * file a rental_enquiries row for the desk; anonymous visitors are
     * captured as a general `inquiries` lead instead of being lost.
     * CSRF is validated for both paths.
     */
    public function rentalListingEnquire($id)
    {
        $id = (int)$id;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/rent/listing/' . $id);
            return;
        }

        $this->validateCsrfOrFail();

        $listing = $this->findApprovedRentalListing($id);
        if (!$listing) {
            $this->setFlash('error', 'This rental listing is no longer available.');
            $this->redirect('/rent');
            return;
        }

        $message = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 500);

        if (empty($_SESSION['user_id'])) {
            // Anonymous visitor: no customer account, so the desk-tracked
            // rental_enquiries table (customer_id NOT NULL) cannot hold it.
            // File it as a normal inquiry lead with the listing reference.
            $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 255);
            $phone = mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 50);
            $email = mb_substr(trim((string)($_POST['email'] ?? '')), 0, 255);

            if ($name === '' || $phone === '') {
                $this->setFlash('error', 'Please enter your name and phone number.');
                $this->redirect('/rent/listing/' . $id);
                return;
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->setFlash('error', 'Please enter a valid email address (or leave it blank).');
                $this->redirect('/rent/listing/' . $id);
                return;
            }

            $rent = $listing['expected_rent'] !== null ? '₹' . number_format((float)$listing['expected_rent']) . '/month' : 'not stated';
            $subject = mb_substr('Rental enquiry: Listing #' . $id . ' - ' . (string)$listing['title'], 0, 255);
            $body = ($message !== '' ? $message . "\n\n" : '')
                . 'Listing #' . $id . ': ' . (string)$listing['title'] . "\n"
                . 'City: ' . (string)$listing['city'] . "\n"
                . 'Type: ' . (string)$listing['property_type'] . "\n"
                . 'Rent: ' . $rent . "\n"
                . 'Source: /rent/listing/' . $id;

            try {
                $tid = (int)TenantContext::getId();
                $this->db->execute(
                    "INSERT INTO inquiries (name, email, phone, subject, message, type, status, tenant_id, created_at)
                     VALUES (?, ?, ?, ?, ?, 'property', 'new', ?, NOW())",
                    [$name, $email, $phone, $subject, $body, $tid > 0 ? $tid : 1]
                );
                try {
                    $inqId = (int)$this->db->lastInsertId();
                    $notifService = new \App\Services\NotificationService($this->db);
                    $notifService->notify('inquiry', "New rental enquiry from {$name} ({$phone}) for listing #{$id}.", null, "/admin/inquiries/view/{$inqId}", "New Rental Enquiry: {$name}");
                    \App\Core\Cache::delete('admin_notify_inquiries_pending');
                } catch (\Throwable $ne) {
                    error_log('Rental enquiry notify error: ' . $ne->getMessage());
                }
                $this->setFlash('success', 'Enquiry sent. Our rental desk will contact you about this property.');
            } catch (\Throwable $e) {
                error_log('rentalListingEnquire (anonymous) error: ' . $e->getMessage());
                $this->setFlash('error', 'Could not submit the enquiry. Please try again.');
            }
            $this->redirect('/rent/listing/' . $id);
            return;
        }

        $notes = 'Listing #' . $id . ': ' . (string)$listing['title'];
        if ($message !== '') {
            $notes .= ' - ' . $message;
        }

        try {
            $this->db->insert('rental_enquiries', [
                'tenant_id' => (int)TenantContext::getId(),
                'customer_id' => (int)$_SESSION['user_id'],
                'city' => (string)$listing['city'],
                'property_type' => (string)$listing['property_type'],
                'budget_monthly' => $listing['expected_rent'] !== null ? (float)$listing['expected_rent'] : null,
                'preferred_from' => date('Y-m-d'),
                'notes' => $notes,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Enquiry sent. Our rental desk will contact you about this property.');
        } catch (\Throwable $e) {
            error_log('rentalListingEnquire error: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the enquiry. Please try again.');
        }

        $this->redirect('/rent/listing/' . $id);
    }

    /**
     * Load one approved direct rental listing, tenant-scoped.
     */
    private function findApprovedRentalListing(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        try {
            $tid = (int)TenantContext::getId();
            $sql = "SELECT id, title, city, property_type, area_sqft, expected_rent, description, created_at
                    FROM rental_listings
                    WHERE id = ? AND status = 'approved'";
            $params = [$id];
            if ($tid > 1) {
                $sql .= " AND tenant_id = ?";
                $params[] = $tid;
            }
            $sql .= " LIMIT 1";
            $row = $this->db->fetchOne($sql, $params);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('findApprovedRentalListing error: ' . $e->getMessage());
            return null;
        }
    }

    public function investProperty()
    {
        $this->render('pages/invest', [
            'page_title' => 'Invest in Property - APS Dream Home',
            'page_description' => 'Investment opportunities in real estate.',
        ]);
    }

    public function listProperty()
    {
        $this->render('pages/list_property', [
            'page_title' => 'List Your Property - APS Dream Home',
            'page_description' => 'List your property for sale or rent.',
        ]);
    }

    public function handlePropertyListing()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/list-property');
            return;
        }

        $isXhr = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

        $fail = function (string $msg, int $code = 422) use ($isXhr) {
            if ($isXhr) {
                $this->jsonResponse(['success' => false, 'message' => $msg], $code);
                return;
            }
            $_SESSION['error'] = $msg;
            $this->redirect('/list-property');
        };

        // This controller skips the global CSRF check (see toggleWishlist),
        // so verify the form token explicitly before touching owner identity.
        $token = (string)($_POST['csrf_token'] ?? '');
        if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
            $fail('Your session expired. Please refresh the page and try again.', 403);
            return;
        }

        // ---- Owner identity: customer(user_id) > associate/agent (resolve users.id) ----
        $ownerId = 0;
        $ownerRole = 'customer';
        if (!empty($_SESSION['user_id'])) {
            $ownerId = (int)$_SESSION['user_id'];
            $ownerRole = $_SESSION['role'] ?? 'customer';
        } else {
            $refAssocId = (int)($_SESSION['agent_id'] ?? $_SESSION['associate_id'] ?? 0);
            if ($refAssocId > 0) {
                try {
                    $row = $this->db->fetchOne("SELECT user_id FROM associates WHERE id = ? LIMIT 1", [$refAssocId]);
                    if ($row && !empty($row['user_id'])) {
                        $ownerId = (int)$row['user_id'];
                        $ownerRole = !empty($_SESSION['agent_id']) ? 'agent' : 'associate';
                    }
                } catch (\Throwable $e) { error_log('handlePropertyListing owner resolve failed: ' . $e->getMessage()); }
            }
        }
        if ($ownerId <= 0) {
            // Never authenticate by phone number alone: knowing a phone must
            // not log you in as that user, and never auto-create accounts with
            // predictable passwords. Guests register/login through the quick
            // register modal, which establishes a real session before submit.
            $fail('Please register or login to list your property.');
            return;
        }

        // ---- Inputs ----
        $listingType = strtolower(trim($_POST['listing_type'] ?? 'sell'));
        $propertyType = strtolower(trim($_POST['property_type'] ?? ''));
        $stateId = (int)($_POST['selected_state_id'] ?? $_POST['state_id'] ?? 0);
        $districtId = (int)($_POST['selected_district_id'] ?? 0);
        $district = trim($_POST['location'] ?? '');
        $city = trim($_POST['city'] ?? ($_POST['selected_city_name'] ?? ''));
        $pincode = preg_replace('/\D/', '', $_POST['pincode'] ?? '');
        $price = (float)preg_replace('/[^\d.]/', '', (string)($_POST['price'] ?? ''));
        $areaRaw = preg_replace('/[^\d.]/', '', (string)($_POST['area'] ?? ''));
        $area = $areaRaw === '' ? 0 : (int)round((float)$areaRaw);
        $name = trim($_POST['name'] ?? '');
        $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
        if (strlen($phone) === 12 && substr($phone, 0, 2) === '91') $phone = substr($phone, 2);
        if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);
        $email = trim($_POST['email'] ?? '');
        $description = trim(mb_substr($_POST['description'] ?? '', 0, 2000));
        $imageAlt = trim(mb_substr($_POST['image_alt_text'] ?? '', 0, 200));

        // ---- Validation ----
        if (!in_array($listingType, ['sell', 'rent', 'lease'], true)) $listingType = 'sell';
        // Khet/agricultural land: the user_properties enum has no 'agriculture'
        // value, so store it as 'land' with an agricultural subtype in metadata
        // (public listing/detail render the subtype label from there).
        $listingSubtype = '';
        if ($propertyType === 'agriculture') { $propertyType = 'land'; $listingSubtype = 'agricultural_land'; }
        $allowedTypes = ['plot', 'house', 'flat', 'shop', 'farmhouse', 'land', 'apartment', 'villa'];
        if (!in_array($propertyType, $allowedTypes, true)) { $fail('Please select a valid property type.'); return; }
        if ($stateId <= 0) { $fail('Please select your state.'); return; }
        if ($district === '') { $fail('Please select your district.'); return; }
        if ($price <= 0) { $fail('Please enter a valid price.'); return; }
        if ($area <= 0) { $fail('Please enter a valid area in sqft.'); return; }
        if ($name === '') { $fail('Please enter your name.'); return; }
        if (!preg_match('/^[6-9]\d{9}$/', $phone)) { $fail('Please enter a valid 10-digit mobile number.'); return; }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $fail('Please enter a valid email address.'); return; }
        if ($pincode !== '' && !preg_match('/^\d{6}$/', $pincode)) { $fail('Please enter a valid 6-digit pincode.'); return; }
        // Optional map pin (picker/GPS fills hidden latitude/longitude inputs)
        $latitude = null; $longitude = null;
        $latRaw = trim((string)($_POST['latitude'] ?? ''));
        $lngRaw = trim((string)($_POST['longitude'] ?? ''));
        if ($latRaw !== '' || $lngRaw !== '') {
            if (!is_numeric($latRaw) || !is_numeric($lngRaw)) { $fail('Location pin sahi nahi hai — map par dobara pin lagao.'); return; }
            $latitude = (float)$latRaw; $longitude = (float)$lngRaw;
            if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) { $fail('Location pin sahi nahi hai — map par dobara pin lagao.'); return; }
        }

        try {
            if (!$this->tenantEnforce('create_property')) {
                $fail('Your account is not authorized to list properties. Please contact support.');
                return;
            }
            $tenantId = $this->tenantId();

            // Owner email (keeps /user/properties email-match working even if a
            // different contact email was typed)
            $ownerEmail = '';
            try {
                $ownerRow = $this->db->fetchOne("SELECT email FROM users WHERE id = ? LIMIT 1", [$ownerId]);
                if ($ownerRow) $ownerEmail = $ownerRow['email'] ?? '';
            } catch (\Throwable $e) { /* non-fatal */ }

            // ---- Idempotency: same owner+phone+price+type within 15 min -> reuse ----
            try {
                $dup = $this->db->fetchOne(
                    "SELECT id FROM user_properties WHERE user_id = ? AND phone = ? AND price = ? AND property_type = ? AND listing_type = ? AND created_at >= (NOW() - INTERVAL 15 MINUTE) ORDER BY id DESC LIMIT 1",
                    [$ownerId, $phone, $price, $propertyType, $listingType]
                );
                if ($dup) {
                    $this->listingSuccess((int)$dup['id'], $ownerRole, $isXhr, true);
                    return;
                }
            } catch (\Throwable $e) { /* non-fatal */ }

            // ---- Photo upload ----
            // The form sends property_images[]; this used to check the
            // never-sent property_image field, so no photo ever saved.
            $imagePath = null;
            $imagePaths = [];
            if (!empty($_FILES['property_images']['tmp_name'])) {
                $imagePaths = $this->saveListingImages($_FILES['property_images']);
                // First image as main image
                $imagePath = $imagePaths[0] ?? null;
            }

            // ---- Location names for human-readable address ----
            // Validate FK ids up-front so a stale/unknown id becomes a friendly
            // message instead of a 1452 constraint failure.
            $stateName = '';
            try {
                $sRow = $this->db->fetchOne("SELECT name FROM states WHERE id = ? LIMIT 1", [$stateId]);
                if (!$sRow) { $fail('The selected state is invalid. Please re-select your location.'); return; }
                $stateName = $sRow['name'] ?? '';
            } catch (\Throwable $e) { $fail('Could not verify your location. Please try again.'); return; }
            if ($districtId > 0) {
                try {
                    $dRow = $this->db->fetchOne("SELECT id FROM districts WHERE id = ? AND state_id = ? LIMIT 1", [$districtId, $stateId]);
                    if (!$dRow) $districtId = 0; // stale id -> store district by name only
                } catch (\Throwable $e) { $districtId = 0; }
            }
            $addressParts = array_filter([$city !== '' ? $city : $district, $stateName]);
            if ($pincode !== '') $addressParts[] = $pincode;

            $desc = $description;
            if ($desc === '') {
                $desc = ucfirst($propertyType) . ' for ' . ucfirst($listingType) . ' in ' . implode(', ', $addressParts)
                    . ' | Area: ' . number_format($area) . ' sqft | Price: Rs.' . number_format($price);
            }

            $data = [
                'user_id' => $ownerId,
                'posted_by' => $ownerId,
                'posted_by_type' => in_array($ownerRole, ['associate', 'agent'], true) ? $ownerRole : 'customer',
                'name' => $name,
                'phone' => $phone,
                'email' => $email !== '' ? $email : ($ownerEmail !== '' ? $ownerEmail : null),
                'property_type' => $propertyType,
                'listing_type' => $listingType,
                'address' => implode(', ', $addressParts),
                'location' => $district,
                'city_name' => $city !== '' ? $city : $district,
                'state_id' => $stateId,
                'district_id' => $districtId > 0 ? $districtId : null,
                'pincode' => $pincode !== '' ? $pincode : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'area_sqft' => $area,
                'price' => $price,
                'price_type' => 'lakh',
                'description' => $desc,
                'image' => $imagePath,
                'metadata' => json_encode(['image_alt_text' => $imageAlt, 'source' => 'list_property_page', 'subtype' => $listingSubtype]),
                'status' => 'pending',
                'tenant_id' => $tenantId,
            ];
            // Drop nulls so strict-mode columns with defaults apply cleanly
            foreach ($data as $k => $v) { if ($v === null) unset($data[$k]); }

            $newId = (int)$this->db->insert('user_properties', $data);
            if ($newId <= 0) {
                $row = $this->db->fetchOne(
                    "SELECT id FROM user_properties WHERE user_id = ? AND phone = ? AND price = ? ORDER BY id DESC LIMIT 1",
                    [$ownerId, $phone, $price]
                );
                $newId = $row ? (int)$row['id'] : 0;
            }
            if ($newId <= 0) { $fail('Could not save your listing. Please try again.'); return; }

            // Save additional images to property_images table
            if (!empty($imagePaths)) {
                foreach ($imagePaths as $index => $path) {
                    try {
                        $this->db->insert('property_images', [
                            'property_id' => $newId,
                            'image_path' => $path,
                            'image_type' => 'gallery',
                            'is_primary' => ($index === 0 ? 1 : 0),
                            'sort_order' => $index,
                            'is_active' => 1,
                            'tenant_id' => $tenantId,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                    } catch (\Throwable $e) {
                        error_log("PropertyPageController: property_images insert failed: " . $e->getMessage());
                    }
                }
            }

            $this->listingSuccess($newId, $ownerRole, $isXhr, false);
        } catch (\Throwable $e) {
            error_log('handlePropertyListing failed: ' . $e->getMessage());
            $fail('Something went wrong while saving your listing. Please try again.');
        }
    }

    /**
     * Store listing photos under public/uploads/user_properties/.
     * Saves all images to property_images table.
     * Returns array of web paths (first is primary).
     */
    private function saveListingImages(array $files): array
    {
        $paths = [];
        $fileArray = $this->normalizeFilesArray($files);

        foreach ($fileArray as $index => $file) {
            $tmp = $file['tmp_name'] ?? '';
            if (!is_uploaded_file($tmp)) continue;
            if ((int)($file['size'] ?? 0) > 5 * 1024 * 1024) continue;
            $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
            $info = @getimagesize($tmp);
            if ($info === false || strpos($info['mime'] ?? '', 'image/') !== 0) continue;

            $dir = __DIR__ . '/../../../public/uploads/user_properties/';
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) continue;

            $fileName = 'lp_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '_' . $index . '.' . $ext;
            if (!move_uploaded_file($tmp, $dir . $fileName)) continue;

            $webPath = '/uploads/user_properties/' . $fileName;
            $paths[] = $webPath;
        }
        return $paths;
    }

    /**
     * Normalize $_FILES array to handle both single and multiple file uploads.
     * Returns array of file arrays with keys: tmp_name, name, size, error, type.
     */
    private function normalizeFilesArray(array $files): array
    {
        // If already indexed by numeric keys (multiple attribute)
        if (isset($files[0]['tmp_name'])) {
            return $files;
        }
        // Single file or old format: convert to array of file arrays
        $normalized = [];
        $keys = ['tmp_name', 'name', 'size', 'error', 'type'];
        $count = count($files['tmp_name'] ?? []);
        if (!is_array($files['tmp_name'])) {
            // Single file
            $normalized[] = array_combine($keys, array_map(fn($k) => $files[$k], $keys));
        } else {
            // Multiple files
            for ($i = 0; $i < $count; $i++) {
                $normalized[] = array_combine($keys, array_map(fn($k) => $files[$k][$i], $keys));
            }
        }
        return $normalized;
    }

    /**
     * Success response for a saved listing: JSON for XHR, flash + owner-list
     * redirect for normal posts.
     */
    private function listingSuccess(int $id, string $ownerRole, bool $isXhr, bool $duplicate): void
    {
        $msg = $duplicate
            ? 'This listing was already submitted and is under review.'
            : 'Property submitted successfully! Our team will verify it shortly.';
        $target = '/user/properties';
        if ($ownerRole === 'associate') $target = '/associate/properties';
        elseif ($ownerRole === 'agent') $target = '/agent/properties';

        // Notify user + seller tracking (only on new submissions, not
        // duplicates): CRM lead for the least-loaded telecaller/associate
        // plus admin notifications — same dispatch pattern as the wizard
        // publish flow, so main-form submissions reach the desk queue.
        if (!$duplicate) {
            try {
                $listing = $this->db->fetchOne("SELECT name, phone, email, price, city_name, location, tenant_id FROM user_properties WHERE id = ? LIMIT 1", [$id]) ?: [];
                $tenantId = (int)($listing['tenant_id'] ?? 0) ?: 1;
                $assignee = null;
                foreach ([['telecaller', 'telecalling_executive'], ['associate']] as $roles) {
                    $placeholders = implode(',', array_fill(0, count($roles), '?'));
                    $stmt = $this->db->prepare(
                        "SELECT u.id, u.role, COUNT(l.id) AS open_load
                         FROM users u
                         LEFT JOIN leads l ON l.assigned_to = u.id AND l.tenant_id = ? AND l.deleted_at IS NULL AND l.status IN ('new', 'contacted', 'qualified', 'follow_up', 'pending')
                         WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ({$placeholders})
                         GROUP BY u.id, u.role ORDER BY open_load ASC, u.id ASC LIMIT 1"
                    );
                    $stmt->execute(array_merge([$tenantId, $tenantId], $roles));
                    $picked = $stmt->fetch(\PDO::FETCH_ASSOC);
                    if ($picked) { $assignee = [(int)$picked['id'], (string)$picked['role']]; break; }
                }
                $leadData = [
                    'name' => (string)($listing['name'] ?? 'Property seller'),
                    'phone' => (string)($listing['phone'] ?? ''),
                    'email' => (string)($listing['email'] ?? ''),
                    'source' => 'property_listing',
                    'status' => 'new',
                    'tenant_id' => $tenantId,
                    'notes' => 'Owner listing #' . $id . ' at ' . (string)($listing['city_name'] ?? ($listing['location'] ?? '')) . ' — asking ₹' . number_format((float)($listing['price'] ?? 0)) . '. Pending verification at /admin/user-properties.',
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                if ($assignee !== null) { $leadData['assigned_to'] = $assignee[0]; }
                $leadId = (int)$this->db->insert('leads', $leadData);

                $stmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                     SELECT ?, u.id, 'property_listing_new', 'New owner property listing', ?, 'admin', 'high', ?, 'property_listing', '/admin/user-properties', NOW()
                     FROM users u
                     WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
                );
                $stmt->execute([$tenantId, 'Listing #' . $id . ' submitted for verification (asking ₹' . number_format((float)($listing['price'] ?? 0)) . ').', $id, $tenantId]);

                if ($assignee !== null) {
                    $url = $assignee[1] === 'associate' ? '/associate/dashboard' : '/telecaller/dashboard';
                    $stmt = $this->db->prepare(
                        "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                         VALUES (?, ?, 'property_listing_assigned', 'Seller lead assigned to you', ?, 'staff', 'high', ?, 'lead', ?, NOW())"
                    );
                    $stmt->execute([$tenantId, $assignee[0], 'Call ' . (string)($listing['name'] ?? 'the seller') . ' about listing #' . $id . '.', $leadId, $url]);
                }
            } catch (\Throwable $e) {
                error_log('PropertyPageController: seller tracking dispatch failed: ' . $e->getMessage());
            }

            try {
                $this->sendPropertyNotification($id, 'submitted');
            } catch (\Throwable $e) {
                error_log('PropertyPageController: notification error: ' . $e->getMessage());
            }
        }

        if ($isXhr) {
            $this->jsonResponse(['success' => true, 'message' => $msg, 'id' => $id, 'redirect' => (defined('BASE_URL') ? BASE_URL : '') . $target]);
            return;
        }
        $_SESSION['success'] = $msg;
        $this->redirect($target);
    }

    /**
     * Ensure buyer-seller tracking columns exist (idempotent self-heal).
     */
    private function ensureInquiryColumns(): void
    {
        try {
            $cols = $this->db->fetchAll("SHOW COLUMNS FROM property_inquiries") ?: [];
            $names = array_column($cols, 'Field');
            $add = [
                'user_id' => 'ADD COLUMN user_id BIGINT UNSIGNED NULL AFTER phone',
                'listing_type' => "ADD COLUMN listing_type VARCHAR(20) NULL DEFAULT 'company' AFTER user_id",
                'listing_id' => 'ADD COLUMN listing_id BIGINT UNSIGNED NULL AFTER listing_type',
                'referral_code' => 'ADD COLUMN referral_code VARCHAR(50) NULL AFTER listing_id',
            ];
            foreach ($add as $col => $ddl) {
                if (!in_array($col, $names, true)) {
                    $this->db->query("ALTER TABLE property_inquiries {$ddl}");
                }
            }
        } catch (\Throwable $e) {
            error_log('PropertyPageController::ensureInquiryColumns: ' . $e->getMessage());
        }
    }

    public function propertyInterest()
    {
        // POST /property/interest — save a property inquiry (listing modal + detail modal).
        // Accepts form-encoded (name, phone, property_id, message/budget/source) or JSON bodies.
        // Works for BOTH company inventory (properties) and user listings
        // (user_properties); opens a buyer-seller chat thread when possible.
        // Returns JSON for XHR/fetch callers, flash + redirect-back for normal form posts.
        // Spam throttle: anonymous lead-creating endpoint (session+IP sliding window, 429 past limit).
        if (class_exists('\App\Middleware\AjaxRateLimitMiddleware')) {
            \App\Middleware\AjaxRateLimitMiddleware::check(30, 300);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/properties');
        }

        $input = $_POST;
        $rawJson = file_get_contents('php://input');
        if (empty($input) && !empty($rawJson)) {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $input = $decoded;
            }
        }

        $propertyId = (int)($input['property_id'] ?? 0);
        $name = trim((string)($input['name'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $message = trim((string)($input['message'] ?? ''));
        if ($message === '' && !empty($input['budget'])) {
            $message = 'Budget: ' . trim((string)$input['budget']);
        }
        if (!empty($input['source'])) {
            $message = trim($message . ' [source: ' . trim((string)$input['source']) . ']');
        }
        // Referral attribution: explicit field, ?ref=, then 30-day cookie (P1c writer).
        $refCode = trim((string)($input['referral_code'] ?? $_GET['ref'] ?? $_COOKIE['aps_ref'] ?? ''));
        $inquirerId = (int)($_SESSION['user_id'] ?? 0);

        $isXhr = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

        if ($propertyId <= 0 || $name === '' || $phone === '') {
            if ($isXhr) {
                return $this->jsonResponse(['success' => false, 'message' => 'Please provide name, phone and a valid property.'], 400);
            }
            $_SESSION['flash_error'] = 'Please provide your name, phone number and a valid property.';
            return $this->redirect($_SERVER['HTTP_REFERER'] ?? '/properties');
        }

        try {
            $tid = (int)$this->tenantId();
            $this->ensureInquiryColumns();

            // Resolve against BOTH marketplaces (FK only allows properties.id).
            $listingType = 'company';
            $listingId = null;
            $ownerId = 0;
            $propTitle = '';
            $companyRow = $this->db->fetchOne(
                "SELECT id, title FROM properties WHERE id = ? LIMIT 1",
                [$propertyId]
            );
            if ($companyRow) {
                $propTitle = $companyRow['title'] ?? ('Property #' . $propertyId);
            } else {
                $userRow = $this->db->fetchOne(
                    "SELECT id, name, user_id FROM user_properties WHERE id = ? LIMIT 1",
                    [$propertyId]
                );
                if (!$userRow) {
                    if ($isXhr) {
                        return $this->jsonResponse(['success' => false, 'message' => 'Property not found.'], 404);
                    }
                    $_SESSION['flash_error'] = 'Property not found.';
                    return $this->redirect($_SERVER['HTTP_REFERER'] ?? '/properties');
                }
                // FK-safe: property_id stays NULL for user listings; id rides in listing_id.
                $listingType = 'user';
                $listingId = (int)$userRow['id'];
                $propertyId = null;
                $ownerId = (int)($userRow['user_id'] ?? 0);
                $propTitle = $userRow['name'] ?? ('Listing #' . $listingId);
            }
            $stmt = $this->db->prepare(
                "INSERT INTO property_inquiries (property_id, name, phone, email, message, user_id, listing_type, listing_id, referral_code, tenant_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$propertyId, $name, $phone, ($email !== '' ? $email : null), $message, ($inquirerId > 0 ? $inquirerId : null), $listingType, $listingId, ($refCode !== '' ? $refCode : null), $tid]);
            $inquiryId = (int)$this->db->lastInsertId();

            // Buyer-seller thread: auto-open on first inquiry (logged-in buyer + known owner).
            // property_messages.property_id has no FK; user-listing ids ride with a marker.
            $threadId = 0;
            if ($inquirerId > 0 && $ownerId > 0 && $inquirerId !== $ownerId) {
                try {
                    $threadMsg = ($listingType === 'user' ? "[Listing #{$listingId}] " : '') . ($message !== '' ? $message : "Hi! I'm interested in '{$propTitle}'. Please share details.");
                    $stmt = $this->db->prepare(
                        "INSERT INTO property_messages (property_id, sender_id, receiver_id, message, tenant_id) VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([($listingType === 'company' ? $propertyId : $listingId), $inquirerId, $ownerId, $threadMsg, $tid]);
                    $threadId = (int)$this->db->lastInsertId();
                } catch (\Throwable $e) {
                    error_log('PropertyPageController::propertyInterest thread: ' . $e->getMessage());
                }
            }

            // Notify the seller/owner (best-effort push; team flow unchanged for company stock).
            if ($ownerId > 0) {
                try {
                    $pushService = new \App\Services\Communication\PushNotificationService();
                    $pushService->sendToUser($ownerId, [
                        'title' => 'New Property Inquiry',
                        'body' => "{$name} is interested in '{$propTitle}'" . ($threadId > 0 ? ' — reply in chat' : ''),
                        'data' => [
                            'type' => 'property_inquiry',
                            'inquiry_id' => (string)$inquiryId,
                            'thread_id' => (string)$threadId,
                        ],
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    ]);
                } catch (\Throwable $e) {
                    error_log('PropertyPageController::propertyInterest push: ' . $e->getMessage());
                }
            }

            if ($isXhr) {
                return $this->jsonResponse(['success' => true, 'message' => 'Interest recorded! ' . ($ownerId > 0 ? 'The seller has been notified.' : 'Our team will contact you shortly.'), 'inquiry_id' => $inquiryId, 'thread_id' => $threadId]);
            }
            $_SESSION['flash_success'] = 'Thank you! Your interest has been recorded. ' . ($ownerId > 0 ? 'The seller has been notified.' : 'Our team will contact you shortly.');
            return $this->redirect($_SERVER['HTTP_REFERER'] ?? '/properties');
        } catch (\Throwable $e) {
            error_log('PropertyPageController::propertyInterest error: ' . $e->getMessage());
            if ($isXhr) {
                return $this->jsonResponse(['success' => false, 'message' => 'Something went wrong. Please try again.'], 500);
            }
            $_SESSION['flash_error'] = 'Something went wrong. Please try again.';
            return $this->redirect($_SERVER['HTTP_REFERER'] ?? '/properties');
        }
    }

    public function propertyInquiry()
    {
        // GET /property/inquire?id=X — render a standalone inquiry form
        // (used by compare page + shared links); POSTs to /property/interest.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            return $this->propertyInterest();
        }
        $id = (int)($_GET['id'] ?? 0);
        $prop = null;
        $listingType = 'company';
        if ($id > 0) {
            try {
                $prop = $this->db->fetchOne("SELECT id, title FROM properties WHERE id = ? LIMIT 1", [$id]);
                if (!$prop) {
                    $u = $this->db->fetchOne("SELECT id, name AS title, user_id FROM user_properties WHERE id = ? LIMIT 1", [$id]);
                    if ($u) {
                        $prop = $u;
                        $listingType = 'user';
                    }
                }
            } catch (\Throwable $e) {
                error_log('PropertyPageController::propertyInquiry lookup: ' . $e->getMessage());
            }
        }
        $this->render('pages/property_inquire', [
            'page_title' => 'Send Inquiry - APS Dream Home',
            'property' => $prop,
            'property_id' => $id,
            'listing_type' => $listingType,
            'ref' => trim((string)($_GET['ref'] ?? '')),
        ]);
    }

    public function renderFeaturedProperties()
    {
        $featuredProperties = [];
        try {
            $stmt = $this->db->prepare("
                SELECT p.id, p.title, p.price, p.area, p.area_sqft, p.area_unit, p.location, p.type, p.bedrooms, p.bathrooms,
                       (SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id AND pi.is_active = 1 ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS image_path
                FROM properties p
                WHERE p.status = 'active' AND p.featured = 1 AND p.deleted_at IS NULL
                ORDER BY p.created_at DESC LIMIT 9
            ");
            $stmt->execute();
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $img = (string)($row['image_path'] ?? '');
                if ($img === '') {
                    $img = BASE_URL . '/assets/images/placeholder/property.svg';
                } elseif (strpos($img, 'http') !== 0 && strpos($img, '/') !== 0) {
                    $img = BASE_URL . '/' . ltrim($img, '/');
                }
                $areaSqft = (float)($row['area_sqft'] ?? ($row['area'] ?? 0));
                $featuredProperties[] = [
                    'id'       => (int)($row['id'] ?? 0),
                    'name'     => $row['title'] ?? 'Featured Property',
                    'location' => $row['location'] ?? '',
                    'price'    => '₹' . number_format((float)($row['price'] ?? 0)),
                    'area'     => number_format($areaSqft, 0) . ' sq.ft',
                    'type'     => ucfirst((string)($row['type'] ?? 'property')),
                    'image'    => $img,
                ];
            }
        } catch (\Throwable $e) {
            error_log('renderFeaturedProperties: ' . $e->getMessage());
        }
        $this->render('pages/featured_properties', [
            'page_title' => 'Featured Properties - APS Dream Home',
            'page_description' => 'Handpicked featured properties from APS Dream Home.',
            'featuredProperties' => $featuredProperties,
        ]);
    }

    public function getFeaturedProperties()
    {
        $this->renderFeaturedProperties();
    }

    public function plotsAvailability()
    {
        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $colonies = $this->db->fetchAll("
            SELECT c.*, d.name as district_name, s.name as state_name,
                (SELECT COUNT(*) FROM plots p WHERE p.colony_id = c.id AND p.status = 'available'{$tidSql}) as available_plots
            FROM colonies c
            LEFT JOIN districts d ON c.district_id = d.id
            LEFT JOIN states s ON d.state_id = s.id
            WHERE c.is_active = 1
            ORDER BY c.name
        ", $params);

        $this->render('pages/plots-availability', [
            'page_title' => 'Plots Availability - APS Dream Home',
            'page_description' => 'Check real-time plot availability.',
            'colonies' => $colonies,
        ]);
    }

    public function plotMap()
    {
        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tenantSql = $tid > 1 ? " AND c.tenant_id = ?" : "";
            $baseParams = $tid > 1 ? [$tid] : [];

            $colonies = $pdo->prepare("
                SELECT c.id, c.name, c.slug,
                       (SELECT COUNT(*) FROM plots WHERE colony_id = c.id" . ($tid > 1 ? " AND tenant_id = ?" : "") . ") as total_plots,
                       (SELECT COUNT(*) FROM plots WHERE colony_id = c.id AND status = 'available'" . ($tid > 1 ? " AND tenant_id = ?" : "") . ") as available_plots
                FROM colonies c
                WHERE c.is_active = 1 {$tenantSql}
                ORDER BY c.name
            ");
            $p = [];
            $paramIdx = 0;
            if ($tid > 1) { $p[] = $tid; $p[] = $tid; $p[] = $tid; }
            $colonies->execute($p);
            $colonyList = $colonies->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            foreach ($colonyList as &$col) {
                $plotQ = $pdo->prepare("
                    SELECT id, plot_number, block, area_sqft, width_ft, length_ft, facing,
                           status, total_price, colony_id
                    FROM plots
                    WHERE colony_id = ? AND is_active = 1
                    ORDER BY block, plot_number
                ");
                $plotQ->execute([$col['id']]);
                $col['plots'] = $plotQ->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            }
            unset($col);

            $totalStats = ['total' => 0, 'available' => 0, 'booked' => 0, 'sold' => 0, 'blocked' => 0];
            foreach ($colonyList as $col) {
                $totalStats['total'] += $col['total_plots'];
                $totalStats['available'] += $col['available_plots'];
                foreach ($col['plots'] as $pl) {
                    $status = $pl['status'] ?? 'available';
                    if (isset($totalStats[$status])) {
                        $totalStats[$status]++;
                    } else {
                        $totalStats['available']++;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('[PropertyPageController::plotMap] Error: ' . $e->getMessage());
            $colonyList = [];
            $totalStats = ['total' => 0, 'available' => 0, 'booked' => 0, 'sold' => 0, 'blocked' => 0];
        }

        $this->render('pages/plot_layout', [
            'page_title' => 'Interactive Plot Map - APS Dream Home',
            'page_description' => 'Explore plots on interactive map.',
            'colonies' => $colonyList,
            'total_stats' => $totalStats,
        ]);
    }

    public function plotConverter()
    {
        $this->render('pages/tools/plot_converter', [
            'page_title' => 'Plot Size Converter - APS Dream Home',
            'page_description' => 'Convert between different plot size units.',
        ]);
    }

    public function plotSizeConverter()
    {
        $this->render('pages/tools/plot_converter', [
            'page_title' => 'Plot Size Converter - APS Dream Home',
            'page_description' => 'Convert between different plot size units.',
        ]);
    }

    public function resell()
    {
        $this->render('pages/resell', [
            'page_title' => 'Resell Property - APS Dream Home',
            'page_description' => 'Resell your property through us.',
        ]);
    }

    public function plot()
    {
        $this->render('pages/plot', [
            'page_title' => 'Plot Details - APS Dream Home',
            'page_description' => 'View plot details.',
        ]);
    }

    public function resellProperties()
    {
        // Unified 2026-12-05: verified owner listings live at /resell
        // (user_properties). This legacy renderer pointed at the empty
        // resell_properties table via the old public view.
        return $this->redirect('/resell');
    }

    public function featuredProperties()
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM properties WHERE status = 'active' AND featured = 1 AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 12");
            $stmt->execute();
            $properties = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("Featured properties error: " . $e->getMessage());
            $properties = [];
        }

        $this->render('pages/featured_properties', [
            'page_title' => 'Featured Properties - APS Dream Home',
            'page_description' => 'Our featured properties.',
            'properties' => $properties,
        ]);
    }

    public function colonies()
    {
        try {
            $rows = $this->db->fetchAll("SELECT c.*, d.name as district_name, s.name as state_name FROM colonies c LEFT JOIN districts d ON c.district_id = d.id LEFT JOIN states s ON d.state_id = s.id WHERE c.is_active = 1 ORDER BY c.name");
            $totalPlots = $this->db->fetch("SELECT COUNT(*) as total FROM plots WHERE colony_id IN (SELECT id FROM colonies WHERE is_active = 1) AND status = 'available'")['total'] ?? 0;
            $colonies = [];
            foreach ($rows as $row) {
                $amenities = [];
                if (!empty($row['amenities'])) {
                    $amenitiesList = json_decode($row['amenities'], true);
                    if (is_array($amenitiesList)) {
                        $amenities = array_map(function($a) { return is_array($a) ? ($a['name'] ?? '') : $a; }, $amenitiesList);
                    }
                }
                $colonyPlots = $this->db->fetch("SELECT COUNT(*) as total FROM plots WHERE colony_id = ? AND status = 'available'", [$row['id']])['total'] ?? 0;
                $colonies[] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                    'location' => $row['location'] ?: trim(($row['district_name'] ?? '') . ', ' . ($row['state_name'] ?? ''), ', '),
                    'starting_price' => $row['starting_price'] ?? 0,
                    'total_plots' => $row['total_plots'] ?? 0,
                    'available_plots' => $colonyPlots,
                    'completion_percentage' => $row['completion_percentage'] ?? 0,
                    'status' => $row['status'] ?? 'active',
                    'description' => $row['description'] ?? '',
                    'amenities' => $amenities,
                    'image' => $row['image_path'] ?? $row['layout_image'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            error_log("Colonies page error: " . $e->getMessage());
            $colonies = [];
            $totalPlots = 0;
        }

        $colonyStats = [
            'total_colonies' => count($colonies),
            'total_area' => array_sum(array_map(static function ($c) {
                return (int)($c['available_plots'] ?? 0) * 1200;
            }, $colonies)) . ' sqft',
            'total_plots' => $totalPlots,
            'cities_covered' => count(array_unique(array_column($colonies, 'location'))),
        ];

        $this->render('pages/colonies', [
            'page_title' => 'Our Colonies - APS Dream Home',
            'page_description' => 'Explore our residential colonies and townships.',
            'colonies' => $colonies,
            'colony_stats' => $colonyStats,
            'total_plots' => $totalPlots,
        ]);
    }

    public function projects()
    {
        $location = trim((string)($_GET['location'] ?? ''));
        try {
            // Mega-menu links send ?location=<city>; honour it against the
            // project's own district/state and its linked colony's district
            // (project rows can carry a stale district - Braj Radha Nagri's
            // project says Lucknow while its colony is in Gorakhpur).
            $locSql = '';
            $locParams = [];
            if ($location !== '') {
                $locSql = ' AND (d.name LIKE ? OR s.name LIKE ? OR cd.name LIKE ?)';
                $like = '%' . $location . '%';
                $locParams = [$like, $like, $like];
            }
            // Live plot counters per colony - the projects table's own
            // total_plots/available_plots are denormalized and drift (Braj
            // card said 40/35 while the colony section below said 172+/173).
            // When the project is linked to a colony, live counts win.
            $rows = $this->db->fetchAll(
                "SELECT p.*, c.name AS colony_name, c.slug AS colony_slug, d.name AS district_name, s.name AS state_name,
                        (SELECT image_path FROM project_images WHERE project_id = p.id ORDER BY is_primary DESC, display_order ASC LIMIT 1) AS primary_image_path,
                        (SELECT COUNT(*) FROM plots pl WHERE pl.colony_id = p.colony_id) AS live_total_plots,
                        (SELECT COUNT(*) FROM plots pl WHERE pl.colony_id = p.colony_id AND pl.status = 'available' AND pl.is_active = 1) AS live_available_plots
                 FROM projects p
                 LEFT JOIN colonies c ON p.colony_id = c.id
                 LEFT JOIN districts d ON p.district_id = d.id
                 LEFT JOIN states s ON d.state_id = s.id
                 LEFT JOIN districts cd ON c.district_id = cd.id
                 WHERE p.status != 'cancelled'{$locSql}
                 ORDER BY p.is_featured DESC, p.created_at DESC",
                $locParams
            );
            $projects = [];
            foreach ($rows as $row) {
                $images = json_decode($row['images'] ?? '[]', true) ?: [];
                if (!empty($row['primary_image_path'])) {
                    array_unshift($images, $row['primary_image_path']);
                }
                $amenities = json_decode($row['amenities'] ?? '[]', true);
                $projects[] = [
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'slug' => strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $row['name'])),
                    'description' => $row['description'] ?? '',
                    'project_type' => $row['project_type'] ?? 'residential',
                    'developer_name' => $row['developer_name'] ?? '',
                    'address' => $row['address'] ?? '',
                    'colony_name' => $row['colony_name'] ?? '',
                    'colony_slug' => $row['colony_slug'] ?? '',
                    'district_name' => $row['district_name'] ?? '',
                    'state_name' => $row['state_name'] ?? '',
                    'location' => trim(($row['district_name'] ?? '') . ', ' . ($row['state_name'] ?? ''), ', '),
                    'total_area' => $row['total_area'] ?? 0,
                    // Linked colony: live counts only (never the drifted denormalized ones).
                    'total_plots' => !empty($row['colony_id']) ? (int)($row['live_total_plots'] ?? 0) : (int)($row['total_plots'] ?? 0),
                    'available_plots' => !empty($row['colony_id']) ? (int)($row['live_available_plots'] ?? 0) : (int)($row['available_plots'] ?? 0),
                    'sold_plots' => (int)($row['sold_plots'] ?? 0),
                    'booked_plots' => (int)($row['booked_plots'] ?? 0),
                    'price_range_min' => $row['price_range_min'] ?? 0,
                    'price_range_max' => $row['price_range_max'] ?? 0,
                    'avg_price_per_sqft' => $row['avg_price_per_sqft'] ?? 0,
                    'status' => $row['status'] ?? 'planning',
                    'is_featured' => (int)($row['is_featured'] ?? 0),
                    'is_hot_deal' => (int)($row['is_hot_deal'] ?? 0),
                    'rera_number' => $row['rera_number'] ?? '',
                    'amenities' => is_array($amenities) ? $amenities : [],
                    'images' => is_array($images) ? $images : [],
                    'image' => !empty($images) ? $images[0] : null,
                    'progress_pct' => (float)($row['progress_pct'] ?? 0),
                    'completion_date' => $row['completion_date'] ?? null,
                    'possession_date' => $row['possession_date'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            error_log("Projects page error: " . $e->getMessage());
            $projects = [];
        }

        $stats = [
            'total_projects' => count($projects),
            'completed' => count(array_filter($projects, fn($p) => $p['status'] === 'completed')),
            'under_construction' => count(array_filter($projects, fn($p) => $p['status'] === 'under_construction')),
            'total_plots' => array_sum(array_column($projects, 'total_plots')),
        ];

        $activeColonies = [];
        try {
            $colonyLocSql = '';
            $colonyLocParams = [];
            if ($location !== '') {
                $colonyLocSql = ' AND d.name LIKE ?';
                $colonyLocParams = ['%' . $location . '%'];
            }
            $activeColonies = $this->db->fetchAll("
                SELECT c.id, c.name, c.slug, c.description, c.image_path, d.name AS district_name,
                       COUNT(CASE WHEN pl.status = 'available' AND pl.is_active = 1 THEN 1 END) AS available_plots,
                       COUNT(pl.id) AS total_plots
                FROM colonies c
                LEFT JOIN districts d ON c.district_id = d.id
                LEFT JOIN plots pl ON pl.colony_id = c.id
                WHERE c.is_active = 1{$colonyLocSql}
                GROUP BY c.id, c.name, c.slug, c.description, c.image_path, d.name
                ORDER BY available_plots DESC, c.id ASC
            ", $colonyLocParams) ?: [];
        } catch (\Throwable $e) {
            error_log('Projects active colonies error: ' . $e->getMessage());
        }
        // Stored descriptions carry baked-in plot counts that drift from the
        // live counts shown next to them ("172 residential plots" beside a
        // 173-available badge). The owner's prose is left untouched in the DB;
        // the first count phrase is corrected at render time with the live total.
        foreach ($activeColonies as &$acRow) {
            $liveTotal = (int) ($acRow['total_plots'] ?? 0);
            if ($liveTotal > 0) {
                $acRow['description'] = preg_replace(
                    '/\b\d[\d,]*\s+residential plots\b/i',
                    $liveTotal . ' residential plots',
                    (string) ($acRow['description'] ?? ''),
                    1
                );
            }
        }
        unset($acRow);
        $this->render('pages/projects', [
            'active_colonies' => $activeColonies,
            'page_title' => 'Our Projects - APS Dream Home',
            'page_description' => 'Explore our residential and commercial real estate projects.',
            'projects' => $projects,
            'project_stats' => $stats,
            'location' => $location,
        ]);
    }

    /**
     * Send property listing notification (email + SMS)
     */
    private function sendPropertyNotification(int $propertyId, string $event = 'submitted'): void
    {
        $subjectMap = [
            'submitted' => 'Your property listing has been submitted for review!',
            'approved' => 'Your property listing has been approved!',
            'rejected' => 'Your property listing has been rejected',
        ];
        $msgMap = [
            'submitted' => "Thank you for listing your property with APS Dream Home!\n\nYour listing has been received and is now under review by our team.\n\nListing ID: {$propertyId}\n\nOur team will verify the details and contact you shortly. Once approved, your property will be visible to buyers.\n\nFor queries: +91 92771 21112 | info@apsdreamhome.com",
            'approved' => "Congratulations! Your property listing has been approved and is now visible to buyers on APS Dream Home.\n\nListing ID: {$propertyId}\n\nBuyers can now see and inquire about your property.\n\nContact: +91 92771 21112 | info@apsdreamhome.com",
            'rejected' => "Your property listing has been rejected. Please contact our support team for more details.\n\nListing ID: {$propertyId}\n\nContact: +91 92771 21112 | info@apsdreamhome.com",
        ];

        $subject = $subjectMap[$event] ?? 'Property Status Update';
        $message = $msgMap[$event] ?? "Your property listing status has been updated.\n\nListing ID: {$propertyId}\n\nContact: +91 92771 21112 | info@apsdreamhome.com";

        // Email (listing row first — guests who just registered may not have
        // user_email in session yet; never silently skip the notification),
        // then fall back to session values.
        $email = '';
        $phone = '';
        try {
            $row = $this->db->fetchOne("SELECT email, phone FROM user_properties WHERE id = ? LIMIT 1", [$propertyId]);
            if ($row) { $email = (string)($row['email'] ?? ''); $phone = (string)($row['phone'] ?? ''); }
        } catch (\Throwable $e) { /* fall through to session values */ }
        if ($email === '') $email = (string)($_SESSION['user_email'] ?? '');
        if ($phone === '') $phone = (string)($_SESSION['user_phone'] ?? '');
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = "From: info@apsdreamhome.com\r\nReply-To: info@apsdreamhome.com\r\nContent-Type: text/plain; charset=UTF-8\r\n";
            @mail($email, $subject, $message, $headers);
        }

        // SMS (logged for gateway integration)
        $phone = $_SESSION['user_phone'] ?? '';
        if ($phone) {
            $cleanPhone = preg_replace('/\D/', '', $phone);
            if (strlen($cleanPhone) === 10) $cleanPhone = '91' . $cleanPhone;
            if (strlen($cleanPhone) >= 12) {
                $smsMsg = "APS Dream Home: Your property listing has been " . ucfirst($event) . ". Listing ID: {$propertyId}. Contact: +91 92771 21112";
                error_log("SMS TO: {$cleanPhone} - {$smsMsg}");
            }
        }
    }
}