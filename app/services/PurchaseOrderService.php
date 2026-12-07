<?php

namespace App\Services;

use App\Traits\ServiceTenantTrait;
use Exception;

class PurchaseOrderService
{
    use ServiceTenantTrait;

    private $db;

    public function __construct()
    {
        $this->db = \App\Core\Database\Database::getInstance();
    }

    public function getAll(?string $status = null): array
    {
        $tid = $this->tenantId();
        $sql = "SELECT po.*, v.vendor_name as vendor_name, d.name as department_name
                FROM purchase_orders po
                LEFT JOIN vendors v ON v.id = po.vendor_id
                LEFT JOIN departments d ON d.id = po.department_id
                WHERE 1=1" . ($tid > 1 ? " AND po.tenant_id = ?" : "");
        $params = [];
        if ($tid > 1) $params[] = $tid;
        if ($status) { $sql .= " AND po.status = ?"; $params[] = $status; }
        $sql .= " ORDER BY po.created_at DESC";
        return $this->db->fetchAll($sql, $params) ?: [];
    }

    public function getById(int $id): ?array
    {
        $tid = $this->tenantId();
        $sql = "SELECT po.*, v.vendor_name as vendor_name, v.contact_person as vendor_contact_person, v.phone as vendor_phone, v.email as vendor_email
                FROM purchase_orders po
                LEFT JOIN vendors v ON v.id = po.vendor_id
                WHERE po.id = ?" . ($tid > 1 ? " AND po.tenant_id = ?" : "");
        $params = [$id];
        if ($tid > 1) $params[] = $tid;
        return $this->db->fetchOne($sql, $params) ?: null;
    }

    public function getItems(int $poId): array
    {
        $tid = $this->tenantId();
        $tenantJoin = $tid > 1 ? " JOIN purchase_orders po2 ON po2.id = poi.purchase_order_id AND po2.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid, $poId] : [$poId];
        return $this->db->fetchAll("SELECT poi.* FROM purchase_order_items poi{$tenantJoin} WHERE poi.purchase_order_id = ? ORDER BY poi.id", $params) ?: [];
    }

    /**
     * Canonical server-side totals from line items. Client-sent header
     * totals are ignored entirely (backlog R2-23 hardening): per line,
     * pre-tax = qty*price less line discount; tax on the discounted base;
     * header discount clamped to subtotal.
     *
     * @return array{subtotal:float,tax_amount:float,discount_amount:float,total_amount:float,lines:array<int,array<string,mixed>>}
     */
    public static function computeTotals(array $items, float $headerDiscount): array
    {
        $lines = [];
        $subtotal = 0.0;
        $taxTotal = 0.0;
        foreach ($items as $item) {
            if (!is_array($item) || trim((string) ($item['item_name'] ?? '')) === '') {
                continue;
            }
            $qty = max(0.0, (float) ($item['quantity'] ?? 1));
            $price = max(0.0, (float) ($item['unit_price'] ?? 0));
            $discPct = min(100.0, max(0.0, (float) ($item['discount_percent'] ?? 0)));
            $taxPct = max(0.0, (float) ($item['tax_percent'] ?? 0));
            $base = round($qty * $price, 2);
            $preTax = round($base - round($base * $discPct / 100, 2), 2);
            $taxAmt = round($preTax * $taxPct / 100, 2);
            $subtotal += $preTax;
            $taxTotal += $taxAmt;
            $lines[] = [
                'item_name' => mb_substr(trim((string) $item['item_name']), 0, 255),
                'item_description' => isset($item['item_description']) ? mb_substr((string) $item['item_description'], 0, 2000) : null,
                'unit' => mb_substr((string) ($item['unit'] ?? 'Nos'), 0, 50),
                'quantity' => $qty,
                'unit_price' => $price,
                'discount_percent' => $discPct,
                'tax_percent' => $taxPct,
                'line_total' => round($preTax + $taxAmt, 2),
            ];
        }
        $subtotal = round($subtotal, 2);
        $taxTotal = round($taxTotal, 2);
        $discount = round(min(max(0.0, $headerDiscount), $subtotal), 2);
        return [
            'subtotal' => $subtotal,
            'tax_amount' => $taxTotal,
            'discount_amount' => $discount,
            'total_amount' => round($subtotal + $taxTotal - $discount, 2),
            'lines' => $lines,
        ];
    }

