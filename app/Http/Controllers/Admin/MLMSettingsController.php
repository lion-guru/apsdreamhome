<?php
namespace App\Http\Controllers\Admin;

use App\Services\RankEvaluationService;

class MLMSettingsController extends AdminController
{
    use \App\Traits\TenantAwareTrait;
    private $rankService;

    public function __construct()
    {
        parent::__construct();
        $this->rankService = new RankEvaluationService();
    }

    public function levels()
    {
        $this->requireAdmin();
        $levels = $this->db->fetchAll("SELECT * FROM mlm_levels ORDER BY level_number ASC");
        $this->render('admin/mlm-settings/levels', [
            'page_title' => 'MLM Levels - Admin',
            'levels' => $levels,
        ]);
    }

    public function editLevel($id)
    {
        $this->requireAdmin();
        $level = $this->db->fetch("SELECT * FROM mlm_levels WHERE id = ?", [$id]);
        if (!$level) {
            $this->setFlash('error', 'Level not found');
            $this->redirect('/admin/mlm-settings/levels');
            return;
        }
        $this->render('admin/mlm-settings/edit_level', [
            'page_title' => 'Edit Level - Admin',
            'level' => $level,
        ]);
    }

    public function updateLevel($id)
    {
        $this->requireAdmin();
        $fields = ['level_name', 'level_number', 'direct_commission_percentage', 'team_commission_percentage',
            'level_difference_commission_percentage', 'matching_bonus_percentage', 'leadership_bonus_percentage',
            'performance_bonus_percentage', 'joining_fee', 'monthly_maintenance',
            'team_size_required', 'direct_referrals_required', 'monthly_target'];

        $set = [];
        $params = [];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) {
                $set[] = "$f = ?";
                $params[] = $_POST[$f];
            }
        }
        if (empty($set)) {
            $this->setFlash('error', 'No fields to update');
            $this->redirect('/admin/mlm-settings/levels');
            return;
        }
        $params[] = $id;
        $this->db->query("UPDATE mlm_levels SET " . implode(', ', $set) . " WHERE id = ?", $params);
        $this->setFlash('success', 'Level updated successfully');
        $this->redirect('/admin/mlm-settings/levels');
    }

    public function rules()
    {
        $this->requireAdmin();
        $rules = [];
        try {
            $rules = $this->db->fetchAll("SELECT * FROM commission_calculation_rules ORDER BY priority ASC");
        } catch (\Throwable $e) {
        // Gracefully handle dropped table ref
        error_log($e->getMessage());
        }
        $this->render('admin/mlm-settings/rules', [
            'page_title' => 'Commission Rules - Admin',
            'rules' => $rules,
        ]);
    }

    public function updateRule($id)
    {
        $this->requireAdmin();
        $rule = $this->db->fetch("SELECT * FROM commission_calculation_rules WHERE id = ?", [$id]);
        if (!$rule) {
            $this->setFlash('error', 'Rule not found');
            $this->redirect('/admin/mlm-settings/rules');
            return;
        }
        $rate = $_POST['rate_percentage'] ?? $rule['rate_percentage'];
        $active = isset($_POST['is_active']) ? 1 : 0;
        try {
            [$tw, $tp] = $this->tenantWhere();
            $this->db->query("UPDATE commission_calculation_rules SET rate_percentage = ?, is_active = ? WHERE id = ?" . $tw,
                array_merge([$rate, $active, $id], $tp));
        } catch (\Throwable $e) {
        // Gracefully handle dropped table ref
        error_log($e->getMessage());
        }
        $this->setFlash('success', 'Rule updated');
        $this->redirect('/admin/mlm-settings/rules');
    }

    public function evaluateRanks()
    {
        $this->requireAdmin();
        $results = $this->rankService->evaluateAll();
        $promoted = array_filter($results, fn($r) => $r['promoted']);
        $this->render('admin/mlm-settings/evaluate', [
            'page_title' => 'Rank Evaluation - Admin',
            'results' => $results,
            'promoted_count' => count($promoted),
            'total_count' => count($results),
        ]);
    }

    public function associateProgress()
    {
        $this->requireAdmin();
        $users = $this->db->fetchAll("
            SELECT u.id, u.name, u.email, u.phone,
                   mp.current_level, mp.direct_referrals, mp.lifetime_sales,
                   mp.total_team_size
            FROM mlm_profiles mp
            JOIN users u ON mp.user_id = u.id
            WHERE mp.status = 'active'
            ORDER BY mp.current_level DESC, mp.lifetime_sales DESC
        ");
        $progressData = [];
        foreach ($users as $a) {
            $progress = $this->rankService->getProgress($a['id']);
            $progressData[] = $progress ?? [];
        }
                // Gamification widget payload from the top associate's real rank data.
        $gamify = [];
        if (!empty($users) && !empty($progressData[0])) {
            $top = $users[0];
            $p = $progressData[0];
            $pcts = [];
            foreach (['team_size_progress', 'direct_progress', 'sales_progress'] as $k) {
                if (!empty($p[$k]['percent'])) $pcts[] = (float)$p[$k]['percent'];
            }
            $level = strtolower((string)($top['current_level'] ?? 'associate'));
            $color = str_contains($level, 'gold') ? 'orange' : (str_contains($level, 'silver') ? 'secondary' : (str_contains($level, 'bronze') ? 'warning' : 'primary'));
            $team = !empty($p['team_size_progress']) ? $p['team_size_progress'] : [];
            $gamify = [
                'title' => 'Top Associate - Rank Progress',
                'icon' => 'fa-trophy',
                'level' => ucfirst((string)($top['current_level'] ?? 'Associate')),
                'level_color' => $color,
                'metric' => htmlspecialchars((string)$top['name']) . ' | Lifetime sales Rs ' . number_format((float)($top['lifetime_sales'] ?? 0)) . ' | Team ' . (int)($team['current'] ?? $top['total_team_size'] ?? 0),
                'progress_pct' => $pcts ? max($pcts) : 0,
                'next_label' => (string)($p['next_level'] ?? 'Next rank'),
                'next_target' => !empty($team['required']) ? ((int)($team['current'] ?? 0) . '/' . (int)$team['required'] . ' team') : '',
                'cta_url' => BASE_URL . '/admin/mlm/ranks',
                'cta_text' => 'View Ranks',
            ];
        }
        $this->render('admin/mlm-settings/associate_progress', [
            'page_title' => 'Associate Rank Progress - Admin',
            'users' => $users,
            'progress_data' => $progressData,
            'gamify' => $gamify,
        ]);
    }
}
