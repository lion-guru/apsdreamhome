<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\Legal\ReraRegistrationService;

/**
 * RERA Registration Desk
 * Routes (routes/rera.php):
 *   GET  /admin/rera-registrations                 — desk dashboard + applications
 *   GET  /admin/rera-registrations/create          — new application form
 *   POST /admin/rera-registrations/store           — create application (+ checklist)
 *   GET  /admin/rera-registrations/{id}            — process page (docs/queries/fees)
 *   POST /admin/rera-registrations/{id}/update     — update fields
 *   POST /admin/rera-registrations/{id}/register   — mark registered (syncs colonies)
 *   POST /admin/rera-registrations/{id}/documents/add
 *   POST /admin/rera-registrations/documents/{id}/update
 *   POST /admin/rera-registrations/documents/{id}/delete
 *   GET  /admin/rera-registrations/documents/{id}/download
 *   POST /admin/rera-registrations/{id}/queries/add
 *   POST /admin/rera-registrations/queries/{id}/update
 *   POST /admin/rera-registrations/queries/{id}/delete
 *   GET  /admin/rera-registrations/filings         — all compliance filings
 *   POST /admin/rera-registrations/filings/store
 *   POST /admin/rera-registrations/filings/{id}/filed
 *   POST /admin/rera-registrations/filings/{id}/delete
 *   GET  /admin/rera-registrations/guide           — process guide
 *   GET  /admin/rera-registrations/export          — CSV export
 */
