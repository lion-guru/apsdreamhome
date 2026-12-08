<?php

namespace App\Http\Controllers\Admin;

use App\Services\EmployeeAssetService;

/**
 * AssetAssignmentController — admin desk over EmployeeAssetService
 * (Round-4 verify A).
 *
 * The service + employee self-service "My Assets" view existed, but no
 * admin UI drove assign/return (the older FNF assets page manages the
 * separate employee_assets register). This desk lists assignments and
 * records assign/return through the existing service. Tenant is handled
 * inside the service (ServiceTenantTrait).
 */
class AssetAssignmentController extends AdminController
{
    private const STATUSES = ['active', 'returned', 'lost', 'damaged', 'transferred'];
    private const ASSET_TYPES = ['laptop', 'desktop', 'phone', 'tablet', 'vehicle', 'sim', 'other'];

    private function employees(): array
    {
        try {
            return $this->db->fetchAll(
                "SELECT e.id AS employee_id, u.name AS employee_name
                 FROM employees e
                 JOIN users u ON u.id = e.user_id
                 ORDER BY u.name ASC LIMIT 500"
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('AssetAssignmentController::employees: ' . $e->getMessage());
            return [];
        }
    }

    public function index()
    {
        $this->requireAdmin();
        $status = (string) ($_GET['status'] ?? '');
        if ($status !== '' && !in_array($status, self::STATUSES, true)) {
            $status = '';
        }

        $rows = [];
        $stats = [];
        try {
            $service = new EmployeeAssetService();
            $rows = $service->getAllAssignments($status !== '' ? ['status' => $status] : []);
            $stats = $service->getAssetStatistics();
        } catch (\Throwable $e) {
            error_log('AssetAssignmentController::index: ' . $e->getMessage());
        }

        return $this->render('admin/asset_assignments/index', [
            'page_title' => 'Employee Asset Assignments',
            'rows' => $rows,
            'stats' => $stats,
            'employees' => $this->employees(),
            'status_filter' => $status,
        ]);
    }

    public function assign()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        $assetName = mb_substr(trim((string) ($_POST['asset_name'] ?? '')), 0, 150);
        $assetType = (string) ($_POST['asset_type'] ?? 'other');
        if (!in_array($assetType, self::ASSET_TYPES, true)) {
            $assetType = 'other';
        }
        $valueRaw = trim((string) ($_POST['value'] ?? ''));
        $value = $valueRaw === '' ? 0 : (float) $valueRaw;
        $assignedDate = trim((string) ($_POST['assigned_date'] ?? ''));
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $assignedDate);
        if ($parsed === false || $parsed->format('Y-m-d') !== $assignedDate) {
            $assignedDate = date('Y-m-d');
        }

        if ($employeeId <= 0 || $assetName === '') {
            $this->setFlash('error', 'Employee and asset name are required.');
            $this->redirect('/admin/asset-assignments');
            return;
        }
        if (!is_finite($value) || $value < 0 || $value > 100000000) {
            $this->setFlash('error', 'Asset value must be a valid non-negative amount.');
            $this->redirect('/admin/asset-assignments');
            return;
        }

        $adminUserId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;
        $result = (new EmployeeAssetService())->assignAsset($employeeId, [
            'asset_type' => $assetType,
            'asset_name' => $assetName,
            'asset_serial' => mb_substr(trim((string) ($_POST['asset_serial'] ?? '')), 0, 80) ?: null,
            'asset_tag' => mb_substr(trim((string) ($_POST['asset_tag'] ?? '')), 0, 80) ?: null,
            'assigned_date' => $assignedDate,
            'condition_issued' => mb_substr(trim((string) ($_POST['condition_issued'] ?? 'good')), 0, 50) ?: 'good',
            'value' => round($value, 2),
            'condition_notes' => mb_substr(trim((string) ($_POST['condition_notes'] ?? '')), 0, 1000) ?: null,
            'issued_by' => $adminUserId,
        ]);

        if (!empty($result['success'])) {
            $this->setFlash('success', 'Asset assigned. It now appears in the employee self-service "My Assets" list.');
        } else {
            $this->setFlash('error', 'Could not assign asset: ' . (string) ($result['message'] ?? 'unknown error'));
        }
        $this->redirect('/admin/asset-assignments');
    }

    public function returnAsset($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $adminUserId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;
        $result = (new EmployeeAssetService())->adminReturnAsset((int) $id, [
            'condition_returned' => mb_substr(trim((string) ($_POST['condition_returned'] ?? 'good')), 0, 50) ?: 'good',
            'return_notes' => mb_substr(trim((string) ($_POST['return_notes'] ?? '')), 0, 1000),
            'returned_to' => $adminUserId,
        ]);

        if (!empty($result['success'])) {
            $this->setFlash('success', 'Asset marked returned.');
        } else {
            $this->setFlash('error', 'Could not return asset: ' . (string) ($result['message'] ?? 'unknown error'));
        }
        $this->redirect('/admin/asset-assignments');
    }
}
