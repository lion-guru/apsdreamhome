<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\CoreFunctionsServiceCustom;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * Plot Management Controller - Custom MVC Implementation
 * Handles advanced plot management operations in the Admin panel
 */
class PlotManagementController extends AdminController
{
    use \App\Traits\TenantAwareTrait;

    private $loggingService;
    private $cacheService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();
        $this->cacheService = new \App\Services\CacheService();

        // Register middlewares
        $this->middleware('csrf', ['only' => ['store', 'update', 'destroy', 'bulkUpdate']]);
    }

    /**
     * Bust plot/colony list caches after write operations.
     * Ensures new plots/colonies auto-appear on public lists + dashboards.
     */
    private function bustPlotCaches(): void
    {
        try {
            // Legacy colonies_list (string cache used in index())
            $this->cacheService->delete('colonies_list');
            // New App\Services\Cache\CacheService (serialize-based dashboards)
            try { (new \App\Services\Cache\CacheService())->delete('colonies_list'); } catch (\Throwable $e) {}
        } catch (\Throwable $e) {
            error_log('PlotManagementController::bustPlotCaches: ' . $e->getMessage());
        }
    }

    /**
     * Plot categories/types management
     */
    public function categories()
    {
        $this->requireAdmin();
        // S801: the view reads $categories but this action never passed it, so
        // the page always showed "No Categories Yet" despite 5 live rows.
        // plots has no category FK, so plots_count is honestly 0 until one exists.
        try {
            $cats = $this->db->fetchAll(
                "SELECT id, category_name AS name, description, icon, sort_order, status,
                        0 AS plots_count
                 FROM plot_categories WHERE tenant_id = ?
                 ORDER BY sort_order ASC, id ASC",
                [(int)$this->tenantId()]
            );
        } catch (\Throwable $e) {
            $cats = [];
        }
        $this->render('admin/plots/categories', [
            'page_title'  => 'Plot Categories',
            'categories'  => $cats ?: [],
        ]);
    }

    /**
     * S801: create a plot category. The old form action
     * /admin/plots/categories/store had no route and no handler.
     */
    public function storeCategory()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/plots/categories');
        }
        $this->validateCsrfOrFail();
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $status = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        if ($name === '' || strlen($name) > 100) {
            $this->setFlash('error', 'Category name is required (max 100 chars)');
            return $this->redirect('/admin/plots/categories');
        }
        try {
            $this->db->execute(
                "INSERT INTO plot_categories (tenant_id, category_name, description, icon, sort_order, status)
                 VALUES (?, ?, ?, 'fas fa-plot', 0, ?)",
                [(int)$this->tenantId(), $name, $desc !== '' ? $desc : null, $status]
            );
            $this->setFlash('success', 'Category created');
        } catch (\Throwable $e) {
            error_log('[PlotManagementController::storeCategory] ' . $e->getMessage());
            $this->setFlash('error', 'Could not create category');
        }
        return $this->redirect('/admin/plots/categories');
    }

    /** S801: update a plot category (id comes from the edit form's hidden field). */
    public function updateCategory()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/plots/categories');
        }
        $this->validateCsrfOrFail();
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $status = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        if ($id <= 0 || $name === '' || strlen($name) > 100) {
            $this->setFlash('error', 'Invalid category');
            return $this->redirect('/admin/plots/categories');
        }
        try {
            $this->db->execute(
                "UPDATE plot_categories SET category_name = ?, description = ?, status = ?
                 WHERE id = ? AND tenant_id = ?",
                [$name, $desc !== '' ? $desc : null, $status, $id, (int)$this->tenantId()]
            );
            $this->setFlash('success', 'Category updated');
        } catch (\Throwable $e) {
            error_log('[PlotManagementController::updateCategory] ' . $e->getMessage());
            $this->setFlash('error', 'Could not update category');
        }
        return $this->redirect('/admin/plots/categories');
    }

    /** S801: delete a plot category. */
    public function deleteCategory($id)
    {
        $this->requireAdmin();
        $id = (int)$id;
        if ($id <= 0) {
            return $this->redirect('/admin/plots/categories');
        }
        try {
            $this->db->execute(
                "DELETE FROM plot_categories WHERE id = ? AND tenant_id = ?",
                [$id, (int)$this->tenantId()]
            );
            $this->setFlash('success', 'Category deleted');
        } catch (\Throwable $e) {
            error_log('[PlotManagementController::deleteCategory] ' . $e->getMessage());
            $this->setFlash('error', 'Could not delete category');
        }
        return $this->redirect('/admin/plots/categories');
    }

    /**
     * Show create plot form
     */
    public function create()
    {
        try {
            $sites = $this->db->fetchAll("SELECT c.id, c.name, c.state AS state_name, d.name AS district_name, c.name AS colony_name FROM colonies c LEFT JOIN districts d ON d.id = c.district_id ORDER BY c.name");
        } catch (\Throwable $e) {
            $sites = [];
        }
        // S272: gata source list for plot cutting — parcels per colony (view filters by colony via JS).
        try {
            $gataParcels = $this->db->fetchAll("SELECT id, colony_id, khasra_no, village, area_bigha FROM land_parcels ORDER BY colony_id, khasra_no");
        } catch (\Throwable $e) {
            $gataParcels = [];
        }
        $this->render('admin/plots/create', [
            'page_title' => 'Create New Plot',
            'colonies' => $sites,
            'gata_parcels' => $gataParcels ?: [],
            'plc_rates' => \App\Services\Pricing\PlcService::rates()
        ]);
    }

    /**
     * Store a newly created plot
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        if (!$this->tenantEnforce('create_property')) {
            return $this->jsonError($_SESSION['error'] ?? 'Tenant limit reached', 403);
        }

        try {
            $data = $_POST;

            // Validate required fields
            $required = ['plot_number', 'colony_id'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return $this->jsonError(ucfirst(str_replace('_', ' ', $field)) . ' is required', 400);
                }
            }

            // PLC breakdown — always computed server-side (client total is display-only).
            \App\Services\Pricing\PlcService::ensureColumns($this->db);
            $areaSqft = floatval($data['area_sqft'] ?? $data['total_area'] ?? 0);
            $basePps = floatval($data['base_price_per_sqft'] ?? $data['price_per_sqft'] ?? $data['price'] ?? 0);
            $plc = \App\Services\Pricing\PlcService::calculate(
                $basePps, $areaSqft,
                !empty($data['corner_plot']), !empty($data['park_facing']),
                floatval($data['road_width_ft'] ?? 0),
                ['colony_id' => intval($data['colony_id']), 'facing' => trim((string)($data['facing'] ?? ''))]
            );

            // S272: land source — parcel link wins over free text; a parcel from
            // another colony is rejected (no cross-colony links at birth).
            $parcelId = intval($data['land_parcel_id'] ?? 0);
            $gataNo = trim((string)($data['gata_number'] ?? ''));
            $khasraNo = '';
            if ($parcelId > 0) {
                try {
                    $parcel = $this->db->fetchRow("SELECT id, colony_id, khasra_no FROM land_parcels WHERE id = ?", [$parcelId]);
                } catch (\Throwable $e) { $parcel = null; }
                if (!$parcel || (int)$parcel['colony_id'] !== intval($data['colony_id'])) {
                    return $this->jsonError('Selected gata belongs to another colony', 400);
                }
                $gataNo = (string)$parcel['khasra_no'];
                $khasraNo = (string)$parcel['khasra_no'];
            } else {
                $parcelId = null;
            }

            $cols = "colony_id, plot_number, plot_type, area_sqft, width_ft, length_ft, dimension_label, base_price_per_sqft, plc_amount, final_price_per_sqft, price_per_sqft, total_price, road_width_ft, facing, corner_plot, park_facing, status, gata_number, khasra_number, land_parcel_id, is_active, created_at";
            $vals = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW()";
            $insertParams = [
                intval($data['colony_id']),
                CoreFunctionsServiceCustom::validateInput($data['plot_number'], 'string'),
                $data['plot_type'] ?? 'residential',
                $areaSqft,
                floatval($data['width_ft'] ?? 0),
                floatval($data['length_ft'] ?? 0),
                trim($data['dimension_label'] ?? ($data['width_ft'] ?? '0') . 'x' . ($data['length_ft'] ?? '0')),
                $basePps,
                $plc['plc_amount'],
                $plc['final_pps'],
                $plc['final_pps'],
                $plc['total'],
                floatval($data['road_width_ft'] ?? 30),
                trim((string)($data['facing'] ?? '')),
                !empty($data['corner_plot']) ? 1 : 0,
                !empty($data['park_facing']) ? 1 : 0,
                $data['status'] ?? 'available',
                ($gataNo !== '' ? $gataNo : null),
                ($khasraNo !== '' ? $khasraNo : null),
                $parcelId
            ];
            $insertExtra = $this->tenantInsertData();
            if (!empty($insertExtra)) { $cols .= ", tenant_id"; $vals .= ", ?"; $insertParams[] = $insertExtra['tenant_id']; }
            $stmt = $this->db->prepare("INSERT INTO plots ($cols) VALUES ($vals)");
            $result = $stmt->execute($insertParams);

            if ($result) {
                $plotId = (int)$this->db->lastInsertId();
                $this->tenantTrackUsage('properties');
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plot_created', [
                    'plot_number' => $data['plot_number'],
                    'colony_id' => $data['colony_id']
                ]);
                try {
                    $this->db->insert('price_history', [
                        'plot_id' => $plotId,
                        'old_price' => 0, 'new_price' => $plc['total'],
                        'old_price_per_sqft' => 0, 'new_price_per_sqft' => $plc['final_pps'],
                        'change_type' => $plc['plc_amount'] > 0 ? 'plc' : 'base',
                        'reason' => $plc['plc_amount'] > 0
                            ? 'Initial pricing with PLC (' . implode(', ', $plc['breakdown']) . ')'
                            : 'Initial pricing',
                        'changed_by' => $_SESSION['user_id'] ?? 1,
                        'created_at' => date('Y-m-d H:i:s'),
                        'tenant_id' => (int)$this->tenantId(),
                    ]);
                } catch (\Throwable $e) { error_log('[Plot store] price_history: ' . $e->getMessage()); }
                $this->bustPlotCaches();
                $this->setFlash('success', 'Plot created successfully');
                return $this->redirect('/admin/plots');
            }

            $this->setFlash('error', 'Failed to create plot');
            return $this->redirect('/admin/plots/create');
        } catch (\Throwable $e) {
            $this->loggingService->error("Plot Store error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to create plot: ' . $e->getMessage());
            return $this->redirect('/admin/plots/create');
        }
    }

    /**
     * List plots for a specific site
     */
    public function index($siteId = null)
    {
        try {
            $page = (int)($_GET['page'] ?? 1);
            $search = trim($_GET['search'] ?? '');
            $status = $_GET['status'] ?? '';
            $siteId = $siteId ? intval($siteId) : intval($_GET['colony_id'] ?? $_GET['site_id'] ?? 0);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $offset = ($page - 1) * $perPage;

            // Build query
            $sql = "SELECT p.*, 
                           c.name as colony_name
                    FROM plots p
                    LEFT JOIN colonies c ON p.colony_id = c.id
                    WHERE 1=1";
            $params = [];
            list($tSql, $tParams) = $this->tenantWhere();
            $sql .= $tSql;
            $params = array_merge($params, $tParams);

            // Apply filters
            if ($siteId > 0) {
                $sql .= " AND p.colony_id = ?";
                $params[] = $siteId;
            }

            if (!empty($search)) {
                $sql .= " AND (p.plot_number LIKE ? OR c.name LIKE ?)";
                $searchParam = '%' . $search . '%';
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            if (!empty($status)) {
                $sql .= " AND p.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY p.created_at DESC";

            // Count total
            $countSql = preg_replace('/SELECT .* FROM/', 'SELECT COUNT(*) as total FROM', $sql, 1);
            $countSql = str_replace('c.name as colony_name', '1', $countSql);
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = ($countStmt->fetch()['total'] ?? 0);

            // Apply pagination
            $sql .= " LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $plots = $stmt->fetchAll();

            // Cache colonies list (rarely changes, 10 min TTL)
            $cacheKey = 'colonies_list';
            $cachedSites = $this->cacheService->get($cacheKey);
            if ($cachedSites !== false && $cachedSites !== '') {
                $sites = json_decode($cachedSites, true);
            } else {
                $sites = $this->db->fetchAll("SELECT id, name as colony_name FROM colonies ORDER BY name");
                $this->cacheService->set($cacheKey, json_encode($sites), 600);
            }

            $data = [
                'page_title' => 'Plot Management - APS Dream Home',
                'active_page' => 'plot_management',
                'plots' => $plots,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'site_id' => $siteId,
                    'colony_id' => $siteId
                ],
                'sites' => $sites
            ];

            return $this->render('admin/plots/index', $data);
        } catch (\Throwable $e) {
            error_log("Plot Management Index error: " . $e->getMessage());
            $data = [
                'page_title' => 'Plot Management - APS Dream Home',
                'active_page' => 'plot_management',
                'plots' => [],
                'total' => 0,
                'page' => 1,
                'per_page' => 20,
                'total_pages' => 0,
                'filters' => ['search' => '', 'status' => '', 'site_id' => 0, 'colony_id' => 0],
                'sites' => [],
                'error' => 'Unable to load plots: ' . $e->getMessage()
            ];
            return $this->render('admin/plots/index', $data);
        }
    }

    /**
     * Display plot management dashboard
     */
    public function dashboard()
    {
        try {
            $data = [
                'page_title' => 'Plot Management Dashboard - APS Dream Home',
                'active_page' => 'plot_management',
                'dashboard_stats' => $this->getDashboardStats(),
                'site_summary' => $this->getSiteSummary(),
                'recent_activity' => $this->getRecentActivity()
            ];

            return $this->render('admin/plots/dashboard', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Plot Management Dashboard error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load dashboard');
            return $this->redirect('admin/plot_management');
        }
    }

    /**
     * Display plot allocation management
     */
    public function allocation()
    {
        try {
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $offset = ($page - 1) * $perPage;

            // Build query for allocation requests
            $sql = "SELECT pa.*, p.plot_number, p.area_sqft, p.status as plot_status, u.name as requested_by_name, u.email as requested_by_email, c.name as colony_name"
                 . " FROM plot_allocations pa"
                 . " LEFT JOIN plots p ON pa.plot_id = p.id"
                 . " LEFT JOIN users u ON pa.customer_id = u.id"
                 . " LEFT JOIN colonies c ON p.colony_id = c.id"
                 . " WHERE 1=1";
            $params = [];

            // Apply filters
            if (!empty($search)) {
                $sql .= " AND (p.plot_number LIKE ? OR u.name LIKE ? OR c.name LIKE ?)";
                $searchParam = '%' . $search . '%';
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            if (!empty($status)) {
                $sql .= " AND pa.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY pa.created_at DESC";

            // Count total
            $countSql = str_replace("SELECT pa.*, p.plot_number, p.area_sqft, p.status as plot_status, u.name as requested_by_name, u.email as requested_by_email, c.name as colony_name", "SELECT COUNT(DISTINCT pa.id) as total", $sql);
            $countSql = str_replace("ORDER BY pa.created_at DESC", "", $countSql);
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = ($countStmt->fetch()['total'] ?? 0);

            // Apply pagination
            $sql .= " LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $allocations = $stmt->fetchAll();

            $data = [
                'page_title' => 'Plot Allocation - APS Dream Home',
                'active_page' => 'plot_management',
                'allocations' => $allocations,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
                'filters' => [
                    'search' => $search,
                    'status' => $status
                ]
            ];

            return $this->render('admin/plots/allocation', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Plot Allocation error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load allocation data');
            return $this->redirect('admin/plot_management');
        }
    }

    /**
     * Process plot allocation
     */
    public function processAllocation($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $allocationId = intval($id);
            $action = $_POST['action'] ?? '';
            $notes = $_POST['notes'] ?? '';

            if ($allocationId <= 0 || empty($action)) {
                return $this->jsonError('Invalid parameters', 400);
            }

            $tid = (int)$this->tenantId();

            $this->db->beginTransaction();

            try {
                // Get allocation details
                $sql = "SELECT pa.*, p.plot_number, p.status as plot_status
                        FROM plot_allocations pa
                        LEFT JOIN plots p ON pa.plot_id = p.id
                        WHERE pa.id = ? AND pa.status = 'pending'";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$allocationId]);
                $allocation = $stmt->fetch();

                if (!$allocation) {
                    $this->db->rollBack();
                    return $this->jsonError('Allocation not found or already processed', 404);
                }

                // Process allocation based on action
                if ($action === 'approve') {
                    // Update allocation status
                    $sql = "UPDATE plot_allocations 
                            SET status = 'agreement_pending', notes = ?
                            WHERE id = ? AND tenant_id = ?";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([$notes, $allocationId, $tid]);

                    // Allocation approval moves the paperwork funnel forward;
                    // the plot stays 'booked' until the booking completes or the
                    // deal collapses. No plots.status mutation here by design.
                } elseif ($action === 'reject') {
                    // Update allocation status
                    $sql = "UPDATE plot_allocations 
                            SET status = 'rejected', notes = ?
                            WHERE id = ? AND tenant_id = ?";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([$notes, $allocationId, $tid]);
                } else {
                    $this->db->rollBack();
                    return $this->jsonError('Invalid action', 400);
                }

                $this->db->commit();

                // Log activity
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plot_allocation_processed', [
                    'allocation_id' => $allocationId,
                    'action' => $action,
                    'plot_id' => $allocation['plot_id']
                ]);

                return $this->jsonResponse([
                    'success' => true,
                    'message' => "Allocation {$action}d successfully"
                ]);
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        } catch (\Throwable $e) {
            $this->loggingService->error("Process Allocation error: " . $e->getMessage());
            return $this->jsonError('Failed to process allocation', 500);
        }
    }

    /**
     * Display plot development tracking
     */
    public function development()
    {
        try {
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $offset = ($page - 1) * $perPage;

            // Build query for development tracking
            $sql = "SELECT pd.*, p.plot_number, p.area_sqft, p.status as plot_status, c.name as colony_name"
                 . " FROM plot_development pd"
                 . " LEFT JOIN plots p ON pd.plot_number = p.plot_number"
                 . " LEFT JOIN colonies c ON p.colony_id = c.id"
                 . " WHERE 1=1";
            $params = [];

            // Apply filters
            if (!empty($search)) {
                $sql .= " AND (p.plot_number LIKE ? OR c.name LIKE ?)";
                $searchParam = '%' . $search . '%';
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            if (!empty($status)) {
                $sql .= " AND pd.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY pd.created_at DESC";

            // Count total
            $countSql = str_replace("SELECT pd.*, p.plot_number, p.area_sqft, p.status as plot_status, c.name as colony_name", "SELECT COUNT(DISTINCT pd.id) as total", $sql);
            $countSql = str_replace("ORDER BY pd.created_at DESC", "", $countSql);
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = ($countStmt->fetch()['total'] ?? 0);

            // Apply pagination
            $sql .= " LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $developments = $stmt->fetchAll();

            $data = [
                'page_title' => 'Plot Development - APS Dream Home',
                'active_page' => 'plot_management',
                'developments' => $developments,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
                'filters' => [
                    'search' => $search,
                    'status' => $status
                ]
            ];

            return $this->render('admin/plots/development', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Plot Development error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load development data');
            return $this->redirect('admin/plot_management');
        }
    }

    /**
     * Bulk update plot status
     */
    public function bulkUpdate()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $plotIds = $_POST['plot_ids'] ?? [];
            $status = $_POST['status'] ?? '';
            $notes = $_POST['notes'] ?? '';

            if (empty($plotIds) || empty($status)) {
                return $this->jsonError('Invalid parameters', 400);
            }

            $validStatuses = ['available', 'reserved', 'under_development', 'developed'];
            if (!in_array($status, $validStatuses)) {
                return $this->jsonError('Invalid status', 400);
            }

            $tid = (int)$this->tenantId();
            $updated = 0;
            $failed = 0;

            foreach ($plotIds as $plotId) {
                try {
                    $sql = "UPDATE plots SET status = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?";
                    $stmt = $this->db->prepare($sql);
                    $result = $stmt->execute([$status, (int)$plotId, $tid]);

                    if ($result) {
                        $updated++;

                        // Log each update
                        $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plot_bulk_updated', [
                            'plot_id' => $plotId,
                            'status' => $status,
                            'notes' => $notes
                        ]);
                    } else {
                        $failed++;
                    }
                } catch (\Throwable $e) {
                    $failed++;
                }
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => "Bulk update completed: {$updated} updated, {$failed} failed",
                'updated' => $updated,
                'failed' => $failed
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Bulk Update error: " . $e->getMessage());
            return $this->jsonError('Failed to perform bulk update', 500);
        }
    }

    /**
     * Get dashboard statistics
     */
    private function getDashboardStats(): array
    {
        try {
            $stats = [];

            // Total plots
            list($tSql, $tParams) = $this->tenantWhere();
            $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM plots WHERE 1=1" . $tSql, $tParams);
            $stats['total_plots'] = (int)($result['total'] ?? 0);

            // Plots by status
            list($tSql, $tParams) = $this->tenantWhere();
            $stats['by_status'] = $this->db->fetchAll("SELECT status, COUNT(*) as count FROM plots WHERE 1=1" . $tSql . " GROUP BY status", $tParams) ?: [];

            // Total area
            list($tSql, $tParams) = $this->tenantWhere();
            $result = $this->db->fetchOne("SELECT COALESCE(SUM(area_sqft), 0) as total FROM plots WHERE 1=1" . $tSql, $tParams);
            $stats['total_area'] = (float)($result['total'] ?? 0);

            // Developed area
            list($tSql, $tParams) = $this->tenantWhere();
            $result = $this->db->fetchOne("SELECT COALESCE(SUM(p.area_sqft), 0) as developed
                    FROM plots p
                    WHERE p.status = 'developed'" . $tSql, $tParams);
            $stats['developed_area'] = (float)($result['developed'] ?? 0);

            // Pending allocations
            $sql = "SELECT COUNT(*) as total FROM plot_allocations WHERE status = 'booked'";
            $result = $this->db->fetchOne($sql);
            $stats['pending_allocations'] = (int)($result['total'] ?? 0);

            return $stats;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Dashboard Stats error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get site summary
     */
    private function getSiteSummary(): array
    {
        try {
            $sql = "SELECT c.name as colony_name, 
                           COUNT(p.id) as plot_count,
                           COALESCE(SUM(p.area_sqft), 0) as total_area,
                           COUNT(CASE WHEN p.status = 'developed' THEN 1 END) as developed_plots
                    FROM colonies c
                    LEFT JOIN plots p ON c.id = p.colony_id
                    GROUP BY c.id, c.name
                    ORDER BY plot_count DESC
                    LIMIT 10";
            return $this->db->fetchAll($sql) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Site Summary error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent activity
     */
    private function getRecentActivity(): array
    {
        try {
            $activities = [];

            // Recent plot allocations
            $sql = "SELECT 'allocation' as type, pa.created_at, p.plot_number, u.name as user_name, pa.status
                    FROM plot_allocations pa
                    LEFT JOIN plots p ON pa.plot_id = p.id
                    LEFT JOIN users u ON pa.customer_id = u.id
                    ORDER BY pa.created_at DESC
                    LIMIT 5";
            $activities = array_merge($activities, $this->db->fetchAll($sql) ?: []);

            // Recent plot updates (plots has no updated_by column)
            list($tSql, $tParams) = $this->tenantWhere();
            $sql = "SELECT 'plot_update' as type, p.updated_at as created_at, p.plot_number, '' as user_name, p.status
                    FROM plots p
                    WHERE p.updated_at IS NOT NULL" . $tSql . "
                    ORDER BY p.updated_at DESC
                    LIMIT 5";
            $activities = array_merge($activities, $this->db->fetchAll($sql, $tParams) ?: []);

            // Sort by date and limit
            usort($activities, function ($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });

            return array_slice($activities, 0, 10);
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Recent Activity error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Export plot management data
     */
    public function export()
    {
        try {
            $format = $_GET['format'] ?? 'csv';
            $type = $_GET['type'] ?? 'plots';
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-t');

            switch ($type) {
                case 'plots':
                    $data = $this->getPlotsExport($startDate, $endDate);
                    break;
                case 'allocations':
                    $data = $this->getAllocationsExport($startDate, $endDate);
                    break;
                case 'development':
                    $data = $this->getDevelopmentExport($startDate, $endDate);
                    break;
                default:
                    $data = [];
            }

            if ($format === 'csv') {
                return $this->exportCSV($data, $type, $startDate, $endDate);
            } elseif ($format === 'json') {
                return $this->exportJSON($data, $type, $startDate, $endDate);
            }

            $this->setFlash('error', 'Invalid export format');
            return $this->redirect('admin/plot_management');
        } catch (\Throwable $e) {
            $this->loggingService->error("Plot Management Export error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to export data');
            return $this->redirect('admin/plot_management');
        }
    }

    /**
     * Import plots from CSV
     */
    public function import()
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            return $this->render('admin/plots/import', [
                'page_title' => 'Import Plots',
            ]);
        }

        $this->validateCsrfOrFail();

        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            $this->setFlash('error', 'Please select a valid CSV file');
            return $this->redirect('/admin/plots/import');
        }

        $file = $_FILES['import_file']['tmp_name'];
        $handle = fopen($file, 'r');
        if (!$handle) {
            $this->setFlash('error', 'Could not read the uploaded file');
            return $this->redirect('/admin/plots/import');
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            $this->setFlash('error', 'Empty or invalid CSV file');
            return $this->redirect('/admin/plots/import');
        }

        $required = ['plot_number', 'colony_id', 'area_sqft'];
        $missing = array_diff($required, $headers);
        if (!empty($missing)) {
            fclose($handle);
            $this->setFlash('error', 'Missing required columns: ' . implode(', ', $missing));
            return $this->redirect('/admin/plots/import');
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        $tid = $this->tenantId();

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($headers)) {
                $errors[] = 'Row ' . ($imported + $skipped + 1) . ': Column count mismatch';
                $skipped++;
                continue;
            }

            $data = array_combine($headers, $row);

            // Validate required fields
            if (empty($data['plot_number']) || empty($data['colony_id']) || empty($data['area_sqft'])) {
                $errors[] = 'Row ' . ($imported + $skipped + 1) . ': Missing required fields';
                $skipped++;
                continue;
            }

            // Check if plot already exists
            $existing = $this->db->fetchOne(
                "SELECT id FROM plots WHERE plot_number = ? AND colony_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""),
                array_merge([$data['plot_number'], (int)$data['colony_id']], $tid > 1 ? [$tid] : [])
            );

            if ($existing) {
                $errors[] = "Row " . ($imported + $skipped + 1) . ": Plot {$data['plot_number']} already exists in this colony";
                $skipped++;
                continue;
            }

            // Prepare plot data
            $plotData = [
                'colony_id' => (int)$data['colony_id'],
                'plot_number' => trim($data['plot_number']),
                'block' => trim($data['block'] ?? ''),
                'sector' => trim($data['sector'] ?? ''),
                'plot_type' => trim($data['plot_type'] ?? 'residential'),
                'area_sqft' => (float)($data['area_sqft'] ?? 0),
                'area_sqm' => (float)($data['area_sqm'] ?? 0),
                'frontage_ft' => (float)($data['frontage_ft'] ?? 0),
                'depth_ft' => (float)($data['depth_ft'] ?? 0),
                'price_per_sqft' => (float)($data['price_per_sqft'] ?? 0),
                'total_price' => (float)($data['total_price'] ?? 0),
                'status' => $data['status'] ?? 'available',
                'description' => trim($data['description'] ?? ''),
                'features' => trim($data['features'] ?? ''),
                'facing' => trim($data['facing'] ?? ''),
                'corner_plot' => !empty($data['corner_plot']) ? 1 : 0,
                'park_facing' => !empty($data['park_facing']) ? 1 : 0,
                'road_width_ft' => (float)($data['road_width_ft'] ?? 0),
                'latitude' => !empty($data['latitude']) ? (float)$data['latitude'] : null,
                'longitude' => !empty($data['longitude']) ? (float)$data['longitude'] : null,
                'is_featured' => !empty($data['is_featured']) ? 1 : 0,
                'is_active' => !empty($data['is_active']) ? 1 : 0,
            ];

            $cols = implode(', ', array_keys($plotData));
            $placeholders = ':' . implode(', :', array_keys($plotData));
            $sql = "INSERT INTO plots ($cols, tenant_id) VALUES ($placeholders, ?)";
            $params = array_values($plotData);
            $params[] = $tid;

            try {
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $imported++;
            } catch (\PDOException $e) {
                $errors[] = 'Row ' . ($imported + $skipped + 1) . ': ' . $e->getMessage();
                $skipped++;
            }
        }

        fclose($handle);

        if (!empty($errors)) {
            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plots_import', [
                'imported' => $imported,
                'skipped' => $skipped,
                'errors' => $errors,
            ]);
            $this->setFlash('warning', "Imported: $imported, Skipped: $skipped. Errors: " . count($errors));
        } else {
            $this->setFlash('success', "Successfully imported $imported plots");
        }

        return $this->redirect('/admin/plots/import');
    }

    /**
     * Download import template
     */
    public function downloadTemplate()
    {
        $filename = 'plots_import_template.csv';

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // Required columns
        $required = ['plot_number', 'colony_id', 'area_sqft'];
        // Optional columns
        $optional = [
            'block', 'sector', 'plot_type', 'area_sqm', 'frontage_ft', 'depth_ft',
            'price_per_sqft', 'total_price', 'status', 'description', 'features',
            'facing', 'corner_plot', 'park_facing', 'road_width_ft',
            'latitude', 'longitude', 'is_featured', 'is_active'
        ];

        $headers = array_merge($required, $optional);
        fputcsv($output, $headers);

        // Example row
        $example = array_merge(
            ['101', '1', '1200'],
            array_fill(0, count($optional), '')
        );
        fputcsv($output, $example);

        fclose($output);
        exit;
    }

    /**
     * Get plots data for export
     */
    private function getPlotsExport(string $startDate, string $endDate): array
    {
        try {
            list($tSql, $tParams) = $this->tenantWhere();
            $sql = "SELECT p.*, c.name as colony_name
                    FROM plots p
                    LEFT JOIN colonies c ON p.colony_id = c.id
                    WHERE p.created_at BETWEEN ? AND ?" . $tSql . "
                    ORDER BY p.created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(array_merge([$startDate, $endDate], $tParams));
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Plots Export error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get allocations data for export
     */
    private function getAllocationsExport(string $startDate, string $endDate): array
    {
        try {
            $sql = "SELECT pa.*, p.plot_number, u.name as requested_by_name, c.name as colony_name
                    FROM plot_allocations pa
                    LEFT JOIN plots p ON pa.plot_id = p.id
                    LEFT JOIN users u ON pa.customer_id = u.id
                    LEFT JOIN colonies c ON p.colony_id = c.id
                    WHERE pa.created_at BETWEEN ? AND ?
                    ORDER BY pa.created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$startDate, $endDate]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Allocations Export error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get development data for export
     */
    private function getDevelopmentExport(string $startDate, string $endDate): array
    {
        try {
            $sql = "SELECT pd.*, p.plot_number, c.name as colony_name
                    FROM plot_development pd
                    LEFT JOIN plots p ON pd.plot_number = p.plot_number
                    LEFT JOIN colonies c ON p.colony_id = c.id
                    WHERE pd.created_at BETWEEN ? AND ?
                    ORDER BY pd.created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$startDate, $endDate]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Development Export error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Export data as CSV
     */
    private function exportCSV(array $data, string $type, string $startDate, string $endDate): void
    {
        $filename = "plot_management_{$type}_{$startDate}_to_{$endDate}.csv";

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        if (!empty($data)) {
            // Header row
            fputcsv($output, array_keys($data[0]));

            // Data rows
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }

        fclose($output);
        exit;
    }

    /**
     * Export data as JSON
     */
    private function exportJSON(array $data, string $type, string $startDate, string $endDate): void
    {
        $filename = "plot_management_{$type}_{$startDate}_to_{$endDate}.json";

        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        echo json_encode([
            'type' => $type,
            'period' => ['start' => $startDate, 'end' => $endDate],
            'data' => $data,
            'exported_at' => date('Y-m-d H:i:s')
        ]);

        exit;
    }

    public function show($id = null)
    {
        if (!$id) { $this->redirect('/admin/plots'); return; }
        $this->data['page_title'] = 'Plot Details';
        $stmt = $this->db->prepare("SELECT p.*, c.name as colony_name, d.name as district_name, s.name as state_name FROM plots p LEFT JOIN colonies c ON p.colony_id = c.id LEFT JOIN districts d ON c.district_id = d.id LEFT JOIN states s ON d.state_id = s.id WHERE p.id = ?");
        $stmt->execute([$id]);
        $this->data['plot'] = $stmt->fetch() ?: [];
        if (empty($this->data['plot'])) {
            http_response_code(404);
            echo "Plot not found.";
            exit;
        }

        // Price history
        $phStmt = $this->db->prepare("SELECT ph.*, u.name as changed_by_name FROM price_history ph LEFT JOIN users u ON ph.changed_by = u.id WHERE ph.plot_id = ? ORDER BY ph.created_at DESC");
        $phStmt->execute([$id]);
        $this->data['priceHistory'] = $phStmt->fetchAll() ?: [];

        // Related bookings
        $bkStmt = $this->db->prepare("SELECT b.*, u.name as customer_name FROM bookings b LEFT JOIN users u ON b.customer_id = u.id WHERE b.plot_id = ? ORDER BY b.created_at DESC");
        $bkStmt->execute([$id]);
        $this->data['bookings'] = $bkStmt->fetchAll() ?: [];

        // Status history from plot_status_log
        try {
            $histStmt = $this->db->prepare("SELECT l.*, u.name AS changed_by_name FROM plot_status_log l LEFT JOIN users u ON u.id = l.changed_by WHERE l.plot_id = ? ORDER BY l.created_at DESC");
            $histStmt->execute([$id]);
            $this->data['history'] = $histStmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->data['history'] = [];
        }

        // S272: land source strip — parcel + kisan holdings + colony deal.
        $land = ['parcel' => null, 'holdings' => [], 'deal' => null, 'gata' => ''];
        try {
            $prow = $this->db->fetchRow("SELECT colony_id, gata_number, land_parcel_id FROM plots WHERE id = ?", [$id]);
            if ($prow) {
                $land['gata'] = (string)($prow['gata_number'] ?? '');
                if (!empty($prow['land_parcel_id'])) {
                    $land['parcel'] = $this->db->fetchRow("SELECT * FROM land_parcels WHERE id = ?", [(int)$prow['land_parcel_id']]) ?: null;
                }
                if (!$land['parcel'] && $land['gata'] !== '') {
                    $land['parcel'] = $this->db->fetchRow("SELECT * FROM land_parcels WHERE colony_id = ? AND khasra_no = ? LIMIT 1", [(int)$prow['colony_id'], $land['gata']]) ?: null;
                }
                $gk = ($land['parcel']['khasra_no'] ?? null) ?: ($land['gata'] !== '' ? $land['gata'] : null);
                if ($gk) {
                    $land['holdings'] = $this->db->fetchAll("SELECT * FROM farmer_land_holdings WHERE khasra_number = ?", [$gk]) ?: [];
                    foreach ($land['holdings'] as &$h) {
                        $h['farmer_name'] = null;
                        $fid = (int)($h['farmer_id'] ?? 0);
                        if ($fid > 0) {
                            foreach (['farmers', 'farmer_profiles'] as $ft) {
                                try {
                                    $fr = $this->db->fetchRow("SELECT * FROM `$ft` WHERE id = ? LIMIT 1", [$fid]);
                                } catch (\Throwable $e) { $fr = null; }
                                if ($fr) {
                                    $h['farmer_name'] = $fr['full_name'] ?? $fr['name'] ?? $fr['farmer_name'] ?? ('#' . $fid);
                                    break;
                                }
                            }
                            if ($h['farmer_name'] === null) $h['farmer_name'] = '#' . $fid;
                        }
                    }
                    unset($h);
                }
                $land['deal'] = $this->db->fetchRow("SELECT total_consideration, advance_paid, balance_amount, status, registration_number FROM land_deals WHERE colony_id = ? ORDER BY id DESC LIMIT 1", [(int)$prow['colony_id']]) ?: null;
            }
        } catch (\Throwable $e) { error_log("PlotManagementController@show land strip: " . $e->getMessage()); }
        $this->data['land'] = $land;

        $this->render('admin/plots/show');
    }

    /**
     * EMI schedule for a plot — read-only view of installments for the plot's bookings.
     * GET only; never mutates. Tenant-scoped.
     */
    public function emiSchedule($id = null)
    {
        if (!$id) {
            $this->redirect('/admin/plots');
            return;
        }
        $plotId = (int)$id;
        $tid = (int)$this->tenantId();

        // Plot (tenant-scoped)
        $plotSql = "SELECT p.*, c.name AS colony_name
                    FROM plots p
                    LEFT JOIN colonies c ON p.colony_id = c.id
                    WHERE p.id = ?";
        $plotParams = [$plotId];
        if ($tid > 1) {
            $plotSql .= " AND p.tenant_id = ?";
            $plotParams[] = $tid;
        }
        $stmt = $this->db->prepare($plotSql);
        $stmt->execute($plotParams);
        $plot = $stmt->fetch() ?: [];

        if (empty($plot)) {
            http_response_code(404);
            echo 'Plot not found.';
            exit;
        }

        // Canonical bookings live in plot_bookings (the EMI schedule FKs here).
        $bkSql = "SELECT pb.*, COALESCE(pb.customer_name, u.name) AS customer_name,
                         pb.total_plot_value AS total_amount, pb.channel AS booking_type
                  FROM plot_bookings pb
                  LEFT JOIN users u ON pb.customer_id = u.id
                  WHERE pb.plot_id = ?";
        $bkParams = [$plotId];
        if ($tid > 1) {
            $bkSql .= " AND pb.tenant_id = ?";
            $bkParams[] = $tid;
        }
        $bkSql .= " ORDER BY pb.created_at DESC";
        $stmt = $this->db->prepare($bkSql);
        $stmt->execute($bkParams);
        $bookings = $stmt->fetchAll() ?: [];

        $schedules = [];
        $plans = [];
        if (!empty($bookings)) {
            $bookingIds = array_values(array_filter(array_column($bookings, 'id')));
            if (!empty($bookingIds)) {
                $ph = implode(',', array_fill(0, count($bookingIds), '?'));
                // Canonical schedule table (same one EMIAutomationService drives).
                // installment_no is aliased to emi_number for the shared view.
                $schSql = "SELECT s.*, s.installment_no AS emi_number,
                                  (COALESCE(s.late_fee,0) + COALESCE(s.accrued_penalty,0)) AS late_fee
                           FROM booking_payment_schedules s WHERE s.booking_id IN ($ph)";
                $schParams = $bookingIds;
                if ($tid > 1) {
                    $schSql .= " AND s.tenant_id = ?";
                    $schParams[] = $tid;
                }
                $schSql .= " ORDER BY s.due_date ASC, s.installment_no ASC";
                try {
                    $stmt = $this->db->prepare($schSql);
                    $stmt->execute($schParams);
                    $schedules = $stmt->fetchAll() ?: [];
                } catch (\Throwable $e) {
                    error_log('PlotManagementController@emiSchedule canonical: ' . $e->getMessage());
                    $schedules = [];
                }

                // Plans for the customers who booked this plot (tenant-scoped)
                $customerIds = array_values(array_unique(array_filter(array_column($bookings, 'customer_id'))));
                if (!empty($customerIds)) {
                    $cph = implode(',', array_fill(0, count($customerIds), '?'));
                    $planSql = "SELECT e.*, u.name AS customer_name
                                FROM emi_plans e
                                LEFT JOIN users u ON e.customer_id = u.id
                                WHERE e.customer_id IN ($cph)";
                    $planParams = $customerIds;
                    if ($tid > 1) {
                        $planSql .= " AND e.tenant_id = ?";
                        $planParams[] = $tid;
                    }
                    $stmt = $this->db->prepare($planSql);
                    $stmt->execute($planParams);
                    $plans = $stmt->fetchAll() ?: [];
                }
            }
        }

        $this->data['page_title'] = 'EMI Schedule - Plot ' . ($plot['plot_number'] ?? ('#' . $plotId));
        $this->data['plot'] = $plot;
        $this->data['bookings'] = $bookings;
        $this->data['schedules'] = $schedules;
        $this->data['plans'] = $plans;
        $this->render('admin/plots/emi_schedule');
    }

    /**
     * Record a payment against one installment of this plot's booking.
     * POST + global CSRF gate. Writes a receipt and updates the canonical schedule.
     */
    public function recordEmiPayment($id = null)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo 'Invalid request method';
            exit;
        }
        $plotId = (int)$id;
        $tid = (int)$this->tenantId();
        $installmentId = (int)($_POST['installment_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $mode = preg_replace('/[^a-z_]/i', '', (string)($_POST['payment_mode'] ?? 'neft'));
        $ref = trim((string)($_POST['transaction_ref'] ?? ''));
        $depositTo = trim((string)($_POST['deposit_to'] ?? ''));

        if ($plotId <= 0 || $installmentId <= 0 || $amount <= 0) {
            $this->setFlash('error', 'Invalid payment details.');
            return $this->redirect('admin/plots/' . $plotId . '/emi-schedule');
        }
        if (!in_array(strtolower($mode), ['neft', 'upi', 'cheque', 'cash', 'card', 'online', 'bank_transfer'], true)) {
            $mode = 'neft';
        }
        if (strtolower($mode) !== 'cash' && $ref === '') {
            $this->setFlash('error', 'Transaction/UTR/cheque reference is required for non-cash payments.');
            return $this->redirect('admin/plots/' . $plotId . '/emi-schedule');
        }
        if ($depositTo !== '') {
            $ref = trim($ref . ($ref !== '' ? ' | ' : '') . 'Deposited to: ' . mb_substr($depositTo, 0, 120));
        }

        // Installment must belong to a booking of THIS plot (tenant-scoped).
        $sql = "SELECT s.*, pb.id AS pb_id, p.plot_number
                FROM booking_payment_schedules s
                JOIN plot_bookings pb ON s.booking_id = pb.id
                JOIN plots p ON p.id = pb.plot_id
                WHERE s.id = ? AND pb.plot_id = ?";
        $params = [$installmentId, $plotId];
        if ($tid > 1) { $sql .= " AND s.tenant_id = ? AND pb.tenant_id = ?"; $params[] = $tid; $params[] = $tid; }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $inst = $stmt->fetch();

        if (!$inst) {
            $this->setFlash('error', 'Installment not found for this plot.');
            return $this->redirect('admin/plots/' . $plotId . '/emi-schedule');
        }

        try {
            $this->db->beginTransaction();
            $receiptNo = 'APS-EMI-' . date('Ymd') . '-' . str_pad((string)$installmentId, 5, '0', STR_PAD_LEFT);
            $this->db->execute(
                "INSERT INTO booking_payment_receipts
                 (tenant_id, booking_id, installment_id, receipt_number, receipt_date, amount, payment_mode, transaction_ref, collected_by, status, notes, created_at)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, 'cleared', ?, NOW())",
                [$tid, $inst['booking_id'], $installmentId, $receiptNo, $amount, $mode, $ref !== '' ? $ref : null,
                 $this->getUserId(), 'Recorded from plot EMI schedule']
            );
            $this->db->execute(
                "UPDATE booking_payment_schedules
                 SET paid_amount = COALESCE(paid_amount,0) + ?,
                     paid_date = CURDATE(),
                     status = CASE WHEN COALESCE(paid_amount,0) + ? >= amount THEN 'paid' ELSE 'partial' END,
                     updated_at = NOW()
                 WHERE id = ?",
                [$amount, $amount, $installmentId]
            );
            $this->db->commit();

            // Best-effort cash custody trail.
            try {
                $cbMode = match (strtolower((string)$mode)) {
                    'cash' => 'cash',
                    'cheque' => 'cheque',
                    default => 'upi',
                };
                $this->db->execute(
                    "INSERT INTO daily_cash_book (tenant_id, transaction_date, transaction_type, reference_type, reference_id, party_name, party_ledger, amount, payment_mode, narration, voucher_number, bank_account_id, recorded_by, approved_by, created_at)
                     VALUES (?, CURDATE(), 'receipt', 'booking_payment_receipt', ?, ?, 'emi', ?, ?, ?, ?, NULL, ?, ?, NOW())",
                    [
                        $tid ?: 1,
                        (int)$inst['booking_id'],
                        'Booking#' . (int)$inst['booking_id'],
                        (float)$amount,
                        $cbMode,
                        mb_substr('EMI receipt ' . $receiptNo . ' | plot#' . $plotId . ($ref !== '' ? ' | ref=' . $ref : ''), 0, 500),
                        $receiptNo,
                        (int)$this->getUserId(),
                        (int)$this->getUserId(),
                    ]
                );
            } catch (\Throwable $e) { error_log('PlotManagementController EMI cashbook log failed: ' . $e->getMessage()); }
            $this->db->commit();
            $this->setFlash('success', 'EMI payment recorded: ₹' . number_format($amount) . ' (' . strtoupper($mode) . ').');
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('PlotManagementController@recordEmiPayment: ' . $e->getMessage());
            $this->setFlash('error', 'Could not record payment: ' . $e->getMessage());
        }
        return $this->redirect('admin/plots/' . $plotId . '/emi-schedule');
    }

    /**
     * Document / registry status for a plot — read-only.
     * Pulls booking documents, registry/eSign status and any generated docs.
     * GET only; never mutates. Tenant-scoped.
     */
    public function documents($id = null)
    {
        if (!$id) {
            $this->redirect('/admin/plots');
            return;
        }
        $plotId = (int)$id;
        $tid = (int)$this->tenantId();

        // Plot (tenant-scoped)
        $plotSql = "SELECT p.*, c.name AS colony_name
                    FROM plots p
                    LEFT JOIN colonies c ON p.colony_id = c.id
                    WHERE p.id = ?";
        $plotParams = [$plotId];
        if ($tid > 1) {
            $plotSql .= " AND p.tenant_id = ?";
            $plotParams[] = $tid;
        }
        $stmt = $this->db->prepare($plotSql);
        $stmt->execute($plotParams);
        $plot = $stmt->fetch() ?: [];

        if (empty($plot)) {
            http_response_code(404);
            echo 'Plot not found.';
            exit;
        }

        // Canonical bookings = plot_bookings (docs/emi FK here). Registry fields live in the
        // legacy `bookings` sidecar — merge the latest one per plot by plot_id.
        $bkSql = "SELECT pb.*, COALESCE(pb.customer_name, u.name) AS customer_name
                  FROM plot_bookings pb
                  LEFT JOIN users u ON pb.customer_id = u.id
                  WHERE pb.plot_id = ?";
        $bkParams = [$plotId];
        if ($tid > 1) {
            $bkSql .= " AND pb.tenant_id = ?";
            $bkParams[] = $tid;
        }
        $bkSql .= " ORDER BY pb.created_at DESC";
        $stmt = $this->db->prepare($bkSql);
        $stmt->execute($bkParams);
        $bookings = $stmt->fetchAll() ?: [];

        if (!empty($bookings)) {
            $regSql = "SELECT registry_status, registry_date, registry_number,
                              mutation_status, mutation_date, mutation_number,
                              possession_status, possession_date
                       FROM bookings WHERE plot_id = ?";
            $regParams = [$plotId];
            if ($tid > 1) { $regSql .= " AND tenant_id = ?"; $regParams[] = $tid; }
            $regSql .= " ORDER BY created_at DESC LIMIT 1";
            $rstmt = $this->db->prepare($regSql);
            $rstmt->execute($regParams);
            $reg = $rstmt->fetch() ?: [];
            foreach ($bookings as &$b) {
                foreach ($reg as $k => $v) { $b[$k] = $v; }
            }
            unset($b);
        }

        $documents = [];
        $generated = [];
        if (!empty($bookings)) {
            $bookingIds = array_values(array_filter(array_column($bookings, 'id')));
            if (!empty($bookingIds)) {
                $ph = implode(',', array_fill(0, count($bookingIds), '?'));
                $docSql = "SELECT d.*, pb.booking_number
                           FROM booking_documents d
                           LEFT JOIN plot_bookings pb ON d.booking_id = pb.id
                           WHERE d.booking_id IN ($ph)";
                $docParams = $bookingIds;
                if ($tid > 1) {
                    $docSql .= " AND d.tenant_id = ?";
                    $docParams[] = $tid;
                }
                $docSql .= " ORDER BY d.created_at DESC";
                $stmt = $this->db->prepare($docSql);
                $stmt->execute($docParams);
                $documents = $stmt->fetchAll() ?: [];

                // Generated docs attached to these bookings (tenant-scoped)
                $genSql = "SELECT g.* FROM generated_documents g
                           WHERE g.entity_type = 'booking' AND g.entity_id IN ($ph)";
                $genParams = $bookingIds;
                if ($tid > 1) {
                    $genSql .= " AND g.tenant_id = ?";
                    $genParams[] = $tid;
                }
                $genSql .= " ORDER BY g.generated_at DESC";
                try {
                    $stmt = $this->db->prepare($genSql);
                    $stmt->execute($genParams);
                    $generated = $stmt->fetchAll() ?: [];
                } catch (\Throwable $e) {
                    error_log('PlotManagementController@documents generated docs: ' . $e->getMessage());
                    $generated = [];
                }
            }
        }

        $this->data['page_title'] = 'Documents - Plot ' . ($plot['plot_number'] ?? ('#' . $plotId));
        $this->data['plot'] = $plot;
        $this->data['bookings'] = $bookings;
        $this->data['documents'] = $documents;
        $this->data['generated'] = $generated;
        $this->render('admin/plots/documents');
    }

    public function edit($id = null)
    {
        if (!$id) { $this->redirect('/admin/plots'); return; }
        $this->data['page_title'] = 'Edit Plot';
        $stmt = $this->db->prepare("SELECT p.*, c.name as colony_name FROM plots p LEFT JOIN colonies c ON p.colony_id = c.id WHERE p.id = ?");
        $stmt->execute([$id]);
        $this->data['plot'] = $stmt->fetch() ?: [];

        // S272: gata source list for this plot's colony (edit-time linking).
        try {
            $this->data['gata_parcels'] = $this->db->fetchAll(
                "SELECT id, colony_id, khasra_no, village, area_bigha FROM land_parcels WHERE colony_id = ? ORDER BY khasra_no",
                [(int)($this->data['plot']['colony_id'] ?? 0)]
            ) ?: [];
        } catch (\Throwable $e) { $this->data['gata_parcels'] = []; }

        // Price history for edit view
        $phStmt = $this->db->prepare("SELECT * FROM price_history WHERE plot_id = ? ORDER BY created_at DESC LIMIT 10");
        $phStmt->execute([$id]);
        $this->data['priceHistory'] = $phStmt->fetchAll() ?: [];
        $this->data['plc_rates'] = \App\Services\Pricing\PlcService::rates();

        $this->render('admin/plots/edit');
    }

    public function update($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $data = $_POST;

            // Get old values for price change detection
            $old = $this->db->fetchRow("SELECT total_price, price_per_sqft, negotiated_price, negotiated_price_approved, negotiated_price_approved_by, negotiated_price_approved_at, status, colony_id FROM plots WHERE id = ?", [$id]);
            if (!$old) {
                $this->setFlash('error', 'Plot not found');
                return $this->redirect('/admin/plots');
            }

            // Calculate dimension if width and length provided
            $width = floatval($data['width_ft'] ?? 0);
            $length = floatval($data['length_ft'] ?? 0);
            $dimLabel = $data['dimension_label'] ?? '';
            if ($width > 0 && $length > 0 && empty($dimLabel)) {
                $dimLabel = $width . 'x' . $length;
            }
            $areaSqft = floatval($data['area_sqft'] ?? ($width * $length));
            // PLC breakdown — server-side recompute from base + flags.
            \App\Services\Pricing\PlcService::ensureColumns($this->db);
            $basePps = floatval($data['base_price_per_sqft'] ?? $old['price_per_sqft']);
            $plc = \App\Services\Pricing\PlcService::calculate(
                $basePps, $areaSqft,
                !empty($data['corner_plot']), !empty($data['park_facing']),
                floatval($data['road_width_ft'] ?? 0),
                ['colony_id' => (int)($old['colony_id'] ?? 0), 'facing' => trim((string)($data['facing'] ?? ''))]
            );
            $pricePerSqft = $plc['final_pps'];
            $totalPrice = $plc['total'];

            $tid = (int)$this->tenantId();

            // S264: editing the negotiated price voids any prior approval —
            // the discount-approval workflow (ColonyPricingService) writes its own
            // approved=1 directly, so only a hand-edit here resets the flag.
            $newNp = !empty($data['negotiated_price']) ? floatval($data['negotiated_price']) : null;
            $npChanged = ($newNp ?? 0) != floatval($old['negotiated_price'] ?? 0);
            $npApproved = $npChanged ? 0 : (int)($old['negotiated_price_approved'] ?? 0);
            $npApprovedBy = $npChanged ? null : ($old['negotiated_price_approved_by'] ?? null);
            $npApprovedAt = $npChanged ? null : ($old['negotiated_price_approved_at'] ?? null);

            // S272: land source (same rule as store; colony is fixed — cross-colony
            // parcel rejected back to the edit form).
            $parcelId = intval($data['land_parcel_id'] ?? 0);
            $gataNo = trim((string)($data['gata_number'] ?? ''));
            $khasraNo = '';
            if ($parcelId > 0) {
                try {
                    $parcel = $this->db->fetchRow("SELECT id, colony_id, khasra_no FROM land_parcels WHERE id = ?", [$parcelId]);
                } catch (\Throwable $e) { $parcel = null; }
                if (!$parcel || (int)$parcel['colony_id'] !== (int)($old['colony_id'] ?? 0)) {
                    $this->setFlash('error', 'Selected gata belongs to another colony');
                    return $this->redirect('/admin/plots/' . $id . '/edit');
                }
                $gataNo = (string)$parcel['khasra_no'];
                $khasraNo = (string)$parcel['khasra_no'];
            } else {
                $parcelId = null;
            }

            $this->db->execute("UPDATE plots SET
                plot_number = ?, block = ?, sector = ?, plot_type = ?,
                area_sqft = ?, area_sqm = ?, width_ft = ?, length_ft = ?, dimension_label = ?,
                frontage_ft = ?, depth_ft = ?, road_width_ft = ?,
                base_price_per_sqft = ?, plc_amount = ?, final_price_per_sqft = ?, price_per_sqft = ?, total_price = ?,
                negotiated_price = ?, negotiated_price_approved = ?, negotiated_price_approved_by = ?, negotiated_price_approved_at = ?, gata_number = ?, khasra_number = ?, land_parcel_id = ?, price_override_reason = ?, status = ?,
                facing = ?, corner_plot = ?, park_facing = ?,
                booking_amount = ?, total_paid = ?, payment_status = ?,
                description = ?
                WHERE id = ? AND tenant_id = ?", [
                $data['plot_number'], $data['block'] ?? '', $data['sector'] ?? '', $data['plot_type'] ?? 'residential',
                $areaSqft, floatval($data['area_sqm'] ?? 0), $width, $length, $dimLabel,
                floatval($data['frontage_ft'] ?? 0), floatval($data['depth_ft'] ?? 0), floatval($data['road_width_ft'] ?? 0),
                $basePps, $plc['plc_amount'], $plc['final_pps'], $pricePerSqft, $totalPrice,
                !empty($data['negotiated_price']) ? floatval($data['negotiated_price']) : null,
                $npApproved, $npApprovedBy, $npApprovedAt,
                ($gataNo !== '' ? $gataNo : null), ($khasraNo !== '' ? $khasraNo : null), $parcelId,
                $data['price_override_reason'] ?? '', $data['status'] ?? 'available',
                $data['facing'] ?? '', !empty($data['corner_plot']) ? 1 : 0, !empty($data['park_facing']) ? 1 : 0,
                floatval($data['booking_amount'] ?? 0), floatval($data['total_paid'] ?? 0), $data['payment_status'] ?? 'pending',
                $data['description'] ?? '', $id, $tid
            ]);

            // Log price change to price_history
            $newTotal = $totalPrice;
            if (floatval($old['total_price']) != $newTotal) {
                $changeType = $plc['plc_amount'] > 0 ? 'plc'
                    : ((!empty($data['negotiated_price']) && floatval($data['negotiated_price']) > 0) ? 'negotiated' : 'override');
                $this->db->insert('price_history', [
                    'plot_id' => $id,
                    'old_price' => $old['total_price'],
                    'new_price' => $newTotal,
                    'old_price_per_sqft' => $old['price_per_sqft'],
                    'new_price_per_sqft' => $pricePerSqft,
                    'change_type' => $changeType,
                    'reason' => trim(($data['price_override_reason'] ?? 'Price updated by admin')
                        . ($plc['plc_amount'] > 0 ? ' [PLC: ' . implode(', ', $plc['breakdown']) . ']' : '')),
                    'changed_by' => $_SESSION['user_id'] ?? 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'tenant_id' => $tid,
                ]);
            }

            // Log status change
            if ($old['status'] != $data['status']) {
                try {
                    $this->db->insert('plot_status_log', [
                        'plot_id' => $id,
                        'old_status' => $old['status'],
                        'new_status' => $data['status'],
                        'changed_by' => $_SESSION['user_id'] ?? 1,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {
                    // status log table may not exist, skip
                            error_log("PlotManagementController.php: " . $e->getMessage());
                }
            }

            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plot_updated', [
                'plot_id' => $id,
                'price_changed' => floatval($old['total_price']) != $newTotal
            ]);

            $this->bustPlotCaches();
            $this->setFlash('success', 'Plot updated successfully');
            return $this->redirect('/admin/plots/' . $id);
        } catch (\Throwable $e) {
            $this->loggingService->error("Plot Update error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to update plot: ' . $e->getMessage());
            return $this->redirect('/admin/plots/' . $id . '/edit');
        }
    }

    public function destroy($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $this->db->execute("UPDATE plots SET is_active = 0 WHERE id = ? AND tenant_id = ?", [$id, $tid]);
            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plot_deactivated', ['plot_id' => $id]);
            $this->setFlash('success', 'Plot deactivated successfully');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to deactivate plot: ' . $e->getMessage());
        }
        $this->redirect('/admin/plots');
    }

    public function checkAvailability()
    {
        header('Content-Type: application/json');
        $plotId = $_GET['id'] ?? 0;
        if ($plotId) {
            $plot = $this->db->fetchRow("SELECT id, status FROM plots WHERE id = ? AND is_active = 1", [$plotId]);
            echo json_encode(['available' => $plot && $plot['status'] === 'available', 'status' => $plot['status'] ?? 'not_found']);
        } else {
            echo json_encode(['available' => false, 'error' => 'No plot ID provided']);
        }
        exit;
    }

    public function updateStatus($id)
    {
        header('Content-Type: application/json');
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['available', 'booked', 'sold', 'hold', 'reserved'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            exit;
        }
        try {
            $tid = (int)$this->tenantId();
            $old = $this->db->fetchOne("SELECT status FROM plots WHERE id = ?", [$id]);
            $this->db->execute("UPDATE plots SET status = ? WHERE id = ? AND tenant_id = ?", [$status, $id, $tid]);
            try {
                $this->db->insert('plot_status_log', [
                    'plot_id' => $id, 'old_status' => $old, 'new_status' => $status,
                    'changed_by' => $_SESSION['user_id'] ?? 1, 'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) { error_log('PlotManagementController updateStatus log: ' . $e->getMessage()); }
            echo json_encode(['success' => true, 'message' => 'Status updated to ' . $status]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Batch price revision wizard — preview (GET).
     * GET /admin/plots/batch-pricing?colony_id=&status=available&mode=flat|pct&value=
     */
    public function batchPricingForm()
    {
        $this->requireAdmin();
        try {
            $colonies = $this->db->fetchAll("SELECT id, name FROM colonies ORDER BY name") ?: [];
        } catch (\Throwable $e) { $colonies = []; }
        $preview = [];
        $params = [
            'colony_id' => (int)($_GET['colony_id'] ?? 0),
            'status' => (string)($_GET['status'] ?? 'available'),
            'mode' => (string)($_GET['mode'] ?? 'flat'),
            'value' => (float)($_GET['value'] ?? 0),
            'block' => (string)($_GET['block'] ?? ''),
            'sector' => (string)($_GET['sector'] ?? ''),
            'phase' => (string)($_GET['phase'] ?? ''),
            'plot_type' => (string)($_GET['plot_type'] ?? ''),
        ];
        if ($params['colony_id'] > 0 && $params['value'] != 0) {
            $preview = $this->computeBatchPreview($params['colony_id'], $params['status'], $params['mode'], $params['value'], $params);
        }
        $this->render('admin/plots/batch-pricing', [
            'page_title' => 'Batch Price Revision',
            'colonies' => $colonies,
            'params' => $params,
            'preview' => $preview,
        ]);
    }

    /**
     * Batch price revision — atomic apply (POST).
     * Applies the hike to BASE rate, then recomputes PLC per plot so the
     * breakdown stays consistent. All-or-nothing transaction + audit rows.
     */
    public function batchPricingApply()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }
        $this->validateCsrfOrFail();
        $colonyId = (int)($_POST['colony_id'] ?? 0);
        $status = (string)($_POST['status'] ?? 'available');
        $mode = (string)($_POST['mode'] ?? 'flat');
        $value = (float)($_POST['value'] ?? 0);
        $extra = [
            'block' => (string)($_POST['block'] ?? ''),
            'sector' => (string)($_POST['sector'] ?? ''),
            'phase' => (string)($_POST['phase'] ?? ''),
            'plot_type' => (string)($_POST['plot_type'] ?? ''),
        ];
        if ($colonyId <= 0 || $value == 0) {
            $this->setFlash('error', 'Colony and a non-zero adjustment are required.');
            return $this->redirect('/admin/plots/batch-pricing');
        }
        \App\Services\Pricing\PlcService::ensureColumns($this->db);
        $rows = $this->computeBatchPreview($colonyId, $status, $mode, $value, $extra);
        if (empty($rows)) {
            $this->setFlash('error', 'No plots match the selected colony/status.');
            return $this->redirect('/admin/plots/batch-pricing');
        }
        $tid = (int)$this->tenantId();
        $me = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1;
        $inTxn = false;
        $this->db->beginTransaction();
        $inTxn = true;
        try {
            foreach ($rows as $r) {
                $this->db->execute(
                    "UPDATE plots SET base_price_per_sqft = ?, plc_amount = ?, final_price_per_sqft = ?, price_per_sqft = ?, total_price = ? WHERE id = ? AND tenant_id = ?",
                    [$r['new_base'], $r['new_plc'], $r['new_final_pps'], $r['new_final_pps'], $r['new_total'], $r['id'], $tid]
                );
                $this->db->insert('price_history', [
                    'plot_id' => $r['id'],
                    'old_price' => $r['old_total'], 'new_price' => $r['new_total'],
                    'old_price_per_sqft' => $r['old_pps'], 'new_price_per_sqft' => $r['new_final_pps'],
                    'change_type' => 'bulk_update',
                    'reason' => 'Batch Price Revision (' . $mode . ' ' . $value . ')',
                    'changed_by' => $me,
                    'created_at' => date('Y-m-d H:i:s'),
                    'tenant_id' => $tid,
                ]);
            }
            $this->db->commit();
            $inTxn = false;
            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'batch_price_revision', [
                'colony_id' => $colonyId, 'status' => $status, 'mode' => $mode, 'value' => $value, 'count' => count($rows),
            ]);
            $this->setFlash('success', count($rows) . ' plots revised successfully.');
        } catch (\Throwable $e) {
            if ($inTxn) { try { $this->db->rollBack(); } catch (\Throwable $ignored) {} }
            $this->loggingService->error('Batch pricing apply: ' . $e->getMessage());
            $this->setFlash('error', 'Batch revision failed — no prices changed: ' . $e->getMessage());
        }
        return $this->redirect('/admin/plots/batch-pricing?colony_id=' . $colonyId . '&status=' . urlencode($status));
    }

    /**
     * Shared preview math (used by both preview + apply so they always agree).
     */
    private function computeBatchPreview(int $colonyId, string $status, string $mode, float $value, array $extra = []): array
    {
        $where = "colony_id = ? AND is_active = 1";
        $params = [$colonyId];
        if ($status !== '' && $status !== 'all') { $where .= " AND status = ?"; $params[] = $status; }
        // Targeted revision filters (block/sector/phase/plot type) - values bound, never interpolated.
        if (trim((string)($extra['block'] ?? '')) !== '') { $where .= " AND block = ?"; $params[] = trim((string)$extra['block']); }
        if (trim((string)($extra['sector'] ?? '')) !== '') { $where .= " AND sector = ?"; $params[] = trim((string)$extra['sector']); }
        if (trim((string)($extra['phase'] ?? '')) !== '') { $where .= " AND phase = ?"; $params[] = trim((string)$extra['phase']); }
        if (in_array((string)($extra['plot_type'] ?? ''), ['residential', 'commercial', 'industrial', 'mixed'], true)) { $where .= " AND plot_type = ?"; $params[] = (string)$extra['plot_type']; }
        list($tSql, $tParams) = $this->tenantWhere();
        $plots = $this->db->fetchAll(
            "SELECT id, plot_number, base_price_per_sqft, price_per_sqft, total_price, area_sqft, corner_plot, park_facing, road_width_ft, facing FROM plots WHERE $where" . $tSql . " ORDER BY plot_number",
            array_merge($params, $tParams)
        ) ?: [];
        $out = [];
        foreach ($plots as $p) {
            $oldBase = (float)($p['base_price_per_sqft'] ?? 0) > 0 ? (float)$p['base_price_per_sqft'] : (float)($p['price_per_sqft'] ?? 0);
            $newBase = ($mode === 'pct') ? $oldBase * (1 + $value / 100) : $oldBase + $value;
            if ($newBase < 0) $newBase = 0;
            $plc = \App\Services\Pricing\PlcService::calculate(
                $newBase, (float)($p['area_sqft'] ?? 0),
                !empty($p['corner_plot']), !empty($p['park_facing']), (float)($p['road_width_ft'] ?? 0),
                ['colony_id' => $colonyId, 'facing' => (string)($p['facing'] ?? ''), 'id' => (int)$p['id'], 'plot_number' => $p['plot_number'] ?? '']
            );
            $out[] = [
                'id' => (int)$p['id'],
                'plot_number' => $p['plot_number'] ?? '',
                'old_base' => round($oldBase, 2),
                'new_base' => round($newBase, 2),
                'old_pps' => (float)($p['price_per_sqft'] ?? 0),
                'new_final_pps' => $plc['final_pps'],
                'old_total' => (float)($p['total_price'] ?? 0),
                'new_total' => $plc['total'],
                'new_plc' => $plc['plc_amount'],
            ];
        }
        return $out;
    }

    /**
     * Inventory aging & sales velocity report.
     * GET /admin/plots/aging-report?colony_id=&bucket=
     * Buckets: fast (<30d), normal (30-90d), slow (90-180d), stagnant (>180d).
     */
    public function agingReport()
    {
        $this->requireAdmin();
        try {
            $colonies = $this->db->fetchAll("SELECT id, name FROM colonies ORDER BY name") ?: [];
        } catch (\Throwable $e) { $colonies = []; }
        $colonyId = (int)($_GET['colony_id'] ?? 0);
        $bucket = (string)($_GET['bucket'] ?? '');
        $where = "p.is_active = 1 AND p.status = 'available'";
        $params = [];
        if ($colonyId > 0) { $where .= " AND p.colony_id = ?"; $params[] = $colonyId; }
        list($tSql, $tParams) = $this->tenantWhere();
        try {
            $rows = $this->db->fetchAll(
                "SELECT p.id, p.plot_number, p.total_price, p.created_at, p.colony_id,
                        c.name AS colony_name, DATEDIFF(NOW(), p.created_at) AS age_in_days
                 FROM plots p LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE $where" . $tSql . " ORDER BY age_in_days DESC",
                array_merge($params, $tParams)
            ) ?: [];
        } catch (\Throwable $e) { $rows = []; }
        $buckets = ['fast' => 0, 'normal' => 0, 'slow' => 0, 'stagnant' => 0];
        $values = ['fast' => 0, 'normal' => 0, 'slow' => 0, 'stagnant' => 0];
        foreach ($rows as &$r) {
            $age = (int)($r['age_in_days'] ?? 0);
            $b = $age < 30 ? 'fast' : ($age <= 90 ? 'normal' : ($age <= 180 ? 'slow' : 'stagnant'));
            $r['bucket'] = $b;
            $buckets[$b]++;
            $values[$b] += (float)($r['total_price'] ?? 0);
        }
        unset($r);
        if ($bucket !== '' && isset($buckets[$bucket])) {
            $rows = array_values(array_filter($rows, function ($r) use ($bucket) { return $r['bucket'] === $bucket; }));
        }
        $this->render('admin/plots/aging-report', [
            'page_title' => 'Inventory Aging Report',
            'colonies' => $colonies,
            'colony_id' => $colonyId,
            'bucket' => $bucket,
            'buckets' => $buckets,
            'values' => $values,
            'rows' => $rows,
        ]);
    }

    /**
     * Bulk price update for a colony/block
     */
    public function bulkPriceUpdate()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid method', 400);
        }
        try {
            $colonyId = intval($_POST['colony_id'] ?? 0);
            $block = $_POST['block'] ?? '';
            $newPps = floatval($_POST['new_price_per_sqft'] ?? 0);
            $reason = $_POST['reason'] ?? 'Bulk price update';

            if (!$colonyId || $newPps <= 0) {
                return $this->jsonError('Colony and valid price required', 400);
            }

            $where = "colony_id = ? AND is_active = 1";
            $params = [$colonyId];
            if ($block) { $where .= " AND block = ?"; $params[] = $block; }

            list($tSql, $tParams) = $this->tenantWhere();
            $plots = $this->db->fetchAll("SELECT id, total_price, price_per_sqft, area_sqft FROM plots WHERE $where" . $tSql, array_merge($params, $tParams));
            $tid = (int)$this->tenantId();
            $count = 0;
            foreach ($plots as $p) {
                $oldTotal = $p['total_price'];
                $newTotal = $p['area_sqft'] * $newPps;
                $this->db->execute("UPDATE plots SET price_per_sqft = ?, total_price = ?, base_price_per_sqft = COALESCE(base_price_per_sqft, price_per_sqft) WHERE id = ? AND tenant_id = ?", [$newPps, $newTotal, $p['id'], $tid]);
                $this->db->insert('price_history', [
                    'plot_id' => $p['id'], 'old_price' => $oldTotal, 'new_price' => $newTotal,
                    'old_price_per_sqft' => $p['price_per_sqft'], 'new_price_per_sqft' => $newPps,
                    'change_type' => 'bulk_update', 'reason' => $reason,
                    'changed_by' => $_SESSION['user_id'] ?? 1, 'created_at' => date('Y-m-d H:i:s'),
                    'tenant_id' => $tid,
                ]);
                $count++;
            }

            echo json_encode(['success' => true, 'message' => "$count plots updated", 'count' => $count]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * API: Price history for a plot (JSON)
     */
    public function apiPriceHistory($plotId)
    {
        header('Content-Type: application/json');
        $history = $this->db->fetchAll("SELECT * FROM price_history WHERE plot_id = ? ORDER BY created_at DESC", [$plotId]);
        echo json_encode(['success' => true, 'data' => $history]);
        exit;
    }

    /**
     * Show plot booking form (GET) or process booking (POST)
     */
    public function book($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            return $this->storeBooking($id);
        }
        try {
            $plot = $this->db->fetchRow("SELECT p.*, c.name as colony_name, d.name as district_name, s.name as state_name,
                u.name as current_owner_name, u.email as current_owner_email, u.phone as current_owner_phone
                FROM plots p
                LEFT JOIN colonies c ON p.colony_id = c.id
                LEFT JOIN districts d ON c.district_id = d.id
                LEFT JOIN states s ON d.state_id = s.id
                LEFT JOIN users u ON p.customer_id = u.id
                WHERE p.id = ?", [$id]);
            if (!$plot) {
                $this->setFlash('error', 'Plot not found');
                return $this->redirect('/admin/plots');
            }
            $customers = $this->db->fetchAll("SELECT id, name, email, phone FROM users WHERE role IN ('customer','agent','associate') ORDER BY name");
            $this->render('admin/plots/book', [
                'page_title' => 'Book Plot',
                'plot' => $plot,
                'customers' => $customers ?: [],
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Book plot view error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load booking page');
            $this->redirect('/admin/plots');
        }
    }

    /**
     * Store a new booking from admin
     */
    public function storeBooking($id)
    {
        $this->requireAdmin();

        if (!$this->tenantEnforce('create_property')) {
            return $this->jsonError($_SESSION['error'] ?? 'Tenant limit reached', 403);
        }

        try {
            $plot = $this->db->fetchRow("SELECT * FROM plots WHERE id = ?", [$id]);
            if (!$plot) {
                return $this->jsonError('Plot not found', 404);
            }
            if (!in_array($plot['status'], ['available', 'hold'])) {
                return $this->jsonError('Plot is not available for booking (status: ' . $plot['status'] . ')', 400);
            }

            $customerId = intval($_POST['customer_id'] ?? 0);
            $tokenAmount = floatval($_POST['token_amount'] ?? 0);
            $bookingDate = $_POST['booking_date'] ?? date('Y-m-d');
            $possessionDate = $_POST['possession_date'] ?? null;
            $negotiatedPrice = floatval($_POST['negotiated_price'] ?? $plot['total_price']);
            // S264: the booking honors only the approval-flagged negotiated price.
            // A differing desk-quoted price must go through the discount-approval
            // workflow (pricing_approvals) first — never straight into a booking.
            $effectivePrice = floatval($plot['total_price']);
            if (!empty($plot['negotiated_price']) && (int)($plot['negotiated_price_approved'] ?? 0) === 1) {
                $effectivePrice = floatval($plot['negotiated_price']);
            }
            if (abs($negotiatedPrice - $effectivePrice) > 0.01) {
                return $this->jsonError('Quoted price (₹' . number_format($negotiatedPrice, 2) . ') differs from the approved plot price (₹' . number_format($effectivePrice, 2) . '). Get discount approval first.', 400);
            }
            $negotiatedPrice = $effectivePrice;
            $paymentPlan = $_POST['payment_plan'] ?? 'Full Payment';
            $notes = $_POST['notes'] ?? '';

            if (!$customerId) {
                return $this->jsonError('Customer is required', 400);
            }

            $this->db->beginTransaction();

            try {
                $tid = (int)$this->tenantId();

                // Create booking in bookings table
                $bookingData = [
                    'plot_id' => $id,
                    'colony_id' => $plot['colony_id'],
                    'customer_id' => $customerId,
                    'booking_date' => $bookingDate,
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'total_amount' => $negotiatedPrice,
                    'amount' => $tokenAmount,
                    'negotiated_price' => $negotiatedPrice,
                    'notes' => $notes . "\nPayment Plan: " . $paymentPlan,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $bookingInsertExtra = $this->tenantInsertData();
                if (!empty($bookingInsertExtra)) { $bookingData['tenant_id'] = $bookingInsertExtra['tenant_id']; }
                $bookingId = $this->db->insert('bookings', $bookingData);

                // Also create in plot_allocations (S264: plot_rate + total_amount
                // are NOT NULL without defaults — omitting them 1364'd every
                // insert, so allocations silently never existed).
                try {
                    $this->db->insert('plot_allocations', [
                        'plot_id' => $id,
                        'customer_id' => $customerId,
                        'allocation_date' => $bookingDate,
                        'plot_rate' => (float)($plot['price_per_sqft'] ?? 0),
                        'total_plot_value' => $negotiatedPrice,
                        'total_amount' => $negotiatedPrice,
                        'amount_paid' => $tokenAmount,
                        'amount_pending' => $negotiatedPrice - $tokenAmount,
                        'status' => 'booked',
                        'notes' => $notes,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'tenant_id' => $tid,
                    ]);
                } catch (\Throwable $e) {
                    $this->loggingService->error("plot_allocations insert skipped: " . $e->getMessage());
                }

                // Update plot status to booked
                $this->db->execute("UPDATE plots SET status = 'booked', customer_id = ?, booking_date = ?, negotiated_price = ?, total_paid = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
                    [$customerId, $bookingDate, $negotiatedPrice, $tokenAmount, $id, $tid]);

                // Log status change
                try {
                    $this->db->insert('plot_status_log', [
                        'plot_id' => $id, 'old_status' => $plot['status'], 'new_status' => 'booked',
                        'changed_by' => $_SESSION['user_id'] ?? 1, 'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {
                            error_log("PlotManagementController.php: " . $e->getMessage());
                }

                $this->db->commit();

                $this->tenantTrackUsage('properties');
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plot_booked', [
                    'plot_id' => $id, 'customer_id' => $customerId, 'booking_id' => $bookingId
                ]);

                $this->setFlash('success', 'Plot booked successfully. Booking #' . $bookingId);
                return $this->redirect('/admin/plots/' . $id);
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        } catch (\Throwable $e) {
            $this->loggingService->error("Store Booking error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to create booking: ' . $e->getMessage());
            return $this->redirect('/admin/plots/' . $id . '/book');
        }
    }

    /**
     * Show plot transfer form (GET) or process transfer (POST)
     */
    public function transfer($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            return $this->transferPlot($id);
        }
        try {
            $plot = $this->db->fetchRow("SELECT p.*, c.name as colony_name, d.name as district_name, s.name as state_name,
                u.name as current_owner_name, u.email as current_owner_email, u.phone as current_owner_phone
                FROM plots p
                LEFT JOIN colonies c ON p.colony_id = c.id
                LEFT JOIN districts d ON c.district_id = d.id
                LEFT JOIN states s ON d.state_id = s.id
                LEFT JOIN users u ON p.customer_id = u.id
                WHERE p.id = ?", [$id]);
            if (!$plot) {
                $this->setFlash('error', 'Plot not found');
                return $this->redirect('/admin/plots');
            }
            $customers = $this->db->fetchAll("SELECT id, name, email, phone FROM users WHERE role IN ('customer','agent','associate') ORDER BY name");
            $this->render('admin/plots/transfer', [
                'page_title' => 'Plot Transfer',
                'plot' => $plot,
                'customers' => $customers ?: [],
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Transfer plot view error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load transfer page');
            $this->redirect('/admin/plots');
        }
    }

    /**
     * Process plot ownership transfer
     */
    public function transferPlot($id)
    {
        $this->requireAdmin();
        try {
            $plot = $this->db->fetchRow("SELECT * FROM plots WHERE id = ?", [$id]);
            if (!$plot) {
                return $this->jsonError('Plot not found', 404);
            }

            $newOwnerId = intval($_POST['new_owner_id'] ?? 0);
            $transferReason = $_POST['transfer_reason'] ?? '';
            $transferDate = $_POST['transfer_date'] ?? date('Y-m-d');
            $transferAmount = floatval($_POST['transfer_amount'] ?? $plot['total_price']);
            $transferFee = floatval($_POST['transfer_fee'] ?? 0);
            $newStatus = $_POST['new_status'] ?? 'sold';
            $documentRef = $_POST['document_ref'] ?? '';
            $remarks = $_POST['remarks'] ?? '';

            if (!$newOwnerId) {
                return $this->jsonError('New owner is required', 400);
            }
            if (!$transferReason) {
                return $this->jsonError('Transfer reason is required', 400);
            }

            $this->db->beginTransaction();

            try {
                $tid = (int)$this->tenantId();

                // Ensure plot_transfers table exists
                try {
                    $this->db->execute("CREATE TABLE IF NOT EXISTS plot_transfers (
                        id INT(11) AUTO_INCREMENT PRIMARY KEY,
                        tenant_id INT(10) UNSIGNED NOT NULL DEFAULT 1,
                        plot_id INT(11) NOT NULL,
                        from_customer_id INT(11) NULL,
                        to_customer_id INT(11) NULL,
                        transfer_date DATE NULL,
                        transfer_reason VARCHAR(255) NULL,
                        transfer_amount DECIMAL(15,2) DEFAULT 0.00,
                        transfer_fee DECIMAL(15,2) DEFAULT 0.00,
                        old_status VARCHAR(50) NULL,
                        new_status VARCHAR(50) NULL,
                        document_ref VARCHAR(100) NULL,
                        remarks TEXT NULL,
                        processed_by INT(11) NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                } catch (\Throwable $e) {
                    error_log("PlotManagementController.php: " . $e->getMessage());
                }

                // Insert transfer record
                $this->db->insert('plot_transfers', [
                    'plot_id' => $id,
                    'from_customer_id' => $plot['customer_id'],
                    'to_customer_id' => $newOwnerId,
                    'transfer_date' => $transferDate,
                    'transfer_reason' => $transferReason,
                    'transfer_amount' => $transferAmount,
                    'transfer_fee' => $transferFee,
                    'old_status' => $plot['status'],
                    'new_status' => $newStatus,
                    'document_ref' => $documentRef,
                    'remarks' => $remarks,
                    'processed_by' => $_SESSION['user_id'] ?? 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'tenant_id' => $tid,
                ]);

                // Update plot ownership
                $this->db->execute("UPDATE plots SET customer_id = ?, status = ?, sale_date = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
                    [$newOwnerId, $newStatus, $transferDate, $id, $tid]);

                // Log status change
                try {
                    $this->db->insert('plot_status_log', [
                        'plot_id' => $id, 'old_status' => $plot['status'], 'new_status' => $newStatus,
                        'changed_by' => $_SESSION['user_id'] ?? 1, 'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {
                            error_log("PlotManagementController.php: " . $e->getMessage());
                }

                $this->db->commit();

                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'plot_transferred', [
                    'plot_id' => $id, 'from' => $plot['customer_id'], 'to' => $newOwnerId
                ]);

                $this->setFlash('success', 'Plot transferred successfully');
                return $this->redirect('/admin/plots/' . $id);
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        } catch (\Throwable $e) {
            $this->loggingService->error("Transfer Plot error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to transfer plot: ' . $e->getMessage());
            return $this->redirect('/admin/plots/' . $id . '/transfer');
        }
    }

    /**
     * Show plot availability dashboard
     */
    public function availability()
    {
        $this->requireAdmin();
        try {
            $colonyFilter = intval($_GET['colony_id'] ?? 0);
            $statusFilter = $_GET['status'] ?? '';

            $where = "WHERE p.is_active = 1 OR p.is_active IS NULL";
            $params = [];
            if ($colonyFilter > 0) {
                $where .= " AND p.colony_id = ?";
                $params[] = $colonyFilter;
            }
            if (!empty($statusFilter)) {
                $where .= " AND p.status = ?";
                $params[] = $statusFilter;
            }

            $plots = $this->db->fetchAll("SELECT p.*, c.name as colony_name
                FROM plots p
                LEFT JOIN colonies c ON p.colony_id = c.id
                $where
                ORDER BY c.name, p.block, p.plot_number", $params) ?: [];

            // Stats
            list($tSql, $tParams) = $this->tenantWhere();
            $allPlots = $this->db->fetchAll("SELECT status FROM plots WHERE (is_active = 1 OR is_active IS NULL)" . $tSql, $tParams) ?: [];
            $stats = ['available' => 0, 'booked' => 0, 'sold' => 0, 'hold' => 0, 'reserved' => 0, 'total' => count($allPlots)];
            foreach ($allPlots as $p) {
                $s = $p['status'] ?? 'available';
                if (isset($stats[$s])) $stats[$s]++;
            }

            $colonies = $this->db->fetchAll("SELECT id, name FROM colonies ORDER BY name") ?: [];

            $this->render('admin/plots/availability', [
                'page_title' => 'Plot Availability',
                'plots' => $plots,
                'stats' => $stats,
                'colonies' => $colonies,
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Availability view error: " . $e->getMessage());
            $this->render('admin/plots/availability', [
                'page_title' => 'Plot Availability',
                'plots' => [],
                'stats' => ['available' => 0, 'booked' => 0, 'sold' => 0, 'hold' => 0, 'total' => 0],
                'colonies' => [],
                'error' => 'Failed to load availability data',
            ]);
        }
    }

    /**
     * JSON endpoint returning plot availability data for AJAX
     */
    public function availabilityData()
    {
        header('Content-Type: application/json');
        try {
            $colonyId = intval($_GET['colony_id'] ?? 0);

            $where = "WHERE (p.is_active = 1 OR p.is_active IS NULL)";
            $params = [];
            list($tSql, $tParams) = $this->tenantWhere();
            $where .= $tSql;
            $params = array_merge($params, $tParams);
            if ($colonyId > 0) {
                $where .= " AND p.colony_id = ?";
                $params[] = $colonyId;
            }

            $plots = $this->db->fetchAll("SELECT p.id, p.plot_number, p.block, p.dimension_label, p.width_ft, p.length_ft,
                p.area_sqft, p.price_per_sqft, p.total_price, p.status, p.facing, p.corner_plot, p.colony_id,
                c.name as colony_name
                FROM plots p
                LEFT JOIN colonies c ON p.colony_id = c.id
                $where
                ORDER BY c.name, p.block, p.plot_number", $params) ?: [];

            echo json_encode(['success' => true, 'data' => $plots]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Interactive SVG Master Plot Map — enterprise edition.
     * GET /admin/plots/map
     *
     * Color code: green=available, yellow=24h hold, red=sold/booked,
     * blue=registry done, orange=reserved, gray=under_construction/other.
     * Click any plot for details + 1-click 24h hold / release.
     */
    public function map()
    {
        $this->requireAdmin();
        try {
            $tid = (int)$this->tenantId();
            // Auto-release expired 24h holds so the map never shows stale locks
            try {
                $this->db->execute(
                    "UPDATE plots SET status = 'available', held_by = NULL, held_at = NULL, hold_expires_at = NULL
                     WHERE status = 'hold' AND hold_expires_at IS NOT NULL AND hold_expires_at < NOW() AND tenant_id = ?",
                    [$tid]
                );
            } catch (\Throwable $e) { error_log('PlotManagementController map auto-release: ' . $e->getMessage()); }

            $colonies = $this->db->fetchAll("SELECT id, name FROM colonies ORDER BY name") ?: [];
            list($tSql, $tParams) = $this->tenantWhere();
            $all_plots = $this->db->fetchAll("SELECT p.id, p.plot_number, p.block, p.width_ft, p.length_ft,
                p.area_sqft, p.total_price, p.price_per_sqft, p.status, p.facing, p.corner_plot,
                p.colony_id, p.held_by, p.held_at, p.hold_expires_at,
                c.name as colony_name, u.name as held_by_name
                FROM plots p
                LEFT JOIN colonies c ON p.colony_id = c.id
                LEFT JOIN users u ON u.id = p.held_by
                WHERE 1=1" . $tSql . "
                ORDER BY c.name, p.block, p.plot_number", $tParams) ?: [];

            // Registry-done lookup: plots with a registration_done booking
            $registryDone = [];
            try {
                $rows = $this->db->fetchAll(
                    "SELECT DISTINCT plot_id FROM plot_bookings WHERE status = 'registration_done' AND plot_id IS NOT NULL"
                ) ?: [];
                foreach ($rows as $r) { $registryDone[(int)$r['plot_id']] = true; }
            } catch (\Throwable $e) { error_log('PlotManagementController map registry lookup: ' . $e->getMessage()); }

            // Countdown text for active holds
            $now = time();
            foreach ($all_plots as &$p) {
                $p['registry_done'] = isset($registryDone[(int)$p['id']]);
                $p['hold_remaining'] = '';
                if ($p['status'] === 'hold' && !empty($p['hold_expires_at'])) {
                    $secs = strtotime($p['hold_expires_at']) - $now;
                    if ($secs > 0) {
                        $h = intdiv($secs, 3600);
                        $m = intdiv($secs % 3600, 60);
                        $p['hold_remaining'] = ($h > 0 ? $h . 'h ' : '') . $m . 'm left';
                    } else {
                        $p['hold_remaining'] = 'expired';
                    }
                }
            }
            unset($p);

            return $this->render('admin/plots/map', [
                'colonies' => $colonies,
                'all_plots' => $all_plots,
                'map_statuses' => ['available', 'hold', 'booked', 'sold', 'registry_done', 'reserved', 'under_construction'],
                'page_title' => 'Master Plot Map'
            ]);
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Error loading plot map: ' . $e->getMessage());
            $this->redirect('/admin/plots');
        }
    }

    /**
     * 1-click 24-hour hold on an available plot.
     * POST /admin/plots/{id}/hold
     */
    public function holdPlot($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }
        $this->validateCsrfOrFail();
        $id = (int)$id;
        try {
            $tid = (int)$this->tenantId();
            $me = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1;
            $plot = $this->db->fetchOne("SELECT id, status, plot_number FROM plots WHERE id = ? AND tenant_id = ?", [$id, $tid]);
            if (!$plot) {
                $this->setFlash('error', 'Plot not found');
                return $this->redirect('/admin/plots/map');
            }
            if ($plot['status'] === 'hold') {
                // Refresh the existing hold instead of failing — still one active lock
                $this->db->execute(
                    "UPDATE plots SET held_by = ?, held_at = NOW(), hold_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
                     WHERE id = ? AND tenant_id = ?",
                    [$me, $id, $tid]
                );
                $this->setFlash('success', 'Hold on plot ' . ($plot['plot_number'] ?? $id) . ' extended by 24 hours.');
                return $this->redirect('/admin/plots/map');
            }
            if ($plot['status'] !== 'available') {
                $this->setFlash('error', 'Only available plots can be held (current: ' . $plot['status'] . ').');
                return $this->redirect('/admin/plots/map');
            }
            $this->db->execute(
                "UPDATE plots SET status = 'hold', held_by = ?, held_at = NOW(), hold_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
                 WHERE id = ? AND tenant_id = ?",
                [$me, $id, $tid]
            );
            try {
                $this->db->insert('plot_status_log', [
                    'plot_id' => $id, 'old_status' => 'available', 'new_status' => 'hold',
                    'changed_by' => $me, 'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) { error_log('PlotManagementController holdPlot log: ' . $e->getMessage()); }
            $this->loggingService->logUserActivity($me, 'plot_hold_24h', ['plot_id' => $id]);
            $this->setFlash('success', 'Plot ' . ($plot['plot_number'] ?? $id) . ' held for 24 hours. No other agent can show it as available.');
        } catch (\Throwable $e) {
            $this->loggingService->error('Hold plot error: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to hold plot: ' . $e->getMessage());
        }
        return $this->redirect('/admin/plots/map');
    }

    /**
     * Release a 24-hour hold back to available.
     * POST /admin/plots/{id}/release-hold
     */    public function releaseHold($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }
        $this->validateCsrfOrFail();
        $id = (int)$id;
        try {
            $tid = (int)$this->tenantId();
            $me = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1;
            $plot = $this->db->fetchOne("SELECT id, status, plot_number, held_by FROM plots WHERE id = ? AND tenant_id = ?", [$id, $tid]);
            if (!$plot) {
                $this->setFlash('error', 'Plot not found');
                return $this->redirect('/admin/plots/map');
            }
            if ($plot['status'] !== 'hold') {
                $this->setFlash('error', 'Plot is not on hold.');
                return $this->redirect('/admin/plots/map');
            }
            $this->db->execute(
                "UPDATE plots SET status = 'available', held_by = NULL, held_at = NULL, hold_expires_at = NULL
                 WHERE id = ? AND tenant_id = ?",
                [$id, $tid]
            );
            try {
                $this->db->insert('plot_status_log', [
                    'plot_id' => $id, 'old_status' => 'hold', 'new_status' => 'available',
                    'changed_by' => $me, 'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) { error_log('PlotManagementController releaseHold log: ' . $e->getMessage()); }
            $this->loggingService->logUserActivity($me, 'plot_hold_released', ['plot_id' => $id]);
            $this->setFlash('success', 'Hold released. Plot ' . ($plot['plot_number'] ?? $id) . ' is available again.');
        } catch (\Throwable $e) {
            $this->loggingService->error('Release hold error: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to release hold: ' . $e->getMessage());
        }
        return $this->redirect('/admin/plots/map');
    }

    /**
     * Public hold-request inbox (from /colony/{id}/live-layout).
     * GET /admin/plots/hold-requests
     */
    public function holdRequests()
    {
        $this->requireAdmin();
        try {
            $rows = $this->db->fetchAll(
                "SELECT r.*, p.plot_number, p.status AS plot_status, c.name AS colony_name
                 FROM plot_hold_requests r
                 LEFT JOIN plots p ON p.id = r.plot_id
                 LEFT JOIN colonies c ON c.id = r.colony_id
                 ORDER BY CASE r.status WHEN 'pending' THEN 0 ELSE 1 END, r.id DESC LIMIT 200"
            ) ?: [];
            $pending = 0;
            foreach ($rows as $r) { if (($r['status'] ?? '') === 'pending') $pending++; }
        } catch (\Throwable $e) {
            $this->loggingService->error('Hold requests error: ' . $e->getMessage());
            $rows = []; $pending = 0;
        }
        return $this->render('admin/plots/hold_requests', [
            'requests' => $rows,
            'pending_count' => $pending,
            'page_title' => 'Plot Hold Requests'
        ]);
    }

    /**
     * Approve a hold request → converts into a real 24h hold.
     * POST /admin/plots/hold-requests/{id}/approve
     */
    public function approveHoldRequest($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;
        try {
            $tid = (int)$this->tenantId();
            $me = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1;
            $req = $this->db->fetchOne("SELECT * FROM plot_hold_requests WHERE id = ?", [$id]);
            if (!$req || ($req['status'] ?? '') !== 'pending') {
                $this->setFlash('error', 'Request not found or already decided.');
                return $this->redirect('/admin/plots/hold-requests');
            }
            $plot = $this->db->fetchOne("SELECT id, status, plot_number FROM plots WHERE id = ? AND tenant_id = ?", [(int)$req['plot_id'], $tid]);
            if (!$plot || ($plot['status'] ?? '') !== 'available') {
                $this->db->execute("UPDATE plot_hold_requests SET status = 'rejected', admin_note = 'Plot no longer available', decided_by = ?, decided_at = NOW() WHERE id = ?", [$me, $id]);
                $this->setFlash('error', 'Plot is no longer available — request auto-rejected.');
                return $this->redirect('/admin/plots/hold-requests');
            }
            $this->db->execute(
                "UPDATE plots SET status = 'hold', held_by = ?, held_at = NOW(), hold_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ? AND tenant_id = ?",
                [$me, (int)$req['plot_id'], $tid]
            );
            $this->db->execute("UPDATE plot_hold_requests SET status = 'approved', decided_by = ?, decided_at = NOW() WHERE id = ?", [$me, $id]);
            try {
                $this->db->insert('plot_status_log', [
                    'plot_id' => (int)$req['plot_id'], 'old_status' => 'available', 'new_status' => 'hold',
                    'changed_by' => $me, 'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) { error_log('approveHoldRequest log: ' . $e->getMessage()); }
            $this->loggingService->logUserActivity($me, 'hold_request_approved', ['request_id' => $id, 'plot_id' => (int)$req['plot_id']]);
            $this->setFlash('success', 'Hold approved — plot locked for 24 hours.');
        } catch (\Throwable $e) {
            $this->loggingService->error('Approve hold request error: ' . $e->getMessage());
            $this->setFlash('error', 'Approval failed.');
        }
        return $this->redirect('/admin/plots/hold-requests');
    }

    /**
     * Reject a hold request.
     * POST /admin/plots/hold-requests/{id}/reject
     */
    public function rejectHoldRequest($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;
        try {
            $me = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1;
            $this->db->execute(
                "UPDATE plot_hold_requests SET status = 'rejected', admin_note = ?, decided_by = ?, decided_at = NOW() WHERE id = ? AND status = 'pending'",
                [trim((string)($_POST['admin_note'] ?? '')), $me, $id]
            );
            $this->setFlash('success', 'Hold request rejected.');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Rejection failed.');
        }
        return $this->redirect('/admin/plots/hold-requests');
    }
}
