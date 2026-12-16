<?php
namespace App\Http\Controllers\Admin;

use App\Core\Database\Database;

class ResellPropertiesAdminController extends AdminController
{
    use \App\Traits\TenantAwareTrait;

    /** Tenant-scoped single-property fetch (reads by id alone leaked other tenants' PII). */
    private function findPropertyInTenant(int $id): ?array
    {
        $db = Database::getInstance();
        [$tSql, $tParams] = $this->tenantWhere();
        $row = $db->fetchOne("SELECT * FROM user_properties WHERE id = ?{$tSql}", array_merge([$id], $tParams));
        return $row ?: null;
    }

    public function index() 
    {
        $this->requireAdmin();
        $db = Database::getInstance();
        $base = BASE_URL;

        $search = trim($_GET['search'] ?? '');
        $status = $_GET['status'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        $where = "WHERE up.listing_type = 'sell'";
        $params = [];

        [$tSql, $tParams] = $this->tenantWhere();
        if ($tSql) { $where .= str_replace('tenant_id', 'up.tenant_id', $tSql); $params = array_merge($params, $tParams); }

        if ($search !== '') {
            $where .= " AND (up.name LIKE ? OR up.location LIKE ? OR up.address LIKE ?)";
            $like = "%{$search}%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($status !== '' && in_array($status, ['pending','verified','approved','rejected','sold','expired'])) {
            $where .= " AND up.status = ?";
            $params[] = $status;
        }

        $total = $db->fetchOne("SELECT COUNT(*) as c FROM user_properties up {$where}", $params)['c'] ?? 0;
        $totalPages = max(1, ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $properties = $db->fetchAll(
            "SELECT up.*, u.name as seller_name, u.phone as seller_phone
             FROM user_properties up
             LEFT JOIN users u ON up.posted_by = u.id
             {$where}
             ORDER BY up.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        [$tSql, $tParams] = $this->tenantWhere();
        $stats = [
            'total' => $db->fetchOne("SELECT COUNT(*) as c FROM user_properties WHERE listing_type = 'sell' {$tSql}", $tParams)['c'] ?? 0,
            'active' => $db->fetchOne("SELECT COUNT(*) as c FROM user_properties WHERE listing_type = 'sell' AND status IN ('verified','approved') {$tSql}", $tParams)['c'] ?? 0,
            'pending' => $db->fetchOne("SELECT COUNT(*) as c FROM user_properties WHERE listing_type = 'sell' AND status = 'pending' {$tSql}", $tParams)['c'] ?? 0,
            'sold' => $db->fetchOne("SELECT COUNT(*) as c FROM user_properties WHERE listing_type = 'sell' AND status = 'sold' {$tSql}", $tParams)['c'] ?? 0,
        ];

        $resellSubmissions = [];
        try {
            $resellSubmissions = $db->fetchAll(
                "SELECT rp.*, u.name as seller_name, u.phone as seller_phone
                 FROM resell_properties rp
                 LEFT JOIN users u ON rp.user_id = u.id
                 WHERE 1=1 {$tSql}
                 ORDER BY FIELD(rp.status, 'pending', 'active', 'approved', 'rejected', 'sold'), rp.created_at DESC
                 LIMIT 50",
                $tParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('ResellPropertiesAdminController resell_properties fetch failed: ' . $e->getMessage());
        }

        return $this->render('admin/resell_properties/index', [
            'page_title' => 'Resell Properties',
            'properties' => $properties,
            'resellSubmissions' => $resellSubmissions,
            'stats' => $stats,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
            'status' => $status,
            'base' => $base,
        ]);
    }

    /**
     * Approve or reject a public resell_properties submission.
     */
    public function moderateResell($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;
        $newStatus = trim((string)($_POST['status'] ?? ''));
        if ($id <= 0 || !in_array($newStatus, ['approved', 'rejected', 'sold'], true)) {
            $_SESSION['error'] = 'Invalid moderation request';
            header('Location: ' . BASE_URL . '/admin/resell-properties');
            exit;
        }
        $db = Database::getInstance();
        [$tSql, $tParams] = $this->tenantWhere();
        $params = array_merge([$newStatus, $id], $tParams);
        $db->execute("UPDATE resell_properties SET status = ?, updated_at = NOW() WHERE id = ?{$tSql}", $params);
        $_SESSION['success'] = 'Resell property marked as ' . ucfirst($newStatus) . '.';
        header('Location: ' . BASE_URL . '/admin/resell-properties');
        exit;
    }
    
    public function create() 
    {
        $this->requireAdmin();
        return $this->render('admin/resell_properties/create', ['page_title' => 'Add Resell Property']);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        if (!$this->tenantEnforce('create_property')) {
            $_SESSION['error'] = $_SESSION['error'] ?? 'Tenant limit reached';
            header('Location: ' . BASE_URL . '/admin/resell-properties');
            exit;
        }

        $db = Database::getInstance();

        // The create form posts seller/owner-resale fields (seller_name,
        // seller_phone, expected_price, colony/district/state names...).
        // Map them onto user_properties properly — the previous mapping
        // omitted NOT-NULL phone and failed every insert with a 500.
        $phone = preg_replace('/\D/', '', (string)($_POST['seller_phone'] ?? ''));
        if (strlen($phone) === 12 && substr($phone, 0, 2) === '91') $phone = substr($phone, 2);
        if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);
        $sellerName = trim((string)($_POST['seller_name'] ?? ''));
        $propertyType = trim((string)($_POST['property_type'] ?? 'plot'));
        if (!in_array($propertyType, ['plot', 'house', 'flat', 'shop', 'farmhouse', 'land', 'apartment', 'villa'], true)) {
            $propertyType = 'plot';
        }
        if ($sellerName === '' || !preg_match('/^[6-9]\d{9}$/', $phone)) {
            $_SESSION['error'] = 'Seller name and a valid 10-digit seller phone are required.';
            header('Location: ' . BASE_URL . '/admin/resell-properties/create');
            exit;
        }

        $images = [];
        if (!empty($_FILES['images']['tmp_name']) && is_array($_FILES['images']['tmp_name'])) {
            $uploadDir = __DIR__ . '/../../../public/uploads/user_properties/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
                if (!$tmpName || ($_FILES['images']['error'][$key] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
                if (($_FILES['images']['size'][$key] ?? 0) > 5 * 1024 * 1024) continue;
                $ext = strtolower(pathinfo((string)($_FILES['images']['name'][$key] ?? ''), PATHINFO_EXTENSION));
                $mime = getimagesize($tmpName)['mime'] ?? '';
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || !str_starts_with((string)$mime, 'image/')) continue;
                $fileName = 'lp_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($tmpName, $uploadDir . $fileName)) {
                    $images[] = '/uploads/user_properties/' . $fileName;
                }
            }
        }

        $data = [
            'name' => $sellerName,
            'phone' => $phone,
            'email' => trim((string)($_POST['seller_email'] ?? '')) ?: null,
            'property_type' => $propertyType,
            'listing_type' => in_array(($_POST['listing_type'] ?? 'sell'), ['sell', 'rent'], true) ? $_POST['listing_type'] : 'sell',
            'location' => trim((string)($_POST['colony_name'] ?? ($_POST['location'] ?? ''))),
            'city_name' => trim((string)($_POST['district_name'] ?? '')),
            'address' => trim((string)($_POST['state_name'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'price' => ($_POST['expected_price'] ?? $_POST['price'] ?? '') === '' ? null : (float)($_POST['expected_price'] ?? $_POST['price'] ?? 0),
            'area_sqft' => ($_POST['area_sqft'] ?? '') === '' ? null : (float)($_POST['area_sqft'] ?? 0),
            'bedrooms' => (int)($_POST['bedrooms'] ?? 0),
            'bathrooms' => (int)($_POST['bathrooms'] ?? 0),
            'is_featured' => isset($_POST['featured']) ? 1 : 0,
            'image' => $images[0] ?? null,
            'metadata' => json_encode(['title' => trim((string)($_POST['property_title'] ?? '')), 'images' => $images, 'original_price' => ($_POST['original_price'] ?? '') === '' ? null : (float)$_POST['original_price'], 'commission_type' => trim((string)($_POST['commission_type'] ?? '')), 'commission_rate' => ($_POST['commission_rate'] ?? '') === '' ? null : (float)$_POST['commission_rate']]),
            'status' => 'pending',
            'posted_by' => (int)($_SESSION['admin_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $insertExtra = $this->tenantInsertData();
        $cols = 'name, phone, email, property_type, listing_type, location, city_name, address, description, price, area_sqft, bedrooms, bathrooms, is_featured, image, metadata, status, posted_by, created_at';
        $vals = '?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?';
        $insertParams = array_values($data);
        if (!empty($insertExtra['tenant_id'])) {
            $cols .= ', tenant_id';
            $vals .= ', ?';
            $insertParams[] = $insertExtra['tenant_id'];
        }
        try {
            $db->query(
                "INSERT INTO user_properties ({$cols}) VALUES ({$vals})",
                $insertParams
            );
        } catch (\Throwable $e) {
            error_log('ResellPropertiesAdminController::store failed: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to create resell property: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/admin/resell-properties/create');
            exit;
        }

        $this->tenantTrackUsage('properties');
        $_SESSION['success'] = 'Resell property created successfully';
        header('Location: ' . BASE_URL . '/admin/resell-properties');
        exit;
    }
    
    public function edit($id) 
    {
        $this->requireAdmin();
        $db = Database::getInstance();
        $property = $this->findPropertyInTenant((int)$id);
        if (!$property) {
            $_SESSION['error'] = 'Property not found';
            header('Location: ' . BASE_URL . '/admin/resell-properties');
            exit;
        }
        return $this->render('admin/resell_properties/edit', [
            'page_title' => 'Edit Resell Property',
            'id' => $id,
            'property' => $property,
        ]);
    }
    
    public function details($id) 
    {
        $this->requireAdmin();
        $db = Database::getInstance();
        $property = $db->fetchOne(
            "SELECT up.*, u.name as seller_name, u.phone as seller_phone, u.email as seller_email
             FROM user_properties up
             LEFT JOIN users u ON up.posted_by = u.id
             WHERE up.id = ?",
            [(int)$id]
        );
        if (!$property) {
            $_SESSION['error'] = 'Property not found';
            header('Location: ' . BASE_URL . '/admin/resell-properties');
            exit;
        }
        return $this->render('admin/resell_properties/view', [
            'page_title' => 'Resell Property Details',
            'id' => $id,
            'property' => $property,
            'base' => BASE_URL,
        ]);
    }
    
    public function images($id) 
    {
        $this->requireAdmin();
        $db = Database::getInstance();
        $id = (int)$id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrfOrFail();
            try {
                $property = $this->findPropertyInTenant((int)$id);
                if (!$property) {
                    return $this->redirect('/admin/resell-properties');
                }

                $existingImages = [];
                $image = $property['image'] ?? '';
                if (!empty($image)) {
                    $existingImages = (strpos($image, '[') === 0) ? (json_decode($image, true) ?: []) : array_values(array_filter(explode(',', $image)));
                }

                if (!empty($_FILES['property_image']['tmp_name'])) {
                    $file = $_FILES['property_image'];
                    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        $this->setFlash('error', 'Upload failed. Please retry.');
                        return $this->redirect("/admin/resell-properties/images/$id");
                    }
                    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                        $this->setFlash('error', 'File too large. Max 5MB allowed.');
                        return $this->redirect("/admin/resell-properties/images/$id");
                    }
                    // Never trust the client-supplied type/name: sniff the real
                    // MIME and derive the extension from it (a spoofed
                    // type=image/png with name x.php must never reach disk).
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
                    $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    if (!isset($mimeMap[$mime]) || @getimagesize($file['tmp_name']) === false) {
                        $this->setFlash('error', 'Invalid file type. Use JPG, PNG, or WebP.');
                        return $this->redirect("/admin/resell-properties/images/$id");
                    }

                    // Served docroot path (three levels up from here is app/, not root).
                    $uploadDir = dirname(__DIR__, 4) . '/public/uploads/properties/resell/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $ext = $mimeMap[$mime];
                    $filename = 'resell_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $filepath = $uploadDir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        $relativePath = '/uploads/properties/resell/' . $filename;
                        $existingImages[] = $relativePath;
                    } else {
                        $this->setFlash('error', 'Failed to save uploaded file.');
                        return $this->redirect("/admin/resell-properties/images/$id");
                    }
                }

                $db->update('user_properties', ['image' => json_encode($existingImages)], 'id = ?', [$id]);
                $this->setFlash('success', 'Image uploaded successfully.');
            } catch (\Throwable $e) {
                $this->setFlash('error', 'Upload failed: ' . $e->getMessage());
            }
            return $this->redirect("/admin/resell-properties/images/$id");
        }

        $property = $this->findPropertyInTenant((int)$id);
        return $this->render('admin/resell_properties/images', [
            'page_title' => 'Property Images',
            'id' => $id,
            'property' => $property,
        ]);
    }

    public function deleteImage($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $db = Database::getInstance();
        $id = (int)$id;
        $index = (int)($_POST['image_index'] ?? -1);

        try {
            $property = $this->findPropertyInTenant((int)$id);
            if (!$property) {
                return $this->redirect('/admin/resell-properties');
            }

            $image = $property['image'] ?? '';
            $images = (strpos($image, '[') === 0) ? (json_decode($image, true) ?: []) : array_values(array_filter(explode(',', $image)));

            if ($index >= 0 && $index < count($images)) {
                $removed = array_splice($images, $index, 1);
                // Delete physical file if local
                if (!empty($removed[0]) && strpos($removed[0], '/uploads/') === 0) {
                    $physPath = __DIR__ . '/../../../public' . $removed[0];
                    if (file_exists($physPath)) {
                        @unlink($physPath);
                    }
                }
                $db->update('user_properties', ['image' => json_encode($images)], 'id = ?', [$id]);
                $this->setFlash('success', 'Image removed.');
            }
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Delete failed: ' . $e->getMessage());
        }
        return $this->redirect("/admin/resell-properties/images/$id");
    }
    
    public function status($id) 
    {
        $this->requireAdmin();
        $db = Database::getInstance();
        $property = $this->findPropertyInTenant((int)$id);
        return $this->render('admin/resell_properties/status', [
            'page_title' => 'Update Status',
            'id' => $id,
            'property' => $property,
        ]);
    }
    
    public function commission($id) 
    {
        $this->requireAdmin();
        $db = Database::getInstance();
        $property = $this->findPropertyInTenant((int)$id);
        return $this->render('admin/resell_properties/commission', [
            'page_title' => 'Manage Commission',
            'id' => $id,
            'property' => $property,
        ]);
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $db = Database::getInstance();
        $id = (int)$id;

        $data = [
            'name' => trim($_POST['property_title'] ?? ''),
            'property_type' => $_POST['property_type'] ?? 'plot',
            'address' => trim($_POST['address'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
            'area_sqft' => ($_POST['area_sqft'] ?? '') === '' ? null : (int)($_POST['area_sqft'] ?? 0),
            'bedrooms' => (int)($_POST['bedrooms'] ?? 0),
            'bathrooms' => (int)($_POST['bathrooms'] ?? 0),
            'furnished' => $_POST['furnished'] ?? 'unfurnished',
            'price' => ($_POST['price'] ?? '') === '' ? null : (float)($_POST['price'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        ];

        $sets = [];
        $params = [];
        foreach ($data as $k => $v) {
            $sets[] = "{$k} = ?";
            $params[] = $v;
        }
        $sets[] = "updated_at = NOW()";
        $params[] = $id;

        list($tSql, $tParams) = $this->tenantWhere();
        $db->query("UPDATE user_properties SET " . implode(', ', $sets) . " WHERE id = ? $tSql", array_merge($params, $tParams));

        $_SESSION['success'] = 'Property updated successfully';
        header('Location: ' . BASE_URL . '/admin/resell-properties/edit/' . $id);
        exit;
    }

    public function updateStatus($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $db = Database::getInstance();
        $id = (int)$id;
        $newStatus = $_POST['status'] ?? '';

        if (!in_array($newStatus, ['pending','verified','approved','rejected','sold','expired'])) {
            $_SESSION['error'] = 'Invalid status';
            header('Location: ' . BASE_URL . '/admin/resell-properties/status/' . $id);
            exit;
        }

        $now = date('Y-m-d H:i:s');
        $updates = ['status' => $newStatus, 'updated_at' => $now];
        if ($newStatus === 'verified') {
            $updates['verified_by'] = $_SESSION['admin_id'] ?? null;
            $updates['verified_at'] = $now;
        }
        if ($newStatus === 'sold') {
            $updates['sold_at'] = $now;
        }

        $sets = [];
        $params = [];
        foreach ($updates as $k => $v) {
            $sets[] = "{$k} = ?";
            $params[] = $v;
        }
        $params[] = $id;

        list($tSql, $tParams) = $this->tenantWhere();
        $db->query("UPDATE user_properties SET " . implode(', ', $sets) . " WHERE id = ? $tSql", array_merge($params, $tParams));

        $_SESSION['success'] = 'Status updated to ' . ucfirst($newStatus);
        header('Location: ' . BASE_URL . '/admin/resell-properties/status/' . $id);
        exit;
    }

    public function deleteProperty($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $db = Database::getInstance();
        list($tSql, $tParams) = $this->tenantWhere();
        $db->query("DELETE FROM user_properties WHERE id = ? $tSql", array_merge([(int)$id], $tParams));
        $_SESSION['success'] = 'Property deleted';
        header('Location: ' . BASE_URL . '/admin/resell-properties');
        exit;
    }
}
