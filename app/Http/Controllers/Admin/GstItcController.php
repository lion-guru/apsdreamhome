<?php

namespace App\Http\Controllers\Admin;

/**
 * GstItcController — GST invoice register + ITC summary (admin).
 *
 * Entry is manual (vendor invoices keyed by finance team); totals are
 * computed server-side from component taxes. ITC-eligible = total_tax of
 * validated invoices (cancelled excluded). GSTR-1/3B readiness is tracked
 * per invoice via status selects. No filing happens from here.
 */
class GstItcController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();

        $summary = $this->db->fetchOne(
            "SELECT COUNT(*) AS invoices,
                    COALESCE(SUM(taxable_value), 0) AS taxable,
                    COALESCE(SUM(total_tax), 0) AS total_tax,
                    COALESCE(SUM(CASE WHEN status = 'validated' THEN total_tax ELSE 0 END), 0) AS itc_eligible
             FROM gst_invoices WHERE tenant_id = ?",
            [$tid]
        ) ?: [];

        $monthly = $this->db->fetchAll(
            "SELECT DATE_FORMAT(invoice_date, '%Y-%m') AS month, COUNT(*) AS c,
                    COALESCE(SUM(total_tax), 0) AS tax,
                    COALESCE(SUM(CASE WHEN status = 'validated' THEN total_tax ELSE 0 END), 0) AS eligible
             FROM gst_invoices WHERE tenant_id = ?
             GROUP BY DATE_FORMAT(invoice_date, '%Y-%m')
             ORDER BY month DESC LIMIT 12",
            [$tid]
        ) ?: [];

        $invoices = $this->db->fetchAll(
            "SELECT id, invoice_number, invoice_date, invoice_type, supply_type, customer_name,
                    customer_gstin, taxable_value, total_tax, total_amount, status, gstr1_status, gstr3b_status
             FROM gst_invoices WHERE tenant_id = ?
             ORDER BY invoice_date DESC, id DESC LIMIT 50",
            [$tid]
        ) ?: [];

        return $this->render('admin/gst_itc/index', [
            'page_title' => 'GST ITC Tracker',
            'summary' => $summary,
            'monthly' => $monthly,
            'invoices' => $invoices,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $invoiceNumber = trim((string) ($_POST['invoice_number'] ?? ''));
        $invoiceDate = trim((string) ($_POST['invoice_date'] ?? ''));
        $taxable = max(0.0, (float) ($_POST['taxable_value'] ?? 0));
        $cgst = max(0.0, (float) ($_POST['cgst_amount'] ?? 0));
        $sgst = max(0.0, (float) ($_POST['sgst_amount'] ?? 0));
        $igst = max(0.0, (float) ($_POST['igst_amount'] ?? 0));
        $cess = max(0.0, (float) ($_POST['cess_amount'] ?? 0));
        $status = (string) ($_POST['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'validated', 'cancelled'], true)) {
            $status = 'draft';
        }
        $supplyType = (($_POST['supply_type'] ?? 'intra_state') === 'inter_state') ? 'inter_state' : 'intra_state';

        if ($invoiceNumber === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $invoiceDate) !== 1) {
            $this->setFlash('error', 'Invoice number and a valid date are required.');
            $this->redirect('/admin/gst-itc');
            return;
        }

        $dup = $this->db->fetchOne(
            "SELECT id FROM gst_invoices WHERE tenant_id = ? AND invoice_number = ? LIMIT 1",
            [$tid, $invoiceNumber]
        );
        if ($dup) {
            $this->setFlash('error', 'Invoice number already recorded for this tenant.');
            $this->redirect('/admin/gst-itc');
            return;
        }

        $totalTax = round($cgst + $sgst + $igst + $cess, 2);
        $this->db->insert('gst_invoices', [
            'tenant_id' => $tid,
            'invoice_number' => mb_substr($invoiceNumber, 0, 50),
            'invoice_date' => $invoiceDate,
            'invoice_type' => 'B2B',
            'supply_type' => $supplyType,
            'customer_gstin' => mb_substr(trim((string) ($_POST['customer_gstin'] ?? '')), 0, 15),
            'customer_name' => mb_substr(trim((string) ($_POST['customer_name'] ?? '')), 0, 200),
            'taxable_value' => $taxable,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => $igst,
            'cess_amount' => $cess,
            'total_tax' => $totalTax,
            'total_amount' => round($taxable + $totalTax, 2),
            'gstr1_status' => in_array(($_POST['gstr1_status'] ?? ''), ['not_filed', 'ready', 'filed', 'error'], true) ? $_POST['gstr1_status'] : 'not_filed',
            'gstr3b_status' => in_array(($_POST['gstr3b_status'] ?? ''), ['not_filed', 'ready', 'filed', 'error'], true) ? $_POST['gstr3b_status'] : 'not_filed',
            'status' => $status,
            'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 500),
            'created_by' => (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0),
        ]);

        $this->setFlash('success', 'Invoice recorded. Total tax ₹' . number_format($totalTax, 2));
        $this->redirect('/admin/gst-itc');
    }
}