    /**
     * Create a DRAFT purchase order. Totals are always server-computed from
     * line items (client-sent subtotal/tax/total ignored); the vendor
     * snapshot is read from the vendors row, never from POST. The creator
     * ($actorId) is recorded explicitly — no fabricated fallback actor.
     */
    public function create(array $data, int $actorId = 0): int
    {
        $tid = $this->tenantId();
        $actorId = $actorId > 0 ? $actorId : (int) ($_SESSION['user_id'] ?? 0);
        if ($actorId <= 0) {
            throw new Exception('Acting user could not be determined.');
        }
        $orderNumber = trim((string) ($data['order_number'] ?? ''));
        if ($orderNumber === '') {
            $orderNumber = 'PO-' . date('YmdHis');
        }
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $totals = self::computeTotals($items, (float) ($data['discount_amount'] ?? 0));
        if ($totals['lines'] === []) {
            throw new Exception('At least one line item is required.');
        }

        $vendorId = !empty($data['vendor_id']) ? (int) $data['vendor_id'] : null;
        $vendorSnapshot = ['vendor_name' => null, 'vendor_contact' => null, 'vendor_email' => null, 'vendor_address' => null];
        if ($vendorId !== null) {
            $vendorSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $vendorParams = [$vendorId];
            if ($tid > 1) {
                $vendorParams[] = $tid;
            }
            $vendor = $this->db->fetchOne("SELECT vendor_name, contact_person, email, address FROM vendors WHERE id = ? AND status = 'active'{$vendorSql} LIMIT 1", $vendorParams);
            if (!$vendor) {
                throw new Exception('Selected vendor is not active in this tenant.');
            }
            $vendorSnapshot = [
                'vendor_name' => $vendor['vendor_name'] ?? null,
                'vendor_contact' => $vendor['contact_person'] ?? null,
                'vendor_email' => $vendor['email'] ?? null,
                'vendor_address' => $vendor['address'] ?? null,
            ];
        }

        $this->db->beginTransaction();
        try {
            $insertData = [
                'tenant_id' => $tid,
                'vendor_id' => $vendorId,
                'order_number' => $orderNumber,
                'order_date' => $data['order_date'] ?? date('Y-m-d'),
                'expected_delivery' => $data['expected_delivery'] ?? null,
                'vendor_name' => $vendorSnapshot['vendor_name'],
                'vendor_contact' => $vendorSnapshot['vendor_contact'],
                'vendor_email' => $vendorSnapshot['vendor_email'],
                'vendor_address' => $vendorSnapshot['vendor_address'],
                'subtotal' => $totals['subtotal'],
                'tax_amount' => $totals['tax_amount'],
                'discount_amount' => $totals['discount_amount'],
                'total_amount' => $totals['total_amount'],
                'amount' => $totals['total_amount'],
                'notes' => $data['notes'] ?? null,
                'terms_conditions' => $data['terms_conditions'] ?? null,
                'delivery_location' => $data['delivery_location'] ?? null,
                'requested_by' => $actorId,
                'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
                'project_id' => !empty($data['project_id']) ? (int) $data['project_id'] : null,
                'colony_id' => !empty($data['colony_id']) ? (int) $data['colony_id'] : null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'payment_status' => 'unpaid',
                'paid_amount' => 0,
                'status' => 'draft',
            ];
            $this->db->insert('purchase_orders', $insertData);
            $poId = (int) $this->db->lastInsertId();

            foreach ($totals['lines'] as $line) {
                $this->db->insert('purchase_order_items', [
                    'tenant_id' => $tid,
                    'purchase_order_id' => $poId,
                    'item_name' => $line['item_name'],
                    'item_description' => $line['item_description'],
                    'unit' => $line['unit'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'],
                    'tax_percent' => $line['tax_percent'],
                    'line_total' => $line['line_total'],
                ]);
            }

            $this->recordTransition($poId, $tid, null, 'draft', 'create', $actorId, null, null);
            $this->db->commit();
            return $poId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function recordTransition(int $poId, int $tenantId, ?string $fromStatus, string $toStatus, string $action, int $actorId, ?string $actorRole, ?string $note): void
    {
        $this->db->insert('purchase_order_transitions', [
            'tenant_id' => $tenantId,
            'purchase_order_id' => $poId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action' => $action,
            'actor_id' => $actorId,
            'actor_role' => ($actorRole !== null && $actorRole !== '') ? $actorRole : null,
            'note' => ($note !== null && $note !== '') ? mb_substr($note, 0, 1000) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    public function update(int $id, array $data): bool
    {
        // Header edits only, and only before approval (amounts lock after).
        // 'status' is deliberately NOT updatable here — lifecycle goes
        // through transition(). Tenant predicate always applied.
        $tid = $this->tenantId();
        $po = $this->getById($id);
        if (!$po || !in_array((string) ($po['status'] ?? ''), ['draft', 'pending'], true)) {
            return false;
        }
        $allowed = ['vendor_id','order_date','expected_delivery','notes','terms_conditions','delivery_location','payment_terms','department_id','project_id','colony_id'];
        $updateData = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) $updateData[$f] = $data[$f];
        }
        if (isset($updateData['vendor_id'])) $updateData['vendor_id'] = !empty($updateData['vendor_id']) ? (int)$updateData['vendor_id'] : null;
        if (isset($updateData['department_id'])) $updateData['department_id'] = !empty($updateData['department_id']) ? (int)$updateData['department_id'] : null;
        if (isset($updateData['project_id'])) $updateData['project_id'] = !empty($updateData['project_id']) ? (int)$updateData['project_id'] : null;
        if (isset($updateData['colony_id'])) $updateData['colony_id'] = !empty($updateData['colony_id']) ? (int)$updateData['colony_id'] : null;
        if (empty($updateData)) return false;
        $rowTenant = (int) ($po['tenant_id'] ?? $tid);
        return $this->db->update('purchase_orders', $updateData, 'id = ? AND tenant_id = ?', [$id, $rowTenant]);
    }

    public function delete(int $id): bool
    {
        // Only unapproved rows may be deleted; audit trail goes with them
        // inside the same transaction (FK RESTRICT would otherwise block).
        $po = $this->getById($id);
        if (!$po || !in_array((string) ($po['status'] ?? ''), ['draft', 'pending', 'cancelled'], true)) {
            return false;
        }
        $rowTenant = (int) ($po['tenant_id'] ?? $this->tenantId());
        $this->db->beginTransaction();
        try {
            $this->db->delete('purchase_order_transitions', 'purchase_order_id = ? AND tenant_id = ?', [$id, $rowTenant]);
            $this->db->delete('purchase_order_items', 'purchase_order_id = ? AND tenant_id = ?', [$id, $rowTenant]);
            $this->db->delete('purchase_orders', 'id = ? AND tenant_id = ?', [$id, $rowTenant]);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Approver roles (disbursement CHECKER1 precedent; owner ratification pending). */
    private const APPROVER_ROLES = ['finance_manager', 'senior_accountant', 'accountant', 'finance_head', 'cfo', 'admin', 'super_admin'];

    /**
     * Lifecycle transitions with CAS + audit trail in one transaction.
     * Actions: approve | order | received | close | cancel | return_draft.
     * Maker != approver/canceller/returner; amounts lock after approval.
     *
     * @return array{success:bool,error?:string,status?:string}
     */
    public function transition(int $id, string $action, int $actorId, string $actorRole, string $note = ''): array
    {
        $po = $this->getById($id);
        if (!$po) {
            return ['success' => false, 'error' => 'Purchase order not found.'];
        }
        $rowTenant = (int) ($po['tenant_id'] ?? $this->tenantId());
        $from = (string) ($po['status'] ?? '');
        $map = [
            'approve' => ['from' => ['draft', 'pending'], 'to' => 'approved'],
            'order' => ['from' => ['approved'], 'to' => 'ordered'],
            'received' => ['from' => ['ordered'], 'to' => 'received'],
            'close' => ['from' => ['received'], 'to' => 'closed'],
            'cancel' => ['from' => ['draft', 'pending', 'approved', 'ordered'], 'to' => 'cancelled'],
            'return_draft' => ['from' => ['approved'], 'to' => 'draft'],
        ];
        if (!isset($map[$action])) {
            return ['success' => false, 'error' => 'Invalid action.'];
        }
        if (!in_array($from, $map[$action]['from'], true)) {
            return ['success' => false, 'error' => 'Cannot ' . $action . ' a purchase order in status "' . $from . '".'];
        }
        if ($actorId <= 0) {
            return ['success' => false, 'error' => 'Acting user could not be determined.'];
        }
        if (in_array($action, ['approve', 'cancel', 'return_draft'], true) && (int) ($po['requested_by'] ?? 0) === $actorId) {
            return ['success' => false, 'error' => 'Maker/checker segregation: the creator cannot perform this action.'];
        }
        if ($action === 'approve') {
            if (!in_array($actorRole, self::APPROVER_ROLES, true)) {
                return ['success' => false, 'error' => 'Role not allowed to approve purchase orders.'];
            }
            $itemCount = (int) ($this->db->fetchColumn("SELECT COUNT(*) FROM purchase_order_items WHERE purchase_order_id = ? AND tenant_id = ?", [$id, $rowTenant]) ?: 0);
            if ($itemCount < 1 || (float) ($po['total_amount'] ?? 0) <= 0) {
                return ['success' => false, 'error' => 'Purchase order needs at least one line item and a positive total before approval.'];
            }
            if (!empty($po['vendor_id'])) {
                $vendor = $this->db->fetchOne("SELECT id FROM vendors WHERE id = ? AND status = 'active' AND tenant_id = ? LIMIT 1", [(int) $po['vendor_id'], $rowTenant]);
                if (!$vendor) {
                    return ['success' => false, 'error' => 'Vendor is not active in this tenant.'];
                }
            }
        }
        if (in_array($action, ['cancel', 'return_draft'], true) && trim($note) === '') {
            return ['success' => false, 'error' => 'A note is required for this action.'];
        }

        $to = $map[$action]['to'];
        $extraSets = [];
        $extraParams = [];
        if ($action === 'approve') {
            $extraSets = ['approved_by = ?', 'approved_at = NOW()', 'approval_note = ?'];
            $extraParams = [$actorId, $note !== '' ? mb_substr($note, 0, 1000) : null];
        } elseif ($action === 'order') {
            $extraSets = ['ordered_by = ?', 'ordered_at = NOW()'];
            $extraParams = [$actorId];
        } elseif ($action === 'received') {
            $extraSets = ['received_by = ?', 'received_at = NOW()'];
            $extraParams = [$actorId];
        } elseif ($action === 'close') {
            $extraSets = ['closed_by = ?', 'closed_at = NOW()'];
            $extraParams = [$actorId];
        } elseif ($action === 'cancel') {
            $extraSets = ['cancel_reason = ?'];
            $extraParams = [mb_substr(trim($note), 0, 1000)];
        } elseif ($action === 'return_draft') {
            $extraSets = ['approved_by = NULL', 'approved_at = NULL', 'approval_note = ?'];
            $extraParams = [mb_substr(trim($note), 0, 1000)];
        }

        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $sets = array_merge(['status = ?'], $extraSets);
            $stmt = $pdo->prepare(
                "UPDATE purchase_orders SET " . implode(', ', $sets) . " WHERE id = ? AND tenant_id = ? AND status = ?"
            );
            $stmt->execute(array_merge([$to], $extraParams, [$id, $rowTenant, $from]));
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Purchase order changed concurrently — reload and retry.'];
            }
            $this->recordTransition($id, $rowTenant, $from, $to, $action, $actorId, $actorRole !== '' ? $actorRole : null, $note !== '' ? $note : null);
            $pdo->commit();
            return ['success' => true, 'status' => $to];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('PurchaseOrderService::transition failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Action failed. Please retry; if it persists, contact the finance desk.'];
        }
    }

    public function listTransitions(int $poId): array
    {
        $po = $this->getById($poId);
        if (!$po) {
            return [];
        }
        $rowTenant = (int) ($po['tenant_id'] ?? $this->tenantId());
        return $this->db->fetchAll(
            "SELECT * FROM purchase_order_transitions WHERE purchase_order_id = ? AND tenant_id = ? ORDER BY id ASC",
            [$poId, $rowTenant]
        ) ?: [];
    }

    public function receive(int $id, array $data): int
    {
        $tid = $this->tenantId();
        $po = $this->getById($id);
        if (!$po) throw new Exception('PO not found');

        $grnNumber = $data['grn_number'] ?? ('GRN-' . date('YmdHis'));
        $totalItems = 0;
        $totalQty = 0;
        $totalAmount = 0;

        $this->db->beginTransaction();
        try {
            $this->db->insert('grn_records', [
                'tenant_id' => $tid,
                'grn_number' => $grnNumber,
                'purchase_order_id' => $id,
                'received_by' => $_SESSION['user_id'] ?? 1,
                'received_at' => date('Y-m-d H:i:s'),
                'vendor_id' => $po['vendor_id'],
                'vendor_name' => $po['vendor_name'],
                'invoice_number' => $data['invoice_number'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? null,
                'transport_name' => $data['transport_name'] ?? null,
                'vehicle_number' => $data['vehicle_number'] ?? null,
                'driver_name' => $data['driver_name'] ?? null,
                'driver_phone' => $data['driver_phone'] ?? null,
                'challan_number' => $data['challan_number'] ?? null,
                'challan_date' => $data['challan_date'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'status' => $data['status'] ?? 'draft',
            ]);
            $grnId = (int)$this->db->lastInsertId();

            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (empty($item['po_item_id'])) continue;
                    $qty = (float)($item['accepted_qty'] ?? 0);
                    $this->db->execute(
                        "UPDATE purchase_order_items SET received_qty = received_qty + ?, accepted_qty = accepted_qty + ? WHERE id = ?",
                        [$qty, $qty, (int)$item['po_item_id']]
                    );
                    $totalItems++;
                    $totalQty += $qty;
                    $lineTotal = (float)($this->db->fetchOne("SELECT line_total, quantity FROM purchase_order_items WHERE id = ?", [(int)$item['po_item_id']])['line_total'] ?? 0);
                    $totalAmount += $lineTotal * ($qty / max(1, (float)$this->db->fetchOne("SELECT quantity FROM purchase_order_items WHERE id = ?", [(int)$item['po_item_id']])['quantity']));
                }
            }

            $this->db->update('grn_records', ['total_items' => $totalItems, 'total_quantity' => $totalQty, 'total_amount' => $totalAmount], 'id = ?', [$grnId]);

            $this->db->update('purchase_orders', [
                'status' => 'received',
                'received_by' => $_SESSION['user_id'] ?? 1,
                'received_at' => date('Y-m-d H:i:s'),
                'grn_number' => $grnNumber,
            ], 'id = ?', [$id]);

            $this->db->commit();
            return $grnId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getStats(): array
    {
        $tid = $this->tenantId();
        $tf = $tid > 1 ? " AND tenant_id = ?" : "";
        $tp = $tid > 1 ? [$tid] : [];
        return [
            'total' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM purchase_orders WHERE 1=1" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
            'draft' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM purchase_orders WHERE status='draft'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
            'pending' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM purchase_orders WHERE status='pending'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
            'ordered' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM purchase_orders WHERE status='ordered'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
            'closed' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM purchase_orders WHERE status='closed'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
            'approved' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM purchase_orders WHERE status='approved'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
            'received' => (int)$this->db->fetchColumn("SELECT COUNT(*) FROM purchase_orders WHERE status='received'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
            'total_value' => (float)$this->db->fetchColumn("SELECT COALESCE(SUM(total_amount),0) FROM purchase_orders WHERE status != 'cancelled'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp),
        ];
    }

    public function getVendors(): array
    {
        $tid = $this->tenantId();
        return $this->db->fetchAll("SELECT id, vendor_name, contact_person, phone, email FROM vendors WHERE status = 'active'" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY vendor_name", $tid > 1 ? [$tid] : []) ?: [];
    }

    public function getDepartments(): array
    {
        $tid = $this->tenantId();
        return $this->db->fetchAll("SELECT id, name FROM departments WHERE status = 'active'" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name", $tid > 1 ? [$tid] : []) ?: [];
    }

    public function getGrnRecords(int $poId): array
    {
        $po = $this->getById($poId);
        if (!$po) {
            return [];
        }
        $rowTenant = (int) ($po['tenant_id'] ?? $this->tenantId());
        return $this->db->fetchAll("SELECT * FROM grn_records WHERE purchase_order_id = ? AND tenant_id = ? ORDER BY created_at DESC", [$poId, $rowTenant]) ?: [];
    }
}