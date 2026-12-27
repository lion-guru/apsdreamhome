<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;

class MlmRewardsController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->db = \App\Core\Database\Database::getInstance();
    }

    public function rankCriteria()
    {
        $this->requireAdmin();
        $criteria = [];
        try {
            $criteria = $this->db->fetchAll("SELECT * FROM mlm_rank_criteria ORDER BY FIELD(rank, 'bronze','silver','gold','platinum','diamond','crown')") ?: [];
        } catch (\Throwable $e) {
        // Table may not exist
        error_log($e->getMessage());
        }

        return $this->render('admin/mlm-rewards/rank-criteria', [
            'page_title' => 'MLM Rank Criteria',
            'criteria' => $criteria
        ]);
    }

    public function storeRankCriteria()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/mlm/rank-criteria');
        }

        $id = intval($_POST['id'] ?? 0);
        $data = [
            'rank' => $_POST['rank'] ?? '',
            'min_monthly_sales' => floatval($_POST['min_monthly_sales'] ?? 0),
            'min_team_size' => intval($_POST['min_team_size'] ?? 0),
            'min_active_downlines' => intval($_POST['min_active_downlines'] ?? 0),
            'min_monthly_commission' => floatval($_POST['min_monthly_commission'] ?? 0)
        ];

        $tid = (int)$this->tenantId();
        if ($id > 0) {
            // tenant-scoped update: only own tenant's criteria
            $where = ['id' => $id];
            if ($tid > 1) $where['tenant_id'] = $tid;
            $this->db->update('mlm_rank_criteria', $data, $where);
            $_SESSION['success'] = 'Rank criteria updated successfully!';
        } else {
            if ($tid > 1) $data['tenant_id'] = $tid;
            $this->db->insert('mlm_rank_criteria', $data);
            $_SESSION['success'] = 'Rank criteria added successfully!';
        }

        $this->redirect('/admin/mlm/rank-criteria');
    }

    public function upgrades()
    {
        $this->requireAdmin();
        $upgrades = [];
        try {
            $upgrades = $this->db->fetchAll("
                SELECT ru.*, u.name as associate_name
                FROM mlm_rank_upgrades ru
                JOIN users u ON u.id = ru.associate_id
                ORDER BY ru.upgrade_date DESC
            ") ?: [];
        } catch (\Throwable $e) {
        // Table may not exist
        error_log($e->getMessage());
        }

        return $this->render('admin/mlm-rewards/upgrades', [
            'page_title' => 'Rank Upgrades',
            'upgrades' => $upgrades
        ]);
    }

    public function withdrawals()
    {
        $this->requireAdmin();

        $requests = [];
        $stats = ['total' => 0, 'approved' => 0, 'rejected' => 0, 'pending' => 0, 'completed' => 0];
        try {
            $requests = $this->db->fetchAll("
                SELECT wr.*, u.name as associate_name, u.email as associate_email
                FROM withdrawal_requests wr
                JOIN users u ON u.id = wr.user_id
                ORDER BY wr.created_at DESC
            ") ?: [];

            $counts = $this->db->fetchAll("SELECT status, COUNT(*) as cnt FROM withdrawal_requests GROUP BY status") ?: [];
            foreach ($counts as $row) {
                $key = strtolower($row['status']);
                if (isset($stats[$key])) {
                    $stats[$key] = intval($row['cnt']);
                }
                $stats['total'] += intval($row['cnt']);
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        return $this->render('admin/mlm-rewards/withdrawals', [
            'page_title' => 'Withdrawal Requests',
            'requests' => $requests,
            'stats' => $stats
        ]);
    }

    public function updateWithdrawalStatus($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/mlm/withdrawals');
        }

        $status = $_POST['status'] ?? '';
        $adminNotes = $_POST['admin_notes'] ?? ''; // Maps to remarks/rejection_reason

        if (!in_array($status, ['approved', 'rejected', 'completed', 'processing'])) {
            $_SESSION['error'] = 'Invalid status.';
            $this->redirect('/admin/mlm/withdrawals');
        }

        try {
            $this->db->beginTransaction();

            $request = $this->db->fetchOne("SELECT * FROM withdrawal_requests WHERE id = ? FOR UPDATE", [$id]);
            if (!$request) {
                $this->db->rollBack();
                $_SESSION['error'] = 'Request not found.';
                $this->redirect('/admin/mlm/withdrawals');
                return;
            }

            if ($request['status'] === 'rejected' || $request['status'] === 'completed') {
                $this->db->rollBack();
                $_SESSION['error'] = 'Cannot change status of a finalized request.';
                $this->redirect('/admin/mlm/withdrawals');
                return;
            }

            $update = ['status' => $status];
            $tid = (int)$this->tenantId();
            [$tenantSql, $tenantParams] = $this->tenantWhere();
            if ($status === 'rejected') {
                $update['rejection_reason'] = $adminNotes;
                // Refund the same wallet system that was debited at request time.
                // Role-discriminated so a dual-role user_id can never double-refund.
                $reqRole = '';
                try {
                    $roleRow = $this->db->fetchOne("SELECT role FROM users WHERE id = ? LIMIT 1", [$request['user_id']]);
                    $reqRole = $roleRow['role'] ?? '';
                } catch (\Throwable $e) { error_log('Withdrawal refund role lookup: ' . $e->getMessage()); }
                if ($reqRole === 'customer') {
                    $wb = $this->db->fetchOne("SELECT points_balance FROM wallet_points WHERE user_id = ? LIMIT 1", [$request['user_id']]);
                    $balBefore = $wb ? (float)$wb['points_balance'] : 0.0;
                    $this->db->query(
                        "UPDATE wallet_points SET points_balance = points_balance + ?, total_used = GREATEST(total_used - ?, 0) WHERE user_id = ?" . $tenantSql,
                        array_merge([$request['amount'], $request['amount'], $request['user_id']], $tenantParams)
                    );
                    $balAfter = $balBefore + (float)$request['amount'];
                } else {
                    // Refund the canonical wallet (wallet_points). user_wallets is dead.
                    $wb = $this->db->fetchOne("SELECT points_balance FROM wallet_points WHERE user_id = ? LIMIT 1", [$request['user_id']]);
                    $balBefore = $wb ? (float)$wb['points_balance'] : 0.0;
                    $this->db->query(
                        "UPDATE wallet_points SET points_balance = points_balance + ?, total_used = GREATEST(total_used - ?, 0), total_earned = total_earned + ?, updated_at = NOW() WHERE user_id = ?" . $tenantSql,
                        array_merge([(float)$request['amount'], (float)$request['amount'], (float)$request['amount'], $request['user_id']], $tenantParams)
                    );
                    $balAfter = $balBefore + (float)$request['amount'];
                }
                // S264: the refund now writes its own ledger row (was: balance
                // credited with no trail — deduct visible, return invisible).
                $this->db->insert('wallet_transactions', [
                    'user_id' => $request['user_id'],
                    'transaction_type' => 'credit',
                    'transaction_category' => 'adjustment',
                    'amount' => $request['amount'],
                    'balance_before' => $balBefore,
                    'balance_after' => $balAfter,
                    'description' => 'Withdrawal request #' . (int)$id . ' rejected — amount refunded',
                    'reference_id' => (int)$id,
                    'reference_type' => 'withdrawal_request',
                    'tenant_id' => $tid,
                ]);
            } else {
                $update['remarks'] = $adminNotes;
            }

            if ($status === 'completed' || $status === 'approved') {
                $update['processed_at'] = date('Y-m-d H:i:s');
                if ($status === 'approved') {
                    $update['approved_at'] = date('Y-m-d H:i:s');
                    $update['approved_by'] = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0;
                }
            }

            $where = ['id' => intval($id)];
            if ($tid > 1) $where['tenant_id'] = $tid;
            $this->db->update('withdrawal_requests', $update, $where);
            $this->db->commit();

            $_SESSION['success'] = 'Withdrawal request ' . $status . ' successfully!';
        } catch (\Throwable $e) {
            if ($this->db && method_exists($this->db, 'inTransaction') && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Admin withdrawal update error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to update request: ' . $e->getMessage();
        }

        $this->redirect('/admin/mlm/withdrawals');
    }

    public function rewards()
    {
        $this->requireAdmin();
        $rewards = [];
        try {
            $rewards = $this->db->fetchAll("
                SELECT rh.*, u.name as associate_name
                FROM reward_history rh
                JOIN users u ON u.id = rh.associate_id
                ORDER BY rh.reward_date DESC
            ") ?: [];
        } catch (\Throwable $e) {
        // Gracefully handle dropped table ref
        error_log($e->getMessage());
        }

        $this->render('admin/mlm-rewards/rewards', [
            'page_title' => 'Reward History',
            'rewards' => $rewards
        ]);
    }
}