class ReraRegistrationController extends AdminController
{
    private ReraRegistrationService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new ReraRegistrationService($this->db->getConnection());
    }

    public function index(): void
    {
        $this->requireAdmin();
        $this->render('admin.rera-registrations.desk', [
            'page_title'   => 'RERA Registration Desk',
            'dashboard'    => $this->service->dashboard(),
            'applications' => $this->service->listApplications(),
            'stages'       => ReraRegistrationService::STAGES,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();
        $this->render('admin.rera-registrations.create', [
            'page_title' => 'Nayi RERA Application',
            'colonies'   => $this->service->coloniesWithoutApplication(),
            'users'      => $this->userOptions(),
        ]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $result = $this->service->createApplication((int)($_POST['colony_id'] ?? 0), [
            'authority'                 => trim((string)($_POST['authority'] ?? 'UP-RERA')),
            'application_no'            => trim((string)($_POST['application_no'] ?? '')),
            'applied_date'              => trim((string)($_POST['applied_date'] ?? '')),
            'govt_fee_amount'           => trim((string)($_POST['govt_fee_amount'] ?? '')),
            'professional_fee_amount'   => trim((string)($_POST['professional_fee_amount'] ?? '')),
            'ca_cs_name'                => trim((string)($_POST['ca_cs_name'] ?? '')),
            'ca_cs_phone'               => trim((string)($_POST['ca_cs_phone'] ?? '')),
            'ca_cs_email'               => trim((string)($_POST['ca_cs_email'] ?? '')),
            'assigned_to'               => (int)($_POST['assigned_to'] ?? 0),
            'notes'                     => trim((string)($_POST['notes'] ?? '')),
        ], (int)($_SESSION['user_id'] ?? 0));

        if ($result['success']) {
            $this->setFlash('success', 'RERA application ban gayi — document checklist taiyaar hai.');
            $this->redirect('/admin/rera-registrations/' . $result['id']);
            return;
        }
        $this->setFlash('error', $result['error'] ?? 'Application nahi ban payi.');
        $this->redirect('/admin/rera-registrations/create');
    }

    public function show(int $id): void
    {
        $this->requireAdmin();
        $app = $this->service->getApplication($id);
        if (!$app) {
            $this->setFlash('error', 'Application nahi mili.');
            $this->redirect('/admin/rera-registrations');
            return;
        }
        $this->render('admin.rera-registrations.process', [
            'page_title' => 'RERA Process — ' . $app['colony_name'],
            'app'        => $app,
            'docs'       => $this->service->listDocuments($id),
            'queries'    => $this->service->listQueries($id),
            'filings'    => $this->service->listFilings((int)$app['colony_id']),
            'users'      => $this->userOptions(),
            'stages'     => ReraRegistrationService::STAGES,
            'doc_statuses' => ReraRegistrationService::DOC_STATUSES,
            'filing_types' => ReraRegistrationService::FILING_TYPES,
        ]);
    }

    public function updateApplication(int $id): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $fields = [];
        foreach (['stage', 'authority', 'application_no', 'applied_date', 'ca_cs_name', 'ca_cs_phone', 'ca_cs_email', 'notes'] as $f) {
            if (array_key_exists($f, $_POST)) {
                $fields[$f] = trim((string)$_POST[$f]);
            }
        }
        foreach (['govt_fee_amount', 'professional_fee_amount'] as $f) {
            if (array_key_exists($f, $_POST)) {
                $fields[$f] = trim((string)$_POST[$f]) === '' ? null : (float)$_POST[$f];
            }
        }
        foreach (['govt_fee_paid', 'professional_fee_paid'] as $f) {
            $fields[$f] = !empty($_POST[$f]) ? 1 : 0;
        }
        if (array_key_exists('assigned_to', $_POST)) {
            $fields['assigned_to'] = (int)$_POST['assigned_to'] ?: null;
        }

        $this->service->updateApplication($id, $fields);
        $this->setFlash('success', 'Application update ho gayi.');
        $this->redirect('/admin/rera-registrations/' . $id);
    }

    public function markRegistered(int $id): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $result = $this->service->markRegistered($id, [
            'registered_number' => trim((string)($_POST['registered_number'] ?? '')),
            'registered_date'   => trim((string)($_POST['registered_date'] ?? '')),
            'validity_date'     => trim((string)($_POST['validity_date'] ?? '')),
            'state_code'        => trim((string)($_POST['state_code'] ?? 'UP')),
            'builder_name'      => trim((string)($_POST['builder_name'] ?? '')),
            'builder_license'   => trim((string)($_POST['builder_license'] ?? '')),
            'project_type'      => trim((string)($_POST['project_type'] ?? 'Residential Plotted')),
            'city'              => trim((string)($_POST['city'] ?? 'Gorakhpur')),
            'district'          => trim((string)($_POST['district'] ?? 'Gorakhpur')),
        ], (int)($_SESSION['user_id'] ?? 0));

        if ($result['success']) {
            $this->setFlash('success', 'RERA registered save ho gaya — colonies.rera_number sync ho gaya hai.');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Register nahi ho paya.');
        }
        $this->redirect('/admin/rera-registrations/' . $id);
    }

    /* ── Documents ───────────────────────────────────────────────────── */

    public function addDocument(int $appId): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $file = $this->handleUpload();
        if ($file['error'] ?? null) {
            $this->setFlash('error', $file['error']);
            $this->redirect('/admin/rera-registrations/' . $appId);
            return;
        }
        $result = $this->service->addDocument($appId, [
            'doc_title'   => trim((string)($_POST['doc_title'] ?? '')),
            'responsible' => trim((string)($_POST['responsible'] ?? '')),
            'due_date'    => trim((string)($_POST['due_date'] ?? '')),
            'remarks'     => trim((string)($_POST['remarks'] ?? '')),
            'file_path'   => $file['path'] ?? null,
            'file_name'   => $file['name'] ?? null,
        ], (int)($_SESSION['user_id'] ?? 0));

        $this->setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Document jud gaya.' : ($result['error'] ?? 'Document nahi juda.'));
        $this->redirect('/admin/rera-registrations/' . $appId);
    }

    public function updateDocument(int $docId): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $doc = $this->service->getDocument($docId);
        if (!$doc) {
            $this->setFlash('error', 'Document nahi mila.');
            $this->redirect('/admin/rera-registrations');
            return;
        }
        $file = $this->handleUpload();
        if ($file['error'] ?? null) {
            $this->setFlash('error', $file['error']);
            $this->redirect('/admin/rera-registrations/' . $doc['application_id']);
            return;
        }
        $fields = [
            'status'      => trim((string)($_POST['status'] ?? 'pending')),
            'responsible' => trim((string)($_POST['responsible'] ?? '')),
            'due_date'    => trim((string)($_POST['due_date'] ?? '')) ?: null,
            'remarks'     => trim((string)($_POST['remarks'] ?? '')),
        ];
        if (!empty($file['path'])) {
            $fields['file_path'] = $file['path'];
            $fields['file_name'] = $file['name'];
        }
        $this->service->updateDocument($docId, $fields);
        $this->setFlash('success', 'Document update ho gaya.');
        $this->redirect('/admin/rera-registrations/' . $doc['application_id']);
    }

    public function deleteDocument(int $docId): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $doc = $this->service->getDocument($docId);
        $this->service->deleteDocument($docId);
        $this->setFlash('success', 'Document hata diya gaya.');
        $this->redirect('/admin/rera-registrations/' . ($doc['application_id'] ?? ''));
    }

    public function downloadDocument(int $docId): void
    {
        $this->requireAdmin();
        $doc = $this->service->getDocument($docId);
        if (!$doc || empty($doc['file_path'])) {
            http_response_code(404);
            exit('File nahi mili.');
        }
        $root = $this->rootPath();
        $abs = $root . '/' . ltrim((string)$doc['file_path'], '/');
        if (!is_file($abs)) {
            http_response_code(404);
            exit('File disk par nahi mili.');
        }
        $mime = mime_content_type($abs) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . basename((string)($doc['file_name'] ?? basename($abs))) . '"');
        header('Content-Length: ' . filesize($abs));
        readfile($abs);
        exit;
    }

    /* ── Queries ─────────────────────────────────────────────────────── */

    public function addQuery(int $appId): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $result = $this->service->addQuery($appId, [
            'query_text'     => trim((string)($_POST['query_text'] ?? '')),
            'received_date'  => trim((string)($_POST['received_date'] ?? '')),
            'reply_due_date' => trim((string)($_POST['reply_due_date'] ?? '')),
        ], (int)($_SESSION['user_id'] ?? 0));
        $this->setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Query jud gayi — reply due date track hogi.' : ($result['error'] ?? 'Query nahi judi.'));
        $this->redirect('/admin/rera-registrations/' . $appId);
    }

    public function updateQuery(int $queryId): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $this->service->updateQuery($queryId, [
            'status'         => trim((string)($_POST['status'] ?? 'open')),
            'replied_date'   => trim((string)($_POST['replied_date'] ?? '')) ?: null,
            'reply_due_date' => trim((string)($_POST['reply_due_date'] ?? '')) ?: null,
            'reply_notes'    => trim((string)($_POST['reply_notes'] ?? '')),
        ]);
        $this->setFlash('success', 'Query update ho gayi.');
        $redirect = trim((string)($_POST['redirect_to'] ?? ''));
        $this->redirect($redirect !== '' ? $redirect : '/admin/rera-registrations');
    }

    public function deleteQuery(int $queryId): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $this->service->deleteQuery($queryId);
        $this->setFlash('success', 'Query hata di gayi.');
        $redirect = trim((string)($_POST['redirect_to'] ?? ''));
        $this->redirect($redirect !== '' ? $redirect : '/admin/rera-registrations');
    }

    /* ── Filings ─────────────────────────────────────────────────────── */

    public function filings(): void
    {
        $this->requireAdmin();
        $this->render('admin.rera-registrations.filings', [
            'page_title'   => 'RERA Filings Calendar',
            'filings'      => $this->service->listFilings(),
            'colonies'     => $this->allColonies(),
            'users'        => $this->userOptions(),
            'filing_types' => ReraRegistrationService::FILING_TYPES,
        ]);
    }

    public function storeFiling(): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $result = $this->service->addFiling([
            'colony_id'      => (int)($_POST['colony_id'] ?? 0),
            'application_id' => (int)($_POST['application_id'] ?? 0),
            'filing_type'    => trim((string)($_POST['filing_type'] ?? 'other')),
            'title'          => trim((string)($_POST['title'] ?? '')),
            'due_date'       => trim((string)($_POST['due_date'] ?? '')),
            'notes'          => trim((string)($_POST['notes'] ?? '')),
            'assigned_to'    => (int)($_POST['assigned_to'] ?? 0),
        ], (int)($_SESSION['user_id'] ?? 0));
        $this->setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Filing jud gayi.' : ($result['error'] ?? 'Filing nahi judi.'));
        $redirect = trim((string)($_POST['redirect_to'] ?? ''));
        $this->redirect($redirect !== '' ? $redirect : '/admin/rera-registrations/filings');
    }

    public function markFiling(int $id): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $this->service->markFilingFiled($id, trim((string)($_POST['filed_date'] ?? '')) ?: null, trim((string)($_POST['reference_no'] ?? '')) ?: null);
        $this->setFlash('success', 'Filing filed mark ho gayi.');
        $redirect = trim((string)($_POST['redirect_to'] ?? ''));
        $this->redirect($redirect !== '' ? $redirect : '/admin/rera-registrations/filings');
    }

    public function deleteFiling(int $id): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $this->service->deleteFiling($id);
        $this->setFlash('success', 'Filing hata di gayi.');
        $redirect = trim((string)($_POST['redirect_to'] ?? ''));
        $this->redirect($redirect !== '' ? $redirect : '/admin/rera-registrations/filings');
    }

    /* ── Guide + export ──────────────────────────────────────────────── */

    public function guide(): void
    {
        $this->requireAdmin();
        $this->render('admin.rera-registrations.guide', [
            'page_title'   => 'RERA Registration Process Guide',
            'stages'       => ReraRegistrationService::STAGES,
            'doc_template' => ReraRegistrationService::DOC_TEMPLATE,
            'filing_types' => ReraRegistrationService::FILING_TYPES,
        ]);
    }

    public function export(): void
    {
        $this->requireAdmin();
        $rows = $this->service->exportRows();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="rera-applications.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Colony', 'Stage', 'Authority', 'Application No', 'Applied Date', 'Registered Number', 'Registered Date', 'Validity', 'Govt Fee', 'Govt Fee Paid', 'Professional Fee', 'Professional Fee Paid', 'CA/CS', 'Assigned To']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['colony'], ReraRegistrationService::STAGES[$r['stage']] ?? $r['stage'], $r['authority'],
                $r['application_no'], $r['applied_date'], $r['registered_number'], $r['registered_date'], $r['validity_date'],
                $r['govt_fee_amount'], $r['govt_fee_paid'] ? 'Paid' : 'Pending',
                $r['professional_fee_amount'], $r['professional_fee_paid'] ? 'Paid' : 'Pending',
                $r['ca_cs_name'], $r['assigned_to'],
            ]);
        }
        fclose($out);
        exit;
    }

    /* ── Helpers ─────────────────────────────────────────────────────── */

    private function userOptions(): array
    {
        try {
            $stmt = $this->db->prepare("SELECT id, name, email FROM users ORDER BY name ASC LIMIT 400");
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function allColonies(): array
    {
        try {
            $stmt = $this->db->prepare("SELECT id, name FROM colonies WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name ASC");
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function rootPath(): string
    {
        return defined('APS_ROOT') ? APS_ROOT : dirname(__DIR__, 4);
    }

    /**
     * Optional document upload. Returns ['path','name'] or [] when no file,
     * or ['error'=>...] when the file fails validation.
     * Rules mirror the locker pattern: finfo mime, <=5MB, random name,
     * stored outside executable web paths (storage/uploads/rera-docs).
     */
    private function handleUpload(): array
    {
        if (empty($_FILES['doc_file']) || ($_FILES['doc_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        $f = $_FILES['doc_file'];
        if (($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['error' => 'File upload fail ho gaya (code ' . (int)($f['error'] ?? -1) . ').'];
        }
        if ((int)($f['size'] ?? 0) > 5 * 1024 * 1024) {
            return ['error' => 'File 5MB se badi hai.'];
        }
        $mime = function_exists('finfo_file') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']) : null;
        $extMap = [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
        ];
        if (!$mime || !isset($extMap[$mime])) {
            return ['error' => 'Sirf PDF/JPG/PNG/WebP files chalegi.'];
        }
        $dir = $this->rootPath() . '/storage/uploads/rera-docs/' . date('Y/m');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
        $rel = 'storage/uploads/rera-docs/' . date('Y/m') . '/' . $name;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            return ['error' => 'File save nahi ho payi.'];
        }
        return ['path' => $rel, 'name' => basename((string)($f['name'] ?? $name))];
    }
}
