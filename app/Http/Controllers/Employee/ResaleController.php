<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Traits\TenantAwareTrait;
use Exception;

/**
 * Employee resale create — employees post owner properties on behalf of
 * owners (walk-ins at office/site). Mirrors the associate add-property
 * contract: owner-on-behalf fields required, phone validated, status
 * forced to 'pending' (self-approve blocked — moderation stays a
 * separate explicit action), tenant-scoped insert.
 */
class ResaleController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/employee';
    }

    private function isEmployeeLoggedIn(): bool
    {
        return isset($_SESSION['employee_id']) && !empty($_SESSION['employee_id']);
    }

    /**
     * BaseController::middleware() only queues; EmployeeController overrides
     * it to enforce employee.auth immediately. Mirror that here so guests
     * and wrong-role sessions never reach the form or the insert.
     */
    protected function middleware(string $name, array $options = []): void
    {
        if ($name === 'employee.auth' && !$this->isEmployeeLoggedIn()) {
            $this->redirect('/employee/login');
        }
        parent::middleware($name, $options);
    }

    private function requireEmployee(): void
    {
        $this->middleware('employee.auth');
    }

    /** Create form (GET). */
    public function create()
    {
        $this->requireEmployee();
        $db = Database::getInstance();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = $tid > 1 ? [$tid] : [];
        $colonies = $db->fetchAll("SELECT id, name FROM colonies WHERE is_active = 1{$tidSql} ORDER BY name", $params) ?: [];

        $this->render('employee/resale_create', [
            'page_title' => 'Post Owner Property - Employee',
            'colonies' => $colonies,
        ]);
    }

    /** Store submission (POST, CSRF validated, status forced pending). */
    public function store()
    {
        $this->requireEmployee();
        $this->validateCsrfOrFail();

        $userId = (int) ($_SESSION['employee_user_id'] ?? $_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            // Without a canonical user id the row would be attributed to
            // nobody and later claimable by whoever types its email.
            $this->redirect('/employee/login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/employee/resale/create');
            return;
        }

        try {
            $db = Database::getInstance()->getConnection();

            $colonyId = (int) ($_POST['colony_id'] ?? 0);
            $ownerName = trim((string) ($_POST['owner_name'] ?? ''));
            $ownerPhoneRaw = preg_replace('/\D/', '', (string) ($_POST['owner_phone'] ?? ''));
            if (strlen($ownerPhoneRaw) === 12 && substr($ownerPhoneRaw, 0, 2) === '91') $ownerPhoneRaw = substr($ownerPhoneRaw, 2);
            if (strlen($ownerPhoneRaw) === 11 && $ownerPhoneRaw[0] === '0') $ownerPhoneRaw = substr($ownerPhoneRaw, 1);

            $data = [
                'property_type' => in_array(($_POST['property_type'] ?? 'plot'), ['plot', 'house', 'flat', 'shop'], true) ? $_POST['property_type'] : 'plot',
                'listing_type' => in_array(($_POST['listing_type'] ?? 'sell'), ['sell', 'rent'], true) ? $_POST['listing_type'] : 'sell',
                'name' => $ownerName !== '' ? $ownerName : trim((string) ($_POST['title'] ?? '')),
                'phone' => $ownerPhoneRaw,
                'email' => trim((string) ($_POST['owner_email'] ?? '')) ?: null,
                'description' => trim((string) ($_POST['description'] ?? '')),
                'price' => (float) preg_replace('/[^0-9.]/', '', (string) ($_POST['price'] ?? '0')),
                'area_sqft' => (float) preg_replace('/[^0-9.]/', '', (string) ($_POST['area_sqft'] ?? '0')),
                'bedrooms' => (int) ($_POST['bedrooms'] ?? 0),
                'bathrooms' => (int) ($_POST['bathrooms'] ?? 0),
                'address' => trim((string) ($_POST['address'] ?? '')),
                'location' => trim((string) ($_POST['city'] ?? '')),
                'city_name' => trim((string) ($_POST['city'] ?? '')),
                'pincode' => preg_replace('/\D/', '', (string) ($_POST['pincode'] ?? '')),
                'status' => 'pending',
                'is_featured' => 0,
            ];

            if ($colonyId <= 0) throw new Exception('Colony is required');
            if (!preg_match('/^[6-9]\d{9}$/', (string) $data['phone'])) throw new Exception('Valid 10-digit owner phone is required');
            if ($ownerName === '' && trim((string) ($_POST['title'] ?? '')) === '') throw new Exception('Title is required');
            if ($data['price'] <= 0) throw new Exception('Price must be greater than 0');
            if ($data['area_sqft'] <= 0) throw new Exception('Area must be greater than 0');

            // Verify colony belongs to this tenant (defence in depth)
            $tid = (int) TenantContext::getId();
            $colStmt = $db->prepare('SELECT id FROM colonies WHERE id = ?' . ($tid > 1 ? ' AND tenant_id = ?' : ''));
            $colStmt->execute($tid > 1 ? [$colonyId, $tid] : [$colonyId]);
            if (!$colStmt->fetch()) throw new Exception('Selected colony not found');

            // Image uploads (mirrors associate hardening: <=5MB, ext+MIME)
            $images = [];
            if (!empty($_FILES['property_images']['name'][0])) {
                // Project root public/ (served) - NOT app/public (three levels
                // up from this controller lands in app/, where uploads 404).
                $uploadDir = dirname(__DIR__, 4) . '/public/uploads/employee_properties/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                foreach (($_FILES['property_images']['tmp_name'] ?? []) as $key => $tmpName) {
                    if (count($images) >= 10) break;
                    if (!$tmpName || ($_FILES['property_images']['error'][$key] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
                    if (($_FILES['property_images']['size'][$key] ?? 0) > 5 * 1024 * 1024) continue;
                    $ext = strtolower(pathinfo((string) ($_FILES['property_images']['name'][$key] ?? ''), PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                    $mime = (getimagesize($tmpName)['mime'] ?? '');
                    if (in_array($ext, $allowed, true) && str_starts_with((string) $mime, 'image/')) {
                        $fileName = 'emp_' . uniqid() . '.' . $ext;
                        if (move_uploaded_file($tmpName, $uploadDir . $fileName)) {
                            $images[] = '/uploads/employee_properties/' . $fileName;
                        }
                    }
                }
            }

            $data['image'] = $images[0] ?? null;
            $data['metadata'] = json_encode(['images' => $images, 'colony_id' => $colonyId, 'posted_by_employee' => true]);

            $cols = array_keys($data);
            $vals = array_fill(0, count($cols), '?');
            $insertExtra = $this->tenantInsertData();
            if (!empty($insertExtra)) {
                $cols = array_merge($cols, array_keys($insertExtra));
                $vals = array_merge($vals, array_fill(0, count($insertExtra), '?'));
            }
            $cols[] = 'user_id';
            $vals[] = '?';
            $params = array_merge(array_values($data), array_values($insertExtra), [$userId]);

            $stmt = $db->prepare('INSERT INTO user_properties (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ')');
            $stmt->execute($params);
            $propertyId = (int) $db->lastInsertId();

            $_SESSION['success'] = 'Property submitted for review! (ID: ' . $propertyId . ')';
            $this->redirect('/employee/user-properties');
        } catch (\Throwable $e) {
            error_log('Employee\ResaleController::store error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to post property. Please check the fields and try again.';
            $this->redirect('/employee/resale/create');
        }
    }
}
