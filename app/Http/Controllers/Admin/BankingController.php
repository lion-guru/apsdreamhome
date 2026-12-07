<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;

class BankingController extends AdminController
{
    use \App\Traits\TenantAwareTrait;

    public function index()
    {
        $this->requireAdmin();
        try {
            $stmt = $this->db->prepare("
                SELECT t.*, u.name as user_name
                FROM transactions t
                LEFT JOIN users u ON t.user_id = u.id
                ORDER BY t.created_at DESC
                LIMIT 100
            ");
            $stmt->execute();
            $transactions = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $transactions = [];
        }
        return $this->render('admin/banking/index', [
            'page_title' => 'Banking Transactions',
            'transactions' => $transactions
        ]);
    }

    public function show($id)
    {
        $this->requireAdmin();
        try {
            $stmt = $this->db->prepare("
                SELECT t.*, u.name as user_name, u.email as user_email
                FROM transactions t
                LEFT JOIN users u ON t.user_id = u.id
                WHERE t.id = ?
            ");
            $stmt->execute([$id]);
            $transaction = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $transaction = null;
        }
        if (!$transaction) {
            $this->setFlash('error', 'Transaction not found');
            $this->redirect('/admin/banking');
        }
        return $this->render('admin/banking/show', [
            'page_title' => 'Transaction #' . $id,
            'transaction' => $transaction
        ]);
    }

    public function reconciliation()
    {
        $this->requireAdmin();
        try {
            $stmt = $this->db->prepare("
                SELECT t.*, u.name as user_name
                FROM transactions t
                LEFT JOIN users u ON t.user_id = u.id
                WHERE t.reconciliation_status IS NULL OR t.reconciliation_status = 'pending'
                ORDER BY t.created_at DESC
                LIMIT 100
            ");
            $stmt->execute();
            $transactions = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $transactions = [];
        }
        try {
            $fyStmt = $this->db->prepare("SELECT DISTINCT financial_year FROM transactions WHERE financial_year IS NOT NULL ORDER BY financial_year DESC");
            $fyStmt->execute();
            $financialYears = $fyStmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $financialYears = [];
        }
        return $this->render('admin/banking/reconciliation', [
            'page_title' => 'Bank Reconciliation',
            'transactions' => $transactions,
            'financialYears' => $financialYears
        ]);
    }

    public function reconcile()
    {
        $this->requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? $_POST['reconciliation_status'] ?? 'reconciled';
        $notes = $_POST['notes'] ?? '';
        $financial_year = $_POST['financial_year'] ?? date('Y') . '-' . (date('Y') + 1);
        $financial_period = $_POST['financial_period'] ?? date('F Y');
        try {
            list($tenantClause, $tenantParams) = $this->tenantWhere();
            $stmt = $this->db->prepare("UPDATE transactions SET reconciliation_status = ?, reconciled_at = NOW(), reconciled_by = ?, financial_year = ?, financial_period = ? WHERE id = ?" . $tenantClause);
            $params = [$status, $_SESSION['admin_id'] ?? 0, $financial_year, $financial_period, $id];
            $params = array_merge($params, $tenantParams);
            $stmt->execute($params);
            $this->setFlash('success', 'Transaction reconciled successfully');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to reconcile: ' . $e->getMessage());
        }
        $this->redirect('/admin/banking/reconciliation');
    }

    public function financialYears()
    {
        $this->requireAdmin();
        $derived = [];
        try {
            $stmt = $this->db->prepare("
                SELECT financial_year, financial_period, COUNT(*) as transaction_count,
                    SUM(CASE WHEN reconciliation_status = 'reconciled' THEN 1 ELSE 0 END) as reconciled_count
                FROM transactions
                WHERE financial_year IS NOT NULL
                GROUP BY financial_year, financial_period
                ORDER BY financial_year DESC
            ");
            $stmt->execute();
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $y = (string)$r['financial_year'];
                if (!isset($derived[$y])) {
                    $derived[$y] = ['year' => $y, 'transaction_count' => 0, 'reconciled_count' => 0, 'periods' => []];
                }
                $derived[$y]['transaction_count'] += (int)$r['transaction_count'];
                $derived[$y]['reconciled_count'] += (int)$r['reconciled_count'];
                if (!empty($r['financial_period']) && !in_array($r['financial_period'], $derived[$y]['periods'], true)) {
                    $derived[$y]['periods'][] = $r['financial_period'];
                }
            }
        } catch (\Throwable $e) {
            $derived = [];
        }

        $merged = $derived;
        try {
            $stmt = $this->db->prepare("SELECT setting_key, setting_value, `value` FROM site_settings WHERE setting_key LIKE 'financial_year_%'");
            $stmt->execute();
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $yr = substr((string)$row['setting_key'], strlen('financial_year_'));
                $def = json_decode((string)($row['setting_value'] ?? $row['value'] ?? ''), true);
                if (!is_array($def) || $yr === '') continue;
                $base = $merged[$yr] ?? ['year' => $yr, 'transaction_count' => 0, 'reconciled_count' => 0, 'periods' => []];
                $base['start_date'] = $def['start_date'] ?? null;
                $base['end_date'] = $def['end_date'] ?? null;
                $base['is_active'] = $def['is_active'] ?? 'active';
                $base['notes'] = $def['notes'] ?? '';
                $merged[$yr] = $base;
            }
        } catch (\Throwable $e) {
            // Settings-defined years are optional; derived years still render.
        }

        $financialYears = [];
        foreach ($merged as $entry) {
            $entry['period_count'] = count($entry['periods']);
            unset($entry['periods']);
            $financialYears[] = $entry;
        }
        usort($financialYears, fn($a, $b) => strcmp((string)$b['year'], (string)$a['year']));

        return $this->render('admin/banking/financial-years', [
            'page_title' => 'Financial Years',
            'years' => array_values($derived),
            'financialYears' => $financialYears
        ]);
    }

    public function bulkReconcile()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['transaction_ids'] ?? []))));
        if (!$ids) {
            $this->setFlash('error', 'No transactions selected.');
            return $this->redirect('/admin/banking/reconciliation');
        }
        $financial_year = $_POST['financial_year'] ?? date('Y') . '-' . (date('Y') + 1);
        $financial_period = $_POST['financial_period'] ?? date('F Y');
        try {
            list($tenantClause, $tenantParams) = $this->tenantWhere();
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare("UPDATE transactions SET reconciliation_status = 'reconciled', reconciled_at = NOW(), reconciled_by = ?, financial_year = ?, financial_period = ? WHERE id IN ($placeholders)" . $tenantClause);
            $params = array_merge([$_SESSION['admin_id'] ?? 0, $financial_year, $financial_period], $ids, $tenantParams);
            $stmt->execute($params);
            $this->setFlash('success', 'Reconciled ' . $stmt->rowCount() . ' transaction(s).');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Bulk reconcile failed: ' . $e->getMessage());
        }
        return $this->redirect('/admin/banking/reconciliation');
    }

    public function storeFinancialYear()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $year = trim((string)($_POST['year'] ?? ''));
        $start = trim((string)($_POST['start_date'] ?? ''));
        $end = trim((string)($_POST['end_date'] ?? ''));
        $isActive = (($_POST['is_active'] ?? 'active') === 'inactive') ? 'inactive' : 'active';
        $notes = trim((string)($_POST['notes'] ?? ''));
        if (!preg_match('/^\d{4}-\d{4}$/', $year) || $start === '' || $end === '' || strtotime($start) === false || strtotime($end) === false || strtotime($start) > strtotime($end)) {
            $this->setFlash('error', 'Invalid financial year: use YYYY-YYYY with a valid start/end date range.');
            return $this->redirect('/admin/banking/financial-years');
        }
        try {
            $key = 'financial_year_' . $year;
            $value = json_encode(['start_date' => $start, 'end_date' => $end, 'is_active' => $isActive, 'notes' => $notes]);
            $stmt = $this->db->prepare("SELECT id FROM site_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            if ($stmt->fetchColumn()) {
                $this->db->execute("UPDATE site_settings SET setting_value = ?, `value` = ?, category = 'financial_years', updated_at = NOW() WHERE setting_key = ?", [$value, $value, $key]);
            } else {
                $this->db->execute("INSERT INTO site_settings (setting_key, setting_value, `value`, category, created_at, updated_at) VALUES (?, ?, ?, 'financial_years', NOW(), NOW())", [$key, $value, $value]);
            }
            $this->setFlash('success', 'Financial year ' . $year . ' saved.');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to save financial year: ' . $e->getMessage());
        }
        return $this->redirect('/admin/banking/financial-years');
    }

    public function activateFinancialYear($year)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $year = trim((string)$year);
        if (!preg_match('/^\d{4}-\d{4}$/', $year)) {
            $this->setFlash('error', 'Invalid financial year.');
            return $this->redirect('/admin/banking/financial-years');
        }
        try {
            $key = 'financial_year_' . $year;
            $stmt = $this->db->prepare("SELECT setting_value, `value` FROM site_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            $def = $row ? json_decode((string)($row['setting_value'] ?? $row['value'] ?? ''), true) : null;
            if (!is_array($def)) $def = [];
            $def['is_active'] = 'active';
            $value = json_encode($def);
            if ($row) {
                $this->db->execute("UPDATE site_settings SET setting_value = ?, `value` = ?, updated_at = NOW() WHERE setting_key = ?", [$value, $value, $key]);
            } else {
                $this->db->execute("INSERT INTO site_settings (setting_key, setting_value, `value`, category, created_at, updated_at) VALUES (?, ?, ?, 'financial_years', NOW(), NOW())", [$key, $value, $value]);
            }
            $this->setFlash('success', 'Financial year ' . $year . ' activated.');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to activate financial year: ' . $e->getMessage());
        }
        return $this->redirect('/admin/banking/financial-years');
    }
}
