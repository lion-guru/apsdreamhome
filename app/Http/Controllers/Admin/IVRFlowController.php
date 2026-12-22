<?php

namespace App\Http\Controllers\Admin;

use App\Traits\TenantAwareTrait;

class IVRFlowController extends AdminController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/admin';
        $this->data = [];
    }

    public function index()
    {
        $this->requireAdmin();

        $flows = [];
        try {
            $tid = (int)$this->tenantId();
            $tSql = $tid > 1 ? ' WHERE f.tenant_id = ?' : '';
            $flows = $this->db->fetchAll("
                SELECT f.*, 
                    (SELECT COUNT(*) FROM ivr_flow_steps s WHERE s.flow_id = f.id AND s.tenant_id = f.tenant_id) as step_count,
                    /* ai_call_sessions has no ivr_flow_id: report 0, don't fabricate */
                    (SELECT 0) as call_count
                FROM ivr_flows f
                {$tSql}
                ORDER BY f.created_at DESC
            ", $tid > 1 ? [$tid] : []);
        } catch (\Throwable $e) { error_log('[' . __CLASS__ . ']: ' . $e->getMessage()); }

        $this->data = [
            'page_title' => 'IVR Flows',
            'flows' => $flows,
        ];
        $this->render('admin/ivr_flows/index');
    }

    public function create()
    {
        $this->requireAdmin();
        $this->data = ['page_title' => 'Create IVR Flow'];
        $this->render('admin/ivr_flows/create');
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $welcome_message = trim($_POST['welcome_message'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($name)) {
            $this->setFlash('error', 'Flow name is required');
            $this->redirect('/admin/ivr-flows/create');
            return;
        }

        try {
            $this->db->execute("
                INSERT INTO ivr_flows (tenant_id, name, description, welcome_message, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ", [(int)$this->tenantId(), $name, $description, $welcome_message, $is_active]);
            $this->setFlash('success', 'IVR Flow created successfully');
            $this->redirect('/admin/ivr-flows');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to create flow: ' . $e->getMessage());
            $this->redirect('/admin/ivr-flows/create');
        }
    }

    public function edit($id)
    {
        $this->requireAdmin();

        $flow = null;
        $steps = [];
        try {
            [$tSql, $tParams] = $this->tenantWhere();
            $flow = $this->db->fetchOne("SELECT * FROM ivr_flows WHERE id = ?{$tSql}", array_merge([$id], $tParams));
            $steps = $this->db->fetchAll("SELECT * FROM ivr_flow_steps WHERE flow_id = ?{$tSql} ORDER BY step_order", array_merge([$id], $tParams));
        } catch (\Throwable $e) { error_log('[' . __CLASS__ . ']: ' . $e->getMessage()); }

        if (!$flow) {
            $this->setFlash('error', 'Flow not found');
            $this->redirect('/admin/ivr-flows');
            return;
        }

        $this->data = [
            'page_title' => 'Edit IVR Flow: ' . $flow['name'],
            'flow' => $flow,
            'steps' => $steps,
        ];
        $this->render('admin/ivr_flows/edit');
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $welcome_message = trim($_POST['welcome_message'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        try {
            [$tSql, $tParams] = $this->tenantWhere();
            $this->db->execute("
                UPDATE ivr_flows SET name = ?, description = ?, welcome_message = ?, is_active = ?, updated_at = NOW()
                WHERE id = ?{$tSql}
            ", array_merge([$name, $description, $welcome_message, $is_active, $id], $tParams));
            $this->setFlash('success', 'IVR Flow updated successfully');
            $this->redirect('/admin/ivr-flows');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to update flow: ' . $e->getMessage());
            $this->redirect("/admin/ivr-flows/$id/edit");
        }
    }

    public function delete($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        try {
            [$tSql, $tParams] = $this->tenantWhere();
            $this->db->execute("DELETE FROM ivr_flow_steps WHERE flow_id = ?{$tSql}", array_merge([$id], $tParams));
            $this->db->execute("DELETE FROM ivr_flows WHERE id = ?{$tSql}", array_merge([$id], $tParams));
            $this->setFlash('success', 'IVR Flow deleted successfully');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to delete flow: ' . $e->getMessage());
        }
        $this->redirect('/admin/ivr-flows');
    }

    public function steps($flowId)
    {
        $this->requireAdmin();

        $flowId = (int)$flowId;
        [$tSql, $tParams] = $this->tenantWhere();
        $flow = $this->db->fetchOne("SELECT * FROM ivr_flows WHERE id = ?{$tSql}", array_merge([$flowId], $tParams));
        if (!$flow) {
            $this->setFlash('error', 'Flow not found');
            $this->redirect('/admin/ivr-flows');
            return;
        }

        $steps = [];
        try {
            $steps = $this->db->fetchAll("SELECT * FROM ivr_flow_steps WHERE flow_id = ?{$tSql} ORDER BY step_order", array_merge([$flowId], $tParams));
        } catch (\Throwable $e) { error_log('[' . __CLASS__ . ']: ' . $e->getMessage()); }

        $this->data = [
            'page_title' => 'IVR Steps: ' . $flow['name'],
            'flow' => $flow,
            'steps' => $steps,
        ];
        $this->render('admin/ivr_flows/steps');
    }

    /**
     * Step CRUD behind the steps-page modals (forms posted here for
     * years without routes/methods; ivr_flow_steps already exists).
     */
    public function storeStep($flowId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $flowId = (int)$flowId;
        $type = $_POST['step_type'] ?? '';
        if (!in_array($type, ['message', 'menu', 'transfer', 'voicemail', 'hangup'], true)) {
            $this->setFlash('error', 'Invalid step type');
            $this->redirect('/admin/ivr-flows/' . $flowId . '/steps');
            return;
        }
        try {
            [$tSql, $tParams] = $this->tenantWhere();
            $flow = $this->db->fetchOne("SELECT id FROM ivr_flows WHERE id = ?{$tSql}", array_merge([$flowId], $tParams));
            if (!$flow) {
                $this->setFlash('error', 'Flow not found');
                $this->redirect('/admin/ivr-flows');
                return;
            }
            $configJson = json_encode($_POST['config'] ?? []);
            if ($configJson === false || strlen($configJson) > 65535) {
                $this->setFlash('error', 'Step configuration is invalid or too large');
                $this->redirect('/admin/ivr-flows/' . $flowId . '/steps');
                return;
            }
            $this->db->execute(
                "INSERT INTO ivr_flow_steps (tenant_id, flow_id, step_order, step_type, config_json) VALUES (?, ?, ?, ?, ?)",
                [(int)$this->tenantId(), $flowId, min(9999, max(1, (int)($_POST['step_order'] ?? 1))), $type, $configJson]
            );
            $this->setFlash('success', 'Step added successfully');
        } catch (\Throwable $e) {
            error_log('IVRFlowController::storeStep failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to add step');
        }
        $this->redirect('/admin/ivr-flows/' . $flowId . '/steps');
    }

    public function updateStep()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $stepId = (int)($_POST['step_id'] ?? 0);
        $type = $_POST['step_type'] ?? '';
        if ($stepId <= 0 || !in_array($type, ['message', 'menu', 'transfer', 'voicemail', 'hangup'], true)) {
            $this->setFlash('error', 'Invalid step data');
            $this->redirect('/admin/ivr-flows');
            return;
        }
        try {
            [$tSql, $tParams] = $this->tenantWhere();
            $flowId = (int)($this->db->fetchColumn("SELECT flow_id FROM ivr_flow_steps WHERE id = ?{$tSql}", array_merge([$stepId], $tParams)) ?: 0);
            $configJson = json_encode($_POST['config'] ?? []);
            if ($configJson === false || strlen($configJson) > 65535) {
                $this->setFlash('error', 'Step configuration is invalid or too large');
                $this->redirect('/admin/ivr-flows/' . $flowId . '/steps');
                return;
            }
            $this->db->execute(
                "UPDATE ivr_flow_steps SET step_order = ?, step_type = ?, config_json = ?, updated_at = NOW() WHERE id = ?{$tSql}",
                array_merge([min(9999, max(1, (int)($_POST['step_order'] ?? 1))), $type, $configJson, $stepId], $tParams)
            );
            $this->setFlash('success', 'Step updated successfully');
            $this->redirect('/admin/ivr-flows/' . $flowId . '/steps');
        } catch (\Throwable $e) {
            error_log('IVRFlowController::updateStep failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to update step');
            $this->redirect('/admin/ivr-flows');
        }
    }

    public function deleteStep($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $stepId = (int)$id;
        try {
            [$tSql, $tParams] = $this->tenantWhere();
            $flowId = (int)($this->db->fetchColumn("SELECT flow_id FROM ivr_flow_steps WHERE id = ?{$tSql}", array_merge([$stepId], $tParams)) ?: 0);
            $this->db->execute("DELETE FROM ivr_flow_steps WHERE id = ?{$tSql}", array_merge([$stepId], $tParams));
            $this->setFlash('success', 'Step deleted successfully');
            $this->redirect($flowId > 0 ? '/admin/ivr-flows/' . $flowId . '/steps' : '/admin/ivr-flows');
        } catch (\Throwable $e) {
            error_log('IVRFlowController::deleteStep failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to delete step');
            $this->redirect('/admin/ivr-flows');
        }
    }
}