<?php

namespace App\Services\Finance;

use TCPDF;

/**
 * Render an EMI statement (EMIStatementService output) as a PDF document.
 *
 * English text only: TCPDF core fonts cannot shape Devanagari. The document is
 * a statement, not a demand notice - no signatures, no statutory claims.
 */
class EMIStatementPdfService
{
    public function generate(array $statement): string
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('APS Dream Home');
        $pdf->SetAuthor('APS Dream Home');
        $pdf->SetTitle('EMI Statement');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->AddPage();

        $b   = $statement['booking'] ?? [];
        $sch = $statement['schedule'] ?? [];
        $late = $statement['late'] ?? [];
        $off = $statement['offer'] ?? [];
        $reg = $statement['registration'] ?? [];
        $can = $statement['cancellation'] ?? [];

        $money = static fn($v): string => 'Rs ' . number_format((float)$v, 2);

        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 9, 'APS DREAM HOME', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(0, 5, 'EMI Statement / Key Facts', 0, 1, 'C');
        $pdf->Cell(0, 5, 'Generated: ' . (string)($statement['generated_at'] ?? date('Y-m-d H:i:s')), 0, 1, 'C');
        $pdf->Line(12, $pdf->GetY() + 1, 198, $pdf->GetY() + 1);
        $pdf->Ln(3);

        $this->section($pdf, 'Booking & Customer');
        $this->kv($pdf, 'Booking No', (string)($b['booking_number'] ?? '-'));
        $this->kv($pdf, 'Customer', (string)($b['customer'] ?? '-'));
        $this->kv($pdf, 'Plot', trim((string)($b['plot'] ?? '')) . ' ' . (string)($b['colony'] ?? ''));
        $this->kv($pdf, 'Booking date', (string)($b['booking_date'] ?? '-'));
        $this->kv($pdf, 'Booking status', (string)($b['status'] ?? '-'));
        $this->kv($pdf, 'Stage', (string)($b['stage'] ?? ($b['status'] ?? '-')));
        $this->kv($pdf, 'Total plot value', $money($b['total_plot_value'] ?? 0));
        $this->kv($pdf, 'Agreement value', $money($b['agreement_value'] ?? 0));

        $this->section($pdf, 'EMI Schedule Summary');
        $this->kv($pdf, 'Scheduled amount', $money($sch['scheduled'] ?? 0));
        $this->kv($pdf, 'Paid', $money($sch['paid'] ?? 0));
        $this->kv($pdf, 'Outstanding', $money($sch['outstanding'] ?? 0));
        $this->kv($pdf, 'Overdue (' . (int)($sch['overdue_rows'] ?? 0) . ' rows)', $money($sch['overdue_amount'] ?? 0));
        $this->kv($pdf, 'Interest already paid', $money($sch['interest_paid'] ?? 0));
        $this->kv($pdf, 'Interest remaining', $money($sch['interest_remaining'] ?? 0));
        $this->kv($pdf, 'Next due date', (string)($sch['next_due'] ?? '-'));

        $fy = is_array($statement['interest_by_fy'] ?? null) ? $statement['interest_by_fy'] : [];
        if ($fy) {
            $this->section($pdf, 'Interest Paid by Financial Year (Apr-Mar)');
            foreach ($fy as $label => $amt) {
                $this->kv($pdf, (string)$label, $money($amt));
            }
        }

        $this->section($pdf, 'Interest-Free Offer');
        if (!empty($off['available'])) {
            $this->kv($pdf, 'Status', !empty($off['active']) ? 'Active' : 'Not active');
            $this->kv($pdf, 'Interest-free months', (string)(int)($off['interest_free_months'] ?? 0));
            $this->kv($pdf, 'Interest waived so far', $money($off['waived_interest'] ?? 0));
            $this->kv($pdf, 'Loan', (string)($off['loan_number'] ?? ('#' . (int)($off['loan_id'] ?? 0))));
            $this->kv($pdf, 'Loan balance', $money($off['balance_amount'] ?? 0));
        }
        $this->note($pdf, (string)($off['note'] ?? ''));
        if ((float)($off['applied_waived'] ?? 0) > 0) {
            $this->kv($pdf, 'Interest already waived', $money($off['applied_waived']));
        }
        if (empty($off['available']) && !empty($off['quote']) && is_array($off['quote'])) {
            $q = $off['quote'];
            $this->kv($pdf, 'Offer quote (indicative)', 'normal EMI ' . $money($q['normal_emi'] ?? 0) . ' -> offer EMI ' . $money($q['offer_emi'] ?? 0));
            $this->kv($pdf, 'Possible savings', $money($q['total_savings'] ?? 0) . ' (' . (string)($q['savings_percentage'] ?? 0) . '%)');
        }

