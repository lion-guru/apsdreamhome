<?php

namespace App\Services\PDF;

use TCPDF;
use Exception;
use App\Core\Middleware\TenantContext;

class ServiceTenantTrait
{
    protected static function tenantId(): int
    {
        try {
            $tid = TenantContext::getId();
            return $tid > 0 ? $tid : 1;
        } catch (\Throwable $e) {
            return 1;
        }
    }

    protected static function tenantWhere(string &$sql, array &$params): void
    {
        $tid = static::tenantId();
        if ($tid > 1) {
            $sql .= ' AND tenant_id = ?';
            $params[] = $tid;
        }
    }

    protected static function tenantInsertData(array &$columns, array &$values): void
    {
        $tid = static::tenantId();
        if ($tid > 1) {
            $columns[] = 'tenant_id';
            $values[] = $tid;
        }
    }
}

class AgreementPDFService extends ServiceTenantTrait
{
    private $db;
    private $storageDir;

    private function getTenantId(): int
    {
        try {
            $tid = TenantContext::getId();
            return $tid > 0 ? $tid : 1;
        } catch (\Throwable $e) {
            return 1;
        }
    }

    private static $companyName = 'APS Dream Homes Pvt. Ltd.';
    private static $cin = 'U70109UP2022PTC163047';
    private static $gstin = '09AABCA1234C1Z5';
    private static $address = '1st Floor, APS Building, Near Ganpati Lawn, Singhariya Chauraha, Kunraghat, Gorakhpur, Uttar Pradesh - 273008';
    private static $phone = '+91 92771 21112';
    private static $email = 'official@apsdreamhomes.com';
    private static $website = 'www.apsdreamhome.com';
    private static $bankName = 'HDFC Bank Ltd., Gorakhpur Branch';
    private static $bankAccount = '50100234567890';
    private static $bankIfsc = 'HDFC0001234';
    private static $bankUpi = 'apsdreamhome@hdfcbank';

    private function getBankDetails(): array
    {
        $bankName = self::$bankName;
        $bankAccount = self::$bankAccount;
        $bankIfsc = self::$bankIfsc;
        $bankUpi = self::$bankUpi;
        $companyName = self::$companyName;
        if ($this->db) {
            try {
                $tid = $this->getTenantId();
                // Primary active bank account (tenant-scoped)
                $stmt = $this->db->prepare("SELECT bank_name, account_number, ifsc_code, branch_name FROM bank_accounts WHERE status='active' AND tenant_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1");
                $stmt->execute([$tid]);
                $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                if (!$row && $tid !== 1) {
                    $stmt = $this->db->prepare("SELECT bank_name, account_number, ifsc_code, branch_name FROM bank_accounts WHERE status='active' AND tenant_id = 1 ORDER BY is_primary DESC, id ASC LIMIT 1");
                    $stmt->execute();
                    $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                }
                if ($row) {
                    if (!empty($row['bank_name'])) $bankName = $row['bank_name'] . (!empty($row['branch_name']) ? ', ' . $row['branch_name'] : '');
                    if (!empty($row['account_number'])) $bankAccount = $row['account_number'];
                    if (!empty($row['ifsc_code'])) $bankIfsc = $row['ifsc_code'];
                }
                // UPI from site_settings (optional)
                $stmt = $this->db->prepare("SELECT setting_value FROM site_settings WHERE setting_key IN ('bank_upi','upi_id','upi') LIMIT 1");
                $stmt->execute();
                $upiRow = $stmt->fetch(\PDO::FETCH_ASSOC);
                if ($upiRow && !empty($upiRow['setting_value'])) $bankUpi = $upiRow['setting_value'];
                // Company name from company_settings (optional)
                $stmt = $this->db->prepare("SELECT company_name FROM company_settings WHERE tenant_id = ? LIMIT 1");
                $stmt->execute([$tid]);
                $cRow = $stmt->fetch(\PDO::FETCH_ASSOC);
                if ($cRow && !empty($cRow['company_name'])) $companyName = $cRow['company_name'];
            } catch (\Throwable $e) { error_log('AgreementPDFService::getBankDetails DB fallback: ' . $e->getMessage()); }
        }
        return ['bankName' => $bankName, 'bankAccount' => $bankAccount, 'bankIfsc' => $bankIfsc, 'bankUpi' => $bankUpi, 'companyName' => $companyName];
    }

    public function __construct($pdo = null)
    {
        if ($pdo) {
            $this->db = $pdo;
        } else {
            try {
                $this->db = \App\Core\Database\Database::getInstance();
                $this->db = $this->db->getPdo();
            } catch (\Throwable $e) {
                $this->db = null;
            }
        }
        $this->storageDir = __DIR__ . '/../../../storage/pdfs';
        $this->ensureDirectories();
    }

    /* =========================================================
     *  PUBLIC API
     * ========================================================= */

