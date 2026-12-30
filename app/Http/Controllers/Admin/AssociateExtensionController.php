<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;

class AssociateExtensionController extends AdminController
{
    use \App\Traits\TenantAwareTrait;
    public function index()
    {
        $this->requireAdmin();
        try {
            [$tw, $tp] = $this->tenantWhere();
            $stmt = $this->db->prepare("
                SELECT a.*, a.status as user_status
                FROM users a
                WHERE a.role IN ('associate', 'senior_associate', 'associate_team_lead')" . $tw . "
                ORDER BY a.name ASC
            ");
            $stmt->execute($tp);
            $users = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $users = [];
        }
        return $this->render('admin/associate-extensions/index', [
            'page_title' => 'Associate Extensions',
            'users' => $users
        ]);
    }

    public function show($id)
    {
        $this->requireAdmin();
        try {
            [$tw, $tp] = $this->tenantWhere();
            $stmt = $this->db->prepare("
                SELECT a.*, a.status as user_status,
                    a.created_at as user_created_at
                FROM users a
                WHERE a.id = ? AND a.role IN ('associate', 'senior_associate', 'associate_team_lead')" . $tw . "
            ");
            $stmt->execute(array_merge([$id], $tp));
            $associate = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $associate = null;
        }
        if (!$associate) {
            $this->setFlash('error', 'Associate not found.');
            $this->redirect('/admin/associate-extensions');
            return;
        }
        return $this->render('admin/associate-extensions/show', [
            'page_title' => 'Associate: ' . (string)($associate['name'] ?? ''),
            'associate' => $associate
        ]);
    }

    public function updatePoints($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $id = (int)$id;
        $points = max(0, (int)($_POST['points'] ?? 0));

        try {
            [$tw, $tp] = $this->tenantWhere();

            // Ensure target is an associate in tenant before updating.
            $check = $this->db->prepare(
                "SELECT id FROM users WHERE id = ? AND role IN ('associate', 'senior_associate', 'associate_team_lead')" . $tw . " LIMIT 1"
            );
            $check->execute(array_merge([$id], $tp));
            $target = $check->fetch(\PDO::FETCH_ASSOC);
            if (!$target) {
                $this->setFlash('error', 'Associate not found.');
                $this->redirect('/admin/associate-extensions');
                return;
            }

            $stmt = $this->db->prepare("UPDATE users SET total_points = ? WHERE id = ?" . $tw);
            $stmt->execute(array_merge([$points, $id], $tp));
            $this->setFlash('success', 'Associate points updated successfully.');
        } catch (\Throwable $e) {
            error_log('AssociateExtensionController::updatePoints failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to update associate points.');
        }

        $this->redirect('/admin/associate-extensions/show/' . $id);
        return;
    }
}
