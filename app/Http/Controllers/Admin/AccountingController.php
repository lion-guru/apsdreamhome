<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\CoreFunctionsServiceCustom;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * Accounting Controller - Custom MVC Implementation
 * Handles accounting and financial management operations in Admin panel
 */
class AccountingController extends AdminController
{
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();

        // Register middlewares
        $this->middleware('csrf', ['only' => ['storeIncome', 'storeExpense', 'update', 'destroy']]);
    }

    /**
     * Display accounting dashboard
     */
    public function index()
    {
        $this->requireAdmin();
        try {
            $today = date('Y-m-d');
            $thisMonth = date('Y-m-01');
            $lastMonth = date('Y-m-01', strtotime('-1 month'));

            // Today's income
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM income_records WHERE DATE(income_date) = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$today]);
            $todayIncome = $stmt->fetch()['total'] ?? 0;

            // Today's expenses
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM expense_records WHERE DATE(created_at) = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$today]);
            $todayExpenses = $stmt->fetch()['total'] ?? 0;

            // This month income
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM income_records WHERE income_date >= ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$thisMonth]);
            $thisMonthIncome = $stmt->fetch()['total'] ?? 0;

            // This month expenses
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM expense_records WHERE created_at >= ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$thisMonth]);
            $thisMonthExpenses = $stmt->fetch()['total'] ?? 0;

            // Total income
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM income_records";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            $totalIncome = $result['total'] ?? 0;

            // Total expenses
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM expense_records";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            $totalExpenses = $result['total'] ?? 0;

            // Recent transactions
            $sql = "(SELECT id, 'income' as type, amount, description, income_date as transaction_date, created_at 
                     FROM income_records ORDER BY created_at DESC LIMIT 5)
                    UNION ALL
                    (SELECT id, 'expense' as type, amount, description, created_at as transaction_date, created_at 
                     FROM expense_records ORDER BY created_at DESC LIMIT 5)
                    ORDER BY created_at DESC LIMIT 10";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $recentTransactions = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $data = [
                'page_title' => 'Accounting Dashboard - APS Dream Home',
                'active_page' => 'accounting',
                'today_income' => $todayIncome,
                'today_expenses' => $todayExpenses,
                'this_month_income' => $thisMonthIncome,
                'this_month_expenses' => $thisMonthExpenses,
                'total_income' => $totalIncome,
                'total_expenses' => $totalExpenses,
                'net_profit' => $totalIncome - $totalExpenses,
                'recent_transactions' => $recentTransactions
            ];

            return $this->render('admin/accounting/index', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Accounting Index error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load accounting dashboard');
            return $this->redirect('admin/dashboard');
        }
    }

    /**
     * Display income records
     */
    public function income()
    {
        $this->requireAdmin();
        try {
            $search = $_GET['search'] ?? '';
            $category = $_GET['category'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $offset = ($page - 1) * $perPage;

            // Build query
            $sql = "SELECT * FROM income_records WHERE 1=1";
            $params = [];

            // Apply filters
            if (!empty($search)) {
                $sql .= " AND (description LIKE ? OR amount LIKE ?)";
                $searchParam = '%' . $search . '%';
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            if (!empty($category)) {
                $sql .= " AND category = ?";
                $params[] = $category;
            }

            $sql .= " ORDER BY income_date DESC";

            // Count total
            $countSql = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = $countStmt->fetch()['total'];

            // Apply pagination
            $sql .= " LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $incomeRecords = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $data = [
                'page_title' => 'Income Records - APS Dream Home',
                'active_page' => 'accounting',
                'income_records' => $incomeRecords,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
                'filters' => [
                    'search' => $search,
                    'category' => $category
                ]
            ];

            return $this->render('admin/accounting/income', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Accounting Income error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load income records');
            return $this->redirect('admin/accounting');
        }
    }

    /**
     * Display expense records
     */
    public function expenses()
    {
        $this->requireAdmin();
        try {
            $search = $_GET['search'] ?? '';
            $category = $_GET['category'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $offset = ($page - 1) * $perPage;

            // Build query
            $sql = "SELECT * FROM expense_records WHERE 1=1";
            $params = [];

            // Apply filters
            if (!empty($search)) {
                $sql .= " AND (description LIKE ? OR amount LIKE ?)";
                $searchParam = '%' . $search . '%';
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            if (!empty($category)) {
                $sql .= " AND category = ?";
                $params[] = $category;
            }

            $sql .= " ORDER BY created_at DESC";

            // Count total
            $countSql = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = $countStmt->fetch()['total'];

            // Apply pagination
            $sql .= " LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $expenseRecords = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $data = [
                'page_title' => 'Expense Records - APS Dream Home',
                'active_page' => 'accounting',
                'expense_records' => $expenseRecords,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
                'filters' => [
                    'search' => $search,
                    'category' => $category
                ]
            ];

            return $this->render('admin/accounting/expenses', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Accounting Expenses error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load expense records');
            return $this->redirect('admin/accounting');
        }
    }

    /**
     * Add Income form (admin/accounting/add_income). The form and the
     * store-income endpoint existed for years but nothing rendered the
     * form and the INSERT omitted NOT-NULL columns (income_number,
     * payment_method, created_by) — wired together here.
     */
    public function createIncome()
    {
        $this->requireAdmin();
        try {
            $tid = $this->tenantId();
            $users = [];
            $projects = [];
            try {
                $stmt = $this->db->prepare("SELECT id, name FROM users WHERE role = 'customer' AND tenant_id = ? ORDER BY name");
                $stmt->execute([$tid]);
                $users = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
            }
            try {
                $stmt = $this->db->prepare("SELECT id, name AS pname FROM projects WHERE tenant_id = ? ORDER BY name");
                $stmt->execute([$tid]);
                $projects = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
            }

            return $this->render('admin/accounting/add_income', [
                'page_title' => 'Add Income - APS Dream Home',
                'active_page' => 'accounting',
                'users' => $users,
                'projects' => $projects,
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Accounting Create Income error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load income form');
            return $this->redirect('/admin/accounting');
        }
    }

    /**
     * Store a new income record
     */
    public function storeIncome()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $data = $_POST;

            // Validate required fields
            $required = ['amount', 'description', 'income_date', 'category'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    $this->setFlash('error', ucfirst(str_replace('_', ' ', $field)) . ' is required');
                    return $this->redirect('/admin/accounting/add-income');
                }
            }

            // Validate amount
            $amount = floatval($data['amount']);
            if ($amount <= 0) {
                $this->setFlash('error', 'Amount must be greater than 0');
                return $this->redirect('/admin/accounting/add-income');
            }

            // Validate date
            if (!strtotime($data['income_date'])) {
                $this->setFlash('error', 'Invalid income date format');
                return $this->redirect('/admin/accounting/add-income');
            }

            // income_records has NOT-NULL columns the old INSERT omitted
            // (income_number, payment_method, created_by) — every submit
            // died with 1364 under strict mode. Fill them all.
            $tid = $this->tenantId();
            $paymentMethod = in_array($data['payment_method'] ?? '', ['cash', 'bank_transfer', 'cheque', 'online', 'upi', 'card'], true)
                ? $data['payment_method'] : 'cash';
            $customerId = !empty($data['customer_id']) ? (int)$data['customer_id'] : null;
            $projectId = !empty($data['project_id']) ? (int)$data['project_id'] : null;
            if ($customerId !== null) {
                $chk = $this->db->prepare("SELECT 1 FROM users WHERE id = ? AND tenant_id = ?");
                $chk->execute([$customerId, $tid]);
                if (!$chk->fetchColumn()) {
                    $this->setFlash('error', 'Selected customer not found');
                    return $this->redirect('/admin/accounting/add-income');
                }
            }
            if ($projectId !== null) {
                $chk = $this->db->prepare("SELECT 1 FROM projects WHERE id = ? AND tenant_id = ?");
                $chk->execute([$projectId, $tid]);
                if (!$chk->fetchColumn()) {
                    $this->setFlash('error', 'Selected project not found');
                    return $this->redirect('/admin/accounting/add-income');
                }
            }
            $createdBy = (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
            $year = date('Y', strtotime($data['income_date']));
            $cntStmt = $this->db->prepare("SELECT COUNT(*) FROM income_records WHERE tenant_id = ? AND income_number LIKE ?");
            $cntStmt->execute([$tid, "INC-{$year}-%"]);
            $seq = ((int)$cntStmt->fetchColumn()) + 1;
            $incomeNumber = sprintf('INC-%s-%03d', $year, $seq);
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $chkNum = $this->db->prepare("SELECT 1 FROM income_records WHERE tenant_id = ? AND income_number = ?");
                $chkNum->execute([$tid, $incomeNumber]);
                if (!$chkNum->fetchColumn()) {
                    break;
                }
                $incomeNumber = sprintf('INC-%s-%03d', $year, ++$seq);
            }

            $sql = "INSERT INTO income_records
                    (tenant_id, income_number, amount, description, income_category, income_date, payment_method, customer_id, project_id, created_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $tid,
                $incomeNumber,
                $amount,
                CoreFunctionsServiceCustom::validateInput($data['description'], 'string'),
                CoreFunctionsServiceCustom::validateInput($data['category'], 'string'),
                $data['income_date'],
                $paymentMethod,
                $customerId,
                $projectId,
                $createdBy
            ]);

            if ($result) {
                $incomeId = $this->db->lastInsertId();

                // Log activity
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'income_recorded', [
                    'income_id' => $incomeId,
                    'amount' => $amount,
                    'category' => $data['category']
                ]);

                $this->setFlash('success', 'Income recorded successfully');
                return $this->redirect('/admin/accounting/income');
            }

            $this->setFlash('error', 'Failed to record income');
            return $this->redirect('/admin/accounting/add-income');
        } catch (\Throwable $e) {
            $this->loggingService->error("Store Income error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to record income');
            return $this->redirect('/admin/accounting/add-income');
        }
    }

    /**
     * Store a new expense record
     */
    public function storeExpense()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $data = $_POST;

            // Validate required fields
            $required = ['amount', 'description', 'expense_date', 'category'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return $this->jsonError(ucfirst(str_replace('_', ' ', $field)) . ' is required', 400);
                }
            }

            // Validate amount
            $amount = floatval($data['amount']);
            if ($amount <= 0) {
                return $this->jsonError('Amount must be greater than 0', 400);
            }

            // Validate date
            if (!strtotime($data['expense_date'])) {
                return $this->jsonError('Invalid expense date format', 400);
            }

            // Insert expense record
            $sql = "INSERT INTO expense_records 
                    (amount, description, category, created_at)
                    VALUES (?, ?, ?, NOW())";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $amount,
                CoreFunctionsServiceCustom::validateInput($data['description'], 'string'),
                CoreFunctionsServiceCustom::validateInput($data['category'], 'string')
            ]);

            if ($result) {
                $expenseId = $this->db->lastInsertId();

                // Log activity
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'expense_recorded', [
                    'expense_id' => $expenseId,
                    'amount' => $amount,
                    'category' => $data['category']
                ]);

                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Expense recorded successfully',
                    'expense_id' => $expenseId
                ]);
            }

            return $this->jsonError('Failed to record expense', 500);
        } catch (\Throwable $e) {
            $this->loggingService->error("Store Expense error: " . $e->getMessage());
            return $this->jsonError('Failed to record expense', 500);
        }
    }

    /**
     * Get accounting statistics
     */
    public function getStats()
    {
        $this->requireAdmin();
        try {
            $stats = [];

            // Total income and expenses
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM income_records";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stats['total_income'] = (float)($result['total'] ?? 0);

            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM expense_records";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            $stats['total_expenses'] = (float)($result['total'] ?? 0);

            $stats['net_profit'] = $stats['total_income'] - $stats['total_expenses'];

            // This month stats
            $thisMonth = date('Y-m-01');
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM income_records WHERE income_date >= ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$thisMonth]);
            $stats['this_month_income'] = (float)($stmt->fetch()['total'] ?? 0);

            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM expense_records WHERE created_at >= ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$thisMonth]);
            $stats['this_month_expenses'] = (float)($stmt->fetch()['total'] ?? 0);

            // Income by category
            $sql = "SELECT income_category AS category, COALESCE(SUM(amount), 0) as total FROM income_records GROUP BY income_category";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stats['income_by_category'] = $result ?: [];

            // Expenses by category
            $sql = "SELECT category, COALESCE(SUM(amount), 0) as total FROM expense_records GROUP BY category";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $stats['expenses_by_category'] = $result ?: [];

            return $this->jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Accounting Stats error: " . $e->getMessage());
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Failed to fetch stats'
            ], 500);
        }
    }

    /**
     * Export accounting data
     */
    public function export()
    {
        $this->requireAdmin();
        try {
            $type = $_GET['type'] ?? 'all';
            $format = $_GET['format'] ?? 'json';
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-d');

            $data = [];

            if ($type === 'all' || $type === 'income') {
                $sql = "SELECT * FROM income_records WHERE income_date BETWEEN ? AND ? ORDER BY income_date DESC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$startDate, $endDate]);
                $data['income'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            }

            if ($type === 'all' || $type === 'expenses') {
                $sql = "SELECT * FROM expense_records WHERE created_at BETWEEN ? AND ? ORDER BY created_at DESC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$startDate, $endDate]);
                $data['expenses'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            }

            if ($format === 'csv') {
                $filename = 'accounting_export_' . date('Y-m-d_H-i-s') . '.csv';

                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="' . $filename . '"');

                $output = fopen('php://output', 'w');

                // CSV header
                fputcsv($output, ['Type', 'Amount', 'Description', 'Category', 'Date', 'Created At']);

                // Income data
                if (isset($data['income'])) {
                    foreach ($data['income'] as $record) {
                        fputcsv($output, [
                            'Income',
                            $record['amount'],
                            $record['description'],
                            $record['income_category'] ?? $record['category'] ?? '',
                            $record['income_date'],
                            $record['created_at']
                        ]);
                    }
                }

                // Expense data
                if (isset($data['expenses'])) {
                    foreach ($data['expenses'] as $record) {
                        fputcsv($output, [
                            'Expense',
                            $record['amount'],
                            $record['description'],
                            $record['category'],
                            $record['created_at'],
                            $record['created_at']
                        ]);
                    }
                }

                fclose($output);
                exit;
            } else {
                return $this->jsonResponse([
                    'success' => true,
                    'data' => $data,
                    'exported_at' => date('Y-m-d H:i:s'),
                    'period' => [
                        'start_date' => $startDate,
                        'end_date' => $endDate
                    ]
                ]);
            }
        } catch (\Throwable $e) {
            $this->loggingService->error("Export Accounting error: " . $e->getMessage());
            return $this->jsonError('Failed to export accounting data', 500);
        }
    }
}
