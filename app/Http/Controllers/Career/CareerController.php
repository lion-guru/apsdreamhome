<?php

namespace App\Http\Controllers\Career;

use App\Traits\TenantAwareTrait;
use App\Http\Controllers\BaseController;
use App\Services\HR\CareerService;
use App\Services\Auth\AuthenticationService;

/**
 * Career Controller - APS Dream Home
 * Custom MVC implementation without Laravel dependencies
 * IDE Cache Refresh: Methods added to CareerService
 */

class CareerController extends BaseController
{
    use TenantAwareTrait;

    private $careerService;
    private $authService;


    public function __construct()
    {
        parent::__construct();
        $this->careerService = new CareerService();
        $this->authService = new AuthenticationService();
        // Public careers pages served by this controller must render public chrome,
        // not the admin sidebar. Admin careers tooling lives in Admin\CareerController.
        $this->layout = 'layouts/base';
    }

    /**
     * This controller validates CSRF manually (via AuthenticationService)
     * so skip the parent's automatic CSRF check on POST.
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /**
     * Show careers page
     */
    public function index($request = null)
    {
        $careers = [];
        $benefits = [];

        try {
            $stmt = $this->db->query("SELECT * FROM careers WHERE status = 'open' ORDER BY created_at DESC");
            $careers = $stmt->fetchAll(\PDO::FETCH_OBJ);
        } catch (\Throwable $e) {
            error_log('Careers fetch error: ' . $e->getMessage());
        }

        try {
            $stmt = $this->db->query("SELECT * FROM career_benefits WHERE is_active = 1 ORDER BY sort_order ASC");
            $benefits = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log('Career benefits fetch error: ' . $e->getMessage());
        }

        $data = [
            'page_title' => 'Careers - APS Dream Home',
            'careers' => $careers,
            'benefits' => $benefits,
            'user' => $this->authService->getCurrentUser(),
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        return $this->render('pages/careers', $data);
    }

    /**
     * Show job application form
     */
    public function apply($request = null)
    {
        $position = $_GET['position'] ?? '';

        $data = [
            'title' => 'Apply for Position - APS Dream Home',
            'user' => $this->authService->getCurrentUser(),
            'position' => $position,
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? [],
            'old_input' => $_SESSION['old_input'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors'], $_SESSION['old_input']);

        return $this->render('careers/apply', $data);
    }

    /**
     * Submit job application (AJAX endpoint)
     */
    public function submitApplication($request = null)
    {
        $fullName = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $coverLetter = trim($_POST['cover_letter'] ?? '');

        if (empty($fullName) || empty($email) || empty($phone) || empty($position)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
            exit;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) < 10 || strlen($digits) > 15) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please enter a valid phone number.']);
            exit;
        }

        $resumePath = null;
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
            $allowedExtensions = ['pdf', 'doc', 'docx'];
            $ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExtensions)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Resume must be PDF, DOC, or DOCX format.']);
                exit;
            }
            if ($_FILES['resume']['size'] > 5 * 1024 * 1024) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Resume file size must be less than 5MB.']);
                exit;
            }
            // Content check (finfo MIME + magic bytes): extension-only
            // checks accepted disguised binaries as resumes.
            $resumeValidation = \UploadValidator::validate($_FILES['resume'], [
                'types' => [
                    'mime' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                    'ext'  => ['pdf', 'doc', 'docx'],
                ],
                'max_size' => 5,
            ]);
            if (!$resumeValidation['valid']) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Resume file content is invalid. Please upload a valid PDF, DOC, or DOCX file.']);
                exit;
            }

            $uploadDir = dirname(__DIR__, 3) . '/assets/uploads/resumes/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = 'resume_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $uploadDir . $filename)) {
                $resumePath = 'assets/uploads/resumes/' . $filename;
            }
        }

        try {
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare("INSERT INTO career_applications (career_id, full_name, email, phone, resume_path, cover_letter, status, tenant_id) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)");

            $careerId = 0;
            $stmtCareer = $this->db->prepare("SELECT id FROM careers WHERE title = ? LIMIT 1");
            $stmtCareer->execute([$position]);
            $careerRow = $stmtCareer->fetch(\PDO::FETCH_ASSOC);
            if ($careerRow) {
                $careerId = $careerRow['id'];
            }

            $stmt->execute([$careerId, $fullName, $email, $phone, $resumePath, $coverLetter, $tid]);

            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Your application has been submitted successfully! We will review it and get back to you soon.']);
        } catch (\Throwable $e) {
            error_log('Career application error: ' . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again later.']);
        }
        exit;
    }

    /**
     * Show thank you page
     */
    public function thankYou($request = null)
    {
        $data = [
            'title' => 'Application Submitted - APS Dream Home',
            'user' => $this->authService->getCurrentUser(),
            'success' => $_SESSION['success'] ?? ''
        ];

        unset($_SESSION['success']);

        return $this->render('careers/thank-you', $data);
    }

    /**
     * Show admin applications list
     */
    public function applications($request = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            $_SESSION['errors'] = ['Access denied'];
            $this->redirect('/login');
            return;
        }

        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $filters = [
            'status' => $_GET['status'] ?? '',
            'position' => $_GET['position'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        $result = $this->careerService->getApplications($page, $limit, $filters);

        // Get available positions for filter
        $positionsResult = $this->careerService->getAvailablePositions();

        $data = [
            'title' => 'Job Applications - APS Dream Home',
            'user' => $this->authService->getCurrentUser(),
            'applications' => $result['success'] ? $result['data']['applications'] : [],
            'pagination' => $result['success'] ? $result['data']['pagination'] : [],
            'positions' => $positionsResult['success'] ? $positionsResult['data'] : [],
            'filters' => $filters,
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        $this->render('admin/careers/applications', $data);
    }

    /**
     * Show application details
     */
    public function applicationDetails($id = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            $_SESSION['errors'] = ['Access denied'];
            $this->redirect('/login');
            return;
        }

        $id = (int)$id;

        if (!$id) {
            $_SESSION['errors'] = ['Application ID is required'];
            $this->redirect('/admin/careers/manage/applications');
            return;
        }

        $result = $this->careerService->getApplicationDetails($id);

        if (!$result['success']) {
            $_SESSION['errors'] = [$result['message']];
            $this->redirect('/admin/careers/manage/applications');
            return;
        }

        $data = [
            'title' => 'Application Details - APS Dream Home',
            'user' => $this->authService->getCurrentUser(),
            'application' => $result['data']['application'],
            'history' => $result['data']['history'] ?? [],
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        $this->render('admin/careers/application_detail', $data);
    }

    /**
     * Update application status
     */
    public function updateStatus($id = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            return [
                'success' => false,
                'message' => 'Access denied'
            ];
        }

        $id = (int)$id;
        $status = $_POST['status'] ?? '';
        $notes = $_POST['notes'] ?? '';

        if (!$id) {
            return [
                'success' => false,
                'message' => 'Application ID is required'
            ];
        }

        $result = $this->careerService->updateApplicationStatus($id, $status, $notes);

        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['errors'] = [$result['message']];
        }

        $this->redirect("/admin/careers/manage/applications/$id");

        return $result;
    }

    /**
     * Delete application
     */
    public function deleteApplication($id = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            return [
                'success' => false,
                'message' => 'Access denied'
            ];
        }

        $id = (int)$id;

        if (!$id) {
            return [
                'success' => false,
                'message' => 'Application ID is required'
            ];
        }

        $result = $this->careerService->deleteApplication($id);

        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['errors'] = [$result['message']];
        }

        $this->redirect('/admin/careers/applications');

        return $result;
    }

    /**
     * Get application statistics (AJAX)
     */
    public function getApplicationStats($request = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            return [
                'success' => false,
                'message' => 'Access denied'
            ];
        }

        return $this->careerService->getApplicationStats();
    }

    /**
     * Get applications (AJAX)
     */
    public function getApplications($request = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            return [
                'success' => false,
                'message' => 'Access denied'
            ];
        }

        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = min(max(intval($_GET['limit'] ?? 20), 1), 100);
        $filters = [
            'status' => $_GET['status'] ?? '',
            'position' => $_GET['position'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        return $this->careerService->getApplications($page, $limit, $filters);
    }

    /**
     * Get available positions (AJAX)
     */
    public function getAvailablePositions($request = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            return [
                'success' => false,
                'message' => 'Access denied'
            ];
        }

        return $this->careerService->getAvailablePositions();
    }

    /**
     * Download resume file
     */
    public function downloadResume($id = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            $_SESSION['errors'] = ['Access denied'];
            $this->redirect('/login');
            return;
        }

        $id = (int)$id;

        if (!$id) {
            $_SESSION['errors'] = ['Application ID is required'];
            $this->redirect('/admin/careers/manage/applications');
            return;
        }

        $result = $this->careerService->getApplicationDetails($id);

        if (!$result['success']) {
            $_SESSION['errors'] = [$result['message']];
            $this->redirect('/admin/careers/manage/applications');
            return;
        }

        $application = $result['data']['application'];

        $resumePath = trim((string)($application['resume_path'] ?? ''));
        $resumePath = str_replace('\\', '/', $resumePath);

        // No traversal - only inside the project root's upload tree may resolve
        if ($resumePath === '' || str_contains($resumePath, '..')) {
            $_SESSION['errors'] = ['Resume file not found'];
            $this->redirect("/admin/careers/manage/applications/$id");
            return;
        }

        // Stored path is relative ('assets/uploads/resumes/<file>'). The public form writes
        // under app/assets/uploads/resumes (absolute from project), so resolve against both.
        $root = dirname(__DIR__, 3);
        $absolute = null;
        foreach ([$root . '/' . ltrim($resumePath, '/'), $root . '/app/' . ltrim($resumePath, '/')] as $candidate) {
            $real = realpath($candidate);
            if ($real && is_file($real) && strpos($real, realpath($root)) === 0) {
                $absolute = $real;
                break;
            }
        }

        if (!$absolute) {
            $_SESSION['errors'] = ['Resume file not found'];
            $this->redirect("/admin/careers/manage/applications/$id");
            return;
        }

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)($application['full_name'] ?? 'Resume')) . '_resume.' . (pathinfo($absolute, PATHINFO_EXTENSION) ?: 'pdf');

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($absolute));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        readfile($absolute);
        exit;
    }

    /**
     * Export applications (AJAX)
     */
    public function exportApplications($request = null)
    {
        // HR/admin desk — admin chrome, not public shop chrome
        $this->layout = 'layouts/admin';
        // Check authentication and admin access
        if (!$this->isAuthenticatedOrAdmin()) {
            return [
                'success' => false,
                'message' => 'Access denied'
            ];
        }

        $format = $_POST['format'] ?? 'csv';
        $filters = [
            'status' => $_POST['status'] ?? '',
            'position' => $_POST['position'] ?? ''
        ];

        // Get all applications (no pagination for export)
        $result = $this->careerService->getApplications(1, 10000, $filters);

        if (!$result['success']) {
            return [
                'success' => false,
                'message' => 'Failed to retrieve applications for export'
            ];
        }

        $applications = $result['data']['applications'];

        if ($format === 'csv') {
            $filename = 'applications_export_' . date('Y-m-d_H-i-s') . '.csv';
            $filepath = STORAGE_PATH . '/exports/' . $filename;

            // Ensure export directory exists
            $exportDir = dirname($filepath);
            if (!is_dir($exportDir)) {
                mkdir($exportDir, 0755, true);
            }

            $handle = fopen($filepath, 'w');

            // Header
            fputcsv($handle, [
                'ID',
                'Full Name',
                'Email',
                'Phone',
                'Position',
                'Experience',
                'Availability',
                'Status',
                'Created At',
                'Updated At'
            ]);

            // Data
            foreach ($applications as $application) {
                fputcsv($handle, [
                    $application['id'],
                    $application['full_name'],
                    $application['email'],
                    $application['phone'],
                    $application['position'],
                    $application['experience'],
                    $application['availability'],
                    $application['status'],
                    $application['created_at'],
                    $application['updated_at']
                ]);
            }

            fclose($handle);

            return [
                'success' => true,
                'file' => $filename,
                'path' => $filepath,
                'count' => count($applications)
            ];
        }

        return [
            'success' => false,
            'message' => 'Unsupported export format'
        ];
    }

    /**
     * Check if user is admin
     */
    private function isAuthenticatedOrAdmin()
    {
        if ($this->authService->isAuthenticated()) {
            return true;
        }
        if (isset($_SESSION['admin_id']) || (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin')) {
            return true;
        }
        return false;
    }

    /**
     * Redirect helper
     */
    public function redirect(string $url): void
    {
        if (!headers_sent()) {
            if (defined('BASE_URL') && strpos($url, 'http') !== 0) {
                $url = rtrim(BASE_URL, '/') . '/' . ltrim($url, '/');
            }
            header("Location: $url");
            exit;
        } else {
            if (defined('BASE_URL') && strpos($url, 'http') !== 0) {
                $url = rtrim(BASE_URL, '/') . '/' . ltrim($url, '/');
            }
            echo '<script>window.location.href = "' . $url . '";</script>';
            exit;
        }
    }
}
