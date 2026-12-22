<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Booking;
use App\Models\Property;
use App\Core\Database;
use App\Services\LoggingService;
use App\Services\DepartmentRequestService;
use Exception;

class BookingController extends AdminController
{
    use \App\Traits\TenantAwareTrait;

    public function index()
    {
        $this->requireAdmin();
        try {
            $page = max(1, intval($_GET['page'] ?? 1));
            $perPage = 20;
            $offset = ($page - 1) * $perPage;
            $filters = [
                'search'       => $_GET['search'] ?? '',
                'status'       => $_GET['status'] ?? '',
                'colony_id'    => $_GET['colony_id'] ?? '',
                'associate_id' => $_GET['associate_id'] ?? '',
                'sort'         => $_GET['sort'] ?? 'b.created_at',
                'order'        => $_GET['order'] ?? 'DESC'
            ];

            $where = [];
            $params = [];
            if (!empty($filters['search'])) {
                $where[] = "(b.booking_number LIKE ? OR u.name LIKE ? OR pl.plot_number LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm; $params[] = $searchTerm; $params[] = $searchTerm;
            }
            if (!empty($filters['status'])) {
                $where[] = "b.status = ?";
                $params[] = $filters['status'];
            }
            if (!empty($filters['colony_id'])) {
                $where[] = "pl.colony_id = ?";
                $params[] = $filters['colony_id'];
            }
            if (!empty($filters['associate_id'])) {
                $where[] = "b.associate_id = ?";
                $params[] = $filters['associate_id'];
            }
            $whereClause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            $countSql = "SELECT COUNT(DISTINCT b.id) as total FROM plot_bookings b LEFT JOIN plots pl ON b.plot_id = pl.id LEFT JOIN users u ON b.customer_id = u.id $whereClause";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = intval($countStmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);
            $totalPages = max(1, ceil($total / $perPage));

            $validSorts = ['b.created_at', 'b.booking_number', 'b.total_plot_value', 'b.status'];
            $sortCol = in_array($filters['sort'], $validSorts) ? $filters['sort'] : 'b.created_at';
            $sortDir = strtoupper($filters['order']) === 'ASC' ? 'ASC' : 'DESC';

            $stmt = $this->db->prepare(
                "SELECT b.id, b.booking_number, b.status, b.total_plot_value, b.booking_amount,
                        b.booking_date, b.created_at,
                        pl.plot_number, pl.colony_id,
                        c.name as colony_name,
                        u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
                        a.name as associate_name
                 FROM plot_bookings b
                 LEFT JOIN plots pl ON b.plot_id = pl.id
                 LEFT JOIN colonies c ON pl.colony_id = c.id
                 LEFT JOIN users u ON b.customer_id = u.id
                 LEFT JOIN users a ON b.associate_id = a.id
                 $whereClause
                 ORDER BY $sortCol $sortDir
                 LIMIT $perPage OFFSET $offset"
            );
            $stmt->execute($params);
            $bookings = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            [$tidSql, $tidParams] = $this->tenantWhere();
            $allAssociates = $this->db->fetchAll("SELECT id, name FROM users WHERE role IN ('associate','agent'){$tidSql} ORDER BY name", $tidParams) ?: [];
            $colonies = $this->db->query("SELECT id, name FROM colonies WHERE is_active=1 ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC);
            $statuses = ['token_paid','agreement_signed','emi_active','partially_paid','fully_paid','cancelled','transferred','registration_done'];

            return $this->render('admin/bookings/index', [
                'bookings'     => $bookings,
                'total'        => $total,
                'filters'      => $filters,
                'associates'   => $allAssociates,
                'colonies'     => $colonies,
                'statuses'     => $statuses,
                'total_pages'  => $totalPages,
                'current_page' => $page
            ]);
        } catch (\Throwable $e) {
            return $this->render('admin/bookings/index', [
                'bookings' => [], 'total' => 0, 'filters' => [],
                'associates' => [], 'colonies' => [], 'statuses' => [],
                'total_pages' => 1, 'current_page' => 1,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function create()
    {
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            $users = $this->db->fetchAll("SELECT id, name, email, phone FROM users WHERE role IN ('customer','agent'){$tidSql} ORDER BY name", $tidParams) ?: [];
            $properties = $this->db->query("SELECT id, title, location FROM properties WHERE status = 'active' ORDER BY title")->fetchAll(\PDO::FETCH_ASSOC);
            $lead = null;
            if (!empty($_GET['lead_id'])) {
                try {
                    $lead = (new \App\Services\CRMService())->getLeadById((int)$_GET['lead_id']);
                } catch (\Throwable $e) { error_log('BookingController::create lead lookup failed: ' . $e->getMessage()); }
            }
            return $this->render('admin/bookings/create', ['users' => $users, 'properties' => $properties, 'lead' => $lead]);
        } catch (\Throwable $e) {
            return $this->render('admin/bookings/create', ['users' => [], 'properties' => [], 'lead' => null, 'error' => $e->getMessage()]);
        }
    }

    public function store()
    {
        try {
            $data = $_POST;
            $customerId = $data['customer_id'] ?? null;
            $associateId = $data['associate_id'] ?? null;
            
            // Handle new customer creation
            if (isset($data['customer_type']) && $data['customer_type'] === 'new') {
                $checkStmt = $this->db->prepare("SELECT id FROM users WHERE phone = ? OR email = ? LIMIT 1");
                $checkStmt->execute([
                    $data['new_customer_phone'],
                    $data['new_customer_email'] ?: 'invalid@email.com' // avoid matching empty emails
                ]);
                
                if ($existing = $checkStmt->fetch(\PDO::FETCH_ASSOC)) {
                    $customerId = $existing['id'];
                } else {
                    // Create new customer
                    $insertUser = $this->db->prepare("INSERT INTO users (name, email, phone, role, status, created_at) VALUES (?, ?, ?, 'customer', 'active', NOW())");
                    $insertUser->execute([
                        $data['new_customer_name'],
                        $data['new_customer_email'] ?? null,
                        $data['new_customer_phone']
                    ]);
                    $customerId = (int)$this->db->lastInsertId();
                    
                    // Create wallet for new customer
                    if (class_exists('\\App\\Services\\WalletService')) {
                        $walletService = new \App\Services\WalletService();
                        $walletService->ensureWallet($customerId);
                    }
                    // Save customer address if provided (centralized LocationService via AddressService)
                    $hasAddr = !empty($data['new_customer_city']) || !empty($data['new_customer_pincode']) || !empty($data['new_customer_address_line']);
                    if ($hasAddr && class_exists('\\App\\Services\\AddressService')) {
                        try {
                            $addrSvc = new \App\Services\AddressService();
                            $addrSvc->create($customerId, [
                                'label' => 'Booking Address',
                                'address_line1' => trim($data['new_customer_address_line'] ?? $data['new_customer_city'] ?? 'N/A'),
                                'city' => trim($data['new_customer_city'] ?? ''),
                                'state' => trim($data['new_customer_state'] ?? (!empty($data['new_customer_state_id']) ? ((new \App\Services\LocationService())->stateName((int)$data['new_customer_state_id']) ?? '') : '')),
                                'pincode' => preg_replace('/\D/', '', $data['new_customer_pincode'] ?? ''),
                                'is_primary' => 1,
                            ]);
                        } catch (\Throwable $e) { error_log('BookingController::store address save failed: ' . $e->getMessage()); }
                    }
                }
            }

            if (!$customerId) {
                throw new \Exception('Customer selection is required.');
            }

            $stmt = $this->db->prepare(
                "INSERT INTO plot_bookings (customer_id, associate_id, plot_id, booking_amount, total_plot_value, booking_date, status, lead_id, notes, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW())"
            );
            $stmt->execute([
                $customerId,
                $associateId ?: null,
                $data['plot_id'],
                $data['booking_amount'] ?? $data['total_plot_value'] ?? 0,
                $data['total_plot_value'] ?? 0,
                $data['booking_date'] ?? date('Y-m-d'),
                !empty($data['lead_id']) ? (int)$data['lead_id'] : null,
                $data['notes'] ?? ''
            ]);
            $bookingId = (int)$this->db->lastInsertId();
            // If booked from Kanban lead, mark lead as won (3-click flow: Lead → Booking)
            if (!empty($data['lead_id'])) {
                try {
                    (new \App\Services\CRMService())->updateLead((int)$data['lead_id'], ['status' => 'closed_won']);
                } catch (\Throwable $e) { error_log('BookingController::store lead convert failed: ' . $e->getMessage()); }
            }
            $_SESSION['success'] = 'Booking created successfully.';

            try {
                $bookingStmt = $this->db->prepare("SELECT b.customer_id, b.total_plot_value, u.name as customer_name FROM plot_bookings b LEFT JOIN users u ON b.customer_id = u.id WHERE b.id = ?");
                $bookingStmt->execute([$bookingId]);
                $booking = $bookingStmt->fetch(\PDO::FETCH_ASSOC);

                if ($booking) {
                    $reqSvc = new DepartmentRequestService();
                    $reqSvc->submitRequest([
                        'request_type'      => 'approval',
                        'department_code'   => 'LEGAL',
                        'title'             => 'Agreement Draft Required',
                        'description'       => "New booking #{$bookingId} created for {$booking['customer_name']} (₹" . number_format((float)$booking['total_plot_value']) . "). Please prepare sale agreement and coordinate with finance for payment terms.",
                        'priority'          => 'high',
                        'requester_id'      => $_SESSION['admin_id'] ?? 0,
                        'requester_role'    => 'admin',
                        'requester_name'    => $_SESSION['admin_name'] ?? 'Admin',
                        'related_entity_type' => 'booking',
                        'related_entity_id'   => $bookingId,
                    ]);
                    $reqSvc->submitRequest([
                        'request_type'      => 'approval',
                        'department_code'   => 'FIN',
                        'title'             => 'EMI Schedule Setup',
                        'description'       => "New booking #{$bookingId} created for {$booking['customer_name']}. Please set up EMI payment schedule and update accounting records.",
                        'priority'          => 'medium',
                        'requester_id'      => $_SESSION['admin_id'] ?? 0,
                        'requester_role'    => 'admin',
                        'requester_name'    => $_SESSION['admin_name'] ?? 'Admin',
                        'related_entity_type' => 'booking',
                        'related_entity_id'   => $bookingId,
                    ]);
                }
            } catch (\Throwable $e) { error_log('BookingController::store department request error: ' . $e->getMessage()); }

            $this->redirect('/admin/bookings');
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
            $this->redirect('/admin/bookings/create');
        }
    }

public function show($id)
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT b.*, pl.plot_number, pl.area_sqft, pl.price_per_sqft,
                        c.name as colony_name,
                        u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
                        a.name as associate_name
                     FROM plot_bookings b
                     LEFT JOIN plots pl ON b.plot_id = pl.id
                     LEFT JOIN colonies c ON pl.colony_id = c.id
                     LEFT JOIN users u ON b.customer_id = u.id
                     LEFT JOIN users a ON b.associate_id = a.id
                     WHERE b.id = ?"
            );
            $stmt->execute([$id]);
            $booking = $stmt->fetch(\PDO::FETCH_ASSOC);

            $payments = [];
            $total_paid = 0;
            $commissions = [];
            $total_commission = 0;
            try {
                $pStmt = $this->db->prepare("SELECT * FROM booking_payment_schedules WHERE booking_id = ? ORDER BY due_date ASC");
                $pStmt->execute([$id]);
                $payments = $pStmt->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($payments as $pmt) {
                    if (($pmt['paid_date'] ?? '') !== '') {
                        $total_paid += floatval($pmt['paid_amount'] ?? $pmt['amount'] ?? 0);
                    }
                }
            } catch (\Throwable $e) { error_log('BookingController::show payment error: ' . $e->getMessage()); }
            try {
                $cStmt = $this->db->prepare("SELECT mcl.*, u.name as associate_name FROM mlm_commission_ledger mcl LEFT JOIN users u ON mcl.beneficiary_user_id = u.id WHERE mcl.booking_id = ? ORDER BY mcl.created_at DESC");
                $cStmt->execute([$id]);
                $commissions = $cStmt->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($commissions as $cm) {
                    $total_commission += floatval($cm['amount'] ?? 0);
                }
            } catch (\Throwable $e) { error_log('BookingController::show commission error: ' . $e->getMessage()); }

            $documents = [];
            try {
                $dStmt = $this->db->prepare("SELECT * FROM booking_documents WHERE booking_id = ? ORDER BY id DESC");
                $dStmt->execute([$id]);
                $documents = $dStmt->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) { error_log('BookingController::show documents error: ' . $e->getMessage()); }

            $statement = null;
            try {
                $statement = (new \App\Services\Finance\EMIStatementService())->forBooking((int)$id);
            } catch (\Throwable $e) { error_log('BookingController::show statement error: ' . $e->getMessage()); }

            return $this->render('admin/bookings/show', [
                'booking'          => $booking,
                'documents'        => $documents,
                'payments'         => $payments,
                'statement'        => $statement,
                // The EMI tab expects emi_amount/balance keys; the canonical
                // schedule uses amount/closing_balance.
                'emi_schedules'    => array_map(static function ($row) {
                    $row['emi_amount'] = (float)($row['amount'] ?? 0);
                    $row['balance'] = (float)($row['closing_balance'] ?? 0);
                    return $row;
                }, $payments),
                'total_paid'       => $total_paid,
                'commissions'      => $commissions,
                'total_commission' => $total_commission
            ]);
        } catch (\Throwable $e) {
            return $this->render('admin/bookings/show', [
                'booking' => null, 'payments' => [], 'total_paid' => 0,
                'commissions' => [], 'total_commission' => 0,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Generate and download Legal Kit (Allotment Letter + Receipt + Passbook/Schedule) as ZIP
     */
    public function legalKit($id)
    {
        try {
            // Verify booking exists
            $stmt = $this->db->prepare(
                "SELECT b.*, pl.plot_number, pl.area_sqft,
                        c.name as colony_name,
                        u.name as customer_name, u.email as customer_email, u.phone as customer_phone
                     FROM plot_bookings b
                     LEFT JOIN plots pl ON b.plot_id = pl.id
                     LEFT JOIN colonies c ON pl.colony_id = c.id
                     LEFT JOIN users u ON b.customer_id = u.id
                     WHERE b.id = ?"
            );
            $stmt->execute([$id]);
            $booking = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$booking) {
                $_SESSION['error'] = 'Booking not found.';
                $this->redirect('/admin/bookings');
                return;
            }

            // Load PdfService
            $pdfService = new \App\Services\Pdf\PdfService();
            
            $zipName = 'legal-kit-booking-' . $booking['booking_number'] . '-' . date('Ymd') . '.zip';
            $tempDir = sys_get_temp_dir() . '/legal_kit_' . $id . '_' . time();
            @mkdir($tempDir, 0755, true);
            
            $files = [];
            
            // 1. Generate Allotment Letter (using agreement type)
            $allotmentResult = $pdfService->generate(\App\Services\Pdf\PdfService::TYPE_AGREEMENT, $id);
            if ($allotmentResult['success']) {
                $allotmentPath = $tempDir . '/1-Allotment-Letter.pdf';
                copy($allotmentResult['data']['path'], $allotmentPath);
                $files[] = $allotmentPath;
            }
            
            // 2. Generate Payment Receipt
            $receiptResult = $pdfService->generate(\App\Services\Pdf\PdfService::TYPE_RECEIPT, $id);
            if ($receiptResult['success']) {
                $receiptPath = $tempDir . '/2-Payment-Receipt.pdf';
                copy($receiptResult['data']['path'], $receiptPath);
                $files[] = $receiptPath;
            }
            
            // 3. Generate Passbook / EMI Schedule (using possession type which has schedule info)
            $possessionResult = $pdfService->generate(\App\Services\Pdf\PdfService::TYPE_POSSESSION, $id);
            if ($possessionResult['success']) {
                $passbookPath = $tempDir . '/3-Passbook-Schedule.pdf';
                copy($possessionResult['data']['path'], $passbookPath);
                $files[] = $passbookPath;
            }
            
            // Create ZIP
            $zip = new \ZipArchive();
            $zipPath = $tempDir . '/' . $zipName;
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === TRUE) {
                foreach ($files as $file) {
                    $zip->addFile($file, basename($file));
                }
                $zip->close();
            } else {
                throw new \Exception('Failed to create ZIP archive');
            }
            
            // Stream the ZIP file
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $zipName . '"');
            header('Content-Length: ' . filesize($zipPath));
            readfile($zipPath);
            
            // Cleanup
            @unlink($zipPath);
            foreach ($files as $file) @unlink($file);
            @rmdir($tempDir);
            
            exit;
            
        } catch (\Throwable $e) {
            error_log('BookingController::legalKit error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to generate legal kit: ' . $e->getMessage();
            $this->redirect('/admin/bookings/' . $id);
        }
    }

    /**
     * Upload executed physical scan or legal document for a booking
     */
    public function uploadExecutedDocument($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect("/admin/bookings/{$id}");
            return;
        }

        try {
            $bookingId = (int)$id;
            if ($bookingId <= 0) {
                throw new \Exception('Invalid booking ID.');
            }

            if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
                throw new \Exception('Please select a valid document file to upload.');
            }

$file = $_FILES['document_file'];
            $docType = trim($_POST['document_type'] ?? 'other');
            $docName = trim($_POST['document_name'] ?? '');
            if ($docName === '') {
                $docName = pathinfo($file['name'], PATHINFO_FILENAME);
            }
            $docNumber = trim($_POST['document_number'] ?? ('DOC-BK' . $bookingId . '-' . time()));
            $physicalLocation = trim($_POST['physical_location'] ?? '');
            $physicalRackNo = trim($_POST['physical_rack_no'] ?? '');
            $lockerShelfId = trim($_POST['locker_shelf_id'] ?? '');
            $folderBarCode = trim($_POST['folder_bar_code'] ?? '');
            $notes = trim($_POST['notes'] ?? '');
            $status = trim($_POST['status'] ?? 'verified');

            // Storage directory
            $uploadDir = STORAGE_PATH . '/uploads/bookings/' . $bookingId . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            if (!in_array($ext, $allowedExts)) {
                throw new \Exception('Only PDF, JPG, PNG, and DOC/DOCX files are permitted.');
            }

            $safeFileName = 'executed_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file['name']);
            $targetPath = $uploadDir . $safeFileName;

            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                throw new \Exception('Failed to save the uploaded document file.');
            }

            $fileUrl = BASE_URL . '/storage/uploads/bookings/' . $bookingId . '/' . $safeFileName;
            $fileSize = (int)($file['size'] ?? 0);
            $mimeType = $file['type'] ?? 'application/octet-stream';
            $tid = (int)$this->tenantId();
            $uploadedBy = (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 1);

            $stmt = $this->db->prepare("
                INSERT INTO booking_documents 
                (booking_id, document_name, document_type, document_number, file_path, file_url, file_size, mime_type, status, physical_location, physical_rack_no, locker_shelf_id, folder_bar_code, notes, uploaded_by, tenant_id, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $bookingId,
                $docName,
                $docType,
                $docNumber,
                $targetPath,
                $fileUrl,
                $fileSize,
                $mimeType,
                $status,
                $physicalLocation,
                $physicalRackNo,
                $lockerShelfId,
                $folderBarCode,
                $notes,
                $uploadedBy,
                $tid
            ]);

            $_SESSION['flash_message'] = 'Executed physical document / scan uploaded and archived successfully.';
            $_SESSION['flash_type'] = 'success';
        } catch (\Throwable $e) {
            $_SESSION['flash_message'] = 'Upload Error: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'danger';
        }

        $this->redirect("/admin/bookings/{$id}#tab-documents");
    }

