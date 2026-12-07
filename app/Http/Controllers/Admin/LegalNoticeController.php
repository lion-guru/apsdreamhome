<?php

namespace App\Http\Controllers\Admin;

/**
 * LegalNoticeController — template-based legal notice drafts (admin).
 *
 * Generates a notice letter from live booking data (EMI outstanding /
 * paid-to-date / possession delay days) and optionally saves it to
 * legal_documents. Dispatch (post/email) is manual outside this panel;
 * the saved record states that explicitly. No notice is auto-sent.
 */
class LegalNoticeController extends AdminController
{
    private const TYPES = [
        'emi_default' => 'EMI Default Notice',
        'cancellation' => 'Booking Cancellation Notice',
        'possession_delay' => 'Possession Delay Notice',
    ];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pb.customer_id, u.name AS customer_name, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN users u ON u.id = pb.customer_id
             LEFT JOIN colonies c ON c.id = pb.colony_id
             WHERE pb.deleted_at IS NULL{$tidSql}
             ORDER BY pb.created_at DESC LIMIT 100",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $letter = null;
        $bookingId = (int) ($_GET['booking_id'] ?? 0);
        $type = (string) ($_GET['notice_type'] ?? '');
        if ($bookingId > 0 && isset(self::TYPES[$type])) {
            $booking = $this->bookingRow($bookingId, $tid);
            if ($booking) {
                $letter = $this->compose($booking, $type, $tid);
            }
        }

        return $this->render('admin/legal/notices', [
            'page_title' => 'Legal Notice Generator',
            'bookings' => $bookings,
            'types' => self::TYPES,
            'letter' => $letter,
            'notice_type' => $type,
        ]);
    }

    public function generate()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $type = (string) ($_POST['notice_type'] ?? '');

        $booking = ($bookingId > 0 && isset(self::TYPES[$type])) ? $this->bookingRow($bookingId, $tid) : null;
        if (!$booking) {
            $this->setFlash('error', 'Select a valid booking and notice type.');
            $this->redirect('/admin/legal-notices');
            return;
        }

        $letter = $this->compose($booking, $type, $tid);
        $this->db->insert('legal_documents', [
            'tenant_id' => $tid,
            'title' => 'Legal Notice — ' . self::TYPES[$type] . ' — Booking ' . ($booking['booking_number'] ?? $bookingId),
            'customer_id' => (int) ($booking['customer_id'] ?? 0),
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'content' => $letter,
            'summary' => self::TYPES[$type] . ' (generated draft; dispatch via registered post/email is manual)',
            'category' => 'legal_notice',
            'document_type' => 'legal_notice',
            'status' => 'active',
            'created_by' => (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0),
            'published_at' => date('Y-m-d H:i:s'),
        ]);

        $this->setFlash('success', 'Notice saved to legal documents (dispatch is manual — nothing was sent).');
        $this->redirect('/admin/legal-notices');
    }

    private function bookingRow(int $bookingId, int $tid): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT pb.id, pb.booking_number, pb.customer_id, pb.colony_id, pb.plot_id,
                    u.name AS customer_name, u.email AS customer_email, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN users u ON u.id = pb.customer_id
             LEFT JOIN colonies c ON c.id = pb.colony_id
             WHERE pb.id = ? AND pb.deleted_at IS NULL" . ($tid > 1 ? " AND pb.tenant_id = ?" : "") . " LIMIT 1",
            $tid > 1 ? [$bookingId, $tid] : [$bookingId]
        );
        return $row ?: null;
    }

    private function compose(array $booking, string $type, int $tid): string
    {
        $lines = [];
        $lines[] = 'LEGAL NOTICE — ' . strtoupper(self::TYPES[$type]);
        $lines[] = 'Date: ' . date('d-m-Y');
        $lines[] = '';
        $lines[] = 'To,';
        $lines[] = (string) ($booking['customer_name'] ?? 'Customer');
        if (!empty($booking['customer_email'])) {
            $lines[] = (string) $booking['customer_email'];
        }
        $lines[] = '';
        $lines[] = 'Subject: ' . self::TYPES[$type] . ' — Booking ' . (string) ($booking['booking_number'] ?? '') . ' (' . (string) ($booking['colony_name'] ?? '') . ')';
        $lines[] = '';

        if ($type === 'emi_default') {
            $agg = $this->db->fetchOne(
                "SELECT COALESCE(SUM(amount - paid_amount), 0) AS outstanding,
                        COALESCE(SUM(paid_amount), 0) AS paid_total,
                        SUM(CASE WHEN due_date < CURDATE() AND paid_amount < amount AND status NOT IN ('paid','cancelled') THEN 1 ELSE 0 END) AS overdue_count
                 FROM booking_payment_schedules WHERE booking_id = ?",
                [(int) $booking['id']]
            ) ?: [];
            $lines[] = 'Dear Customer,';
            $lines[] = 'Our records show ' . (int) ($agg['overdue_count'] ?? 0) . ' overdue installment(s) on the above booking, with ₹' . number_format((float) ($agg['outstanding'] ?? 0)) . ' outstanding (paid so far ₹' . number_format((float) ($agg['paid_total'] ?? 0)) . ').';
            $lines[] = 'You are requested to clear the outstanding dues within 15 days of this notice to avoid further action as per the booking agreement.';
        } elseif ($type === 'cancellation') {
            $agg = $this->db->fetchOne(
                "SELECT COALESCE(SUM(paid_amount), 0) AS paid_total FROM booking_payment_schedules WHERE booking_id = ?",
                [(int) $booking['id']]
            ) ?: [];
            $lines[] = 'Dear Customer,';
            $lines[] = 'This notice concerns cancellation of the above booking. Amount paid to date as per records: ₹' . number_format((float) ($agg['paid_total'] ?? 0)) . '.';
            $lines[] = 'Cancellation charges and refund, if any, will be computed strictly as per the booking agreement and communicated separately upon assessment.';
        } else {
            $project = $this->db->fetchOne(
                "SELECT possession_date FROM projects WHERE colony_id = ? ORDER BY possession_date ASC LIMIT 1",
                [(int) ($booking['colony_id'] ?? 0)]
            );
            $possession = $project['possession_date'] ?? null;
            $lines[] = 'Dear Customer,';
            if ($possession) {
                $days = max(0, (int) ((strtotime(date('Y-m-d')) - strtotime((string) $possession)) / 86400));
                $lines[] = 'The committed possession date for this project was ' . $possession . ', which has passed by ' . $days . ' day(s). We regret the delay and will update you on the revised timeline at the earliest.';
            } else {
                $lines[] = 'We are writing to update you on the possession timeline for the above booking. A revised schedule will be communicated shortly.';
            }
        }

        $lines[] = '';
        $lines[] = 'This is a system-generated draft saved for dispatch approval. Dispatch via registered post/email is manual.';
        $lines[] = 'APS Dream Home';
        return implode("\n", $lines);
    }
}