        $this->section($pdf, 'Late-Payment Interest');
        $this->kv($pdf, 'Recorded by system', $money($late['recorded_penalty'] ?? 0));
        $this->kv($pdf, 'Indicative estimate', $money($late['estimated_penalty'] ?? 0));
        $this->kv($pdf, 'Grace period', (int)($late['grace_days'] ?? 5) . ' days, then ' . (string)($late['penalty_rate_pa'] ?? 18) . '% p.a.');
        $this->kv($pdf, 'Waiver window', (int)($late['interest_free_months'] ?? 36) . ' months from booking (valid till ' . (string)($late['waiver_until'] ?? '-') . ')');
        $this->kv($pdf, 'Overdue rows in waiver window', (string)(int)($late['rows_in_waiver_window'] ?? 0));

        $this->section($pdf, 'Registration');
        $this->kv($pdf, 'Status', (string)($reg['status'] ?? '-'));
        $this->kv($pdf, 'Interest applies', !empty($reg['interest_applies']) ? 'Yes' : 'No');
        $this->note($pdf, (string)($reg['note'] ?? ''));

        $this->section($pdf, 'If Cancelled Today (estimate)');
        $this->kv($pdf, 'Days since booking', (string)(int)($can['days_since_booking'] ?? 0));
        $this->kv($pdf, 'Deduction slab', (int)($can['slab_pct'] ?? 0) . '% of ' . $money($can['consideration'] ?? 0));
        $this->kv($pdf, 'Deduction', $money($can['deduction'] ?? 0));
        $this->kv($pdf, 'Paid to date', $money($can['paid_to_date'] ?? 0));
        $this->kv($pdf, 'Estimated refund', $money($can['refund_estimate'] ?? 0));
        $this->kv($pdf, 'Non-refundable token', $money($can['non_refundable_token'] ?? 0));
        $this->kv($pdf, 'Booking amount paid', $money($can['booking_amount_paid'] ?? 0));
        foreach (($can['slab_table'] ?? []) as $tier) {
            $this->kv($pdf, 'Slab - ' . (string)($tier[0] ?? ''), (int)($tier[1] ?? 0) . '%');
        }

        $rows = is_array($sch['rows'] ?? null) ? $sch['rows'] : [];
        if ($rows) {
            $pdf->AddPage();
            $this->section($pdf, 'Payment Schedule');
            $pdf->SetFont('helvetica', 'B', 8);
            foreach ([['#', 12], ['Due date', 26], ['Amount', 30], ['Principal', 30], ['Interest', 30], ['Paid', 30], ['Status', 28]] as $h) {
                $pdf->Cell($h[1], 6, $h[0], 1, 0, 'C');
            }
            $pdf->Ln();
            $pdf->SetFont('helvetica', '', 8);
            foreach ($rows as $r) {
                $pdf->Cell(12, 5, (string)(int)$r['installment_no'], 1, 0, 'C');
                $pdf->Cell(26, 5, (string)$r['due_date'], 1, 0, 'C');
                $pdf->Cell(30, 5, number_format((float)$r['amount'], 2), 1, 0, 'R');
                $pdf->Cell(30, 5, number_format((float)$r['principal'], 2), 1, 0, 'R');
                $pdf->Cell(30, 5, number_format((float)$r['interest'], 2), 1, 0, 'R');
                $pdf->Cell(30, 5, number_format((float)$r['paid_amount'], 2), 1, 0, 'R');
                $pdf->Cell(28, 5, ucfirst((string)$r['status']), 1, 1, 'C');
            }
        }

        $pdf->Ln(4);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->MultiCell(0, 4, 'This is a system-generated statement, not a demand notice. Figures are calculated from the live schedule. The late charge estimate follows company policy; the recorded figure is what the system has applied. Cancellation figures are estimates; final settlement is approved by management. The token amount is non-refundable.', 0, 'L');

        return (string)$pdf->Output('emi_statement.pdf', 'S');
    }

    private function section(TCPDF $pdf, string $title): void
    {
        $pdf->Ln(2);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetFillColor(235, 240, 248);
        $pdf->Cell(0, 7, $title, 0, 1, 'L', true);
        $pdf->SetFont('helvetica', '', 9);
    }

    private function kv(TCPDF $pdf, string $label, string $value): void
    {
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(62, 6, $label, 0, 0, 'L');
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(0, 6, $value, 0, 1, 'L');
    }

    private function note(TCPDF $pdf, string $text): void
    {
        if ($text === '') {
            return;
        }
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->MultiCell(0, 4, $text, 0, 'L');
    }
}