    /**
     * Download or view an archived booking document
     */
    public function downloadDocument($docId)
    {
        $this->requireAdmin();
        try {
            $stmt = $this->db->prepare("SELECT * FROM booking_documents WHERE id = ?");
            $stmt->execute([(int)$docId]);
            $doc = $stmt->fetch(\PDO::FETCH_ASSOC);

            // file_path is stored project-root-relative ("storage/uploads/..."),
            // so resolve it against APP_ROOT (and the old storage-relative form).
            $path = (string)($doc['file_path'] ?? '');
            if ($path !== '' && !file_exists($path)) {
                if (defined('APP_ROOT') && file_exists(APP_ROOT . '/' . $path)) {
                    $path = APP_ROOT . '/' . $path;
                } elseif (defined('STORAGE_PATH') && file_exists(STORAGE_PATH . '/uploads/' . $path)) {
                    $path = STORAGE_PATH . '/uploads/' . $path;
                }
            }

            if (!$doc || $path === '' || !file_exists($path)) {
                $_SESSION['flash_message'] = 'File not found on storage server.';
                $_SESSION['flash_type'] = 'danger';
                $this->redirect('/admin/bookings/' . ($doc['booking_id'] ?? ''));
                return;
            }

            header('Content-Description: File Transfer');
            header('Content-Type: ' . ($doc['mime_type'] ?: 'application/pdf'));
            header('Content-Disposition: attachment; filename="' . basename($path) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        } catch (\Throwable $e) {
            $_SESSION['flash_message'] = 'Error downloading: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'danger';
            $this->redirect('/admin/bookings');
        }
    }

    public function edit($id)
    {
        try {
            $stmt = $this->db->prepare("SELECT b.*, pl.plot_number, pl.colony_id, u.name as customer_name FROM plot_bookings b LEFT JOIN plots pl ON b.plot_id = pl.id LEFT JOIN users u ON b.customer_id = u.id WHERE b.id = ?");
            $stmt->execute([$id]);
            $booking = $stmt->fetch(\PDO::FETCH_ASSOC);
            [$tidSql, $tidParams] = $this->tenantWhere();
            $customers = $this->db->fetchAll("SELECT id, name, email, phone FROM users WHERE role IN ('customer','user'){$tidSql} ORDER BY name", $tidParams) ?: [];
            $plots = $this->db->query("SELECT pl.id, pl.plot_number, c.name as colony_name FROM plots pl LEFT JOIN colonies c ON pl.colony_id = c.id WHERE pl.status IN ('available','booked') ORDER BY c.name, pl.plot_number")->fetchAll(\PDO::FETCH_ASSOC);
            return $this->render('admin/bookings/edit', ['booking' => $booking, 'customers' => $customers, 'plots' => $plots]);
        } catch (\Throwable $e) {
            return $this->render('admin/bookings/edit', ['booking' => null, 'customers' => [], 'plots' => [], 'error' => $e->getMessage()]);
        }
    }

    public function update($id)
    {
        try {
            $data = $_POST;
            $stmt = $this->db->prepare(
                "UPDATE plot_bookings SET customer_id = ?, plot_id = ?, booking_amount = ?, total_plot_value = ?, status = ?, notes = ? WHERE id = ?"
            );
            $stmt->execute([
                $data['customer_id'],
                $data['plot_id'],
                ($data['booking_amount'] ?? '') === '' ? null : ($data['booking_amount'] ?? 0),
                ($data['total_plot_value'] ?? '') === '' ? null : ($data['total_plot_value'] ?? 0),
                $data['status'] ?? 'pending',
                $data['notes'] ?? '',
                $id
            ]);
            $_SESSION['success'] = 'Booking updated successfully.';
            // Hot-path: booking status/amount changes affect the admin dashboard KPI bundle.
            \App\Services\Cache\HotPathCacheService::invalidateAdminDashboard();
            $this->redirect('/admin/bookings');
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
            $this->redirect('/admin/bookings/' . $id . '/edit');
        }
    }

    public function destroy($id)
    {
        try {
            // Super-admin approval gate: non-super-admins file a request instead.
            $gate = new \App\Services\DeleteApprovalService();
            $res = $gate->requestDelete('plot_bookings', (int)$id, 'Booking delete from admin bookings list');
            if (!empty($res['executed'])) {
                $_SESSION['success'] = 'Booking deleted successfully.';
            } elseif (!empty($res['approval_id'])) {
                $_SESSION['success'] = 'Delete request #' . $res['approval_id'] . ' sent for super-admin approval. The booking is untouched until approved.';
            } else {
                $_SESSION['error'] = $res['message'] ?? 'Delete not permitted';
            }
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
        }
        $this->redirect('/admin/bookings');
    }

    public function processPayment($id)
    {
        try {
            $data = $_POST;
            $stmt = $this->db->prepare(
                "INSERT INTO payments (booking_id, amount, payment_date, gateway, transaction_id, status, notes)
                 VALUES (?, ?, NOW(), ?, ?, 'completed', ?)"
            );
            $stmt->execute([$id, $data['amount'] ?? 0, $data['payment_method'] ?? 'cash', $data['transaction_id'] ?? '', $data['notes'] ?? '']);
            $_SESSION['success'] = 'Payment processed successfully.';

            try {
                $this->db->prepare(
                    "UPDATE plot_bookings SET status = 'partially_paid' WHERE id = ? AND status = 'pending'"
                )->execute([$id]);
            } catch (\Throwable $e) { error_log('BookingController::processPayment status update error: ' . $e->getMessage()); }

            try {
                $bookingStmt = $this->db->prepare("SELECT b.customer_id, b.total_plot_value, u.name as customer_name FROM plot_bookings b LEFT JOIN users u ON b.customer_id = u.id WHERE b.id = ?");
                $bookingStmt->execute([$id]);
                $booking = $bookingStmt->fetch(\PDO::FETCH_ASSOC);

                if ($booking && $booking['total_plot_value'] > 0) {
                    $paidAmount = (float)($data['amount'] ?? 0);
                    $remaining = (float)$booking['total_plot_value'] - $paidAmount;

                    if ($remaining > 0) {
                        $reqSvc = new DepartmentRequestService();
                        $reqSvc->submitRequest([
                            'request_type'      => 'approval',
                            'department_code'   => 'FIN',
                            'title'             => 'Payment Received — EMI Schedule Setup',
                            'description'       => "Payment of ₹" . number_format($paidAmount) . " received for booking #{$id} by {$booking['customer_name']}. Remaining: ₹" . number_format($remaining) . ". Please generate EMI schedule and update accounting records.",
                            'priority'          => 'medium',
                            'requester_id'      => $_SESSION['admin_id'] ?? 0,
                            'requester_role'    => 'admin',
                            'requester_name'    => $_SESSION['admin_name'] ?? 'Admin',
                            'related_entity_type' => 'booking',
                            'related_entity_id'   => $id,
                        ]);
                    }
                }
            } catch (\Throwable $e) { error_log('BookingController::processPayment department request error: ' . $e->getMessage()); }
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
        }
        $this->redirect('/admin/bookings/' . $id);
    }

    public function availability($propertyId)
    {
        try {
            if (!\is_numeric($propertyId)) {
                return $this->jsonErrorLocal('Invalid property ID', 400);
            }

            // visit_availability is agent-scoped (available_date; no property_id/visit_date columns)
            $stmt = $this->db->prepare("SELECT available_date AS visit_date FROM visit_availability WHERE available_date >= CURDATE() AND is_booked = 0 GROUP BY available_date ORDER BY available_date");
            $stmt->execute();
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $availableDates = \array_column($result, 'visit_date');

            return $this->jsonSuccess($availableDates);
        } catch (\Throwable $e) {
            return $this->jsonErrorLocal($e->getMessage(), 500);
        }
    }

    public function myBookings()
    {
        try {
            $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0;
            if (!$userId) {
                return $this->jsonErrorLocal('Unauthorized', 401);
            }
            $sql = "SELECT b.*, pl.plot_number, pl.area_sqft, c.name as colony_name 
                    FROM plot_bookings b
                    JOIN plots pl ON b.plot_id = pl.id
                    JOIN colonies c ON pl.colony_id = c.id
                    WHERE b.customer_id = ?
                    ORDER BY b.created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $bookings = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            return $this->jsonSuccess($bookings);
        } catch (\Throwable $e) {
            return $this->jsonErrorLocal($e->getMessage(), 500);
        }
    }

    // Helper methods for CSRF validation and JSON responses
    protected function validateCsrfTokenLocal(): bool
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return $token === ($_SESSION['csrf_token'] ?? '');
    }

