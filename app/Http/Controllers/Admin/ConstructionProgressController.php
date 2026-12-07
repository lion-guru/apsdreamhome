<?php

namespace App\Http\Controllers\Admin;

/**
 * ConstructionProgressController — site progress + photo capture (admin).
 *
 * Site teams record stage progress with a geo-stamped-by-process photo
 * (stored under storage/app/construction, outside web root). Uploads are
 * validated by MIME (finfo), size (<=5MB) and server-generated filenames.
 */
class ConstructionProgressController extends AdminController
{
    private const STAGES = ['foundation', 'plinth', 'ground_floor', 'first_floor', 'second_floor', 'roofing', 'plastering', 'finishing', 'completed'];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND cp.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $rows = $this->db->fetchAll(
            "SELECT cp.id, cp.stage, cp.progress_pct, cp.quality_score, cp.status, cp.photo_path,
                    cp.latitude, cp.longitude,
                    cp.last_inspection_date, cp.next_milestone, cp.created_at,
                    c.name AS colony_name, pl.plot_number
             FROM construction_progress cp
             LEFT JOIN colonies c ON c.id = cp.colony_id
             LEFT JOIN plots pl ON pl.id = cp.plot_id
             WHERE 1=1{$tidSql}
             ORDER BY cp.created_at DESC LIMIT 50",
            $params
        ) ?: [];

        $colonies = $this->db->fetchAll(
            "SELECT id, name FROM colonies WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name LIMIT 100"
        ) ?: [];

        return $this->render('admin/construction_progress/index', [
            'page_title' => 'Construction Progress Capture',
            'rows' => $rows,
            'colonies' => $colonies,
            'stages' => self::STAGES,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $colonyId = (int) ($_POST['colony_id'] ?? 0);
        $plotId = (int) ($_POST['plot_id'] ?? 0);
        $stage = (string) ($_POST['stage'] ?? '');
        $progress = max(0, min(100, (int) ($_POST['progress_pct'] ?? 0)));
        $qualityRaw = $_POST['quality_score'] ?? '';
        $quality = is_numeric($qualityRaw) ? max(0, min(10, (int) $qualityRaw)) : null;
        $expected = trim((string) ($_POST['expected_completion'] ?? ''));
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);
        // Optional geo-tag from browser geolocation; invalid/out-of-range -> NULL.
        $latRaw = trim((string) ($_POST['latitude'] ?? ''));
        $lngRaw = trim((string) ($_POST['longitude'] ?? ''));
        $latitude = null;
        $longitude = null;
        if (is_numeric($latRaw) && is_numeric($lngRaw)) {
            $lat = (float) $latRaw;
            $lng = (float) $lngRaw;
            if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                $latitude = $lat;
                $longitude = $lng;
            }
        }

        if ($colonyId <= 0 || !in_array($stage, self::STAGES, true)) {
            $this->setFlash('error', 'Select a colony and a valid stage.');
            $this->redirect('/admin/construction-progress');
            return;
        }

        // construction_progress.plot_id is NOT NULL — a plot is required.
        if ($plotId <= 0) {
            $this->setFlash('error', 'Plot ID is required for a progress record.');
            $this->redirect('/admin/construction-progress');
            return;
        }
        $plot = $this->db->fetchOne(
            "SELECT id FROM plots WHERE id = ? AND colony_id = ? LIMIT 1",
            [$plotId, $colonyId]
        );
        if (!$plot) {
            $this->setFlash('error', 'Plot does not belong to the selected colony.');
            $this->redirect('/admin/construction-progress');
            return;
        }

        $photoPath = null;
        if (!isset($_FILES['photo']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->setFlash('error', 'A site photo is required.');
            $this->redirect('/admin/construction-progress');
            return;
        }
        $file = $_FILES['photo'];
        if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            $this->setFlash('error', 'Photo must be 5MB or smaller.');
            $this->redirect('/admin/construction-progress');
            return;
        }
        $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file((string) $file['tmp_name']);
        if (!isset($mimeMap[$mime])) {
            $this->setFlash('error', 'Photo must be a JPG, PNG or WebP image.');
            $this->redirect('/admin/construction-progress');
            return;
        }

        $root = dirname(__DIR__, 4);
        $relativeDir = 'construction/' . date('Y/m');
        $dir = $root . '/storage/app/' . $relativeDir;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $mimeMap[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $filename)) {
            $this->setFlash('error', 'Photo storage failed — please retry.');
            $this->redirect('/admin/construction-progress');
            return;
        }
        $photoPath = $relativeDir . '/' . $filename;

        $this->db->insert('construction_progress', [
            'tenant_id' => $tid,
            'plot_id' => $plotId,
            'colony_id' => $colonyId,
            'stage' => $stage,
            'progress_pct' => $progress,
            'quality_score' => $quality,
            'status' => 'in_progress',
            'expected_completion' => (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expected) === 1) ? $expected : null,
            'last_inspection_date' => date('Y-m-d'),
            'notes' => $notes,
            'photo_path' => $photoPath,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);

        $this->setFlash('success', 'Progress recorded with site photo.');
        $this->redirect('/admin/construction-progress');
    }
}
