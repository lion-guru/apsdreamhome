<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;

class MLMController extends AdminController
{
    use \App\Traits\TenantAwareTrait;
    public function index() 
    {
        $this->requireAdmin();
        $this->data['page_title'] = 'MLM Dashboard';
        return $this->render('admin/mlm/dashboard');
    }
    
    public function users() 
    {
        $this->requireAdmin();
        $this->data['page_title'] = 'MLM Associates';

        $associates = [];
        try {
            $db = \App\Core\Database\Database::getInstance()->getPdo();
            $params = [];
            $tenantUserSql = '';
            $tid = $this->tenantId();
            if ($tid > 1) {
                $tenantUserSql = ' AND u.tenant_id = ?';
                $params[] = $tid;
            }

            $sql = "SELECT
                        u.id AS user_id,
                        COALESCE(a.name, u.name) AS name,
                        COALESCE(a.email, u.email) AS email,
                        COALESCE(a.phone, u.phone) AS phone,
                        u.role,
                        COALESCE(a.status, u.status) AS status,
                        COALESCE(NULLIF(mp.current_level, ''), a.level, 'Associate') AS level,
                        COALESCE(NULLIF(a.team_size, 0), mp.total_team_size, 0) AS total_downline,
                        COALESCE(NULLIF(a.commission_earned, 0), mp.total_commission, 0) AS earnings,
                        a.agent_track,
                        COALESCE(a.referral_code, mp.referral_code) AS referral_code,
                        COALESCE(sp.name, sup.name) AS sponsor_name
                    FROM users u
                    LEFT JOIN associates a ON a.user_id = u.id
                    LEFT JOIN mlm_profiles mp ON mp.user_id = u.id
                    LEFT JOIN associates sp ON sp.id = a.sponsor_id
                    LEFT JOIN users sup ON sup.id = mp.sponsor_user_id
                    WHERE u.role IN ('associate', 'telecaller')" . $tenantUserSql . "
                    ORDER BY u.id DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $associates = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('MLMController::users error: ' . $e->getMessage());
            $associates = [];
        }

        $this->data['associates'] = $associates;
        return $this->render('admin/mlm/users/index', $this->data);
    }
    