    protected function jsonErrorLocal(string $message, int $code = 400)
    {
        return $this->jsonError($message, $code);
    }

    /**
     * Bulk update booking status
     */
    public function bulkAction()
    {
        $this->requireAdmin();
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Invalid request method']);
            exit;
        }

        try {
            $bookingIds = $_POST['booking_ids'] ?? [];
            $action = $_POST['action'] ?? '';
            $value = $_POST['value'] ?? '';
            $notes = $_POST['notes'] ?? '';

            if (empty($bookingIds)) {
                echo json_encode(['success' => false, 'error' => 'No bookings selected']);
                exit;
            }

            if (!is_array($bookingIds)) {
                $bookingIds = [$bookingIds];
            }
            $bookingIds = array_map('intval', $bookingIds);
            $bookingIds = array_filter($bookingIds, fn($id) => $id > 0);

            if (empty($bookingIds)) {
                echo json_encode(['success' => false, 'error' => 'Invalid booking IDs']);
                exit;
            }

            $tid = (int)$this->tenantId();
            $tidSql = $tid ? ' AND tenant_id = ?' : '';
            $adminId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0;
            $affected = 0;

            $placeholders = implode(',', array_fill(0, count($bookingIds), '?'));

            switch ($action) {
                case 'status':
                    $validStatuses = ['token_paid','agreement_signed','emi_active','partially_paid','fully_paid','cancelled','transferred','registration_done','pending'];
                    if (!in_array($value, $validStatuses)) {
                        echo json_encode(['success' => false, 'error' => 'Invalid status']);
                        exit;
                    }
                    $stmt = $this->db->prepare("UPDATE plot_bookings SET status = ?, updated_at = NOW() WHERE id IN ($placeholders)$tidSql");
                    $params = array_merge([$value], $bookingIds);
                    if ($tid) { $params[] = $tid; }
                    $stmt->execute($params);
                    $affected = $stmt->rowCount();
                    break;

                case 'cancel':
                    if (!in_array('cancelled', ['cancelled'])) {
                        echo json_encode(['success' => false, 'error' => 'Invalid action']);
                        exit;
                    }
                    $stmt = $this->db->prepare("UPDATE plot_bookings SET status = 'cancelled', updated_at = NOW() WHERE id IN ($placeholders)$tidSql");
                    $params = $bookingIds;
                    if ($tid) $params[] = $tid;
                    $stmt->execute($params);
                    $affected = $stmt->rowCount();
                    break;

                case 'delete':
                    $stmt = $this->db->prepare("DELETE FROM plot_bookings WHERE id IN ($placeholders)$tidSql");
                    $params = $bookingIds;
                    if ($tid) $params[] = $tid;
                    $stmt->execute($params);
                    $affected = $stmt->rowCount();
                    break;

                default:
                    echo json_encode(['success' => false, 'error' => 'Unknown action: ' . $action]);
                    exit;
            }

            echo json_encode(['success' => true, 'affected' => $affected]);
        } catch (\Throwable $e) {
            error_log('BookingController::bulkAction error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Server error']);
        }
        exit;
    }

    public function export()
    {
        $this->requireAdmin();
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            $format = $_GET['format'] ?? 'csv';

            $where = '';
            $params = [];
            if ($tid) {
                $where = "WHERE b.tenant_id = ?";
                $params[] = $tid;
            }

            $stmt = $this->db->prepare("SELECT b.booking_number, b.status, b.total_plot_value,
                    pl.plot_number, c.name as colony_name, u.name as customer_name,
                    u.email as customer_email, u.phone as customer_phone, b.created_at
                    FROM plot_bookings b
                    LEFT JOIN plots pl ON b.plot_id = pl.id
                    LEFT JOIN colonies c ON pl.colony_id = c.id
                    LEFT JOIN users u ON b.customer_id = u.id
                    {$where}
                    ORDER BY b.created_at DESC");
            $stmt->execute($params);
            $bookings = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            if ($format === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename=bookings-' . date('Y-m-d') . '.csv');
                $output = fopen('php://output', 'w');
                fputcsv($output, ['Booking #', 'Status', 'Plot', 'Colony', 'Customer', 'Email', 'Phone', 'Value', 'Date']);
                foreach ($bookings as $b) {
                    fputcsv($output, [$b['booking_number'], $b['status'], $b['plot_number'], $b['colony_name'], $b['customer_name'], $b['customer_email'], $b['customer_phone'], $b['total_plot_value'], $b['created_at']]);
                }
                fclose($output);
                exit;
            }
        } catch (\Throwable $e) {
            error_log('BookingController::export error: ' . $e->getMessage());
            showToast(['type' => 'error', 'body' => 'Export failed: ' . $e->getMessage()]);
        }
    }

    // Helper methods for CSRF validation and JSON responses
}
