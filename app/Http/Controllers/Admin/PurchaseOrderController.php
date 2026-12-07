<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\PurchaseOrderService;
use Exception;

class PurchaseOrderController extends AdminController
{
    protected $poService;

    public function __construct()
    {
        parent::__construct();
        $this->poService = new PurchaseOrderService();
    }

    /** JSON-style CSRF guard (same pattern as RAG upload). */
    private function csrfGuard(): bool
    {
        try {
            $this->validateCsrfOrFail();
            return true;
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'CSRF failed'], 419);
            return false;
        }
    }

    /** @return array{0:int,1:string} */
    private function actor(): array
    {
        return [$this->getUserId(), $this->getUserRole()];
    }

    /**
     * Shared lifecycle action runner. AJAX callers get JSON; plain browser
     * form posts get flash + redirect back to the PO page (show.php forms
     * are plain POSTs).
     */
    private function runTransition($id, string $action, string $noteField = 'note')
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request', 400);
        if (!$this->csrfGuard()) return;
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
        try {
            [$actorId, $actorRole] = $this->actor();
            $note = trim((string) ($_POST[$noteField] ?? ($_POST['note'] ?? '')));
            $result = $this->poService->transition((int) $id, $action, $actorId, $actorRole, $note);
            if (empty($result['success'])) {
                if (!$isAjax) {
                    $this->setFlash('error', (string) ($result['error'] ?? 'Action failed.'));
                    $this->redirect('/admin/purchase-orders/' . (int) $id);
                    return;
                }
                return $this->jsonError((string) ($result['error'] ?? 'Action failed.'), 400);
            }
            if (!$isAjax) {
                $this->setFlash('success', 'Purchase order updated: now ' . (string) ($result['status'] ?? $action) . '.');
                $this->redirect('/admin/purchase-orders/' . (int) $id);
                return;
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Purchase order ' . $action . 'd', 'status' => $result['status'] ?? null]);
        } catch (\Throwable $e) {
            if (!$isAjax) {
                $this->setFlash('error', 'Action failed. Please retry.');
                $this->redirect('/admin/purchase-orders/' . (int) $id);
                return;
            }
            return $this->jsonError('Action failed. Please retry.', 500);
        }
    }

    public function index()
    {
        $this->requireAdmin();
        try {
            $status = $_GET['status'] ?? '';
            $orders = $this->poService->getAll($status ?: null);
            $stats = $this->poService->getStats();
            return $this->render('admin/purchase_orders/index', [
                'page_title' => 'Purchase Orders - APS Dream Home',
                'active_page' => 'purchase_orders',
                'orders' => $orders,
                'stats' => $stats,
                'filters' => ['status' => $status],
                'statuses' => ['draft','pending','approved','ordered','received','closed','cancelled'],
            ]);
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to load POs: ' . $e->getMessage());
            return $this->redirect('/admin/accounting');
        }
    }

    public function create()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $colonies = [];
        $projects = [];
        try {
            $colonies = $this->db->fetchAll(
                "SELECT id, name FROM colonies WHERE deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
            $projects = $this->db->fetchAll(
                "SELECT id, name FROM projects" . ($tid > 1 ? " WHERE tenant_id = ?" : "") . " ORDER BY name LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('PurchaseOrderController::create lists: ' . $e->getMessage());
        }
        return $this->render('admin/purchase_orders/create', [
            'page_title' => 'Create Purchase Order',
            'active_page' => 'purchase_orders',
            'vendors' => $this->poService->getVendors(),
            'departments' => $this->poService->getDepartments(),
            'colonies' => $colonies,
            'projects' => $projects,
            'today' => date('Y-m-d'),
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request', 400);
        if (!$this->csrfGuard()) return;
        try {
            $required = ['vendor_id','order_date'];
            foreach ($required as $f) {
                if (empty($_POST[$f])) return $this->jsonError(ucfirst($f) . ' is required', 400);
            }
            [$actorId] = $this->actor();
            $id = $this->poService->create($_POST, $actorId);
            $this->logActivity('po_created', ['po_id' => $id, 'number' => $_POST['order_number'] ?? '']);
            return $this->jsonResponse(['success'=>true,'message'=>'PO created','po_id'=>$id,'redirect'=>BASE_URL.'/admin/purchase-orders']);
        } catch (\Throwable $e) {
            return $this->jsonError('Failed: '.$e->getMessage(), 500);
        }
    }

    public function show($id)
    {
        $this->requireAdmin();
        try {
            $order = $this->poService->getById((int)$id);
            if (!$order) { $this->setFlash('error','PO not found'); return $this->redirect('/admin/purchase-orders'); }
            $items = $this->poService->getItems((int)$id);
            $grnRecords = $this->poService->getGrnRecords((int)$id);
            return $this->render('admin/purchase_orders/show', [
                'page_title' => 'PO: '.$order['order_number'],
                'active_page' => 'purchase_orders',
                'order' => $order,
                'items' => $items,
                'grnRecords' => $grnRecords,
                'transitions' => $this->poService->listTransitions((int)$id),
            ]);
        } catch (\Throwable $e) {
            $this->setFlash('error','Failed: '.$e->getMessage());
            return $this->redirect('/admin/purchase-orders');
        }
    }

    public function approve($id)
    {
        return $this->runTransition($id, 'approve');
    }

    public function order($id)
    {
        return $this->runTransition($id, 'order');
    }

    /** Status-only received marking (distinct from the legacy GRN receive() flow below). */
    public function received($id)
    {
        return $this->runTransition($id, 'received');
    }

    public function close($id)
    {
        return $this->runTransition($id, 'close');
    }

    public function returnDraft($id)
    {
        return $this->runTransition($id, 'return_draft');
    }

    public function cancel($id)
    {
        return $this->runTransition($id, 'cancel', 'cancel_reason');
    }

    public function receive($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request', 400);
        if (!$this->csrfGuard()) return;
        try {
            $grnId = $this->poService->receive((int)$id, $_POST);
            return $this->jsonResponse(['success'=>true,'message'=>'GRN created','grn_id'=>$grnId]);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function delete($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request', 400);
        if (!$this->csrfGuard()) return;
        try {
            if (!$this->poService->delete((int)$id)) {
                return $this->jsonError('Only draft, pending or cancelled purchase orders can be deleted.', 400);
            }
            return $this->jsonResponse(['success'=>true,'message'=>'PO deleted']);
        } catch (\Throwable $e) {
            return $this->jsonError('Delete failed. Please retry.', 500);
        }
    }
}