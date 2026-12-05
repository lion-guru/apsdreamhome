<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\CoreFunctionsServiceCustom;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * Project Controller - Custom MVC Implementation
 * Handles project management operations in the Admin panel
 *
 * MERGED 2026-12-05: canonical project CRUD is ProjectsAdminController
 * (/admin/projects, the sidebar desk). This legacy controller served the
 * parallel /admin/projects/manage URLs on the same `projects` table, which
 * was the duplicate that made "Project" look like two systems. Its CRUD
 * methods now redirect to the canonical desk; analytics()/getStats() remain
 * as the only legacy-only readouts.
 */
class ProjectController extends AdminController
{
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();

        // Register middlewares
        $this->middleware('csrf', ['only' => ['store', 'update', 'destroy']]);
    }

    /**
     * List all projects
     */
    public function index()
    {
        $this->requireAdmin();
        return $this->redirect('admin/projects');
    }

    public function create()
    {
        $this->requireAdmin();
        return $this->redirect('admin/projects/create');
    }

    public function store()
    {
        $this->requireAdmin();
        return $this->redirect('admin/projects');
    }

    public function show($id)
    {
        $this->requireAdmin();
        return $this->redirect('admin/projects/view/' . (int)$id);
    }

    public function edit($id)
    {
        $this->requireAdmin();
        return $this->redirect('admin/projects/edit/' . (int)$id);
    }

    public function update($id)
    {
        $this->requireAdmin();
        return $this->redirect('admin/projects');
    }

    public function destroy($id)
    {
        $this->requireAdmin();
        return $this->redirect('admin/projects');
    }
    /**
     * Display project analytics
     */
    public function analytics()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'Project Analytics - APS Dream Home',
                'active_page' => 'projects',
                'analytics_data' => $this->getProjectAnalytics()
            ];

            return $this->render('admin/projects/analytics', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Project Analytics error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load project analytics');
            return $this->redirect('admin/projects');
        }
    }

    /**
     * Get project analytics
     */
    private function getProjectAnalytics(): array
    {
        try {
            $analytics = [];

            // Project status distribution
            $sql = "SELECT status, COUNT(*) as count FROM projects GROUP BY status";
            $analytics['status_distribution'] = $this->db->fetchAll($sql) ?: [];

            // Project type distribution
            $sql = "SELECT project_type, COUNT(*) as count FROM projects GROUP BY project_type";
            $analytics['type_distribution'] = $this->db->fetchAll($sql) ?: [];

            // Top projects by value
            $sql = "SELECT p.name, COUNT(pr.id) as property_count,
                           COALESCE(SUM(pr.price), 0) as total_value
                    FROM projects p
                    LEFT JOIN properties pr ON p.id = pr.project_id
                    GROUP BY p.id
                    ORDER BY total_value DESC
                    LIMIT 10";
            $analytics['top_projects'] = $this->db->fetchAll($sql) ?: [];

            // Project progress timeline
            $sql = "SELECT DATE(created_at) as date, COUNT(*) as count
                    FROM projects
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                    GROUP BY DATE(created_at)
                    ORDER BY date DESC";
            $analytics['timeline'] = $this->db->fetchAll($sql) ?: [];

            return $analytics;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Project Analytics error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get project statistics
     */
    public function getStats()
    {
        $this->requireAdmin();
        try {
            $stats = [];

            // Total projects
            $sql = "SELECT COUNT(*) as total FROM projects";
            $result = $this->db->fetchOne($sql);
            $stats['total_projects'] = (int)($result['total'] ?? 0);

            // Active projects
            $sql = "SELECT COUNT(*) as total FROM projects WHERE status IN ('planning', 'in_progress')";
            $result = $this->db->fetchOne($sql);
            $stats['active_projects'] = (int)($result['total'] ?? 0);

            // Completed projects
            $sql = "SELECT COUNT(*) as total FROM projects WHERE status = 'completed'";
            $result = $this->db->fetchOne($sql);
            $stats['completed_projects'] = (int)($result['total'] ?? 0);

            // Total area
            $sql = "SELECT COALESCE(SUM(total_area), 0) as total FROM projects";
            $result = $this->db->fetchOne($sql);
            $stats['total_area'] = (float)($result['total'] ?? 0);

            // Total budget
            $sql = "SELECT COALESCE(SUM(estimated_budget), 0) as total FROM projects";
            $result = $this->db->fetchOne($sql);
            $stats['total_budget'] = (float)($result['total'] ?? 0);

            return $this->jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Project Stats error: " . $e->getMessage());
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Failed to fetch project stats'
            ], 500);
        }
    }
}
