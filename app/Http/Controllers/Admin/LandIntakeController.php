<?php

namespace App\Http\Controllers\Admin;

use App\Core\Database\Database;
use App\Services\Land\LandDocumentIntakeService;
use PDO;

/**
 * Land Document Intake Desk (2026-12-09, Phase 1).
 * Upload land document -> draft extraction -> cross-check -> approve & apply
 * (draft money = farmer_transactions 'pending' only; khatauni = 'parsed' only).
 */
class LandIntakeController extends AdminController
{
    private function intakeService(): LandDocumentIntakeService
    {
        $pdo = Database::getInstance()->getPdo();
        if ($pdo === null) {
            throw new \RuntimeException('Database connection unavailable.');
        }
        return new LandDocumentIntakeService($pdo);
    }

    private function intakeUserId(): ?int
    {
        $id = (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function intakeTenantId(): int
    {
        if (class_exists('\App\Core\Middleware\TenantContext')) {
            return (int)\App\Core\Middleware\TenantContext::getId();
        }
        return 1;
    }

    private function deskBack(?int $colonyId): string
    {
        return '/admin/land-intake' . ($colonyId !== null && $colonyId > 0 ? '?colony_id=' . $colonyId : '');
    }

    public function desk()
    {
        $this->requireAdmin();
        $pdo = Database::getInstance()->getConnection();
        $st = $pdo->prepare("SELECT id, name, is_active FROM colonies WHERE tenant_id = ? ORDER BY name ASC");
        $st->execute([$this->intakeTenantId()]);
        $cols = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $ownedIds = array_map(static fn($c) => (int)$c['id'], $cols);

        $colonyId = !empty($_GET['colony_id']) ? (int)$_GET['colony_id'] : ($ownedIds[0] ?? 0);
        if ($colonyId > 0 && !in_array($colonyId, $ownedIds, true)) {
            $colonyId = $ownedIds[0] ?? 0;
        }

        $this->render('admin/land_acquisition/intake_desk', [
            'page_title' => 'Land Document Intake',
            'colonies' => $cols,
            'colony_id' => $colonyId,
            'jobs' => $this->intakeService()->listJobs($colonyId > 0 ? $colonyId : null, 50),
        ]);
    }

    public function upload()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $colonyId = (int)($_POST['colony_id'] ?? 0);
        $back = $this->deskBack($colonyId);
        $kind = trim((string)($_POST['kind'] ?? ''));
        $gata = trim((string)($_POST['gata'] ?? ''));
        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['flash_error'] = 'Pehle document file (PDF/photo) choose karo.';
            $this->redirect($back);
        }
        if ((int)($file['size'] ?? 0) > 10 * 1024 * 1024) {
            $_SESSION['flash_error'] = 'File 10 MB se badi hai.';
            $this->redirect($back);
        }
        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true)) {
            $_SESSION['flash_error'] = 'Sirf .pdf / .png / .jpg file chalegi.';
            $this->redirect($back);
        }
        $mime = (string)(mime_content_type((string)$file['tmp_name']) ?: '');
        $allowedMimes = [
            'pdf' => ['application/pdf'],
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
        ];
        if (!in_array($mime, $allowedMimes[$ext] ?? [], true)) {
            $_SESSION['flash_error'] = 'File type is extension se match nahi karti (' . $mime . ').';
            $this->redirect($back);
        }

        $relDir = 'storage/app/land_intake/uploads';
        $absDir = dirname(__DIR__, 4) . '/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0775, true);
        }
        if (!file_exists($absDir . '/.htaccess')) {
            file_put_contents($absDir . '/.htaccess', "Require all denied\n");
        }
        if (!file_exists($absDir . '/index.html')) {
            file_put_contents($absDir . '/index.html', '');
        }
        if (!file_exists($absDir . '/web.config')) {
            file_put_contents(
                $absDir . '/web.config',
                "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n"
            );
        }
        $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $absDir . '/' . $storedName;
        if (!move_uploaded_file((string)$file['tmp_name'], $dest)) {
            $_SESSION['flash_error'] = 'Upload save nahi hua.';
            $this->redirect($back);
        }
        $relPath = $relDir . '/' . $storedName;

        try {
            $jobId = $this->intakeService()->createJob(
                ['kind' => $kind, 'colony_id' => $colonyId, 'gata' => $gata],
                $relPath,
                (string)($file['name'] ?? $storedName),
                $mime,
                (int)($file['size'] ?? 0),
                $this->intakeUserId()
            );
            $_SESSION['flash_success'] = 'Document intake job #' . $jobId . ' ban gayi (status: queued). Review page par draft JSON bharo/attach karo, cross-check dekho, phir Approve & Apply dabao.';
            $this->redirect('/admin/land-intake/' . $jobId);
        } catch (\RuntimeException $e) {
            @unlink($dest);
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            @unlink($dest);
            error_log('landIntakeUpload: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Upload fail — details server log me hain.';
        }
        $this->redirect($back);
    }

    public function show($id)
    {
        $this->requireAdmin();
        $jobId = (int)$id;
        $svc = $this->intakeService();
        $job = $svc->getJob($jobId);
        if ($job === null) {
            $_SESSION['flash_error'] = 'Intake job nahi mili (galat id ya dusra tenant).';
            $this->redirect('/admin/land-intake');
        }
        $draft = null;
        $draftRaw = '';
        if (isset($job['extracted_data']) && trim((string)$job['extracted_data']) !== '') {
            $decoded = json_decode((string)$job['extracted_data'], true);
            if (is_array($decoded)) {
                $draft = $decoded;
                $draftRaw = (string)json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            } else {
                $draftRaw = (string)$job['extracted_data'];
            }
        }
        $issues = $svc->crossCheck($job, $draft);
        $meta = json_decode((string)($job['metadata'] ?? ''), true);
        $this->render('admin/land_acquisition/intake_review', [
            'page_title' => 'Land Document Intake Review #' . $jobId,
            'job' => $job,
            'meta' => is_array($meta) ? $meta : [],
            'draft' => $draft,
            'draft_raw' => $draftRaw,
            'issues' => $issues,
        ]);
    }

    public function saveDraft($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $jobId = (int)$id;
        try {
            $this->intakeService()->saveDraft(
                $jobId,
                (string)($_POST['draft_json'] ?? ''),
                $this->intakeUserId(),
                trim((string)($_POST['notes'] ?? '')) !== '' ? mb_substr(trim((string)$_POST['notes']), 0, 200) : null
            );
            $_SESSION['flash_success'] = 'Draft save ho gaya. Cross-check warnings dekho, phir Approve & Apply dabao.';
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('landIntakeSaveDraft: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Draft save fail — details server log me hain.';
        }
        $this->redirect('/admin/land-intake/' . $jobId);
    }

    public function apply($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $jobId = (int)$id;
        try {
            $r = $this->intakeService()->applyJob($jobId, $this->intakeUserId(), false);
            if (!empty($r['success'])) {
                if (!empty($r['already_applied'])) {
                    $_SESSION['flash_success'] = 'Ye job pehle hi apply ho chuki hai — dobara kuch nahi likha gaya (idempotent).';
                } else {
                    $parts = ['Apply ho gaya (DRAFT):'];
                    if (!empty($r['farmer_transaction_ids'])) {
                        $parts[] = count($r['farmer_transaction_ids']) . ' payment draft(s) pending me bane (ids: '
                            . implode(', ', $r['farmer_transaction_ids']) . ') — totals me abhi nahi ginenge.';
                    }
                    if (!empty($r['bhulekh_record_id'])) {
                        $parts[] = 'Bhulekh record #' . (int)$r['bhulekh_record_id'] . ' parsed hua (verified nahi).';
                    }
                    if (!empty($r['skipped'])) {
                        $parts[] = 'Skipped (duplicate token): ' . implode('; ', $r['skipped']);
                    }
                    $_SESSION['flash_success'] = implode(' ', $parts);
                }
            } else {
                $_SESSION['flash_error'] = 'Apply ruka: ' . implode(' ', (array)($r['errors'] ?? ['unknown error']));
            }
        } catch (\Throwable $e) {
            error_log('landIntakeApply: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Apply fail — details server log me hain, koi aadhi entry nahi hui.';
        }
        $this->redirect('/admin/land-intake/' . $jobId);
    }
}