    public function createAssociate() 
    {
        $this->requireAdmin();
        $this->data['page_title'] = 'Create Associate';
        
        $db = \App\Core\Database\Database::getInstance()->getPdo();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrfOrFail();
            
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            $sponsorId = !empty($_POST['sponsor_id']) ? (int)$_POST['sponsor_id'] : null;
            $level = $_POST['level'] ?? 'Associate';
            $status = $_POST['status'] ?? 'active';
            
            $agentTrack = $_POST['agent_track'] ?? 'mlm';
            $brokerageModel = $_POST['brokerage_model'] ?? 'differential';
            $brokerageRate = !empty($_POST['brokerage_rate']) ? (float)$_POST['brokerage_rate'] : 0.00;
            
            // Telecaller fields
            $telecallerSalary = !empty($_POST['telecaller_salary']) ? (float)$_POST['telecaller_salary'] : 0.00;
            $telecallerIncentiveRate = !empty($_POST['telecaller_incentive_rate']) ? (float)$_POST['telecaller_incentive_rate'] : 0.00;
            $telecallerSqftRate = !empty($_POST['telecaller_sqft_rate']) ? (float)$_POST['telecaller_sqft_rate'] : 0.00;
            $telecallerParentId = !empty($_POST['telecaller_parent_id']) ? (int)$_POST['telecaller_parent_id'] : null;
            
            if (empty($name) || empty($email) || empty($password)) {
                $this->setFlash('error', 'Name, email and password are required');
                return $this->render('admin/mlm/users/create');
            }
            
            try {
                $db->beginTransaction();
                
                // 1. Check if email already exists
                $check = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $check->execute([$email]);
                if ($check->fetch()) {
                    throw new \Exception("Email already exists");
                }
                
                // 2. Hash password
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
                // 3. Insert into users
                $role = ($agentTrack === 'telecaller') ? 'telecaller' : 'associate';
                $onboardingTrack = ($agentTrack === 'telecaller') ? 'telecaller' : (($agentTrack === 'independent') ? 'free_consultant' : 'networker');
                
                $stmt = $db->prepare("
                    INSERT INTO users (name, email, phone, password, role, onboarding_track, status, tenant_id, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$name, $email, $phone, $hashedPassword, $role, $onboardingTrack, $status, $this->tenantId()]);
                $userId = (int)$db->lastInsertId();
                
                $refCode = 'APS' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);
                $sponsorUserId = $sponsorId ?: null;

                // 4. Insert into associates (include identity fields so admin lists don't show blanks)
                $stmt = $db->prepare("
                    INSERT INTO associates 
                        (user_id, name, email, phone, level, referral_code, sponsor_id, status, agent_track, brokerage_model, brokerage_rate, 
                         telecaller_salary, telecaller_incentive_rate, telecaller_sqft_rate, telecaller_parent_id, 
                         tenant_id, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $userId, $name, $email, $phone, $level, $refCode, $sponsorUserId, $status, $agentTrack, $brokerageModel, $brokerageRate,
                    $telecallerSalary, $telecallerIncentiveRate, $telecallerSqftRate, $telecallerParentId,
                    $this->tenantId()
                ]);
                
                // 5. Ensure canonical wallet row (wallet_points). user_wallets is dead since S476.
                $stmt = $db->prepare("
                    INSERT IGNORE INTO wallet_points (user_id, tenant_id, points_balance, total_earned, total_used, status, created_at, updated_at)
                    VALUES (?, ?, 0.00, 0.00, 0.00, 'active', NOW(), NOW())
                ");
                $stmt->execute([$userId, $this->tenantId()]);
                
                // 6. Insert into mlm_profiles
                $stmt = $db->prepare("
                    INSERT INTO mlm_profiles 
                        (user_id, referral_code, sponsor_user_id, user_type, current_level, 
                         lifetime_sales, total_team_size, direct_referrals, total_commission, pending_commission, 
                         status, tenant_id, created_at) 
                    VALUES (?, ?, ?, ?, ?, 0, 0, 0, 0, 0, 'active', ?, NOW())
                ");
                $stmt->execute([
                    $userId, $refCode, $sponsorUserId, $role, $level,
                    $this->tenantId()
                ]);
                
                // 7. Insert into mlm_network_tree
                $parentId = $sponsorUserId;
                $levelNumber = 1;
                if ($parentId !== null) {
                    $stmtP = $db->prepare("SELECT level FROM mlm_network_tree WHERE associate_id = ? LIMIT 1");
                    $stmtP->execute([$parentId]);
                    $parentRow = $stmtP->fetch(\PDO::FETCH_ASSOC);
                    $levelNumber = $parentRow ? ((int)$parentRow['level'] + 1) : 1;
                }
                
                $treeCols = $db->query("SHOW COLUMNS FROM mlm_network_tree")->fetchAll(\PDO::FETCH_COLUMN, 0);
                if (in_array('sponsor_id', $treeCols)) {
                    $stmtTree = $db->prepare("
                        INSERT INTO mlm_network_tree (associate_id, sponsor_id, parent_id, level, position, tenant_id) 
                        VALUES (?, ?, ?, ?, 'left', ?)
                    ");
                    $stmtTree->execute([$userId, $parentId, $parentId, $levelNumber, $this->tenantId()]);
                } else {
                    $stmtTree = $db->prepare("
                        INSERT INTO mlm_network_tree (associate_id, parent_id, level, tenant_id) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmtTree->execute([$userId, $parentId, $levelNumber, $this->tenantId()]);
                }
                
                // Update parent's direct referrals count
                if ($sponsorId) {
                    [$tw, $tp] = $this->tenantWhere();
                    $db->prepare("UPDATE mlm_profiles SET direct_referrals = direct_referrals + 1 WHERE user_id = ?" . $tw)
                       ->execute([$sponsorId, ...$tp]);
                }
                
                $db->commit();
                $this->setFlash('success', 'MLM Associate / Agent created successfully');
                return $this->redirect('/admin/mlm/associates');
                
            } catch (\Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $this->setFlash('error', 'Error creating associate: ' . $e->getMessage());
            }
        }
        
        // Fetch sponsors for selection (tenant-scoped)
        try {
            $tid = $this->tenantId();
            $tenantSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tenantParams = $tid > 1 ? [$tid] : [];

            $stmt = $db->prepare("SELECT id, name, email FROM users WHERE role IN ('associate', 'admin', 'telecaller')" . $tenantSql . " ORDER BY name");
            $stmt->execute($tenantParams);
            $this->data['sponsors'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $stmt = $db->prepare("SELECT id, name, email FROM users WHERE role = 'telecaller'" . $tenantSql . " ORDER BY name");
            $stmt->execute($tenantParams);
            $this->data['telecallers'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $this->data['sponsors'] = [];
            $this->data['telecallers'] = [];
        }
        
        return $this->render('admin/mlm/users/create', $this->data);
    }
    
    public function commission() 
    {
        $this->requireAdmin();
        // Legacy route rendered an empty view (no data passed). Send admins to the real ledger page.
        return $this->redirect('/admin/mlm/commissions');
    }
    
    public function network() 
    {
        $this->requireAdmin();
        // Legacy route rendered a no-data view. Tree page has actual network data.
        return $this->redirect('/admin/mlm/tree');
    }
    
    public function payouts() 
    {
        $this->requireAdmin();
        // Legacy route rendered an empty view (no data passed). Send admins to the real payouts page.
        return $this->redirect('/admin/mlm/payouts');
    }
    
    public function tree() 
    {
        $this->requireAdmin();
        $this->data['page_title'] = 'Network Tree';
        $this->data['treeData'] = $this->getTreeData();
        return $this->render('admin/mlm/tree');
    }
    
    public function genealogy() 
    {
        $this->requireAdmin();
        $this->data['page_title'] = 'Genealogy';
        $this->data['genealogyData'] = $this->getGenealogyData();
        return $this->render('admin/mlm/genealogy');
    }
    
    public function ranks() 
    {
        $this->requireAdmin();
        $this->data['page_title'] = 'Ranks';
        $this->data['ranksData'] = $this->getRanksData();
        return $this->render('admin/mlm/ranks');
    }

    private function getTreeData()
    {
        $data = ['nodes' => [], 'stats' => ['total_downline' => 0, 'left_count' => 0, 'right_count' => 0, 'pairing_bonus' => 0]];
        try {
            $db = $this->db;
            $params = [];
            $tenantSql = '';
            $tid = $this->tenantId();
            if ($tid > 1) {
                $tenantSql = ' WHERE nt.tenant_id = ?';
                $params[] = $tid;
            }
            // Read from mlm_network_tree (canonical active table used by modern MLM services).
            // Legacy network_tree had BV/left-right counters; mlm_network_tree does not, so expose safe defaults.
            $sql = "SELECT
                        nt.id,
                        nt.associate_id AS root_id,
                        nt.parent_id,
                        nt.level,
                        nt.position,
                        0 AS total_left_count,
                        0 AS total_right_count,
                        0 AS total_left_bv,
                        0 AS total_right_bv,
                        0 AS personal_bv,
                        1 AS is_active,
                        nt.created_at AS joined_at,
                        u.name,
                        u.email,
                        mp.current_level,
                        mp.total_commission,
                        mp.referral_code
                    FROM mlm_network_tree nt
                    LEFT JOIN users u ON nt.associate_id = u.id
                    LEFT JOIN mlm_profiles mp ON nt.associate_id = mp.user_id" . $tenantSql . "
                    ORDER BY nt.level ASC, nt.id ASC";
            $nodes = $db->fetchAll($sql, $params);
            // Fallback for legacy installs where data still lives in network_tree.
            if (empty($nodes)) {
                $legacyParams = [];
                $legacyTenantSql = '';
                if ($tid > 1) {
                    $legacyTenantSql = ' WHERE nt.tenant_id = ?';
                    $legacyParams[] = $tid;
                }
                $legacySql = "SELECT nt.id, nt.root_id, nt.parent_id, nt.level, nt.position, nt.total_left_count, nt.total_right_count, nt.total_left_bv, nt.total_right_bv, nt.personal_bv, nt.is_active, nt.joined_at, u.name, u.email, mp.current_level, mp.total_commission, mp.referral_code FROM network_tree nt LEFT JOIN users u ON nt.root_id = u.id LEFT JOIN mlm_profiles mp ON nt.root_id = mp.user_id" . $legacyTenantSql . " ORDER BY nt.level ASC, nt.id ASC";
                $nodes = $db->fetchAll($legacySql, $legacyParams);
            }
            $data['nodes'] = $nodes ?? [];
            $data['stats']['total_downline'] = count($data['nodes']);
            foreach ($data['nodes'] as $n) {
                if (($n['position'] ?? '') === 'left') $data['stats']['left_count']++;
                if (($n['position'] ?? '') === 'right') $data['stats']['right_count']++;
            }
            try {
                $bonus = $db->fetch("SELECT COALESCE(SUM(amount),0) as total FROM mlm_commission_ledger WHERE commission_type = 'pairing'");
                $data['stats']['pairing_bonus'] = (float)($bonus['total'] ?? 0);
            } catch (\Throwable $e) { $data['stats']['pairing_bonus'] = 0; }
        } catch (\Throwable $e) { error_log('MLMController::getTreeData error: ' . $e->getMessage()); }
        return $data;
    }

    private function getGenealogyData()
    {
        $data = ['members' => [], 'stats' => ['total' => 0, 'active' => 0, 'total_volume' => 0, 'max_depth' => 0]];
        try {
            $db = $this->db;
            $params = [];
            $tenantSql = '';
            $tid = $this->tenantId();
            if ($tid > 1) {
                $tenantSql = ' WHERE mp.tenant_id = ?';
                $params[] = $tid;
            }
            $members = $db->fetchAll("SELECT mp.id, mp.user_id, mp.referral_code, mp.sponsor_user_id, mp.current_level, mp.total_commission, mp.pending_commission, mp.lifetime_sales, mp.direct_referrals, mp.total_team_size, mp.status, mp.created_at, u.name, u.email, su.name as sponsor_name FROM mlm_profiles mp LEFT JOIN users u ON mp.user_id = u.id LEFT JOIN users su ON mp.sponsor_user_id = su.id" . $tenantSql . " ORDER BY mp.id ASC", $params);
            $data['members'] = $members ?? [];
            $data['stats']['total'] = count($data['members']);
            foreach ($data['members'] as $m) {
                if (($m['status'] ?? '') === 'active') $data['stats']['active']++;
                $data['stats']['total_volume'] += (float)($m['lifetime_sales'] ?? 0);
            }
            try {
                $tid = $this->tenantId();
                $depthSql = "SELECT COALESCE(MAX(level),0) as max_depth FROM mlm_network_tree";
                $depthParams = [];
                if ($tid > 1) {
                    $depthSql .= " WHERE tenant_id = ?";
                    $depthParams[] = $tid;
                }
                $depth = $db->fetch($depthSql, $depthParams);
                $maxDepth = (int)($depth['max_depth'] ?? 0);
                if ($maxDepth === 0) {
                    $legacyDepthSql = "SELECT COALESCE(MAX(level),0) as max_depth FROM network_tree";
                    $legacyDepthParams = [];
                    if ($tid > 1) {
                        $legacyDepthSql .= " WHERE tenant_id = ?";
                        $legacyDepthParams[] = $tid;
                    }
                    $legacyDepth = $db->fetch($legacyDepthSql, $legacyDepthParams);
                    $maxDepth = (int)($legacyDepth['max_depth'] ?? 0);
                }
                $data['stats']['max_depth'] = $maxDepth;
            } catch (\Throwable $e) { $data['stats']['max_depth'] = 0; }
        } catch (\Throwable $e) { error_log('MLMController::getGenealogyData error: ' . $e->getMessage()); }
        return $data;
    }

    private function getRanksData()
    {
        $data = ['benefits' => [], 'rankCounts' => [], 'recentPromotions' => [], 'stats' => ['total_ranks' => 0, 'total_members' => 0]];
        try {
            $db = $this->db;
            $tid = $this->tenantId();
            $tenantSql = $tid > 1 ? " WHERE mp.tenant_id = ?" : "";
            $tenantParams = $tid > 1 ? [$tid] : [];
            try {
                $data['benefits'] = $db->fetchAll("SELECT * FROM mlm_rank_benefits ORDER BY rank_order ASC") ?? [];
            } catch (\Throwable $e) { $data['benefits'] = []; }
            try {
                $raw = $db->fetchAll("SELECT mp.current_level, COUNT(*) as cnt FROM mlm_profiles mp" . $tenantSql . " GROUP BY mp.current_level", $tenantParams);
                $data['rankCounts'] = [];
                foreach ($raw as $r) { $data['rankCounts'][$r['current_level']] = (int)$r['cnt']; }
            } catch (\Throwable $e) { $data['rankCounts'] = []; }
            $data['stats']['total_ranks'] = count($data['benefits']);
            $data['stats']['total_members'] = array_sum($data['rankCounts']);
            try {
                $promoSql = "SELECT mp.user_id, u.name, mp.current_level, mp.rank_updated_at FROM mlm_profiles mp LEFT JOIN users u ON mp.user_id = u.id WHERE mp.rank_updated_at IS NOT NULL";
                $promoParams = [];
                if ($tid > 1) {
                    $promoSql .= " AND mp.tenant_id = ?";
                    $promoParams[] = $tid;
                }
                $promoSql .= " ORDER BY mp.rank_updated_at DESC LIMIT 10";
                $data['recentPromotions'] = $db->fetchAll($promoSql, $promoParams) ?? [];
            } catch (\Throwable $e) { $data['recentPromotions'] = []; }
        } catch (\Throwable $e) { error_log('MLMController::getRanksData error: ' . $e->getMessage()); }
        return $data;
    }
}