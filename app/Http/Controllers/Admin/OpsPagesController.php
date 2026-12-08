<?php

namespace App\Http\Controllers\Admin;

use App\Services\OcrService;

/**
 * OpsPagesController — read-only admin status pages.
 *
 * Each action renders status only: no writes, no file contents, and no
 * secret config values (voice provider config keys are listed by name only).
 */
class OpsPagesController extends AdminController
{
    public function codeReview()
    {
        $this->requireAdmin();

        $reports = $this->listReportFiles('storage/logs/code_review/*.md');

        return $this->render('admin/ops/code_review', [
            'page_title' => 'Nightly Code Review',
            'reports' => $reports,
        ]);
    }

    public function executiveBriefing()
    {
        $this->requireAdmin();

        $reports = $this->listReportFiles('storage/logs/executive_brief_*.md');

        return $this->render('admin/ops/executive_briefing', [
            'page_title' => 'Executive Briefings',
            'reports' => $reports,
        ]);
    }

    public function voicePipeline()
    {
        $this->requireAdmin();

        // Voice provider status — mirrors AiHubController::index() voice_status:
        // service_configs group 'voice' holds one blob per provider; selecting
        // config_key only means no stored credential value is ever read out.
        // 'stored' means a config exists at rest — NOT that the keys are valid.
        $voiceStatus = ['stored' => [], 'total' => 0, 'active' => null];
        try {
            $rows = $this->db->fetchAll("SELECT config_key FROM service_configs WHERE group_name = 'voice' AND config_value <> '' ORDER BY config_key") ?: [];
            $voiceStatus['stored'] = array_values(array_map(static function ($r) {
                return (string) ($r['config_key'] ?? '');
            }, $rows));
            $voiceStatus['total'] = count($voiceStatus['stored']);
        } catch (\Throwable $e) {
            error_log('OpsPagesController::voicePipeline: ' . $e->getMessage());
        }
        try {
            $activeRow = $this->db->fetchOne("SELECT config_value FROM service_configs WHERE group_name = 'ai_voice' AND config_key = 'provider_type' AND config_value <> '' ORDER BY id DESC LIMIT 1");
            $active = $activeRow['config_value'] ?? null;
            $voiceStatus['active'] = ($active !== null && $active !== '') ? (string) $active : null;
        } catch (\Throwable $e) {
            error_log('OpsPagesController::voicePipeline: ' . $e->getMessage());
        }

        return $this->render('admin/ops/voice_pipeline', [
            'page_title' => 'Voice Pipeline',
            'voice_status' => $voiceStatus,
        ]);
    }

    public function imageAi()
    {
        $this->requireAdmin();

        // Same engine check the OCR desk uses (DocumentOCRController::index):
        // OcrService::ocrEngineStatus() looks up OCR_TESSERACT_BIN, then known
        // install paths, then PATH. Read-only — initSchema() is never called here.
        $ocrEngine = ['available' => false, 'binary' => null];
        try {
            $ocrEngine = (new OcrService($this->db))->ocrEngineStatus();
        } catch (\Throwable $e) {
            error_log('OpsPagesController::imageAi: ' . $e->getMessage());
        }

        return $this->render('admin/ops/image_ai', [
            'page_title' => 'Image AI',
            'ocr_engine' => $ocrEngine,
        ]);
    }

    /**
     * List report files matching a project-relative glob pattern, newest first.
     * Returns metadata only (filename, modified date, size) — never contents.
     *
     * @return array<int, array{filename: string, modified_at: string, mtime: int, size_kb: float}>
     */
    private function listReportFiles(string $pattern): array
    {
        $reports = [];
        try {
            $root = dirname(__DIR__, 4);
            $files = glob($root . '/' . $pattern) ?: [];
            foreach ($files as $file) {
                if (!is_file($file)) {
                    continue;
                }
                $mtime = (int) filemtime($file);
                $size = (int) filesize($file);
                $reports[] = [
                    'filename' => basename($file),
                    'modified_at' => $mtime > 0 ? date('Y-m-d H:i', $mtime) : '',
                    'mtime' => $mtime,
                    'size_kb' => round($size / 1024, 1),
                ];
            }
            usort($reports, static function ($a, $b) {
                return $b['mtime'] <=> $a['mtime'];
            });
        } catch (\Throwable $e) {
            error_log('OpsPagesController::listReportFiles: ' . $e->getMessage());
            return [];
        }

        return $reports;
    }
}
