<?php

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Core\Middleware\TenantContext;
use Exception;

/**
 * AssociatePropertyController
 * Handles associate property management
 */
class PropertyController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Require associate authentication
     */
    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'associate') {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    /**
     * Clamp a submitted property type to the user_properties.property_type ENUM
     * (plot|house|flat|shop|farmhouse|land|apartment|villa).
     *
     * The edit form historically offered residential_plot/commercial_plot/other,
     * which are not in the ENUM: under STRICT_TRANS_TABLES the UPDATE threw
     * "Data truncated" (raw exception shown, edits silently lost). Legacy form
     * values map to their closest valid type; anything unknown becomes 'plot'.
     */
    private static function clampPropertyType($raw): string
    {
        $type = strtolower(trim((string) $raw));
        if (in_array($type, ['residential_plot', 'commercial_plot'], true)) {
            return 'plot';
        }
        $allowed = ['plot', 'house', 'flat', 'shop', 'farmhouse', 'land', 'apartment', 'villa'];
        return in_array($type, $allowed, true) ? $type : 'plot';
    }

    /**
     * Add property page
     */
    public function addProperty()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        // Get colonies for dropdown
        $db = \App\Core\Database\Database::getInstance();
        $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
        $params = TenantContext::getId() > 1 ? [TenantContext::getId()] : [];
        $colonies = $db->fetchAll("SELECT * FROM colonies WHERE is_active = 1{$tidSql} ORDER BY name", $params);

        $this->render('associate/add_property', [
            'page_title' => 'Add Property - Associate Portal',
            'page_description' => 'List a new property',
            'colonies' => $colonies,
        ], 'layouts/associate');
    }

    /**
     * Store add property
     */
    public function storeAddProperty()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/associate/add-property');
            return;
        }

        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();

            $colonyId = (int)($_POST['colony_id'] ?? 0);
            $facing = $_POST['facing'] ?? '';
            $amenities = isset($_POST['amenities']) ? $_POST['amenities'] : [];
            $ownerName = trim((string)($_POST['owner_name'] ?? ''));
            $titleIn = trim((string)($_POST['title'] ?? ''));
            $ownerPhoneRaw = preg_replace('/\D/', '', (string)($_POST['owner_phone'] ?? ''));
            if (strlen($ownerPhoneRaw) === 12 && substr($ownerPhoneRaw, 0, 2) === '91') $ownerPhoneRaw = substr($ownerPhoneRaw, 2);
            if (strlen($ownerPhoneRaw) === 11 && $ownerPhoneRaw[0] === '0') $ownerPhoneRaw = substr($ownerPhoneRaw, 1);
            $data = [
                'property_type' => self::clampPropertyType($_POST['property_type'] ?? 'plot'),
                'listing_type' => in_array(($_POST['listing_type'] ?? 'sell'), ['sell', 'rent'], true) ? $_POST['listing_type'] : 'sell',
                'name' => $ownerName,
                'phone' => $ownerPhoneRaw,
                'email' => trim((string)($_POST['owner_email'] ?? '')) ?: null,
                'description' => trim($_POST['description'] ?? ''),
                'price' => (float)($_POST['price'] ?? 0),
                'area_sqft' => (float)($_POST['area_sqft'] ?? 0),
                'bedrooms' => (int)($_POST['bedrooms'] ?? 0),
                'bathrooms' => (int)($_POST['bathrooms'] ?? 0),
                'address' => trim($_POST['address'] ?? ''),
                'location' => trim($_POST['city'] ?? ''),
                'city_name' => $_POST['city'] ?? '',
                'pincode' => $_POST['pincode'] ?? '',
                'status' => 'pending',
                'is_featured' => 0,
            ];

            // Validate
            if (empty($colonyId)) throw new Exception('Colony is required');
            if ($titleIn === '') throw new Exception('Property title is required');
            if ($ownerName === '') throw new Exception('Owner name is required');
            if ($data['price'] <= 0) throw new Exception('Price must be greater than 0');
            if ($data['area_sqft'] <= 0) throw new Exception('Area must be greater than 0');

            // Handle image uploads
            $images = [];
            if (!empty($_FILES['property_images']['name'][0])) {
                $uploadDir = __DIR__ . '/../../../public/uploads/associate_properties/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                foreach ($_FILES['property_images']['tmp_name'] as $key => $tmpName) {
                    if ($tmpName && $_FILES['property_images']['error'][$key] === UPLOAD_ERR_OK && ($_FILES['property_images']['size'][$key] ?? 0) <= 5 * 1024 * 1024) {
                        $ext = strtolower(pathinfo($_FILES['property_images']['name'][$key], PATHINFO_EXTENSION));
                        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                        $mime = getimagesize($tmpName)['mime'] ?? '';
                        if (in_array($ext, $allowed, true) && str_starts_with((string)$mime, 'image/')) {
                            $fileName = 'prop_' . uniqid() . '.' . $ext;
                            $dest = $uploadDir . $fileName;
                            if (move_uploaded_file($tmpName, $dest)) {
                                $images[] = '/uploads/associate_properties/' . $fileName;
                            }
                        }
                    }
                }
            }
            if (!preg_match('/^[6-9]\d{9}$/', (string)$data['phone'])) throw new Exception('Valid 10-digit owner phone is required');
            $data['image'] = $images[0] ?? null;
            // The typed title has nowhere to live in the schema (no title
            // column), so it rides in metadata JSON - views read it back
            // through property_title(). `name` stays the owner's name.
            $data['metadata'] = json_encode(['title' => $titleIn, 'images' => $images, 'facing' => $facing, 'amenities' => $amenities, 'colony_id' => $colonyId]);

            // Insert property
            $tid = TenantContext::getId();
            $cols = array_keys($data);
            $vals = array_fill(0, count($cols), '?');
            $insertExtra = $this->tenantInsertData();
            if (!empty($insertExtra)) {
                $cols = array_merge($cols, array_keys($insertExtra));
                $vals = array_merge($vals, array_fill(0, count($insertExtra), '?'));
            }
            $cols = array_merge($cols, ['user_id']);
            $vals = array_merge($vals, ['?']);
            $params = array_merge(array_values($data), array_values($insertExtra ?? []), [$userId]);

            $stmt = $db->prepare("INSERT INTO user_properties (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
            $stmt->execute($params);
            $propertyId = (int)$db->lastInsertId();

            // Log activity
            $this->logActivity($userId, 'property_added', ['property_id' => $propertyId]);

            $_SESSION['success'] = 'Property submitted for review!';
            $this->redirect('/associate/properties');
        } catch (\Throwable $e) {
            error_log('AssociatePropertyController::storeAddProperty error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to add property: ' . $e->getMessage();
            $this->redirect('/associate/add-property');
        }
    }

    /**
     * List associate's properties
     */
    public function properties()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        $db = \App\Core\Database\Database::getInstance();
        $tidSql = TenantContext::getId() > 1 ? " AND up.tenant_id = ?" : "";
        $params = [$userId];
        if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

        $search = trim($_GET['search'] ?? '');
        if ($search) {
            $sql = "SELECT up.* FROM user_properties up WHERE up.user_id = ? AND (up.name LIKE ? OR up.address LIKE ? OR up.metadata LIKE ?) {$tidSql} ORDER BY up.created_at DESC";
            $params = array_merge([$userId, "%{$search}%", "%{$search}%", "%{$search}%"], TenantContext::getId() > 1 ? [TenantContext::getId()] : []);
        } else {
            $sql = "SELECT up.* FROM user_properties up WHERE up.user_id = ? {$tidSql} ORDER BY up.created_at DESC";
        }

        $properties = $db->fetchAll($sql, $params) ?: [];

        $this->render('associate/properties', [
            'page_title' => 'My Properties - Associate Portal',
            'page_description' => 'Manage your listed properties',
            'properties' => $properties,
            'search' => $search,
        ], 'layouts/associate');
    }

    /**
     * Edit property page
     */
    public function editProperty($id)
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        $db = \App\Core\Database\Database::getInstance();
        $tidSql = TenantContext::getId() > 1 ? " AND up.tenant_id = ?" : "";
        $params = [$id, $userId];
        if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

        $property = $db->fetchOne("SELECT up.* FROM user_properties up WHERE up.id = ? AND up.user_id = ?{$tidSql} LIMIT 1", $params);

        if (!$property) {
            $_SESSION['error'] = 'Property not found';
            $this->redirect('/associate/properties');
            return;
        }

        // Get colonies for dropdown
        $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
        $params = TenantContext::getId() > 1 ? [TenantContext::getId()] : [];
        $colonies = $db->fetchAll("SELECT * FROM colonies WHERE is_active = 1{$tidSql} ORDER BY name", $params);

        $this->render('associate/edit_property', [
            'page_title' => 'Edit Property - Associate Portal',
            'page_description' => 'Update property details',
            'property' => $property,
            'colonies' => $colonies,
        ], 'layouts/associate');
    }

    /**
     * Update property
     */
    public function updateProperty($id)
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect("/associate/properties/edit/{$id}");
            return;
        }

        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();

            $colonyId = (int)($_POST['colony_id'] ?? 0);
            $facingUp = $_POST['facing'] ?? '';
            $amenitiesUp = isset($_POST['amenities']) ? $_POST['amenities'] : [];
            // Existing row first: absent form fields must never wipe stored
            // values (bedrooms/address/pincode/...), and owner identity is
            // preserved unless the form submits new owner details.
            $exStmt0 = $db->prepare("SELECT * FROM user_properties WHERE id = ? AND user_id = ? LIMIT 1");
            $exStmt0->execute([$id, $userId]);
            $existingRow = $exStmt0->fetch(\PDO::FETCH_ASSOC) ?: [];
            $ownerNameUp = trim((string)($_POST['owner_name'] ?? ''));
            $titleUp = trim((string)($_POST['title'] ?? ''));
            $ownerPhoneUp = preg_replace('/\D/', '', (string)($_POST['owner_phone'] ?? ''));
            if (strlen($ownerPhoneUp) === 12 && substr($ownerPhoneUp, 0, 2) === '91') $ownerPhoneUp = substr($ownerPhoneUp, 2);
            if (strlen($ownerPhoneUp) === 11 && $ownerPhoneUp[0] === '0') $ownerPhoneUp = substr($ownerPhoneUp, 1);
            $cityUp = trim((string)($_POST['city'] ?? ''));
            $data = [
                'property_type' => self::clampPropertyType($_POST['property_type'] ?? 'plot'),
                'listing_type' => in_array(($_POST['listing_type'] ?? 'sell'), ['sell', 'rent'], true) ? $_POST['listing_type'] : 'sell',
                'name' => $ownerNameUp !== '' ? $ownerNameUp : (string)($existingRow['name'] ?? ''),
                'phone' => $ownerPhoneUp !== '' ? $ownerPhoneUp : (string)($existingRow['phone'] ?? ''),
                'email' => trim((string)($_POST['owner_email'] ?? '')) ?: ($existingRow['email'] ?? null),
                'description' => trim($_POST['description'] ?? ''),
                'price' => (float)($_POST['price'] ?? 0),
                'area_sqft' => (float)($_POST['area_sqft'] ?? ($existingRow['area_sqft'] ?? 0)),
                'bedrooms' => isset($_POST['bedrooms']) ? (int)$_POST['bedrooms'] : (int)($existingRow['bedrooms'] ?? 0),
                'bathrooms' => isset($_POST['bathrooms']) ? (int)$_POST['bathrooms'] : (int)($existingRow['bathrooms'] ?? 0),
                'address' => trim((string)($_POST['address'] ?? ($existingRow['address'] ?? ''))),
                'location' => $cityUp !== '' ? $cityUp : trim((string)($existingRow['location'] ?? '')),
                'city_name' => $cityUp !== '' ? $cityUp : (string)($existingRow['city_name'] ?? ''),
                'pincode' => trim((string)($_POST['pincode'] ?? ($existingRow['pincode'] ?? ''))),
                // Associates can never self-approve: every edit goes back to
                // pending for desk verification, whatever the client sends.
                'status' => 'pending',
            ];

            // Handle new image uploads
            $existingImages = json_decode($_POST['existing_images'] ?? '[]', true);
            if (!empty($_FILES['property_images']['name'][0])) {
                $uploadDir = __DIR__ . '/../../../public/uploads/associate_properties/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                foreach ($_FILES['property_images']['tmp_name'] as $key => $tmpName) {
                    if ($tmpName && $_FILES['property_images']['error'][$key] === UPLOAD_ERR_OK && ($_FILES['property_images']['size'][$key] ?? 0) <= 5 * 1024 * 1024) {
                        $ext = strtolower(pathinfo($_FILES['property_images']['name'][$key], PATHINFO_EXTENSION));
                        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                        $mime = getimagesize($tmpName)['mime'] ?? '';
                        if (in_array($ext, $allowed, true) && str_starts_with((string)$mime, 'image/')) {
                            $fileName = 'prop_' . uniqid() . '.' . $ext;
                            $dest = $uploadDir . $fileName;
                            if (move_uploaded_file($tmpName, $dest)) {
                                $existingImages[] = '/uploads/associate_properties/' . $fileName;
                            }
                        }
                    }
                }
            }
            $data['image'] = $existingImages[0] ?? null;
            // Merge into existing metadata: an edit must never wipe keys it
            // does not own (subtype, colony_id...) and must carry the typed
            // title forward - views read it via property_title().
            $metaUp = json_decode((string)($existingRow['metadata'] ?? ''), true);
            if (!is_array($metaUp)) $metaUp = [];
            $metaUp['images'] = $existingImages;
            $metaUp['facing'] = $facingUp;
            $metaUp['amenities'] = $amenitiesUp;
            $metaUp['colony_id'] = $colonyId;
            if ($titleUp !== '') $metaUp['title'] = $titleUp;
            $data['metadata'] = json_encode($metaUp);

            // Validate
            if (empty($colonyId)) throw new Exception('Colony is required');
            if ($titleUp === '' && trim((string)($metaUp['title'] ?? '')) === '') throw new Exception('Property title is required');
            if ($data['name'] === '') throw new Exception('Owner name is required');
            if (!preg_match('/^[6-9]\d{9}$/', (string)$data['phone'])) throw new Exception('Valid 10-digit owner phone is required');
            if ($data['price'] <= 0) throw new Exception('Price must be greater than 0');
            if ($data['area_sqft'] <= 0) throw new Exception('Area must be greater than 0');

            // Update property
            $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
            $params = [$userId];
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            // Check ownership
            $stmt = $db->prepare("SELECT id FROM user_properties WHERE id = ? AND user_id = ?{$tidSql} LIMIT 1");
            $stmt->execute([$id, $userId]);
            if (!$stmt->fetch()) {
                $_SESSION['error'] = 'Property not found or access denied';
                $this->redirect('/associate/properties');
                return;
            }

            // Update
            $cols = [];
            $params = [];
            foreach ($data as $key => $value) {
                $cols[] = "$key = ?";
                $params[] = $value;
            }
            $params[] = $id;
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            $sql = "UPDATE user_properties SET " . implode(', ', $cols) . " WHERE id = ?{$tidSql}";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            $this->logActivity($userId, 'property_updated', ['property_id' => $id]);

            $_SESSION['success'] = 'Property updated successfully!';
            $this->redirect('/associate/properties');
        } catch (\Throwable $e) {
            error_log('AssociatePropertyController::updateProperty error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to update property: ' . $e->getMessage();
            $this->redirect("/associate/properties/edit/{$id}");
        }
    }

    /**
     * Delete property
     */
    public function deleteProperty($id)
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        $db = \App\Core\Database\Database::getInstance()->getConnection();
        $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
        $params = [$id, $userId];
        if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

        $stmt = $db->prepare("DELETE FROM user_properties WHERE id = ? AND user_id = ?{$tidSql}");
        $stmt->execute($params);

        if ($stmt->rowCount() > 0) {
            $this->logActivity($userId, 'property_deleted', ['property_id' => $id]);
            $_SESSION['success'] = 'Property deleted successfully!';
        } else {
            $_SESSION['error'] = 'Property not found or access denied';
        }

        $this->redirect('/associate/properties');
    }

    /**
     * Browse all properties (associate can see all for reference)
     */
    public function browse()
    {
        $this->requireAuth();
        $tid = TenantContext::getId();

        $db = \App\Core\Database\Database::getInstance();
        $tidSql = TenantContext::getId() > 1 ? " AND up.tenant_id = ?" : "";
        $params = TenantContext::getId() > 1 ? [TenantContext::getId()] : [];

        $search = trim($_GET['search'] ?? '');
        $colonyFilter = (int)($_GET['colony_id'] ?? 0);
        $typeFilter = $_GET['property_type'] ?? '';

        $where = "WHERE 1=1";
        if ($search) {
            $where .= " AND (up.name LIKE ? OR up.address LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($typeFilter) {
            $where .= " AND up.property_type = ?";
            $params[] = $typeFilter;
        }

        if (TenantContext::getId() > 1) {
            $where .= " AND up.tenant_id = ?";
            $params[] = TenantContext::getId();
        }

        $sql = "SELECT up.* FROM user_properties up {$where} ORDER BY up.created_at DESC";
        $properties = $db->fetchAll($sql, $params) ?: [];

        // Get colonies for filter
        $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
        $params = TenantContext::getId() > 1 ? [TenantContext::getId()] : [];
        $colonies = $db->fetchAll("SELECT * FROM colonies WHERE is_active = 1{$tidSql} ORDER BY name", $params);

        $this->render('associate/browse', [
            'page_title' => 'Browse Properties - Associate Portal',
            'page_description' => 'Browse all listed properties',
            'properties' => $properties,
            'colonies' => $colonies,
            'search' => $search,
            'colony_filter' => $colonyFilter,
            'type_filter' => $typeFilter,
        ], 'layouts/associate');
    }

    /**
     * Sold properties
     */
    public function sold()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        $db = \App\Core\Database\Database::getInstance();
        $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
        $params = [$userId];
        if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

        $sql = "SELECT up.* FROM user_properties up WHERE up.user_id = ? AND up.listing_type = 'sell' AND up.status = 'sold'{$tidSql} ORDER BY up.updated_at DESC";
        $params = array_merge([$userId], TenantContext::getId() > 1 ? [TenantContext::getId()] : []);
        $properties = $db->fetchAll($sql, $params) ?: [];

        $this->render('associate/sold', [
            'page_title' => 'Sold Properties - Associate Portal',
            'page_description' => 'View your sold properties',
            'properties' => $properties,
        ], 'layouts/associate');
    }

    /**
     * Pending properties
     */
    public function pending()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        $db = \App\Core\Database\Database::getInstance();
        $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
        $params = [$userId];
        if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

        $sql = "SELECT up.* FROM user_properties up WHERE up.user_id = ? AND up.status = 'pending'{$tidSql} ORDER BY up.created_at DESC";
        $params = array_merge([$userId], TenantContext::getId() > 1 ? [TenantContext::getId()] : []);
        $properties = $db->fetchAll($sql, $params) ?: [];

        $this->render('associate/pending', [
            'page_title' => 'Pending Properties - Associate Portal',
            'page_description' => 'View your pending properties',
            'properties' => $properties,
        ], 'layouts/associate');
    }

    /**
     * Branded 1-page quotation PDF for an available plot (associate self-serve).
     * Route: GET /associate/plots/{id}/quotation-pdf
     */
    public function quotationPdf($id)
    {
        $this->requireAuth();
        $id = (int)$id;
        try {
            $svc = new \App\Services\PDF\AgreementPDFService();
            $db = \App\Core\Database\Database::getInstance();
            $me = $db->fetchOne("SELECT name, phone FROM users WHERE id = ? LIMIT 1", [(int)$_SESSION['user_id']]);
            $by = trim(($me['name'] ?? 'Associate') . ' ' . ($me['phone'] ?? ''));
            $res = $svc->generateQuotation($id, $by);
        } catch (\Throwable $e) {
            error_log('Associate PropertyController::quotationPdf: ' . $e->getMessage());
            $res = ['success' => false];
        }
        if (empty($res['success']) || !is_file($res['pdf_path'] ?? '')) {
            $_SESSION['error'] = $res['error'] ?? 'Quotation failed (plot must be available).';
            $this->redirect('/associate/browse');
            return;
        }
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($res['pdf_path']) . '"');
        header('Content-Length: ' . filesize($res['pdf_path']));
        readfile($res['pdf_path']);
        exit;
    }
}