<?php

namespace App\Http\Controllers\Admin;

/**
 * RentalListingController — admin desk for rental listings + manual rent
 * register (Rental Mgmt v1).
 *
 * Desk approves/rejects owner-submitted listings and records rent payments
 * manually. Register only: no lease or tenancy agreement is generated in
 * this system (agreements stay offline/legal-gated).
 */
class RentalListingController extends AdminController
{
    private const STATUSES = ['pending', 'approved', 'rejected'];
    private const TRANSITIONS = [
        'pending' => ['pending', 'approved', 'rejected'],
        'approved' => ['approved', 'rejected'],
        'rejected' => ['rejected'],
    ];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND r.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT r.id, r.title, r.property_type, r.city, r.area_sqft, r.expected_rent,
                        r.description, r.status, r.admin_notes, r.created_at,
                        u.name AS owner_name, u.phone AS owner_phone
                 FROM rental_listings r
                 LEFT JOIN users u ON u.id = r.owner_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'approved' THEN 1 ELSE 2 END,
                          r.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];

            $rows = $this->attachPayments($rows, $tid);
        } catch (\Throwable $e) {
            error_log('RentalListingController::index: ' . $e->getMessage());
        }

        return $this->render('admin/rental_listings/index', [
            'page_title' => 'Rental Listings',
            'rows' => $rows,
        ]);
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $this->setFlash('error', 'Invalid status.');
            $this->redirect('/admin/rental-listings');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status FROM rental_listings WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect('/admin/rental-listings');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' listing to ' . $status . '.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $stmt = $this->db->execute(
            "UPDATE rental_listings SET status = ?, admin_notes = ? WHERE id = ? AND tenant_id = ? AND status = ?",
            [$status, $adminNotes !== '' ? $adminNotes : null, (int) $id, $tid, $fromStatus]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Listing changed concurrently — reload and retry.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $this->setFlash('success', 'Rental listing updated.');
        $this->redirect('/admin/rental-listings');
    }

    public function payments($listingId)
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();

        $listing = null;
        $payments = [];
        try {
            $listing = $this->db->fetchOne(
                "SELECT r.id, r.title, r.property_type, r.city, r.area_sqft, r.expected_rent,
                        r.description, r.status, r.admin_notes, r.created_at,
                        u.name AS owner_name, u.phone AS owner_phone
                 FROM rental_listings r
                 LEFT JOIN users u ON u.id = r.owner_id
                 WHERE r.id = ? AND r.tenant_id = ? LIMIT 1",
                [(int) $listingId, $tid]
            );
            if ($listing) {
                $payments = $this->db->fetchAll(
                    "SELECT p.id, p.listing_id, p.customer_id, p.period_label, p.amount, p.paid_date, p.mode, p.notes, p.created_at,
                            cu.name AS customer_name
                     FROM rental_payments p
                     LEFT JOIN users cu ON cu.id = p.customer_id
                     WHERE p.listing_id = ? AND p.tenant_id = ?
                     ORDER BY p.paid_date DESC, p.id DESC",
                    [(int) $listingId, $tid]
                ) ?: [];
            }
        } catch (\Throwable $e) {
            error_log('RentalListingController::payments: ' . $e->getMessage());
        }

        if (!$listing) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $listing['payments'] = $payments;

        return $this->render('admin/rental_listings/index', [
            'page_title' => 'Rental Listing Payments',
            'rows' => [$listing],
        ]);
    }

    public function recordPayment($listingId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $listing = $this->db->fetchOne(
            "SELECT id, owner_id FROM rental_listings WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $listingId, $tid]
        );
        if (!$listing) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $customerRaw = trim((string) ($_POST['customer_id'] ?? ''));
        $customerId = (int) $listing['owner_id'];
        if ($customerRaw !== '') {
            $customerParsed = filter_var($customerRaw, FILTER_VALIDATE_INT);
            if ($customerParsed === false || (int) $customerParsed <= 0) {
                $this->setFlash('error', 'Payer customer/user ID must be a valid user ID, or left blank to record against the listing owner.');
                $this->redirect('/admin/rental-listings');
                return;
            }
            $customerId = (int) $customerParsed;
        }

        $amountRaw = trim((string) ($_POST['amount'] ?? ''));
        if ($amountRaw === '' || !is_numeric($amountRaw)) {
            $this->setFlash('error', 'Please enter a valid payment amount.');
            $this->redirect('/admin/rental-listings');
            return;
        }
        $amount = (float) $amountRaw;
        if (!is_finite($amount) || $amount <= 0 || $amount > 10000000) {
            $this->setFlash('error', 'Amount must be greater than 0 and up to ₹1 crore.');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $paidDate = trim((string) ($_POST['paid_date'] ?? ''));
        $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $paidDate);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $paidDate) {
            $this->setFlash('error', 'Please choose a valid paid date (Y-m-d).');
            $this->redirect('/admin/rental-listings');
            return;
        }

        $periodLabel = mb_substr(trim((string) ($_POST['period_label'] ?? '')), 0, 30);
        if ($periodLabel === '') {
            $periodLabel = substr($paidDate, 0, 7);
        }
        $mode = mb_substr(trim((string) ($_POST['mode'] ?? '')), 0, 30);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 1000);
        $recordedBy = $this->getUserId();

        try {
            $this->db->insert('rental_payments', [
                'tenant_id' => $tid,
                'listing_id' => (int) $listingId,
                'customer_id' => $customerId,
                'period_label' => $periodLabel,
                'amount' => round($amount, 2),
                'paid_date' => $paidDate,
                'mode' => $mode !== '' ? $mode : null,
                'recorded_by' => $recordedBy > 0 ? $recordedBy : null,
                'notes' => $notes !== '' ? $notes : null,
            ]);
            $this->setFlash('success', 'Rent payment recorded in the manual register. This entry does not create a lease or tenancy agreement.');
        } catch (\Throwable $e) {
            error_log('RentalListingController::recordPayment: ' . $e->getMessage());
            $this->setFlash('error', 'Could not record the payment. Please try again.');
        }
        $this->redirect('/admin/rental-listings');
    }

    /**
     * Attach each listing's recorded payments (grouped by listing_id).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function attachPayments(array $rows, int $tid): array
    {
        foreach ($rows as &$row) {
            $row['payments'] = [];
        }
        unset($row);

        if (empty($rows)) {
            return $rows;
        }

        $ids = array_map(static fn ($row): int => (int) $row['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $tidSql = $tid > 1 ? ' AND p.tenant_id = ?' : '';
        $params = array_merge($ids, $tid > 1 ? [$tid] : []);

        $payments = $this->db->fetchAll(
            "SELECT p.id, p.listing_id, p.customer_id, p.period_label, p.amount, p.paid_date, p.mode, p.notes, p.created_at,
                    cu.name AS customer_name
             FROM rental_payments p
             LEFT JOIN users cu ON cu.id = p.customer_id
             WHERE p.listing_id IN ({$placeholders}){$tidSql}
             ORDER BY p.paid_date DESC, p.id DESC",
            $params
        ) ?: [];

        $byListing = [];
        foreach ($payments as $payment) {
            $byListing[(int) $payment['listing_id']][] = $payment;
        }
        foreach ($rows as &$row) {
            $row['payments'] = $byListing[(int) $row['id']] ?? [];
        }
        unset($row);

        return $rows;
    }
}