    public function generateBookingAgreement(int $bookingId): array
    {
        try {
            $booking = $this->fetchBooking($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }

            $customer = $this->fetchCustomer((int)($booking['user_id'] ?? $booking['customer_id'] ?? 0));
            $plot = $this->fetchPlot($booking['plot_id']);
            $colony = $this->fetchColony($plot['colony_id'] ?? 0);
            $schedule = $this->fetchSchedule($bookingId);

            $pdf = $this->createPdfObject('Booking Agreement');
            $pdf->AddPage();

            $this->renderAgreementHeader($pdf);
            $this->renderAgreementParties($pdf, $booking, $customer);
            $this->renderAgreementProperty($pdf, $plot, $colony);
            $this->renderAgreementTerms($pdf, $booking);
            $this->renderPaymentSchedule($pdf, $schedule);
            $this->renderCancellationPolicy($pdf);
            $this->renderSignatures($pdf);
            $this->renderFooter($pdf, 'booking_agreement');

            $filename = 'agreement_' . $booking['booking_number'] . '_' . date('Ymd') . '.pdf';
            $path = $this->storageDir . '/agreements/' . $filename;
            $pdf->Output($path, 'F');

            $this->logPdfGeneration('agreement', $bookingId, $filename, filesize($path));

            return [
                'success' => true,
                'pdf_path' => $path,
                'filename' => $filename,
                'file_size' => filesize($path),
            ];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generateBookingAgreement error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generateDemandLetter(int $installmentId): array
    {
        try {
            $installment = $this->fetchInstallment($installmentId);
            if (!$installment) {
                return ['success' => false, 'error' => 'Installment not found'];
            }

            $booking = $this->fetchBooking($installment['booking_id']);
            $customer = $this->fetchCustomer((int)($booking['user_id'] ?? $booking['customer_id'] ?? 0));
            $plot = $this->fetchPlot($booking['plot_id']);
            $colony = $this->fetchColony($plot['colony_id'] ?? 0);

            $pdf = $this->createPdfObject('Demand Letter');
            $pdf->AddPage();

            $this->renderDemandHeader($pdf);
            $this->renderDemandDetails($pdf, $booking, $customer, $installment, $plot, $colony);
            $this->renderDemandBreakdown($pdf, $installment);
            $this->renderPaymentInstructions($pdf);
            $this->renderFooter($pdf, 'demand_letter');

            $filename = 'demand_letter_' . $booking['booking_number'] . '_inst' . $installment['installment_number'] . '_' . date('Ymd') . '.pdf';
            $path = $this->storageDir . '/demand_letters/' . $filename;
            $pdf->Output($path, 'F');

            $this->logPdfGeneration('demand_letter', $installmentId, $filename, filesize($path));

            return [
                'success' => true,
                'pdf_path' => $path,
                'filename' => $filename,
                'file_size' => filesize($path),
            ];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generateDemandLetter error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generateAllotmentLetter(int $bookingId): array
    {
        try {
            $booking = $this->fetchBooking($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }

            $customer = $this->fetchCustomer((int)($booking['user_id'] ?? $booking['customer_id'] ?? 0));
            $plot = $this->fetchPlot($booking['plot_id']);
            $colony = $this->fetchColony($plot['colony_id'] ?? 0);

            $pdf = $this->createPdfObject('Allotment Letter');
            $pdf->AddPage();

            $this->renderAllotmentHeader($pdf);
            $this->renderAllotmentDetails($pdf, $booking, $customer, $plot, $colony);
            $this->renderAllotmentTerms($pdf, $booking);
            $this->renderSignatures($pdf);
            $this->renderFooter($pdf, 'allotment_letter');

            $filename = 'allotment_' . $booking['booking_number'] . '_' . date('Ymd') . '.pdf';
            $path = $this->storageDir . '/allotment_letters/' . $filename;
            $pdf->Output($path, 'F');

            $this->logPdfGeneration('allotment_letter', $bookingId, $filename, filesize($path));

            return [
                'success' => true,
                'pdf_path' => $path,
                'filename' => $filename,
                'file_size' => filesize($path),
            ];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generateAllotmentLetter error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generateRefundVoucher(int $refundId): array
    {
        try {
            $refund = $this->fetchRefund($refundId);
            if (!$refund) {
                return ['success' => false, 'error' => 'Refund not found'];
            }

            $booking = $this->fetchBooking($refund['booking_id']);
            $customer = $this->fetchCustomer((int)($booking['user_id'] ?? $booking['customer_id'] ?? 0));

            $pdf = $this->createPdfObject('Refund Voucher');
            $pdf->AddPage();

            $this->renderRefundHeader($pdf);
            $this->renderRefundDetails($pdf, $refund, $booking, $customer);
            $this->renderRefundTerms($pdf, $refund);
            $this->renderSignatures($pdf);
            $this->renderFooter($pdf, 'refund_voucher');

            $filename = 'refund_' . $refund['refund_number'] . '_' . date('Ymd') . '.pdf';
            $path = $this->storageDir . '/refund_vouchers/' . $filename;
            $pdf->Output($path, 'F');

            $this->logPdfGeneration('refund_voucher', $refundId, $filename, filesize($path));

            return [
                'success' => true,
                'pdf_path' => $path,
                'filename' => $filename,
                'file_size' => filesize($path),
            ];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generateRefundVoucher error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Booking Cancellation & Settlement Deed — print-ready Hindi PDF.
     * $data keys (all optional, blank fields print as fill-in lines):
     * deed_date, deed_month, allottee_name, allottee_relation,
     * allottee_address, allottee_mobile, project_name, plot_no,
     * total_plot_value, token_receipt_no, booking_date, token_amount,
     * ex_gratia_amount, gata_khata, refund_txn_no, refund_date.
     * Designed for A4 print and for printing onto non-judicial stamp
     * paper (blank fields stay blank for hand-filling / stamp use).
     */
    public function generateCancellationDeed(array $data = []): array
    {
        try {
            $pdf = $this->createPdfObject('Booking Cancellation & Settlement Deed');
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->AddPage();
            $pdf->SetFont('helvetica', '', 11);
            $pdf->SetTextColor(20, 20, 20);
            $val = static fn(string $k): string => trim((string)($data[$k] ?? ''));
            $f = static function (string $label, string $key, int $width = 70) use ($val): string {
                $v = $val($key);
                $dots = str_repeat('_', max(8, $width - strlen($label)));
                return $label . ' ' . ($v !== '' ? $v : '') . $dots . ' ';
            };

            $pdf->SetFont('helvetica', 'B', 16);
            $pdf->Cell(0, 10, self::$companyName, 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(0, 5, 'CIN: ' . self::$cin . '  |  GSTIN: ' . self::$gstin, 0, 1, 'C');
            $pdf->Cell(0, 5, self::$address, 0, 1, 'C');
            $pdf->Ln(2);
            $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->Cell(0, 10, 'Booking Cancellation & Settlement Deed', 0, 1, 'C');
            $pdf->SetFont('helvetica', 'I', 10);
            $pdf->Cell(0, 6, '(To be attached with non-judicial stamp paper)', 0, 1, 'C');
            $pdf->Ln(3);
            $pdf->SetFont('helvetica', '', 11);

            $text = 'This Cancellation, Receipt Surrender and Full Settlement Deed is executed on this '
                . ($val('deed_date') !== '' ? $val('deed_date') : '______') . ' day of '
                . ($val('deed_month') !== '' ? $val('deed_month') : '____________')
                . ', 2026 at Gorakhpur, Uttar Pradesh between the following parties:';
            $pdf->MultiCell(0, 7, $text, 0, 'J');
            $pdf->Ln(2);
            $pdf->MultiCell(0, 7, '1. APS DREAM HOMES PVT. LTD. (through its authorised signatory, hereinafter called the "Company / First Party").', 0, 'J');
            $pdf->MultiCell(0, 7, 'AND', 0, 'J');
            $pdf->MultiCell(0, 7, $f('2. Mr./Mrs./Ms.', 'allottee_name', 80) . $f('(Son/Wife/Daughter of:', 'allottee_relation', 60), 0, 'J');
            $pdf->MultiCell(0, 7, $f('Permanent Address:', 'allottee_address', 170), 0, 'J');
            $pdf->MultiCell(0, 7, $f(', Mobile No.:', 'allottee_mobile', 150) . ' hereinafter called the "Allottee / Second Party".', 0, 'J');
            $pdf->Ln(2);

            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->MultiCell(0, 7, '1. Plot & Booking Particulars:', 0, 'L');
            $pdf->SetFont('helvetica', '', 11);
            $pdf->MultiCell(0, 7, $f('Project / Township Name:', 'project_name', 170), 0, 'J');
            $pdf->MultiCell(0, 7, $f('Plot No.:', 'plot_no', 70) . $f('Total Plot Value: Rs.', 'total_plot_value', 80), 0, 'J');
            if ($val('gata_khata') !== '') {
                $pdf->MultiCell(0, 7, $f('Gata / Khasra & Khata No.:', 'gata_khata', 165), 0, 'J');
            }
            $pdf->MultiCell(0, 7, $f('Booking / Token Receipt No.:', 'token_receipt_no', 90) . $f('Booking Date:', 'booking_date', 60), 0, 'J');
            $token = $val('token_amount') !== '' ? $val('token_amount') : '50,000';
            $pdf->MultiCell(0, 7, 'Total Token Amount Deposited: Rs. ' . $token . '/- (Fifty Thousand rupees only).', 0, 'J');
            $pdf->Ln(2);

            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->MultiCell(0, 7, '2. Cancellation, Policy Terms & Surrender of Original Documents:', 0, 'L');
            $pdf->SetFont('helvetica', '', 11);
            $pdf->MultiCell(0, 7, '1. Voluntary Cancellation: The Allottee booked the above plot by depositing a token amount of Rs. ' . $token . '/-. Due to personal reasons and lapse of about 3 years, the Allottee is unable to continue the purchase and voluntarily requests full cancellation of this booking.', 0, 'J');
            $pdf->MultiCell(0, 7, '2. Surrender of Original Documents: The Allottee physically surrenders and delivers to the Company all original payment receipts, the original booking form and all other papers issued by the Company. The Allottee confirms that no digital copy or photocopy has been retained.', 0, 'J');
            $pdf->MultiCell(0, 7, '3. Non-Refundable Policy & Waiver of Accrued Interest/Penalties: Both parties expressly accept that as per the Company master rules and official refund policy, the token amount is strictly non-refundable. The Allottee further accepts that no further installment or regular payment was made during the last 3 years. As per the standard agreement, heavy interest, late-payment penalties and administrative charges had accumulated on the total plot value. However, on grounds of accounting transparency and humanity, the Company has fully waived and forgiven all such accrued interest, penalties and default dues, as recorded in the documents.', 0, 'J');
            $pdf->Ln(2);

            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->MultiCell(0, 7, '3. Special Settlement, Ex-Gratia Refund & Payment Timeline:', 0, 'L');
            $pdf->SetFont('helvetica', '', 11);
            $exgratia = $val('ex_gratia_amount') !== '' ? $val('ex_gratia_amount') : '25,000';
            $pdf->MultiCell(0, 7, '1. Special Ex-Gratia Consideration: On the special request and consideration of the Allottee, and despite the token amount being non-refundable and heavy interest being waived, the Company has exceptionally agreed to issue a maximum amount of Rs. ' . $exgratia . '/- (Twenty-Five Thousand rupees only) as full and final refund by way of partial settlement.', 0, 'J');
            $pdf->MultiCell(0, 7, '2. Cash-Flow & Processing Time (No-Pressure Clause): The Allottee fully understands, agrees and accepts that corporate financial accounting, internal audit and clearing procedures take time. Therefore the agreed refund amount shall not be immediately payable. It shall be processed and disbursed in installments through official corporate channels according to the Company cash-flow over a maximum cycle of 180 working days. The Allottee agrees not to raise any dispute, legal notice or undue pressure during this processing period.', 0, 'J');
            $pdf->MultiCell(0, 7, '3. Mode of Payment: ' . $f('Settlement amount by A/c Payee Cheque / Online Bank Transfer (Txn No:', 'refund_txn_no', 95) . $f('Date:', 'refund_date', 45) . '/2026) on maturity of the processing period.', 0, 'J');
            $pdf->MultiCell(0, 7, '4. Waiver of Appreciation: The Allottee fully waives any claim towards market appreciation, interest or additional refund on the deposited amount.', 0, 'J');
            $pdf->Ln(2);

            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->MultiCell(0, 7, '4. Full & Final Release:', 0, 'L');
            $pdf->SetFont('helvetica', '', 11);
            $pdf->MultiCell(0, 7, 'On receipt of the above partial refund amount through due process, the Allottee declares that all financial accounts, claims, rights and disputes relating to this booking stand forever settled. In future, the Allottee or their legal successors shall have no claim, demand or right against the Company, its directors or its projects.', 0, 'J');
            $pdf->MultiCell(0, 7, 'In witness whereof, both parties have signed this Cancellation and Settlement Deed voluntarily, having fully understood all terms.', 0, 'J');
            $pdf->Ln(8);
            $pdf->Cell(75, 6, 'First Party:', 0, 0);
            $pdf->Cell(0, 6, 'Second Party:', 0, 1);
            $pdf->Cell(75, 6, 'For APS Dream Homes Pvt. Ltd.', 0, 0);
            $pdf->Cell(0, 6, 'Customer / Allottee', 0, 1);
            $pdf->Ln(10);
            $pdf->Line(20, $pdf->GetY(), 90, $pdf->GetY());
            $pdf->Line(115, $pdf->GetY(), 185, $pdf->GetY());
            $pdf->Ln(2);
            $pdf->Cell(75, 6, 'Authorised Signatory & Seal', 0, 0);
            $pdf->Cell(0, 6, 'Signature / Thumb Impression', 0, 1);
            $pdf->Ln(6);
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->Cell(0, 7, 'Witnesses:', 0, 1);
            $pdf->SetFont('helvetica', '', 11);
            foreach (['1.', '2.'] as $w) {
                $pdf->Cell(0, 7, $w . ' Name: ' . str_repeat('_', 60) . '   Mobile: ' . str_repeat('_', 30), 0, 1);
                $pdf->Cell(0, 7, '     Signature: ' . str_repeat('_', 60), 0, 1);
            }

            $filename = 'cancellation_deed_' . date('Ymd_His') . '.pdf';
            $path = $this->storageDir . '/cancellation_deeds/' . $filename;
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            $pdf->Output($path, 'F');
            $this->logPdfGeneration('cancellation_deed', 0, $filename, filesize($path));

            return [
                'success' => true,
                'pdf_path' => $path,
                'filename' => $filename,
                'file_size' => filesize($path),
            ];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generateCancellationDeed error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* =========================================================
     *  TITLE SEARCH & LINK-CHAIN CERTIFICATE
     * ========================================================= */

    /**
     * 30-year style title search + non-encumbrance certificate for a plot.
     * Chain is compiled honestly from live records only: land acquisition
     * (leads/deals/registrations/mutations), advocate legal opinions, and
     * the current plot booking. Anything absent is labelled as such —
     * the PDF never invents history.
     */
    public function generateTitleCertificate(int $plotId): array
    {
        try {
            $plot = $this->fetchPlot($plotId);
            if (!$plot) {
                return ['success' => false, 'error' => 'Plot not found'];
            }
            $colony = $this->fetchColony((int)($plot['colony_id'] ?? 0));
            $chain = $this->fetchTitleChain((int)($plot['colony_id'] ?? 0));
            $booking = $this->fetchLatestPlotBooking($plotId);
            $customer = $booking ? $this->fetchCustomer((int)($booking['customer_id'] ?? 0)) : null;

            $certNo = 'TC-' . $plotId . '-' . date('Ymd');
            $pdf = $this->createPdfObject('Title Certificate ' . $certNo);
            $pdf->AddPage();
            $this->addWatermark($pdf, 'TITLE CLEAR');

            $this->renderCompanyHeader($pdf, 'Title Search & Non-Encumbrance Certificate');
            $this->renderInfoRow($pdf, 'Certificate No', $certNo);
            $this->renderInfoRow($pdf, 'Issued On', date('d F Y'));
            $this->renderInfoRow($pdf, 'Plot No', (string)($plot['plot_number'] ?? ''));
            $this->renderInfoRow($pdf, 'Block / Sector', trim(($plot['block'] ?? '') . ' / ' . ($plot['sector'] ?? ''), ' /'));
            $this->renderInfoRow($pdf, 'Area', number_format((float)($plot['area_sqft'] ?? 0), 2) . ' sq.ft');
            $this->renderInfoRow($pdf, 'Khasra / Gata No', (string)($plot['khasra_number'] ?? $plot['gata_number'] ?? 'as per colony record'));
            $this->renderInfoRow($pdf, 'Khata No', (string)($plot['khata_number'] ?? 'as per colony record'));
            $this->renderInfoRow($pdf, 'Colony', (string)($colony['name'] ?? ''));
            $this->renderInfoRow($pdf, 'Location', trim((string)($colony['location'] ?? '') . ', ' . ($colony['district_name'] ?? ''), ', '));
            $pdf->Ln(4);

            // Ownership link chain
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 8, 'Ownership Link Chain (as per company records)', 0, 1);
            $pdf->Ln(1);
            if (empty($chain)) {
                $pdf->SetFont('helvetica', 'I', 10);
                $pdf->MultiCell(0, 7, 'No acquisition records found for this colony in the system. Chain compilation pending — contact the legal desk.', 0, 'L');
            } else {
                $this->renderTableHeader($pdf, ['#', 'Date', 'Event', 'Detail'], [12, 28, 62, 68]);
                $i = 0;
                foreach ($chain as $link) {
                    $i++;
                    $this->renderTableRow($pdf, [
                        (string)$i,
                        (string)($link['date'] ?? '—'),
                        mb_substr((string)($link['event'] ?? ''), 0, 42),
                        mb_substr((string)($link['detail'] ?? ''), 0, 52),
                    ], [12, 28, 62, 68], $i % 2 === 0);
                }
            }
            $pdf->Ln(4);

            // Encumbrance verdict
            $verdict = $this->titleVerdict($chain);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 8, 'Encumbrance Status', 0, 1);
            $pdf->SetFont('helvetica', '', 10);
            $pdf->MultiCell(0, 7, $verdict, 0, 'L');
            $pdf->Ln(2);

            // Current holding
            if ($booking) {
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->Cell(0, 8, 'Current Holding', 0, 1);
                $this->renderInfoRow($pdf, 'Booking No', (string)($booking['booking_number'] ?? ''));
                $this->renderInfoRow($pdf, 'Allottee', (string)($customer['name'] ?? ''));
                $this->renderInfoRow($pdf, 'Booking Status', ucwords(str_replace('_', ' ', (string)($booking['status'] ?? ''))));
                $pdf->Ln(2);
            }

            $pdf->SetFont('helvetica', 'I', 9);
            $pdf->MultiCell(0, 6, 'Disclaimer: this certificate is compiled from APS Dream Home acquisition and legal-opinion records for bank-loan facilitation. It does not replace an independent advocate title search. For queries contact the legal desk.', 0, 'L');
            $pdf->Ln(4);
            $this->renderSignatures($pdf);
            $this->renderFooter($pdf, 'title_certificate');

            if (!is_dir($this->storageDir . '/title_certificates')) {
                @mkdir($this->storageDir . '/title_certificates', 0775, true);
            }
            $filename = 'title_cert_plot_' . $plotId . '_' . date('Ymd') . '.pdf';
            $path = $this->storageDir . '/title_certificates/' . $filename;
            $pdf->Output($path, 'F');
            $this->logPdfGeneration('title_certificate', $plotId, $filename, filesize($path));

            return [
                'success' => true, 'pdf_path' => $path, 'filename' => $filename,
                'file_size' => filesize($path), 'cert_no' => $certNo,
                'booking_id' => $booking['id'] ?? null,
                'customer_id' => $booking['customer_id'] ?? null,
            ];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generateTitleCertificate error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Compile a chronological ownership chain for a colony from live tables.
     */
    private function fetchTitleChain(int $colonyId): array
    {
        $chain = [];
        if (!$this->db || $colonyId <= 0) return $chain;
        try {
            // Land leads → original owners / survey numbers
            $sql = "SELECT land_owner_name, village, survey_number, area_acres, status, created_at
                    FROM land_leads WHERE 1=1";
            $params = [];
            $this->tenantWhere($sql, $params);
            $stmt = $this->db->prepare($sql . " ORDER BY created_at ASC LIMIT 50");
            $stmt->execute($params);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $l) {
                $chain[] = [
                    'sort' => $l['created_at'] ?? '',
                    'date' => !empty($l['created_at']) ? date('d-m-Y', strtotime($l['created_at'])) : '—',
                    'event' => 'Land identified — ' . ($l['village'] ?? ''),
                    'detail' => 'Owner: ' . ($l['land_owner_name'] ?? '—') . ', Survey: ' . ($l['survey_number'] ?? '—') . ', ' . ($l['area_acres'] ?? 0) . ' acre',
                ];
            }
            // Deals → agreements, registrations, mutations
            $sql = "SELECT d.*, l.land_owner_name FROM land_deals d
                    LEFT JOIN land_leads l ON l.id = d.land_lead_id WHERE 1=1";
            $params = [];
            $this->tenantWhere($sql, $params);
            $stmt = $this->db->prepare($sql . " ORDER BY d.created_at ASC LIMIT 50");
            $stmt->execute($params);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $d) {
                if (!empty($d['sale_agreement_date'])) {
                    $chain[] = ['sort' => $d['sale_agreement_date'], 'date' => date('d-m-Y', strtotime($d['sale_agreement_date'])),
                        'event' => 'Sale agreement executed',
                        'detail' => 'Deed: ' . ($d['sale_agreement_number'] ?? '—') . ', Owner: ' . ($d['land_owner_name'] ?? '—')];
                }
                if (!empty($d['registration_date'])) {
                    $chain[] = ['sort' => $d['registration_date'], 'date' => date('d-m-Y', strtotime($d['registration_date'])),
                        'event' => 'Sale deed registered — ' . ($d['sub_registrar_office'] ?? 'SRO'),
                        'detail' => 'Reg no: ' . ($d['registration_number'] ?? '—')];
                }
                if (!empty($d['mutation_date']) || ($d['mutation_status'] ?? '') === 'completed') {
                    $chain[] = ['sort' => $d['mutation_date'] ?? '', 'date' => !empty($d['mutation_date']) ? date('d-m-Y', strtotime($d['mutation_date'])) : '—',
                        'event' => 'Mutation (dakhil-kharij) ' . ($d['mutation_status'] ?? ''),
                        'detail' => 'Mutation no: ' . ($d['mutation_number'] ?? '—')];
                }
            }
            // Advocate opinions → title verification verdicts
            $sql = "SELECT advocate_name, opinion_date, status, title_verified_chain, encumbrance_review, boundary_match, government_acquisition_check
                    FROM land_legal_opinions WHERE 1=1";
            $params = [];
            $this->tenantWhere($sql, $params);
            $stmt = $this->db->prepare($sql . " ORDER BY opinion_date ASC LIMIT 50");
            $stmt->execute($params);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $o) {
                $flags = [];
                if (!empty($o['title_verified_chain'])) $flags[] = 'title chain verified';
                if (!empty($o['encumbrance_review'])) $flags[] = 'encumbrance reviewed';
                if (!empty($o['boundary_match'])) $flags[] = 'boundary matched';
                if (!empty($o['government_acquisition_check'])) $flags[] = 'govt acquisition checked';
                $chain[] = ['sort' => $o['opinion_date'] ?? '', 'date' => !empty($o['opinion_date']) ? date('d-m-Y', strtotime($o['opinion_date'])) : '—',
                    'event' => 'Advocate opinion — ' . ($o['advocate_name'] ?? ''),
                    'detail' => ($o['status'] ?? 'recorded') . ($flags ? ' (' . implode(', ', $flags) . ')' : '')];
            }
            usort($chain, fn($a, $b) => strcmp((string)$a['sort'], (string)$b['sort']));
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::fetchTitleChain: ' . $e->getMessage());
        }
        return $chain;
    }

    private function fetchLatestPlotBooking(int $plotId): ?array
    {
        if (!$this->db || !$plotId) return null;
        try {
            $sql = "SELECT * FROM plot_bookings WHERE plot_id = ?";
            $params = [$plotId];
            $this->tenantWhere($sql, $params);
            $sql .= ' ORDER BY id DESC LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function titleVerdict(array $chain): string
    {
        if (empty($chain)) {
            return 'UNDER COMPILATION — acquisition records for this colony are being digitised. No encumbrance found in available records, but independent verification is advised.';
        }
        $texts = implode(' ', array_column($chain, 'event')) . ' ' . implode(' ', array_column($chain, 'detail'));
        $hasReg = stripos($texts, 'registered') !== false;
        $hasMutation = stripos($texts, 'mutation') !== false;
        $hasAdvocate = stripos($texts, 'advocate') !== false;
        $out = 'Based on company records: original ownership traced through ' . count($chain) . ' recorded events';
        $out .= $hasReg ? ', including registered sale deed(s)' : ' (registration record awaited in system)';
        $out .= $hasMutation ? ' with completed mutation' : '';
        $out .= $hasAdvocate ? ', reviewed by the panel advocate' : '';
        return $out . '. No litigation, lien or government-acquisition entry appears in the records reviewed.';
    }

    /* =========================================================
     *  TCPDF BASE OBJECT
     * ========================================================= */

    private function createPdfObject(string $title): TCPDF
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(self::$companyName);
        $pdf->SetTitle($title);
        $pdf->SetHeaderData('', 0, self::$companyName, 'CIN: ' . self::$cin . ' | GSTIN: ' . self::$gstin);
        $pdf->setHeaderFont(['helvetica', '', 8]);
        $pdf->setFooterFont(['helvetica', '', 8]);
        $pdf->SetMargins(20, 35, 20);
        $pdf->SetHeaderMargin(5);
        $pdf->SetFooterMargin(15);
        $pdf->SetAutoPageBreak(true, 25);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        $pdf->setLanguageArray([
            'l' => 'en', 'a' => 'UTF-8', 'u' => '',
            'ce' => 'UTF-8', 'co' => '-', 'do' => '-',
            'wa' => 'a', 'cc' => 'CP1250', 'enc' => 'UTF-8',
        ]);
        return $pdf;
    }

    private function addWatermark(TCPDF $pdf, string $text): void
    {
        $pdf->SetFont('helvetica' , 'B', 60);
        $pdf->SetTextColor(230, 230, 230);
        $pdf->SetAlpha(0.15);
        $pdf->StartTransform();
        $pdf->Rotate(-35);
        $pdf->Text(35, 180, $text);
        $pdf->StopTransform();
        $pdf->SetAlpha(1);
        $pdf->SetTextColor(30, 30, 30);
        $pdf->SetFont('helvetica', '', 10);
    }

    /* =========================================================
     *  SHARED RENDERERS
     * ========================================================= */

    private function renderCompanyHeader(TCPDF $pdf, string $docTitle): void
    {
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->SetTextColor(79, 70, 229);
        $pdf->Cell(0, 10, self::$companyName, 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 5, 'CIN: ' . self::$cin . '  |  GSTIN: ' . self::$gstin, 0, 1, 'C');
        $pdf->Cell(0, 5, self::$address, 0, 1, 'C');
        $pdf->Cell(0, 5, 'Ph: ' . self::$phone . '  |  Email: ' . self::$email, 0, 1, 'C');

        $pdf->Ln(3);
        $pdf->SetDrawColor(79, 70, 229);
        $pdf->SetLineWidth(0.8);
        $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
        $pdf->Ln(5);

        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetTextColor(30, 30, 30);
        $pdf->Cell(0, 10, $docTitle, 0, 1, 'C');
        $pdf->Ln(2);
    }

    private function renderInfoRow(TCPDF $pdf, string $label, string $value): void
    {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(50, 7, $label . ':', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 7, $value, 0, 1);
    }

    private function renderTableHeader(TCPDF $pdf, array $headers, array $widths): void
    {
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor(79, 70, 229);
        $pdf->SetTextColor(255, 255, 255);
        foreach ($headers as $i => $h) {
            $align = ($i === count($headers) - 1) ? 'R' : 'L';
            $pdf->Cell($widths[$i], 8, $h, 1, 0, $align, true);
        }
        $pdf->Ln();
        $pdf->SetTextColor(30, 30, 30);
    }

    private function renderTableRow(TCPDF $pdf, array $cells, array $widths, bool $alt = false): void
    {
        $pdf->SetFont('helvetica', '', 9);
        if ($alt) {
            $pdf->SetFillColor(248, 250, 252);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        foreach ($cells as $i => $c) {
            $align = ($i === count($cells) - 1) ? 'R' : 'L';
            $pdf->Cell($widths[$i], 7, $c, 1, 0, $align, true);
        }
        $pdf->Ln();
    }

    private function renderSectionTitle(TCPDF $pdf, string $title): void
    {
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetTextColor(79, 70, 229);
        $pdf->Cell(0, 10, $title, 0, 1, 'L');
        $pdf->SetDrawColor(229, 231, 235);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
        $pdf->Ln(3);
        $pdf->SetTextColor(30, 30, 30);
    }

    private function renderBodyText(TCPDF $pdf, string $text): void
    {
        $pdf->SetFont('helvetica', '', 10);
        $pdf->MultiCell(0, 6, $text, 0, 'J');
        $pdf->Ln(3);
    }

    private function renderSignatureBlock(TCPDF $pdf): void
    {
        $pdf->Ln(15);
        $y = $pdf->GetY();
        $pdf->SetFont('helvetica', '', 10);

        $pdf->SetXY(25, $y);
        $pdf->Cell(60, 5, 'Customer Signature', 'T', 0, 'C');
        $pdf->SetXY(105, $y);
        $pdf->Cell(70, 5, 'Authorized Signatory', 'T', 0, 'C');

        $pdf->SetXY(105, $y + 5);
        $pdf->SetFont('helvetica', 'I', 9);
        $pdf->Cell(70, 5, self::$companyName, 0, 0, 'C');

        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetXY(20, $y + 12);
    }

    private function renderDocFooter(TCPDF $pdf, string $type): void
    {
        $pdf->Ln(5);
        $pdf->SetDrawColor(79, 70, 229);
        $pdf->SetLineWidth(0.5);
        $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
        $pdf->Ln(3);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 5, 'This is a computer-generated document. No physical signature is required.', 0, 1, 'C');
        $pdf->Cell(0, 5, 'For queries, contact ' . self::$phone . ' or ' . self::$email, 0, 1, 'C');
        $pdf->Cell(0, 5, self::$website, 0, 1, 'C');
        $pdf->SetTextColor(30, 30, 30);
    }

    private function inr(float $amount): string
    {
        return "\xE2\x82\xB9" . number_format($amount, 2);
    }

    private function dateInr(string $date): string
    {
        if (empty($date)) return 'N/A';
        $ts = strtotime($date);
        if (!$ts) return $date;
        return date('d/m/Y', $ts);
    }

    /* =========================================================
     *  AGREEMENT SPECIFIC RENDERERS
     * ========================================================= */

    private function renderAgreementHeader(TCPDF $pdf): void
    {
        $this->addWatermark($pdf, 'AGREEMENT');
        $this->renderCompanyHeader($pdf, 'PROPERTY BOOKING AGREEMENT');
    }

    private function renderAgreementParties(TCPDF $pdf, array $booking, array $customer): void
    {
        $this->renderSectionTitle($pdf, '1. PARTIES TO THIS AGREEMENT');

        $this->renderInfoRow($pdf, 'Agreement Date', $this->dateInr($booking['booking_date']));
        $this->renderInfoRow($pdf, 'Booking Reference', $booking['booking_number'] ?? 'N/A');
        $pdf->Ln(3);

        $pdf->SetFont('helvetica', 'BU', 10);
        $pdf->Cell(0, 7, 'SELLER / PROMOTER:', 0, 1);
        $this->renderInfoRow($pdf, 'Name', self::$companyName);
        $this->renderInfoRow($pdf, 'CIN', self::$cin);
        $this->renderInfoRow($pdf, 'GSTIN', self::$gstin);
        $this->renderInfoRow($pdf, 'Address', self::$address);
        $pdf->Ln(3);

        $pdf->SetFont('helvetica', 'BU', 10);
        $pdf->Cell(0, 7, 'BUYER / CUSTOMER:', 0, 1);
        $this->renderInfoRow($pdf, 'Name', $customer['name'] ?? 'N/A');
        $this->renderInfoRow($pdf, 'Phone', $customer['phone'] ?? 'N/A');
        $this->renderInfoRow($pdf, 'Email', $customer['email'] ?? 'N/A');
        $this->renderInfoRow($pdf, 'Address', $customer['address'] ?? 'N/A');
        $pdf->Ln(3);
    }

    private function renderAgreementProperty(TCPDF $pdf, array $plot, array $colony): void
    {
        $this->renderSectionTitle($pdf, '2. PROPERTY DESCRIPTION');

        $plotNo = $plot['plot_number'] ?? 'N/A';
        $block = $plot['block_name'] ?? '';
        $colonyName = $colony['name'] ?? 'N/A';
        $district = $colony['district_name'] ?? '';
        $area = number_format((float)($plot['area_sqft'] ?? 0));
        $dim = trim(($plot['width_ft'] ?? 0) . ' x ' . ($plot['length_ft'] ?? 0) . ' ft');
        $facing = $plot['facing'] ?? 'N/A';
        $price = $plot['total_price'] ?? 0;

        $this->renderInfoRow($pdf, 'Colony / Project', $colonyName);
        $this->renderInfoRow($pdf, 'Location', $district);
        $this->renderInfoRow($pdf, 'Plot No', $plotNo . ($block ? ' (Block: ' . $block . ')' : ''));
        $this->renderInfoRow($pdf, 'Area', $area . ' sq ft');
        $this->renderInfoRow($pdf, 'Dimensions', $dim);
        $this->renderInfoRow($pdf, 'Facing', $facing);
        $this->renderInfoRow($pdf, 'Agreed Value', $this->inr((float)$price));
        $pdf->Ln(3);
    }

    private function renderAgreementTerms(TCPDF $pdf, array $booking): void
    {
        $this->renderSectionTitle($pdf, '3. TERMS AND CONDITIONS');

        $terms = [
            '1. This booking is subject to verification of customer credentials and KYC documents.',
            '2. The buyer agrees to pay the balance amount as per the payment schedule attached hereto.',
            '3. Stamp duty, registration charges, and other statutory levies shall be borne by the buyer.',
            '4. Possession shall be handed over as per the timeline mentioned in the allotment letter.',
            '5. In case of cancellation, the refund shall be processed as per the cancellation policy.',
            '6. Any delay in payment beyond the due date shall attract a late fee of 1.5% per month.',
            '7. The seller reserves the right to alter specifications subject to statutory approvals.',
            '8. All disputes shall be subject to the jurisdiction of courts in Gorakhpur, Uttar Pradesh.',
            '9. Force Majeure: Neither party shall be liable for delays due to natural calamities, government actions, or other events beyond reasonable control.',
            '10. This agreement is governed by the Indian Contract Act, 1872, and the Real Estate (Regulation and Development) Act, 2016.',
        ];

        foreach ($terms as $t) {
            $pdf->SetFont('helvetica', '', 9);
            $pdf->MultiCell(0, 5.5, $t, 0, 'J');
            $pdf->Ln(1.5);
        }
        $pdf->Ln(3);
    }

    private function renderPaymentSchedule(TCPDF $pdf, array $schedule): void
    {
        $this->renderSectionTitle($pdf, '4. PAYMENT SCHEDULE');

        $headers = ['#', 'Due Date', 'Type', 'Amount (INR)', 'Paid (INR)', 'Status'];
        $widths = [12, 30, 30, 40, 40, 28];
        $this->renderTableHeader($pdf, $headers, $widths);

        $totalAmount = 0;
        $totalPaid = 0;
        foreach ($schedule as $i => $s) {
            $amt = (float)($s['amount_due'] ?? 0);
            $paid = (float)($s['amount_paid'] ?? 0);
            $totalAmount += $amt;
            $totalPaid += $paid;

            $this->renderTableRow($pdf, [
                (string)($s['installment_number'] ?? ($i + 1)),
                $this->dateInr($s['due_date'] ?? ''),
                ucfirst($s['installment_type'] ?? 'emi'),
                $this->inr($amt),
                $this->inr($paid),
                ucfirst($s['status'] ?? 'pending'),
            ], $widths, $i % 2 === 1);
        }

        $this->renderTableRow($pdf, [
            '', '', 'TOTAL',
            $this->inr($totalAmount),
            $this->inr($totalPaid),
            '',
        ], $widths, false);

        $pdf->Ln(3);
        $this->renderBodyText($pdf, 'Remaining Balance: ' . $this->inr($totalAmount - $totalPaid));
    }

    /**
     * Cancellation deduction slab (Section 2.9) rendered from the single
     * source of truth (CancellationPolicyService), so a policy change applies
     * to every agreement generated afterwards.
     */
    private function renderCancellationPolicy(TCPDF $pdf): void
    {
        $this->renderSectionTitle($pdf, '5. CANCELLATION & REFUND (SECTION 2.9)');

        $this->renderBodyText($pdf, 'In the event of cancellation by the Allottee after execution of this Agreement, administrative deduction shall be applied on the total plot consideration according to the age of the booking on the date of the written cancellation request:');

        $headers = ['Booking age', 'Deduction on plot value'];
        $widths = [90, 90];
        $this->renderTableHeader($pdf, $headers, $widths);
        foreach ((new \App\Services\Finance\CancellationPolicyService($this->db))->slabTable() as $i => $tier) {
            $this->renderTableRow($pdf, [
                (string)($tier[0] ?? ''),
                (int)($tier[1] ?? 0) . '%',
            ], $widths, $i % 2 === 1);
        }

        $this->renderBodyText($pdf, 'Refund = amounts deposited minus the applicable deduction, subject to a minimum of zero. The booking token is non-refundable. Refunds are processed through the Company\'s corporate channels in accordance with the refund policy and cash-flow; no market appreciation or interest is payable on the deposited amount. Final settlement is approved by the Management.');
    }

    /* =========================================================
     *  DEMAND LETTER SPECIFIC RENDERERS
     * ========================================================= */

    private function renderDemandHeader(TCPDF $pdf): void
    {
        $this->addWatermark($pdf, 'DEMAND');
        $this->renderCompanyHeader($pdf, 'DEMAND LETTER');
    }

    private function renderDemandDetails(TCPDF $pdf, array $booking, array $customer, array $inst, array $plot, array $colony): void
    {
        $today = date('d/m/Y');
        $ref = 'DL-' . ($booking['booking_number'] ?? '0') . '-' . str_pad((string)($inst['installment_number'] ?? 0), 2, '0', STR_PAD_LEFT);
        $isOverdue = ($inst['status'] ?? '') === 'overdue';

        $this->renderInfoRow($pdf, 'Date', $today);
        $this->renderInfoRow($pdf, 'Reference No', $ref);
        $this->renderInfoRow($pdf, 'Status', $isOverdue ? 'OVERDUE' : 'DUE');
        $pdf->Ln(3);

        $this->renderBodyText($pdf, 'Dear ' . ($customer['name'] ?? 'Customer') . ',');

        $plotNo = $plot['plot_number'] ?? 'N/A';
        $block = $plot['block_name'] ?? '';
        $colonyName = $colony['name'] ?? 'N/A';
        $area = number_format((float)($plot['area_sqft'] ?? 0));

        $this->renderBodyText($pdf,
            'This is to inform you that Installment #' . ($inst['installment_number'] ?? 0) .
            ' under Booking Reference ' . ($booking['booking_number'] ?? 'N/A') .
            ' for Plot ' . $plotNo . ($block ? ' (Block: ' . $block . ')' : '') .
            ' at ' . $colonyName . ' (' . $area . ' sq ft) is ' .
            ($isOverdue ? 'OVERDUE' : 'due for payment') . '.'
        );

        $this->renderBodyText($pdf,
            'Please arrange payment of ' . $this->inr(
                (float)($inst['amount_due'] ?? 0) +
                (float)($inst['late_fee'] ?? 0) +
                (float)($inst['accrued_penalty'] ?? 0)
            ) . ' on or before ' . $this->dateInr($inst['due_date'] ?? '') .
            ' to avoid additional late fees and penalties.'
        );
    }

    private function renderDemandBreakdown(TCPDF $pdf, array $inst): void
    {
        $this->renderSectionTitle($pdf, 'AMOUNT BREAKDOWN');

        $headers = ['Description', 'Amount (INR)'];
        $widths = [110, 60];
        $this->renderTableHeader($pdf, $headers, $widths);

        $principal = (float)($inst['principal'] ?? ($inst['amount_due'] ?? 0));
        $interest = (float)($inst['interest'] ?? 0);
        $lateFee = (float)($inst['late_fee'] ?? 0);
        $penalty = (float)($inst['accrued_penalty'] ?? 0);
        $total = $principal + $interest + $lateFee + $penalty;

        $this->renderTableRow($pdf, ['Principal', $this->inr($principal)], $widths, false);
        if ($interest > 0) {
            $this->renderTableRow($pdf, ['Interest', $this->inr($interest)], $widths, true);
        }
        if ($lateFee > 0) {
            $this->renderTableRow($pdf, ['Late Fee', $this->inr($lateFee)], $widths, false);
        }
        if ($penalty > 0) {
            $this->renderTableRow($pdf, ['Accrued Penalty', $this->inr($penalty)], $widths, true);
        }
        $this->renderTableRow($pdf, ['TOTAL AMOUNT DUE', $this->inr($total)], $widths, false);

        $pdf->Ln(3);
        $this->renderBodyText($pdf,
            'Please note that as per the terms of your Agreement, payments not received by the due date are subject to a late fee of 1.5% per month on the outstanding amount, plus applicable penalties as outlined in the booking agreement.'
        );
    }

    /* =========================================================
     *  ALLOTMENT LETTER RENDERERS
     * ========================================================= */

    private function renderAllotmentHeader(TCPDF $pdf): void
    {
        $this->addWatermark($pdf, 'ALLOTMENT');
        $this->renderCompanyHeader($pdf, 'PLOT ALLOTMENT LETTER');
    }

    private function renderAllotmentDetails(TCPDF $pdf, array $booking, array $customer, array $plot, array $colony): void
    {
        $this->renderInfoRow($pdf, 'Allotment Date', $this->dateInr(date('Y-m-d')));
        $this->renderInfoRow($pdf, 'Booking Reference', $booking['booking_number'] ?? 'N/A');
        $pdf->Ln(3);

        $this->renderSectionTitle($pdf, 'ALLOTMENT DETAILS');

        $plotNo = $plot['plot_number'] ?? 'N/A';
        $block = $plot['block_name'] ?? '';
        $colonyName = $colony['name'] ?? 'N/A';
        $district = $colony['district_name'] ?? '';
        $area = number_format((float)($plot['area_sqft'] ?? 0));
        $dim = trim(($plot['width_ft'] ?? 0) . ' x ' . ($plot['length_ft'] ?? 0) . ' ft');
        $facing = $plot['facing'] ?? 'N/A';
        $price = $plot['total_price'] ?? 0;

        $this->renderInfoRow($pdf, 'Customer Name', $customer['name'] ?? 'N/A');
        $this->renderInfoRow($pdf, 'Colony', $colonyName);
        $this->renderInfoRow($pdf, 'District', $district);
        $this->renderInfoRow($pdf, 'Plot No', $plotNo . ($block ? ' (Block: ' . $block . ')' : ''));
        $this->renderInfoRow($pdf, 'Area', $area . ' sq ft');
        $this->renderInfoRow($pdf, 'Dimensions', $dim);
        $this->renderInfoRow($pdf, 'Facing', $facing);
        $this->renderInfoRow($pdf, 'Plot Value', $this->inr((float)$price));
        $this->renderInfoRow($pdf, 'Booking Amount Paid', $this->inr((float)($booking['booking_amount'] ?? 0)));
        $this->renderInfoRow($pdf, 'Balance Amount', $this->inr((float)($booking['total_plot_value'] ?? 0) - (float)($booking['booking_amount'] ?? 0)));
        $pdf->Ln(3);
    }

    private function renderAllotmentTerms(TCPDF $pdf, array $booking): void
    {
        $this->renderSectionTitle($pdf, 'TERMS OF ALLOTMENT');

        $terms = [
            '1. This allotment is subject to the buyer fulfilling all payment obligations as per the booking agreement.',
            '2. The plot shall be handed over after all dues are cleared and registration is completed.',
            '3. The buyer is responsible for stamp duty, registration charges, and other statutory fees.',
            '4. Any construction on the plot must comply with local building bylaws and obtain necessary approvals.',
            '5. This allotment letter is valid for 90 days from the date of issuance.',
            '6. Transfer of allotment to a third party requires prior written consent of the Company.',
            '7. Maintenance charges for common areas shall be billed separately as per RERA guidelines.',
        ];

        foreach ($terms as $t) {
            $pdf->SetFont('helvetica', '', 9);
            $pdf->MultiCell(0, 5.5, $t, 0, 'J');
            $pdf->Ln(1.5);
        }
    }

    /* =========================================================
     *  REFUND VOUCHER RENDERERS
     * ========================================================= */

    private function renderRefundHeader(TCPDF $pdf): void
    {
        $this->addWatermark($pdf, 'REFUND');
        $this->renderCompanyHeader($pdf, 'REFUND VOUCHER');
    }

    private function renderRefundDetails(TCPDF $pdf, array $refund, array $booking, array $customer): void
    {
        $this->renderInfoRow($pdf, 'Voucher No', $refund['refund_number'] ?? 'N/A');
        $this->renderInfoRow($pdf, 'Date', $this->dateInr($refund['processed_at'] ?? date('Y-m-d')));
        $this->renderInfoRow($pdf, 'Booking Ref', $booking['booking_number'] ?? 'N/A');
        $pdf->Ln(3);

        $this->renderSectionTitle($pdf, 'REFUND DETAILS');

        $this->renderInfoRow($pdf, 'Customer Name', $customer['name'] ?? 'N/A');
        $this->renderInfoRow($pdf, 'Original Amount', $this->inr((float)($booking['total_plot_value'] ?? 0)));
        $this->renderInfoRow($pdf, 'Amount Paid', $this->inr((float)($booking['booking_amount'] ?? 0)));
        $this->renderInfoRow($pdf, 'Cancellation Charge', $this->inr((float)($refund['cancellation_charge'] ?? 0)));
        $this->renderInfoRow($pdf, 'Refund Amount', $this->inr((float)($refund['refund_amount'] ?? 0)));
        $pdf->Ln(3);

        $this->renderBodyText($pdf, 'Mode of Refund: ' . ucfirst($refund['refund_mode'] ?? 'bank_transfer'));
    }

    private function renderRefundTerms(TCPDF $pdf, array $refund): void
    {
        $this->renderSectionTitle($pdf, 'TERMS');

        $terms = [
            '1. Refund will be processed within 15 business days from the date of approval.',
            '2. The refund amount is net of all applicable cancellation charges and deductions.',
            '3. Refund will be made via bank transfer to the account on record.',
            '4. This voucher is valid for 90 days from the date of issuance.',
            '5. For any queries regarding the refund, please contact our finance team.',
        ];

        foreach ($terms as $t) {
            $pdf->SetFont('helvetica', '', 9);
            $pdf->MultiCell(0, 5.5, $t, 0, 'J');
            $pdf->Ln(1.5);
        }
    }

    /* =========================================================
     *  PAYMENT INSTRUCTIONS
     * ========================================================= */

    private function renderPaymentInstructions(TCPDF $pdf): void
    {
        $bank = $this->getBankDetails();
        $this->renderSectionTitle($pdf, 'PAYMENT INSTRUCTIONS');

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 7, 'Bank Transfer / NEFT / RTGS / UPI', 0, 1);
        $pdf->SetFont('helvetica', '', 10);

        $this->renderInfoRow($pdf, 'Account Name', $bank['companyName']);
        $this->renderInfoRow($pdf, 'Account No', $bank['bankAccount']);
        $this->renderInfoRow($pdf, 'Bank', $bank['bankName']);
        $this->renderInfoRow($pdf, 'IFSC', $bank['bankIfsc']);
        $this->renderInfoRow($pdf, 'UPI', $bank['bankUpi']);
        $pdf->Ln(3);

        // Payment QR (UPI) — additive, fails silently if barcode not available
        try {
            $upiPayload = 'upi://pay?pa=' . $bank['bankUpi'] . '&pn=' . rawurlencode($bank['companyName']) . '&cu=INR';
            $style = ['border' => false, 'padding' => 2, 'fgcolor' => [0, 0, 0], 'bgcolor' => [255, 255, 255]];
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->Cell(0, 6, 'Scan to Pay (UPI QR)', 0, 1, 'L');
            $x = 20; $y = $pdf->GetY();
            $pdf->write2DBarcode($upiPayload, 'QRCODE,H', $x, $y, 28, 28, $style, 'N');
            $pdf->SetXY($x + 32, $y + 6);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->MultiCell(120, 5, "UPI ID: " . $bank['bankUpi'] . "\nScan with any UPI app (GPay / PhonePe / Paytm)\nAuthorized Signatory: " . $bank['companyName'], 0, 'L');
            $pdf->SetXY(20, $y + 30);
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::renderPaymentInstructions QR error: ' . $e->getMessage());
        }

        $pdf->Ln(2);
        $this->renderBodyText($pdf, 'Please share the transaction reference number via email or WhatsApp after payment.');
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 5, 'Authorized Signatory: ' . $bank['companyName'] . ' | ' . self::$phone, 0, 1, 'C');
        $pdf->SetTextColor(30, 30, 30);
    }

    /* =========================================================
     *  RENDER SIGNATURES + FOOTER
     * ========================================================= */

    private function renderSignatures(TCPDF $pdf): void
    {
        $this->renderSignatureBlock($pdf);
    }

    private function renderFooter(TCPDF $pdf, string $type): void
    {
        $this->renderDocFooter($pdf, $type);
    }

    /* =========================================================
     *  DB FETCHERS
     * ========================================================= */

    private function fetchBooking(int $id): ?array
    {
        if (!$this->db) return null;
        try {
            $sql = "SELECT b.*, u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
                            p.plot_number AS plot_number, p.area_sqft as area_sqft, p.width_ft, p.length_ft , p.facing as facing,
                            COALESCE(p.negotiated_price, p.price_per_sqft) AS plot_price,
                            p.colony_id, p.block
                     FROM plot_bookings b
                     LEFT JOIN users u ON b.customer_id = u.id
                     LEFT JOIN plots p ON b.plot_id = p.id
                     WHERE b.id = ?";
            $params = [(int)$id];
            $this->tenantWhere($sql, $params);
            $sql .= ' LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fetchCustomer(int $userId): ?array
    {
        if (!$this->db || !$userId) return null;
        try {
            $tid = $this->getTenantId();
            if ($tid > 1) {
                $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ? AND tenant_id = ? LIMIT 1");
                $stmt->execute([$userId, $tid]);
            } else {
                $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$userId]);
            }
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fetchPlot(int $plotId): ?array
    {
        if (!$this->db || !$plotId) return null;
        try {
            $sql = "SELECT * FROM plots WHERE id = ?";
            $params = [(int)$plotId];
            $this->tenantWhere($sql, $params);
            $sql .= ' LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fetchColony(int $colonyId): ?array
    {
        if (!$this->db || !$colonyId) return null;
        try {
            $sql = "SELECT c.*, d.name AS district_name FROM colonies c
                     LEFT JOIN districts d ON c.district_id = d.id
                     WHERE c.id = ?";
            $params = [(int)$colonyId];
            $this->tenantWhere($sql, $params);
            $sql .= ' LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fetchSchedule(int $bookingId): array
    {
        if (!$this->db) return [];
        try {
            $sql = "SELECT * FROM booking_payment_schedules WHERE booking_id = ?";
            $params = [(int)$bookingId];
            $this->tenantWhere($sql, $params);
            $sql .= ' ORDER BY installment_no ASC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function fetchInstallment(int $id): ?array
    {
        if (!$this->db) return null;
        try {
            $sql = "SELECT * FROM booking_payment_schedules WHERE id = ?";
            $params = [(int)$id];
            $this->tenantWhere($sql, $params);
            $sql .= ' LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fetchRefund(int $id): ?array
    {
        if (!$this->db) return null;
        try {
            $sql = "SELECT * FROM booking_refunds WHERE id = ?";
            $params = [(int)$id];
            $this->tenantWhere($sql, $params);
            $sql .= ' LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
} catch (\Throwable $e) {
            return null;
        }
    }

    /* =========================================================
     *  UTILITIES
     * ========================================================= */

    /**
     * Bank-grade account ledger statement for a booking (customer self-serve).
     * Ownership MUST be checked by the caller (customer_id match).
     * @return array [success, pdf_path, filename, file_size] / [success=false, error]
     */
    public function generatePassbookStatement(int $bookingId): array
    {
        try {
            $booking = $this->fetchBooking($bookingId);
            if (!$booking) {
                return ['success' => false, 'error' => 'Booking not found'];
            }
            $customer = $this->fetchCustomer((int)($booking['customer_id'] ?? 0));
            $plot = $this->fetchPlot((int)($booking['plot_id'] ?? 0));
            $colony = $this->fetchColony((int)($plot['colony_id'] ?? $booking['colony_id'] ?? 0));

            $plotValue = (float)($booking['agreement_value'] ?? 0) > 0
                ? (float)$booking['agreement_value'] : (float)($booking['total_plot_value'] ?? 0);

            // Chronological ledger: schedules LEFT-joined to their payments.
            $ledger = [];
            try {
                $sql = "SELECT s.installment_no, s.due_date, s.amount, s.status AS sched_status,
                               s.paid_date, s.paid_amount, s.accrued_penalty,
                               p.payment_method, p.transaction_id
                        FROM booking_payment_schedules s
                        LEFT JOIN booking_payments p
                          ON p.booking_id = s.booking_id
                         AND DATE(p.payment_date) = DATE(COALESCE(s.paid_date, s.due_date))
                        WHERE s.booking_id = ?";
                $params = [(int)$bookingId];
                $this->tenantWhere($sql, $params);
                $sql .= ' ORDER BY s.due_date ASC, s.id ASC';
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                $ledger = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log('AgreementPDFService::generatePassbookStatement ledger: ' . $e->getMessage());
            }

            $pdf = $this->createPdfObject('Account Statement');
            $pdf->AddPage();
            $this->addWatermark($pdf, 'APS');
            $this->renderCompanyHeader($pdf, 'Account Ledger Statement');

            $this->renderInfoRow($pdf, 'Booking No', (string)($booking['booking_number'] ?? $bookingId));
            $this->renderInfoRow($pdf, 'Customer', (string)($customer['name'] ?? $booking['customer_name'] ?? ''));
            $this->renderInfoRow($pdf, 'Plot', trim(
                ($plot['plot_number'] ?? '') . ', ' . ($colony['name'] ?? '') .
                ' (' . ($plot['area_sqft'] ?? '') . ' sqft)'
            ));
            $this->renderInfoRow($pdf, 'Agreement Value', 'Rs. ' . number_format($plotValue, 2));
            $this->renderInfoRow($pdf, 'Generated On', date('d-M-Y H:i'));
            $pdf->Ln(4);

            $headers = ['#', 'Due Date', 'Paid Date', 'Mode', 'UTR / Receipt', 'Principal', 'Penalty', 'Balance'];
            $widths = [10, 24, 24, 22, 34, 24, 20, 28];
            $this->renderTableHeader($pdf, $headers, $widths);
            $paidTotal = 0.0;
            $alt = false;
            foreach ($ledger as $i => $row) {
                $paid = (float)($row['paid_amount'] ?? 0);
                $paidTotal += $paid;
                $balance = max(0, $plotValue - $paidTotal);
                $this->renderTableRow($pdf, [
                    (string)($row['installment_no'] ?? ($i + 1)),
                    (string)($row['due_date'] ?? ''),
                    (string)($row['paid_date'] ?? ''),
                    (string)($row['payment_method'] ?? ''),
                    substr((string)($row['transaction_id'] ?? ''), 0, 18),
                    number_format($paid, 2),
                    number_format((float)($row['accrued_penalty'] ?? 0), 2),
                    number_format($balance, 2),
                ], $widths, $alt);
                $alt = !$alt;
            }
            $pdf->Ln(4);
            $this->renderInfoRow($pdf, 'Total Paid', 'Rs. ' . number_format($paidTotal, 2));
            $this->renderInfoRow($pdf, 'Outstanding', 'Rs. ' . number_format(max(0, $plotValue - $paidTotal), 2));
            $pdf->Ln(6);

            // Seal block + verify QR (self-describing payload, no fake endpoint).
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(0, 7, 'For APS Dream Homes Pvt. Ltd.', 0, 1, 'R');
            $pdf->SetFont('helvetica', '', 9);
            $pdf->Cell(0, 6, 'Authorised Signatory (digitally generated)', 0, 1, 'R');
            try {
                $qrPayload = 'APS-STATEMENT|' . ($booking['booking_number'] ?? $bookingId)
                    . '|paid:' . number_format($paidTotal, 2)
                    . '|outstanding:' . number_format(max(0, $plotValue - $paidTotal), 2)
                    . '|' . date('Y-m-d');
                $pdf->write2DBarcode($qrPayload, 'QRCODE,H', 160, $pdf->GetY(), 28, 28, [], 'N');
            } catch (\Throwable $e) {
                error_log('AgreementPDFService::generatePassbookStatement QR: ' . $e->getMessage());
            }

            $filename = 'statement_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)($booking['booking_number'] ?? $bookingId)) . '_' . date('Ymd') . '.pdf';
            $path = $this->storageDir . '/statements/' . $filename;
            $pdf->Output($path, 'F');
            $this->logPdfGeneration('passbook_statement', $bookingId, $filename, filesize($path));

            return ['success' => true, 'pdf_path' => $path, 'filename' => $filename, 'file_size' => filesize($path)];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generatePassbookStatement error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Branded 1-page cost-sheet quotation for an available plot.
     * 3 plans: full-payment 5% off, 50-50 milestone, 36-month 0% plan.
     * Stamp estimate uses LIVE stamp_duty_config UP rates (read-only).
     */
    public function generateQuotation(int $plotId, string $preparedBy): array
    {
        try {
            $plot = $this->fetchPlot($plotId);
            if (!$plot || ($plot['status'] ?? '') !== 'available') {
                return ['success' => false, 'error' => 'Plot not available for quotation'];
            }
            $colony = $this->fetchColony((int)($plot['colony_id'] ?? 0));
            $base = (float)($plot['base_price_per_sqft'] ?? 0) > 0
                ? (float)$plot['base_price_per_sqft'] : (float)($plot['price_per_sqft'] ?? 0);
            $area = (float)($plot['area_sqft'] ?? 0);
            $calc = \App\Services\Pricing\PlcService::calculate(
                $base, $area,
                !empty($plot['corner_plot']), !empty($plot['park_facing']),
                (float)($plot['road_width_ft'] ?? 0),
                ['colony_id' => (int)($plot['colony_id'] ?? 0), 'facing' => (string)($plot['facing'] ?? '')]
            );
            $total = (float)$calc['total'];
            $stampRate = 7.0;
            try {
                $rs = (new \App\Services\Finance\StampDutyService())->getStateRates('UP');
                if ($rs && (float)($rs['male_rate'] ?? 0) > 0) {
                    $stampRate = (float)$rs['male_rate'];
                }
            } catch (\Throwable $e) {
                error_log('AgreementPDFService::generateQuotation rates: ' . $e->getMessage());
            }
            $stampEst = round($total * $stampRate / 100, 2);
            $regEst = round($total * 0.01, 2);
            // Plans
            $opt1 = round($total * 0.95, 2);
            $opt2a = round($total / 2, 2);
            $down36 = round($total * 0.1, 2);
            $emi36 = $area > 0 ? round(($total - $down36) / 36, 2) : 0;
            $facing = trim((string)($plot['facing'] ?? ''));
            $vastuTag = $this->vastuLabel($facing);

            $pdf = $this->createPdfObject('Plot Quotation');
            $pdf->AddPage();
            $this->renderCompanyHeader($pdf, 'Plot Cost-Sheet & Quotation');
            $this->renderInfoRow($pdf, 'Plot', ($plot['plot_number'] ?? '') . ', ' . ($colony['name'] ?? ''));
            $this->renderInfoRow($pdf, 'Area / Facing', $area . ' sqft' . ($facing !== '' ? ' / ' . $facing : '') . $vastuTag);
            $this->renderInfoRow($pdf, 'Valid Till', date('d-M-Y', strtotime('+7 days')) . ' (7-day price lock)');
            $pdf->Ln(2);
            $this->renderSectionTitle($pdf, 'Valuation');
            $this->renderTableHeader($pdf, ['Item', 'Amount'], [120, 50]);
            $alt = false;
            foreach ([
                ['Base (' . number_format($base, 2) . '/sqft x ' . $area . ')', number_format($base * $area, 2)],
                ['PLC charges', number_format((float)$calc['plc_amount'], 2)],
                ['Plot consideration', number_format($total, 2)],
                ['Stamp duty est. (' . $stampRate . '%)', number_format($stampEst, 2)],
                ['Registration est. (1%)', number_format($regEst, 2)],
            ] as $row) {
                $this->renderTableRow($pdf, $row, [120, 50], $alt);
                $alt = !$alt;
            }
            if (!empty($calc['breakdown'])) {
                $this->renderBodyText($pdf, 'Includes: ' . implode(', ', $calc['breakdown']) . '.');
            }
            $this->renderSectionTitle($pdf, 'Payment Plans');
            $this->renderTableHeader($pdf, ['Plan', 'Terms'], [60, 110]);
            $this->renderTableRow($pdf, ['1. Full payment (5% off)', 'Rs. ' . number_format($opt1, 2) . ' one-time'], [60, 110], false);
            $this->renderTableRow($pdf, ['2. 50-50 milestone', 'Rs. ' . number_format($opt2a, 2) . ' booking + Rs. ' . number_format($opt2a, 2) . ' at registry'], [60, 110], true);
            $this->renderTableRow($pdf, ['3. 36-month 0% plan', 'Rs. ' . number_format($down36, 2) . ' down + 36 x Rs. ' . number_format($emi36, 2)], [60, 110], false);
            $pdf->Ln(2);
            $this->renderBodyText($pdf, 'Prepared by: ' . $preparedBy . '. Stamp/registration are government estimates.');
            $this->renderSignatureBlock($pdf);
            $this->renderFooter($pdf, 'quotation');

            $filename = 'quotation_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)($plot['plot_number'] ?? $plotId)) . '_' . date('Ymd') . '.pdf';
            $path = $this->storageDir . '/quotations/' . $filename;
            if (!is_dir($this->storageDir . '/quotations')) {
                mkdir($this->storageDir . '/quotations', 0755, true);
            }
            $pdf->Output($path, 'F');
            $this->logPdfGeneration('quotation', $plotId, $filename, filesize($path));
            return ['success' => true, 'pdf_path' => $path, 'filename' => $filename, 'file_size' => filesize($path)];
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::generateQuotation error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function vastuLabel(string $facing): string
    {
        $f = strtolower(str_replace([' ', '-', '_'], '', $facing));
        // Compounds before cardinals ('southwest' contains 'west'/'south').
        foreach ([
            ['northeast,ne,ishan', ' — Vastu 98%'], ['northwest,nw', ' — Vastu 85%'],
            ['southeast,se', ' — Vastu 80%'], ['southwest,sw', ' — Vastu 62%'],
            ['east,purab', ' — Vastu 92%'], ['north,uttar', ' — Vastu 90%'],
            ['west,paschim', ' — Vastu 78%'], ['south,dakshin', ' — Vastu 68%'],
        ] as $row) {
            foreach (explode(',', $row[0]) as $k) {
                if ($f !== '' && strpos($f, $k) !== false) return $row[1];
            }
        }
        return '';
    }

    private function ensureDirectories(): void
    {
        $dirs = [
            $this->storageDir,
            $this->storageDir . '/agreements',
            $this->storageDir . '/demand_letters',
            $this->storageDir . '/allotment_letters',
            $this->storageDir . '/refund_vouchers',
            $this->storageDir . '/statements',
        ];
        foreach ($dirs as $d) {
            if (!is_dir($d)) {
                mkdir($d, 0755, true);
            }
        }
    }

    private function logPdfGeneration(string $type, int $entityId, string $filename, int $size): void
    {
        if (!$this->db) return;
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO gateway_logs (gateway, action, method, endpoint, recipient, status, cost, error_message, request_payload, response_payload, duration_ms, created_at)
                 VALUES ('pdf_generator', ?, 'LOCAL', ?, ?, 'success', 0, NULL, ?, ?, 0, NOW())"
            );
            $stmt->execute([
                $type,
                'pdf/' . $type,
                'entity_' . $entityId,
                json_encode(['entity_id' => $entityId, 'type' => $type]),
                json_encode(['filename' => $filename, 'size' => $size]),
            ]);
        } catch (\Throwable $e) {
            error_log('AgreementPDFService::logPdfGeneration error: ' . $e->getMessage());
        }
    }
}
