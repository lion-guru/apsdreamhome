<?php

namespace App\Http\Controllers\Admin;

use App\Services\Pricing\BlockRateService;

/**
 * Block Rate Card desk - level-2 pricing CRUD (block/sector/phase/plot type)
 * plus a previewed, audited apply onto plots. GET never writes; every POST is
 * admin-gated and CSRF-validated; applying is one transaction with
 * price_history rows (mirrors the batch-pricing write shape).
 */
class BlockRateController extends AdminController
{
    /** @var BlockRateService */
    private $blockRates;

    public function __construct()
    {
        parent::__construct();
        $this->blockRates = new BlockRateService();
    }

    private function colonies(): array
    {
        $tid = (int) $this->tenantId();
        try {
            return $this->db->fetchAll(
                "SELECT id, name FROM colonies WHERE deleted_at IS NULL" . ($tid > 1 ? ' AND tenant_id = ?' : '') . " ORDER BY name",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function currentUserId(): int
    {
        return (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
    }

    /** Whitelist the plot status passed to preview/apply (bound anyway, but keep it exact). */
    private function safeStatus(string $status): string
    {
        return in_array($status, ['available', 'hold', 'reserved', 'booked', 'sold', 'all'], true) ? $status : 'available';
    }

    /** List rules + optional apply preview. GET only, zero writes. */
    public function index()
    {
        $this->requireAdmin();
        $colonyId = (int) ($_GET['colony_id'] ?? 0);
        $applyColonyId = (int) ($_GET['apply_colony_id'] ?? 0);
        $applyStatus = $this->safeStatus((string) ($_GET['apply_status'] ?? 'available'));
        $preview = null;
        if ($applyColonyId > 0) {
            try {
                $preview = $this->blockRates->previewApply($applyColonyId, $applyStatus);
            } catch (\Throwable $e) {
                error_log('BlockRateController::index preview: ' . $e->getMessage());
                $this->setFlash('error', 'Could not compute preview: ' . $e->getMessage());
            }
        }
        $this->render('admin/plots/block-rates', [
            'page_title' => 'Block Rate Card',
            'colonies' => $this->colonies(),
            'rules' => $this->safeRules($colonyId),
            'filter_colony_id' => $colonyId,
            'apply_colony_id' => $applyColonyId,
            'apply_status' => $applyStatus,
            'preview' => $preview,
        ]);
    }

    private function safeRules(int $colonyId): array
    {
        try {
            return $this->blockRates->getAll($colonyId > 0 ? $colonyId : null);
        } catch (\Throwable $e) {
            error_log('BlockRateController::safeRules: ' . $e->getMessage());
            $this->setFlash('error', 'Could not load rules: ' . $e->getMessage());
            return [];
        }
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/plots/block-rates');
        }
        $result = $this->blockRates->create($_POST, $this->currentUserId());
        $this->setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Block rate rule added.' : (string) ($result['error'] ?? 'Could not add rule.'));
        return $this->redirect('/admin/plots/block-rates?colony_id=' . (int) ($_POST['colony_id'] ?? 0));
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/plots/block-rates');
        }
        $result = $this->blockRates->update((int) $id, $_POST, $this->currentUserId());
        $this->setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Block rate rule updated.' : (string) ($result['error'] ?? 'Could not update rule.'));
        return $this->redirect('/admin/plots/block-rates?colony_id=' . (int) ($_POST['colony_id'] ?? 0));
    }

    public function delete($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/plots/block-rates');
        }
        $ok = $this->blockRates->delete((int) $id);
        $this->setFlash($ok ? 'success' : 'error', $ok ? 'Block rate rule deleted.' : 'Rule not found.');
        return $this->redirect('/admin/plots/block-rates');
    }

    /** Materialize the previewed rates onto plots (POST, one transaction). */
    public function apply()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/plots/block-rates');
        }
        $colonyId = (int) ($_POST['apply_colony_id'] ?? 0);
        $status = $this->safeStatus((string) ($_POST['apply_status'] ?? 'available'));
        if ($colonyId <= 0) {
            $this->setFlash('error', 'Select a colony to apply rates.');
            return $this->redirect('/admin/plots/block-rates');
        }
        try {
            $res = $this->blockRates->applyToPlots($colonyId, $status, $this->currentUserId());
            $this->setFlash($res['applied'] > 0 ? 'success' : 'info',
                "Block rate apply: {$res['applied']} plot(s) updated, {$res['unchanged']} unchanged, {$res['skipped_no_rule']} without a matching rule.");
        } catch (\Throwable $e) {
            error_log('BlockRateController::apply: ' . $e->getMessage());
            $this->setFlash('error', 'Apply failed (rolled back): ' . $e->getMessage());
        }
        return $this->redirect('/admin/plots/block-rates?colony_id=' . $colonyId);
    }
}
