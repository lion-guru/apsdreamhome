<?php

namespace App\Http\Controllers\Admin;

/**
 * CaAiAgentController - CA-style AI assistant for accounts/tax desk (advisory only).
 *
 * Surfaces GST charge-head mapping status, EMI head classification,
 * month-end close checklist, invoice split hints and tax-compliance reminders.
 * It does NOT give tax advice, does not compute tax liability, and does not
 * move money. Human CA/accountant must review before filing/payment/invoice.
 */
class CaAiAgentController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $gstHeads = $this->gstChargeHeadStatus();
        $emiHeads = $this->emiHeadStatus($tid, $tidSql, $tidParams);
        $monthClose = $this->monthCloseChecklist($tid, $tidSql, $tidParams);
        $invoiceHints = $this->invoiceSplitHints($tid, $tidSql, $tidParams);
        $compliance = $this->complianceReminders($tid, $tidSql, $tidParams);

        $pendingCount = 0;
        $pendingCount += count(array_filter($gstHeads, static fn($h) => $h['status'] === ''));
        $pendingCount += count(array_filter($emiHeads, static fn($h) => $h['status'] === ''));
        $pendingCount += count(array_filter($monthClose, static fn($m) => $m['status'] === 'pending'));

        $suggestions = $this->buildSuggestions($gstHeads, $emiHeads, $monthClose, $compliance);
        $knowledge = $this->knowledgePack();
        $rag = $this->ragStatus();

        return $this->render('admin/ca_ai_agent/index', [
            'page_title' => 'CA AI Agent (Advisory)',
            'gst_heads' => $gstHeads,
            'emi_heads' => $emiHeads,
            'month_close' => $monthClose,
            'invoice_hints' => $invoiceHints,
            'compliance' => $compliance,
            'suggestions' => $suggestions,
            'knowledge' => $knowledge,
            'rag' => $rag,
            'pending_count' => $pendingCount,
        ]);
    }

    private function gstChargeHeadStatus(): array
    {
        $heads = [
            'land_plot_sale' => ['label' => 'Land / Plot sale', 'note' => 'Immovable property transfer; GST not applicable unless bundled with service/development.'],
            'development_infrastructure' => ['label' => 'Development / Infrastructure charge', 'note' => 'Road, sewer, park, electrification, boundary etc. Taxable candidate - CA confirm rate.'],
            'plc_amenities' => ['label' => 'PLC / Amenities charge', 'note' => 'Preferential location / amenity charges. Taxable candidate - CA confirm rate.'],
            'construction_service' => ['label' => 'Construction service', 'note' => 'If construction service is bundled. Taxable candidate - CA confirm rate/conditions.'],
            'maintenance_service' => ['label' => 'Maintenance / service fee', 'note' => 'Monthly maintenance or service charges. Taxable candidate - CA confirm rate.'],
            'processing_convenience' => ['label' => 'Processing / convenience fee', 'note' => 'Booking processing or convenience fees. Taxable candidate - CA confirm rate.'],
            'late_penalty' => ['label' => 'Late fee / penalty', 'note' => 'EMI/booking late fee or penalty. Taxable candidate - CA confirm rate.'],
            'emi_interest' => ['label' => 'EMI interest', 'note' => 'Pure interest on finance/credit; exempt candidate - CA confirm nature.'],
            'govt_charges' => ['label' => 'Govt stamp / registration fee', 'note' => 'Pass-through government charges; not collected as GST by us.'],
        ];

        $out = [];
        foreach ($heads as $slug => $meta) {
            try {
                $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1", ['gst_head_' . $slug . '_status']);
                $status = trim((string) ($row['value'] ?? ''));
                $rateRow = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1", ['gst_head_' . $slug . '_rate']);
                $rate = trim((string) ($rateRow['value'] ?? ''));
            } catch (\Throwable $e) {
                error_log('CaAiAgentController::gstChargeHeadStatus ' . $slug . ': ' . $e->getMessage());
                $status = '';
                $rate = '';
            }
            $out[] = array_merge($meta, ['slug' => $slug, 'status' => $status, 'rate' => $rate]);
        }
        return $out;
    }

    private function emiHeadStatus(int $tid, string $tidSql, array $tidParams): array
    {
        $heads = [
            'emi_principal' => ['label' => 'EMI Principal', 'type' => 'non_taxable', 'note' => 'Principal recovery; not a taxable supply by itself.'],
            'emi_interest' => ['label' => 'EMI Interest', 'type' => 'exempt_candidate', 'note' => 'Pure finance interest; exempt candidate - CA confirm loan/credit nature.'],
            'emi_late_fee' => ['label' => 'EMI Late Fee', 'type' => 'taxable_candidate', 'note' => 'Late payment fee; taxable candidate - CA confirm.'],
            'emi_processing_fee' => ['label' => 'EMI Processing Fee', 'type' => 'taxable_candidate', 'note' => 'One-time processing/convenience fee; taxable candidate - CA confirm.'],
            'emi_penalty' => ['label' => 'EMI Penalty', 'type' => 'taxable_candidate', 'note' => 'Penalty for default; taxable candidate - CA confirm.'],
        ];

        $out = [];
        foreach ($heads as $slug => $meta) {
            $count = 0;
            try {
                $countSql = "SELECT COUNT(*) FROM booking_payment_schedules WHERE 1=1{$tidSql}";
                $row = $this->db->fetch($countSql, $tidParams);
                $count = (int) (is_array($row) ? (array_values($row)[0] ?? 0) : 0);
            } catch (\Throwable $e) {
                error_log('CaAiAgentController::emiHeadStatus count ' . $slug . ': ' . $e->getMessage());
            }
            $out[] = array_merge($meta, ['slug' => $slug, 'schedule_count' => $count, 'status' => '']);
        }
        return $out;
    }

    private function monthCloseChecklist(int $tid, string $tidSql, array $tidParams): array
    {
        $items = [
            ['id' => 'reconcile_cashbook', 'label' => 'Reconcile cashbook / bank / UPI / gateway settlements', 'status' => 'pending'],
            ['id' => 'verify_rent_receipts', 'label' => 'Match rent receipts to rental_payments with actual collection proof', 'status' => 'pending'],
            ['id' => 'review_overdue_emi', 'label' => 'Review overdue EMIs/dues before dunning/escalation', 'status' => 'pending'],
            ['id' => 'verify_commission_tds', 'label' => 'Verify commission eligibility, refunds/clawbacks, and TDS before payout', 'status' => 'pending'],
            ['id' => 'check_payout_kyc', 'label' => 'Check payout KYC/bank details and minimum payout threshold', 'status' => 'pending'],
            ['id' => 'review_gst_invoices', 'label' => 'Review GST invoices/input credits/expense proofs', 'status' => 'pending'],
            ['id' => 'rera_legal_docs', 'label' => 'Confirm RERA/NOC/legal docs for projects before customer-facing claims', 'status' => 'pending'],
            ['id' => 'monetization_signoff', 'label' => 'Owner sign-off on monetization numbers and refunds', 'status' => 'pending'],
        ];

        foreach ($items as &$item) {
            try {
                if ($item['id'] === 'verify_rent_receipts') {
                    $row = $this->db->fetch("SELECT COUNT(*) AS cnt FROM rental_payments WHERE 1=1{$tidSql}", $tidParams);
                    $item['count'] = (int) (is_array($row) ? (array_values($row)[0] ?? 0) : 0);
                } elseif ($item['id'] === 'review_overdue_emi') {
                    $row = $this->db->fetch("SELECT COUNT(*) AS cnt FROM booking_payment_schedules WHERE status IN ('pending','overdue') AND due_date < CURDATE(){$tidSql}", $tidParams);
                    $item['count'] = (int) (is_array($row) ? (array_values($row)[0] ?? 0) : 0);
                } elseif ($item['id'] === 'verify_commission_tds') {
                    $row = $this->db->fetch("SELECT COUNT(*) AS cnt FROM mlm_commission_ledger WHERE status = 'pending'{$tidSql}", $tidParams);
                    $item['count'] = (int) (is_array($row) ? (array_values($row)[0] ?? 0) : 0);
                } else {
                    $item['count'] = null;
                }
            } catch (\Throwable $e) {
                error_log('CaAiAgentController::monthCloseChecklist ' . $item['id'] . ': ' . $e->getMessage());
                $item['count'] = null;
            }
        }
        unset($item);
        return $items;
    }

    private function invoiceSplitHints(int $tid, string $tidSql, array $tidParams): array
    {
        $hints = [
            ['head' => 'Land Value', 'gst' => 'Non-GST by default', 'hint' => 'Keep land/plot sale value separate from service charges in invoice. CA confirm if pure land transfer.'],
            ['head' => 'Development Charge', 'gst' => 'Taxable candidate', 'hint' => 'Road, sewer, park, electrification etc. GST rate/conditions CA confirm.'],
            ['head' => 'PLC / Amenities', 'gst' => 'Taxable candidate', 'hint' => 'Preferential location / amenity charges. GST rate CA confirm.'],
            ['head' => 'Govt Charges', 'gst' => 'Pass-through', 'hint' => 'Stamp duty / registration fee pass-through; no GST collected by us.'],
        ];
        return $hints;
    }

    private function complianceReminders(int $tid, string $tidSql, array $tidParams): array
    {
        $reminders = [];
        try {
            $row = $this->db->fetch("SELECT COUNT(*) AS cnt FROM gst_invoices WHERE DATE(created_at) >= DATE_FORMAT(CURDATE(), '%Y-%m-01'){$tidSql}", $tidParams);
            $reminders['gst_invoices_this_month'] = (int) (is_array($row) ? (array_values($row)[0] ?? 0) : 0);
        } catch (\Throwable $e) {
            error_log('CaAiAgentController::complianceReminders gst_invoices: ' . $e->getMessage());
            $reminders['gst_invoices_this_month'] = 0;
        }
        try {
            $row = $this->db->fetch("SELECT COUNT(*) AS cnt FROM legal_deadlines WHERE deadline_date < CURDATE() AND LOWER(COALESCE(status,'')) NOT IN ('done','completed','closed','resolved'){$tidSql}", $tidParams);
            $reminders['legal_overdue'] = (int) (is_array($row) ? (array_values($row)[0] ?? 0) : 0);
        } catch (\Throwable $e) {
            error_log('CaAiAgentController::complianceReminders deadlines: ' . $e->getMessage());
            $reminders['legal_overdue'] = 0;
        }
        $reminders['gst_config_status'] = $this->gstConfiguredCount();
        return $reminders;
    }

    private function gstConfiguredCount(): int
    {
        $heads = ['land_plot_sale','development_infrastructure','plc_amenities','construction_service','maintenance_service','processing_convenience','late_penalty','emi_interest','govt_charges'];
        $count = 0;
        foreach ($heads as $slug) {
            try {
                $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1", ['gst_head_' . $slug . '_status']);
                $v = trim((string) ($row['value'] ?? ''));
                if ($v !== '') {
                    $count++;
                }
            } catch (\Throwable $e) {
                // skip
            }
        }
        return $count;
    }

    private function buildSuggestions(array $gstHeads, array $emiHeads, array $monthClose, array $compliance): array
    {
        $s = [];
        $s[] = ['priority' => 'high', 'title' => 'Human CA review boundary', 'body' => 'This desk is advisory only. CA/accountant must verify GST/TDS applicability, rates, ledgers, invoices, and filings before any payment, return, or legal submission. Do not guess tax rates.'];
        $unconfigured = count(array_filter($gstHeads, static fn($h) => $h['status'] === ''));
        if ($unconfigured > 0) {
            $s[] = ['priority' => 'high', 'title' => 'GST charge-heads not configured', 'body' => $unconfigured . ' charge-head(s) still "Not configured". Confirm with CA before saving GST treatment/rate.'];
        }
        $emiTaxable = count(array_filter($emiHeads, static fn($h) => $h['type'] === 'taxable_candidate'));
        if ($emiTaxable > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'EMI charge heads need CA classification', 'body' => $emiTaxable . ' EMI-related head(s) are taxable candidates. Classify interest vs late fee/penalty/processing with CA.'];
        }
        $pendingClose = count(array_filter($monthClose, static fn($m) => $m['status'] === 'pending'));
        if ($pendingClose > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'Month-close items pending', 'body' => $pendingClose . ' month-close checklist item(s) pending. Complete with CA sign-off before filing.'];
        }
        if ((int) ($compliance['legal_overdue'] ?? 0) > 0) {
            $s[] = ['priority' => 'high', 'title' => 'Legal deadlines overdue', 'body' => $compliance['legal_overdue'] . ' legal deadline(s) overdue. Coordinate with lawyer before customer-facing claims.'];
        }
        $s[] = ['priority' => 'medium', 'title' => 'Month-end close routine', 'body' => 'Reconcile cashbook/bank/UPI/gateway, verify rent receipts, confirm commission ledger, review refunds/chargebacks, lock GST invoice summary, and get CA sign-off before filing.'];
        return $s;
    }

    private function ragStatus(): array
    {
        $out = ['available' => false, 'label' => 'RAG status unavailable', 'detail' => 'Knowledge search not checked.'];
        try {
            if (!class_exists('App\\Services\\AI\\RAGService')) {
                $out['detail'] = 'RAGService class not loaded.';
                return $out;
            }
            $health = \App\Services\AI\RAGService::getInstance()->getHealth();
            $out['available'] = !empty($health['ok']);
            $out['label'] = $out['available'] ? 'RAG knowledge available' : 'RAG knowledge degraded';
            $chunks = $health['chunks'] ?? $health['total_chunks'] ?? null;
            $out['detail'] = $chunks !== null
                ? ('Chunks/index: ' . (string) $chunks . '. Use for reference only; tax treatment must be verified by CA.')
                : 'Use for reference only; tax treatment must be verified by CA/accountant.';
        } catch (\Throwable $e) {
            error_log('CaAiAgentController::ragStatus: ' . $e->getMessage());
            $out['detail'] = 'RAG health check failed. Use manual CA/accountant verification.';
        }
        return $out;
    }

    private function knowledgePack(): array
    {
        return [
            [
                'title' => 'GST charge-head classification (CA sign-off required)',
                'items' => [
                    'Classify every charge head separately: land/plot value, development/infrastructure, PLC/amenities, construction service, maintenance, processing/convenience, late fee/penalty, interest, govt pass-through.',
                    'Do not apply a guessed GST rate. Keep "Not configured" until CA confirms applicability, rate, SAC/HSN treatment, and invoice wording.',
                    'For pure land transfer, keep land value separate from any service/construction component; CA confirms contract structure.',
                    'Govt charges (stamp duty/registration) are pass-through; do not collect as company GST output unless CA confirms otherwise.',
                ],
            ],
            [
                'title' => 'EMI / receipt accounting',
                'items' => [
                    'Split EMI receipts into principal, interest, late fee, penalty, processing fee; never post as one mixed bucket.',
                    'Interest/late-fee/penalty tax treatment can differ; CA confirms before GST posting.',
                    'Match every receipt to booking/payment schedule and bank/UPI/gateway proof before marking collected.',
                    'Refunds/chargebacks need owner approval + CA review for tax reversal/adjustment impact.',
                ],
            ],
            [
                'title' => 'Invoice & month-close controls',
                'items' => [
                    'Invoice should show clear line items: land value, development/service charges, taxes (only configured), and govt pass-through.',
                    'Month close: reconcile cashbook/bank/UPI/gateway, confirm rent receipts, review commission/TDS, lock GST summary, then CA sign-off.',
                    'No payout without KYC/bank proof, commission eligibility check, refund/clawback check, and TDS treatment review.',
                    'Keep evidence: invoice, receipt, bank statement line, approval note, and ledger entry reference.',
                ],
            ],
            [
                'title' => 'Compliance escalation',
                'items' => [
                    'If GST head is unconfigured, block "final tax" claim in UI/docs and escalate to owner+CA.',
                    'If legal deadline is overdue, hold customer-facing legal claim and coordinate with Lawyer AI/Legal desk.',
                    'Before filing/payment: CA confirms numbers; accounts executes; owner approves exceptions/refunds.',
                ],
            ],
        ];
    }
}
