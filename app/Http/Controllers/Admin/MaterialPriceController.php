<?php

namespace App\Http\Controllers\Admin;

/**
 * MaterialPriceController — construction material price tracker.
 *
 * Lists material_inventory with current unit costs and a full audit
 * trail of cost changes (material_price_history). Price updates are
 * admin POST actions (CSRF-protected); history is insert-only.
 */
class MaterialPriceController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $category = trim((string) ($_GET['category'] ?? ''));
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $where = "1=1{$tidSql}";
        if ($category !== '') {
            $where .= " AND material_category = ?";
            $params[] = $category;
        }

        $materials = $this->db->fetchAll(
            "SELECT id, material_name, material_category, unit, unit_cost, current_stock,
                    minimum_stock, status, supplier_name, last_restocked_at
             FROM material_inventory WHERE {$where}
             ORDER BY material_category ASC, material_name ASC",
            $params
        ) ?: [];

        $history = $this->db->fetchAll(
            "SELECT h.old_cost, h.new_cost, h.changed_by, h.created_at, m.material_name
             FROM material_price_history h
             JOIN material_inventory m ON m.id = h.material_id
             WHERE h.tenant_id = ?
             ORDER BY h.created_at DESC LIMIT 20",
            [$tid]
        ) ?: [];

        $categories = $this->db->fetchAll(
            "SELECT DISTINCT material_category FROM material_inventory WHERE tenant_id = ? ORDER BY material_category",
            [$tid]
        ) ?: [];

        return $this->render('admin/material_prices/index', [
            'page_title' => 'Material Price Tracker',
            'materials' => $materials,
            'history' => $history,
            'categories' => $categories,
            'category_filter' => $category,
        ]);
    }

    public function updateCost($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $materialId = (int) $id;
        $newCost = (float) ($_POST['unit_cost'] ?? 0);
        $tid = (int) $this->tenantId();

        if ($materialId <= 0 || $newCost <= 0) {
            $this->setFlash('error', 'Enter a valid cost greater than zero.');
            $this->redirect('/admin/material-prices');
            return;
        }

        $row = $this->db->fetchOne(
            "SELECT id, unit_cost FROM material_inventory WHERE id = ? AND tenant_id = ? LIMIT 1",
            [$materialId, $tid]
        );
        if (!$row) {
            $this->setFlash('error', 'Material not found.');
            $this->redirect('/admin/material-prices');
            return;
        }

        $this->db->execute(
            "UPDATE material_inventory SET unit_cost = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
            [$newCost, $materialId, $tid]
        );
        $this->db->insert('material_price_history', [
            'tenant_id' => $tid,
            'material_id' => $materialId,
            'old_cost' => (float) ($row['unit_cost'] ?? 0),
            'new_cost' => $newCost,
            'changed_by' => (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0),
        ]);

        $this->setFlash('success', 'Unit cost updated with audit trail entry.');
        $this->redirect('/admin/material-prices');
    }
}
