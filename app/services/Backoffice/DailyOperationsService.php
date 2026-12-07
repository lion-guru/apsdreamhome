<?php
/**
 * Module 5: DailyOperationsService
 * Handles attendance, leave, payslips, leads, operations log, reports
 */

namespace App\Services\Backoffice;

use App\Core\Middleware\TenantContext;
use App\Traits\ServiceTenantTrait;

class DailyOperationsService
{
    use ServiceTenantTrait;

    private $pdo;

    public function __construct($pdo = null)
    {
        $this->pdo = $pdo;
        if ($this->pdo === null) {
            try {
                $db = \App\Core\Database\Database::getInstance();
                $this->pdo = $db->getPdo();
            } catch (\Throwable $e) {
                $this->pdo = null;
            }
        }
    }

    private function getTenantId(): int
    {
        try {
            return TenantContext::getId();
        } catch (\Throwable $e) {
            return 1;
        }
    }

    private function tJoin(string $alias): string
    {
        return $this->getTenantId() > 1 ? " AND {$alias}.tenant_id = ?" : '';
    }

    private function tEnd(): string
    {
        return $this->getTenantId() > 1 ? ' AND tenant_id = ?' : '';
    }

    private function tVal(): array
    {
        $tid = $this->getTenantId();
        return $tid > 1 ? [$tid] : [];
    }

    private function fetchAll($sql, $params = [])
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('DailyOperationsService::fetchAll: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchOne($sql, $params = [])
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('DailyOperationsService::fetchOne: ' . $e->getMessage());
            return null;
        }
    }

    private function execute($sql, $params = [])
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return (int) $this->pdo->lastInsertId();
        } catch (\Throwable $e) {
            error_log('DailyOperationsService::execute: ' . $e->getMessage());
            return 0;
        }
    }

    /* ── ATTENDANCE ────────────────────────────────────── */

    public function markAttendance(array $data)
    {
        $employeeId = (int)($data['employee_id'] ?? 0);
        $date = $data['attendance_date'] ?? date('Y-m-d');
        $status = $data['status'] ?? 'present';
        $checkIn = $data['check_in_time'] ?? null;
        $checkOut = $data['check_out_time'] ?? null;
        $hoursWorked = 0.0;
        $overtimeHours = 0.0;
        $lateMinutes = 0;

        if ($checkIn && $checkOut) {
            $in = strtotime($checkIn);
            $out = strtotime($checkOut);
            $hoursWorked = round(($out - $in) / 3600, 2);
            if ($hoursWorked < 0) $hoursWorked = 0;
            if ($hoursWorked > 8) $overtimeHours = round($hoursWorked - 8, 2);
            $workStart = strtotime($date . ' 09:30');
            if ($in > $workStart) $lateMinutes = (int)(($in - $workStart) / 60);
        }

        $insertData = $this->tenantInsertData();
        $columns = "employee_id,attendance_date,status,check_in_time,check_out_time,hours_worked,overtime_hours,late_minutes,remarks";
        $values = "?,?,?,?,?,?,?,?,?";
        $params = [$employeeId,$date,$status,$checkIn,$checkOut,$hoursWorked,$overtimeHours,$lateMinutes,$data['remarks']??null];
        if (!empty($insertData)) {
            $columns .= ", " . implode(', ', array_keys($insertData));
            $values .= ", ?";
            $params = array_merge($params, array_values($insertData));
        }
        return $this->execute("INSERT INTO employee_attendance ($columns) VALUES ($values) ON DUPLICATE KEY UPDATE status=VALUES(status),check_in_time=VALUES(check_in_time),check_out_time=VALUES(check_out_time),hours_worked=VALUES(hours_worked),overtime_hours=VALUES(overtime_hours),late_minutes=VALUES(late_minutes),remarks=VALUES(remarks)", $params);
    }

    public function getAttendance($employeeId, $month)
    {
        return $this->fetchAll("SELECT * FROM employee_attendance WHERE employee_id=? AND DATE_FORMAT(attendance_date,'%Y-%m')=?" . $this->tenantWhere() . " ORDER BY attendance_date", array_merge([$employeeId, $month], $this->tVal()));
    }

    public function getMonthlyAttendance($month)
    {
        return $this->fetchAll("SELECT ea.*,u.name AS employee_name FROM employee_attendance ea LEFT JOIN users u ON ea.employee_id=u.id{$this->tJoin('u')} WHERE DATE_FORMAT(ea.attendance_date,'%Y-%m')=? ORDER BY ea.attendance_date,u.name", array_merge($this->tVal(), [$month]));
    }

    /* ── LEAVES ────────────────────────────────────────── */

    public function submitLeaveRequest(array $data)
    {
        $start = $data['start_date'] ?? '';
        $end = $data['end_date'] ?? '';
        $days = $data['total_days'] ?? 0;
        if (!$days && $start && $end) $days = round((strtotime($end) - strtotime($start)) / 86400 + 1, 1);
        $insertData = $this->tenantInsertData();
        $columns = "employee_id,leave_type,start_date,end_date,total_days,reason,status";
        $values = "?,?,?,?,?,?,?";
        $params = [
            (int)($data['employee_id']??0), $data['leave_type']??'casual', $start, $end, $days, $data['reason']??'', 'pending'
        ];
        if (!empty($insertData)) {
            $columns .= ", " . implode(', ', array_keys($insertData));
            $values .= ", ?";
            $params = array_merge($params, array_values($insertData));
        }
        return $this->execute("INSERT INTO employee_leave_requests ($columns) VALUES ($values)", $params);
    }

    public function approveLeave($leaveId, $approverId)
    {
        $sql = "UPDATE employee_leave_requests SET status='approved',approved_by=?,approval_date=CURDATE() WHERE id=?" . $this->tenantWhere();
        $params = [$approverId, $leaveId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $this->execute($sql, $params);
        return true;
    }

    public function rejectLeave($leaveId, $approverId, $reason)
    {
        $sql = "UPDATE employee_leave_requests SET status='rejected',approved_by=?,approval_date=CURDATE(),remarks=? WHERE id=?" . $this->tenantWhere();
        $params = [$approverId, $reason, $leaveId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $this->execute($sql, $params);
        return true;
    }

    public function getPendingLeaves()
    {
        // employee_leave_requests.employee_id FK -> employees.id (never users.id) — profile OR covers legacy_id
        return $this->fetchAll("SELECT lr.*,u.name AS employee_name FROM employee_leave_requests lr LEFT JOIN employee_profiles ep ON ep.legacy_id = lr.employee_id OR ep.user_id = lr.employee_id OR ep.id = lr.employee_id LEFT JOIN users u ON u.id = ep.user_id{$this->tJoin('u')} WHERE lr.status='pending' ORDER BY lr.created_at DESC", $this->tVal());
    }

    public function getAllLeaves($status = '')
    {
        $sql = "SELECT lr.*,u.name AS employee_name,a.name AS approver_name FROM employee_leave_requests lr LEFT JOIN employee_profiles ep ON ep.legacy_id = lr.employee_id OR ep.user_id = lr.employee_id OR ep.id = lr.employee_id LEFT JOIN users u ON u.id = ep.user_id{$this->tJoin('u')} LEFT JOIN users a ON lr.approved_by=a.id{$this->tJoin('a')}";
        $params = array_merge($this->tVal(), $this->tVal());
        if ($status) { $sql .= " WHERE lr.status=?"; $params[] = $status; }
        $sql .= " ORDER BY lr.created_at DESC";
        return $this->fetchAll($sql, $params);
    }

    /* ── PAYSLIPS ──────────────────────────────────────── */

    public function generatePayslip($employeeId, $month, $year)
    {
        // Check payroll period lock
        $period = $this->fetchOne("SELECT status FROM payroll_periods WHERE tenant_id=? AND period_month=? AND period_year=?", [$this->tenantId(), $month, $year]);
        if ($period && in_array($period['status'], ['locked', 'closed'])) {
            return ['error' => "Payroll period $month/$year is {$period['status']}. Cannot generate payslip."];
        }

        $emp = $this->fetchOne("SELECT * FROM users WHERE id=?{$this->tEnd()}", array_merge([$employeeId], $this->tVal()));
        if (!$emp) return ['error' => 'Employee not found'];

        $empExt = $this->fetchOne("SELECT * FROM employee_profiles WHERE user_id = ?", [$employeeId]);
        if (!$empExt) {
            $empExt = $this->fetchOne("SELECT * FROM employees WHERE user_id = ?", [$employeeId]);
        }
        if (!$empExt) return ['error' => 'Employee details not found'];
        $empTableId = (int)($empExt['legacy_id'] ?? $empExt['id'] ?? 0);
        $ctc = isset($empExt['salary']) ? (float)$empExt['salary'] : 50000.0;

        // Prefer the approved salary_structures row when one exists (either id
        // space — legacy rows use users.id, newer rows use employees.id).
        // Falls back to the legacy CTC formula when no structure is found.
        $struct = $this->fetchOne("SELECT * FROM salary_structures WHERE employee_id IN (?,?) AND status='active'" . $this->tenantWhere() . " ORDER BY effective_date DESC LIMIT 1", array_merge([$empTableId, $employeeId], $this->tVal()));
        if ($struct) {
            $basic = round((float)($struct['basic_salary'] ?? 0), 2);
            $hra = round((float)($struct['hra'] ?? 0), 2);
            $allowances = round((float)($struct['conveyance'] ?? 0) + (float)($struct['medical_allowance'] ?? 0) + (float)($struct['special_allowance'] ?? 0) + (float)($struct['other_allowances'] ?? 0) + (float)($struct['da'] ?? 0), 2);
            $pf = round((float)($struct['pf_employee'] ?? 0), 2);
            $esi = round((float)($struct['esi_employee'] ?? 0), 2);
            $pt = round((float)($struct['professional_tax'] ?? 0), 2);
            $tds = round((float)($struct['tds'] ?? 0), 2);
        } else {
            $basic = round($ctc * 0.60, 2);
            $hra = round($basic * 0.40, 2);
            $allowances = 15000.00;
            $pf = round($basic * 0.12, 2);
            $esi = $ctc < 21000 ? round($ctc * 0.0075, 2) : 0;
            $pt = $ctc > 15000 ? 200.00 : 0;

            $annual = $ctc * 12;
            $tds = 0.0;
            if ($annual > 1500000) $tds = round((($annual - 1500000) * 0.30 + 187500) / 12, 2);
            elseif ($annual > 1200000) $tds = round((($annual - 1200000) * 0.20 + 112500) / 12, 2);
            elseif ($annual > 900000) $tds = round((($annual - 900000) * 0.15 + 67500) / 12, 2);
            elseif ($annual > 600000) $tds = round((($annual - 600000) * 0.10 + 30000) / 12, 2);
            elseif ($annual > 300000) $tds = round((($annual - 300000) * 0.05) / 12, 2);
        }

        $daysInMonth = (int)date('t', mktime(0,0,0,$month,1,$year));
        // Canonical id space is employees.id (FK-proven); callers pass users.id.
        // $empTableId (resolved above from employees.user_id) is authoritative.
        $eid = (int)$empTableId;
        // LOP must see BOTH leave pipelines: backoffice requests AND HR-portal leaves.
        $leaves = $this->fetchAll("SELECT total_days FROM employee_leave_requests WHERE employee_id=? AND status='approved' AND MONTH(start_date)=? AND YEAR(start_date)=?" . $this->tenantWhere(), array_merge([$eid, $month, $year], $this->tVal()));
        $leaves2 = $this->fetchAll("SELECT total_days FROM employee_leaves WHERE employee_id=? AND status='approved' AND MONTH(start_date)=? AND YEAR(start_date)=?" . $this->tenantWhere(), array_merge([$eid, $month, $year], $this->tVal()));
        $lopDays = 0;
        foreach (array_merge($leaves, $leaves2) as $l) $lopDays += (int)$l['total_days'];

        $att = $this->fetchOne("SELECT COUNT(*) AS cnt FROM employee_attendance WHERE employee_id=? AND status='present' AND MONTH(attendance_date)=? AND YEAR(attendance_date)=?", [$eid, $month, $year]);
        $daysPresent = (int)($att['cnt'] ?? 0);
        if ($daysPresent === 0) $daysPresent = $daysInMonth - $lopDays;

        $dailyRate = $basic / max($daysInMonth, 1);
        $lopDeduction = round($dailyRate * $lopDays, 2);
        $deductions = round($pf + $esi + $pt + $lopDeduction, 2);
        $totalDeductions = round($tds + $deductions, 2);
        $gross = round($basic + $hra + $allowances, 2);
        $net = max(0, round($gross - $totalDeductions, 2));

        // Get or create payroll period (hoisted: both branches link to it)
        $period = $this->fetchOne("SELECT id FROM payroll_periods WHERE tenant_id=? AND period_month=? AND period_year=?", [$this->tenantId(), $month, $year]);
        $periodId = $period['id'] ?? null;
        if (!$periodId) {
            $this->execute("INSERT INTO payroll_periods (tenant_id, period_month, period_year, status) VALUES (?,?,?,'open')", [$this->tenantId(), $month, $year]);
            $periodId = (int)$this->pdo->lastInsertId();
        }

        $existing = $this->fetchOne("SELECT id, status FROM employee_payslips WHERE employee_id=? AND period_month=? AND period_year=?" . $this->tenantWhere(), array_merge([$empTableId, $month, $year], $this->tVal()));

        if ($existing) {
            // PAID SLIPS ARE IMMUTABLE - never touch them. One row per
            // (employee, period) per uniq_emp_period, so drafts update in place.
            if (($existing['status'] ?? '') === 'paid') {
                return ['error' => 'Payslip already paid for ' . $month . '/' . $year . ' — paid slips cannot be modified'];
            }
            $sql = "UPDATE employee_payslips SET basic_salary=?,hra=?,allowances=?,deductions=?,tds=?,pf=?,esi=?,professional_tax=?,net_salary=?,days_present=?,lop_days=?,payroll_period_id=?,status='draft' WHERE id=?" . $this->tenantWhere();
            $params = [$basic,$hra,$allowances,$deductions,$tds,$pf,$esi,$pt,$net,$daysPresent,$lopDays,$periodId,$existing['id']];
            $params = array_merge($params, $this->tVal());
            $this->execute($sql, $params);
            $payslipId = (int)$existing['id'];
        } else {
        $insertData = $this->tenantInsertData();
        $columns = "employee_id,period_month,period_year,basic_salary,hra,allowances,deductions,tds,pf,esi,professional_tax,net_salary,days_present,lop_days,status,payroll_period_id";
        $values = str_repeat('?,', 14) . "'draft',?";
        $params = [$empTableId,$month,$year,$basic,$hra,$allowances,$deductions,$tds,$pf,$esi,$pt,$net,$daysPresent,$lopDays,$periodId];
        if (!empty($insertData)) {
            $columns .= ", " . implode(', ', array_keys($insertData));
            $values .= ", ?";
            $params = array_merge($params, array_values($insertData));
        }
        $payslipId = $this->execute("INSERT INTO employee_payslips ($columns) VALUES ($values)", $params);
    }

        return ['id'=>$payslipId,'employee_id'=>$employeeId,'period_month'=>$month,'period_year'=>$year,'basic_salary'=>$basic,'hra'=>$hra,'allowances'=>$allowances,'deductions'=>$deductions,'tds'=>$tds,'pf'=>$pf,'esi'=>$esi,'professional_tax'=>$pt,'net_salary'=>$net,'days_present'=>$daysPresent,'lop_days'=>$lopDays,'status'=>'draft'];
    }

    public function getPayslipHistory($employeeId)
    {
        // payslips.employee_id canonical space = employees.id (legacy) — profile bridge gives legacy_id
        $empExt = $this->fetchOne("SELECT legacy_id AS id FROM employee_profiles WHERE user_id = ?", [$employeeId]);
        if (!$empExt) {
            $empExt = $this->fetchOne("SELECT id FROM employees WHERE user_id = ?", [$employeeId]);
        }
        if (!$empExt) return [];
        return $this->fetchAll("SELECT * FROM employee_payslips WHERE employee_id=?" . $this->tenantWhere() . " ORDER BY period_year DESC,period_month DESC", array_merge([$empExt['id']], $this->tVal()));
    }

    public function getAllPayslips($month = '', $year = '')
    {
        $sql = "SELECT ep.*,u.name AS employee_name FROM employee_payslips ep LEFT JOIN employee_profiles epp ON epp.legacy_id = ep.employee_id OR epp.user_id = ep.employee_id OR epp.id = ep.employee_id LEFT JOIN users u ON u.id = epp.user_id{$this->tJoin('u')} WHERE 1=1" . $this->tEnd();
        $params = $this->tVal();
        if ($month && $year) { $sql .= " AND ep.period_month=? AND ep.period_year=?"; $params[] = $month; $params[] = $year; }
        $sql .= " ORDER BY ep.period_year DESC,ep.period_month DESC,u.name";
        return $this->fetchAll($sql, $params);
    }

    public function getPayslipById($id)
    {
        return $this->fetchOne("SELECT ep.*,u.name AS employee_name,u.email AS employee_email FROM employee_payslips ep LEFT JOIN employee_profiles epp ON epp.legacy_id = ep.employee_id OR epp.user_id = ep.employee_id OR epp.id = ep.employee_id LEFT JOIN users u ON u.id = epp.user_id{$this->tJoin('u')} WHERE ep.id=?" . $this->tEnd(), array_merge($this->tVal(), [$id]));
    }

    public function payPayslip($payslipId, $paymentMode, $bankAccountId = null)
    {
        $payslip = $this->getPayslipById($payslipId);
        if (!$payslip) {
            throw new \Exception('Payslip not found');
        }
        if ($payslip['status'] === 'paid') {
            throw new \Exception('Payslip is already paid');
        }

        $netSalary = (float)$payslip['net_salary'];
        $employeeName = $payslip['employee_name'];
        $month = (int)$payslip['period_month'];
        $year = (int)$payslip['period_year'];
        $monthName = date('F', mktime(0, 0, 0, $month, 1, $year));

        $dbPaymentMode = 'cash';
        if ($paymentMode === 'bank') {
            $dbPaymentMode = 'bank_transfer';
            if (empty($bankAccountId)) {
                throw new \Exception('Bank account is required for bank payments');
            }
        } elseif ($paymentMode !== 'cash') {
            throw new \Exception('Invalid payment mode');
        }

        $adminId = $_SESSION['admin_id'] ?? null;

        $this->pdo->beginTransaction();
        try {
            $moneyService = new \App\Services\Accounting\MoneyWorkflowService();
            $txnResult = $moneyService->recordCashTransaction([
                'transaction_type' => 'payment',
                'amount' => $netSalary,
                'bank_account_id' => $paymentMode === 'bank' ? $bankAccountId : null,
                'party_name' => $employeeName,
                'narration' => "Salary payment for {$monthName} {$year} to {$employeeName}",
                'transaction_date' => date('Y-m-d'),
                'payment_mode' => $paymentMode === 'bank' ? 'bank' : 'cash',
                'reference_type' => 'payroll',
                'reference_id' => $payslipId,
                'recorded_by' => $adminId
            ]);

            $voucherNumber = $txnResult['voucher_number'] ?? null;

            $sql = "UPDATE employee_payslips SET status = 'paid', paid_date = CURDATE(), payment_mode = ?, transaction_ref = ?, paid_by = ? WHERE id = ?" . $this->tenantWhere();
            $params = [$dbPaymentMode, $voucherNumber, $adminId, $payslipId];
            if ($this->tenantId() > 1) $params[] = $this->tenantId();
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /* ── LEADS ─────────────────────────────────────────── 
     * NOTE (schema reconciliation): this section was written against a
     * fantasy `lead_pipeline` table (lead_name, contact fields, score,
     * follow_up_* columns) that never existed live. The work was folded
     * into the real CRM tables in later phases: leads (lead data),
     * lead_activities (timeline; lead_pipeline_activities never existed)
     * and lead_pipeline (per-lead stage/probability tracker, 0 rows).
     * The methods below map the backoffice form/view field names onto
     * those real columns. Fields with no column home are dropped
     * explicitly rather than silently: lead_type (leads.lead_category
     * holds the hot/warm/cold temperature, not a type) and budget_min
     * (leads.budget is a single amount; budget_max wins on write).
     */

    private function syncLeadPipeline(int $leadId, string $stage, float $probability, $expectedRevenue, $assignedTo): void
    {
        $tid = $this->tenantId();
        $this->execute("DELETE FROM lead_pipeline WHERE lead_id=? AND tenant_id=?", [$leadId, $tid]);
        $this->execute(
            "INSERT INTO lead_pipeline (tenant_id, lead_id, stage, probability, expected_revenue, assigned_to) VALUES (?,?,?,?,?,?)",
            [$tid, $leadId, $stage, $probability, $expectedRevenue ? (float)$expectedRevenue : 0, $assignedTo ? (int)$assignedTo : null]
        );
    }

    public function createLead(array $data)
    {
        $count = $this->fetchOne("SELECT COUNT(*) AS cnt FROM leads WHERE 1=1" . $this->tenantWhere(), $this->tVal());
        $num = ($count['cnt'] ?? 0) + 1;
        $leadNumber = 'APS-LD-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        $scoreMap = ['new'=>50,'contacted'=>60,'qualified'=>70,'viewing'=>80,'negotiation'=>90,'closed_won'=>100,'closed_lost'=>0,'on_hold'=>50];
        $status = $data['status'] ?? 'new';
        if (!isset($scoreMap[$status])) $status = 'new';

        $name = trim((string)($data['lead_name'] ?? $data['contact_name'] ?? ''));
        $budget = !empty($data['budget_max']) ? $data['budget_max'] : ($data['budget_min'] ?? null);
        $colonyId = null;
        if (!empty($data['colony_id'])) {
            $cRow = $this->fetchOne("SELECT id FROM colonies WHERE id=?" . $this->tenantWhere(), array_merge([(int)$data['colony_id']], $this->tVal()));
            $colonyId = $cRow ? (int)$data['colony_id'] : null;
        }
        $id = $this->execute(
            "INSERT INTO leads (tenant_id, lead_number, name, email, phone, source, property_interest, budget, location_preference, colony_id, message, assigned_to, priority, lead_score, status, created_by, next_activity_date)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $this->tenantId(), $leadNumber, $name,
                $data['contact_email'] ?? null, $data['contact_phone'] ?? null,
                $data['lead_source'] ?? 'other', $data['property_type'] ?? null,
                $budget, $data['preferred_location'] ?? null, $colonyId, $data['requirement_details'] ?? null,
                $data['assigned_to'] ?? null, $data['priority'] ?? 'warm',
                $scoreMap[$status], $status, $data['created_by'] ?? null,
                !empty($data['follow_up_date']) ? $data['follow_up_date'] : null,
            ]
        );
        if ($id) {
            $this->syncLeadPipeline($id, $status, (float)$scoreMap[$status], $budget, $data['assigned_to'] ?? null);
        }
        if ($id) {
            try {
                $slaLead = $this->fetchOne("SELECT lead_category, priority, lead_score FROM leads WHERE id=?", [$id]) ?: [];
                (new \App\Services\SLATriggerService())->onLeadCreated((int)$id, $slaLead);
            } catch (\Throwable $e) { error_log('DailyOperations SLA onLeadCreated: ' . $e->getMessage()); }
        }
        return $id;
    }

    public function updateLead($leadId, array $data)
    {
        $oldStatusRow = $this->fetchOne("SELECT status FROM leads WHERE id=?", [$leadId]);
        $oldStatus = $oldStatusRow['status'] ?? null;
        // Backoffice field name => real leads column (see section note above).
        $map = [
            'contact_phone' => 'phone',
            'contact_email' => 'email',
            'lead_source' => 'source',
            'property_type' => 'property_interest',
            'preferred_location' => 'location_preference',
            'requirement_details' => 'message',
            'assigned_to' => 'assigned_to',
            'priority' => 'priority',
            'status' => 'status',
            'closure_notes' => 'lost_reason',
            'follow_up_date' => 'next_activity_date',
        ];
        $sets = [];
        $params = [];
        if (isset($data['lead_name'])) { $sets[] = "name=?"; $params[] = $data['lead_name']; }
        elseif (isset($data['contact_name'])) { $sets[] = "name=?"; $params[] = $data['contact_name']; }
        foreach ($map as $field => $column) {
            if (array_key_exists($field, $data)) { $sets[] = "$column=?"; $params[] = $data[$field]; }
        }
        if (array_key_exists('colony_id', $data)) {
            $colonyId = null;
            if (!empty($data['colony_id'])) {
                $cRow = $this->fetchOne("SELECT id FROM colonies WHERE id=?" . $this->tenantWhere(), array_merge([(int)$data['colony_id']], $this->tVal()));
                $colonyId = $cRow ? (int)$data['colony_id'] : null;
            }
            $sets[] = "colony_id=?"; $params[] = $colonyId;
        }
        if (!empty($data['budget_max'])) { $sets[] = "budget=?"; $params[] = $data['budget_max']; }
        elseif (!empty($data['budget_min'])) { $sets[] = "budget=?"; $params[] = $data['budget_min']; }
        if (isset($data['status'])) {
            $scoreMap = ['new'=>50,'contacted'=>60,'qualified'=>70,'viewing'=>80,'negotiation'=>90,'closed_won'=>100,'closed_lost'=>0,'on_hold'=>50];
            $sets[] = "lead_score=?"; $params[] = $scoreMap[$data['status']] ?? 50;
        }
        if (!$sets) return false;
        $params[] = $leadId;
        $sql = "UPDATE leads SET " . implode(',',$sets) . " WHERE id=?" . $this->tenantWhere();
        $params = array_merge($params, $this->tVal());
        $this->execute($sql, $params);
        if (isset($data['status'])) {
            $lead = $this->getLeadById((int)$leadId);
            if ($lead) {
                $this->syncLeadPipeline((int)$leadId, (string)$data['status'], (float)($lead['score'] ?? 50), $lead['budget'] ?? null, $lead['assigned_to'] ?? null);
                try {
                    (new \App\Services\SLATriggerService())->onStatusChanged((int)$leadId, (string)($oldStatus ?? ''), (string)$data['status'], $lead);
                } catch (\Throwable $e) { error_log('DailyOperations SLA onStatusChanged: ' . $e->getMessage()); }
            }
        }
        return true;
    }

    private function leadSelect(string $alias = 'l'): string
    {
        // Real leads columns plus the backoffice view keys (lead_name,
        // contact_*, score, follow_up_date, ...) as aliases.
        return "$alias.*, $alias.name AS lead_name, $alias.name AS contact_name,
            $alias.phone AS contact_phone, $alias.email AS contact_email,
            $alias.source AS lead_source, NULL AS lead_type,
            $alias.property_interest AS property_type,
            $alias.lead_score AS score, $alias.budget AS budget_max, NULL AS budget_min,
            $alias.location_preference AS preferred_location,
            $alias.message AS requirement_details,
            DATE($alias.next_activity_date) AS follow_up_date,
            $alias.lost_reason AS closure_notes";
    }

    public function getLeadById($id)
    {
        $sql = "SELECT " . $this->leadSelect('lp') . ",u.name AS assigned_name FROM leads lp LEFT JOIN users u ON lp.assigned_to=u.id{$this->tJoin('u')} WHERE lp.id=?";
        return $this->fetchOne($sql, array_merge($this->tVal(), [$id]));
    }

    public function listLeads(array $filters = [])
    {
        $sql = "SELECT " . $this->leadSelect('lp') . ",u.name AS assigned_name FROM leads lp LEFT JOIN users u ON lp.assigned_to=u.id{$this->tJoin('u')} WHERE lp.deleted_at IS NULL";
        $params = $this->tVal();
        if (!empty($filters['status'])) { $sql .= " AND lp.status=?"; $params[]=$filters['status']; }
        if (!empty($filters['source'])) { $sql .= " AND lp.source=?"; $params[]=$filters['source']; }
        if (!empty($filters['type'])) { $sql .= " AND lp.lead_category=?"; $params[]=$filters['type']; }
        if (!empty($filters['priority'])) { $sql .= " AND lp.priority=?"; $params[]=$filters['priority']; }
        if (!empty($filters['search'])) { $sql .= " AND (lp.name LIKE ? OR lp.phone LIKE ? OR lp.email LIKE ?)"; $s='%'.$filters['search'].'%'; $params[]=$s; $params[]=$s; $params[]=$s; }
        $sql .= " ORDER BY lp.created_at DESC";
        if (!empty($filters['limit'])) { $sql .= " LIMIT ".(int)$filters['limit']." OFFSET ".(int)($filters['offset']??0); }
        return $this->fetchAll($sql, $params);
    }

    public function countLeads(array $filters = [])
    {




        $sql = "SELECT COUNT(*) AS cnt FROM leads WHERE deleted_at IS NULL";
        $params = [];
        if (!empty($filters['status'])) { $sql .= " AND status=?"; $params[]=$filters['status']; }
        $sql .= $this->tenantWhere();
        $params = array_merge($params, $this->tVal());
        $row = $this->fetchOne($sql, $params);
        return (int)($row['cnt'] ?? 0);
    }

    public function addLeadActivity($leadId, array $data)
    {
        // lead_activities is the real timeline table (lead_pipeline_activities
        // never existed). next_follow_up/outcome have no columns there — they
        // ride in metadata, and the follow-up date also lands on the lead row
        // (leads.next_activity_date) where the follow-up surfaces actually read.
        $meta = [];
        if (!empty($data['outcome'])) $meta['outcome'] = $data['outcome'];
        if (!empty($data['next_follow_up'])) $meta['next_follow_up'] = $data['next_follow_up'];
        $id = $this->execute(
            "INSERT INTO lead_activities (tenant_id, lead_id, activity_type, subject, description, activity_date, created_by, metadata) VALUES (?,?,?,?,?,?,?,?)",
            [
                $this->tenantId(), $leadId, $data['activity_type']??'note', $data['subject']??null,
                $data['description']??null, $data['activity_date']??date('Y-m-d H:i:s'),
                $data['created_by']??null, $meta ? json_encode($meta) : null,
            ]
        );
        if (!empty($data['next_follow_up'])) {
            $sql = "UPDATE leads SET next_activity_date=? WHERE id=?" . $this->tenantWhere();
            $params = [$data['next_follow_up'], $leadId];
            if ($this->tenantId() > 1) $params[] = $this->tenantId();
            $this->execute($sql, $params);
        }
        return $id;
    }

    public function getLeadTimeline($leadId)
    {
        return $this->fetchAll("SELECT la.*,u.name AS creator_name FROM lead_activities la LEFT JOIN users u ON la.created_by=u.id{$this->tJoin('u')} WHERE la.lead_id=? ORDER BY la.activity_date DESC, la.id DESC", array_merge($this->tVal(), [$leadId]));
    }

    public function advanceLeadStage($leadId, $newStage)
    {
        $valid = ['new','contacted','qualified','viewing','negotiation','closed_won','closed_lost','on_hold'];
        if (!in_array($newStage, $valid)) return false;
        $lead = $this->getLeadById($leadId);
        if (!$lead) return false;
        $oldStage = $lead['status'];
        $scoreMap = ['new'=>50,'contacted'=>60,'qualified'=>70,'viewing'=>80,'negotiation'=>90,'closed_won'=>100,'closed_lost'=>0,'on_hold'=>50];
        $sets = "status=?,lead_score=?,updated_at=NOW()"; $params = [$newStage, $scoreMap[$newStage]??50];
        if ($newStage === 'closed_won') { $sets .= ",is_converted=1,converted_at=NOW()"; }
        $params[] = $leadId;
        $sql = "UPDATE leads SET $sets WHERE id=?" . $this->tenantWhere();
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $this->execute($sql, $params);
        $this->syncLeadPipeline((int)$leadId, $newStage, (float)($scoreMap[$newStage]??50), $lead['budget'] ?? null, $lead['assigned_to'] ?? null);
        $this->addLeadActivity($leadId, ['activity_type'=>'status_change','subject'=>"Stage: $oldStage -> $newStage",'description'=>"Advanced from $oldStage to $newStage",'created_by'=>$lead['assigned_to']??null]);
        return true;
    }

    public function getLeadPipelineSummary()
    {
        $tsql = $this->tenantWhere();
        $tparams = $this->tVal();
        $stages = $this->fetchAll("SELECT status AS stage,COUNT(*) AS count,AVG(lead_score) AS avg_score,AVG(DATEDIFF(COALESCE(last_activity_at,created_at),created_at)) AS avg_days FROM leads WHERE deleted_at IS NULL {$tsql} GROUP BY status ORDER BY FIELD(status,'new','contacted','qualified','viewing','negotiation','closed_won','closed_lost','on_hold')", $tparams);
        foreach ($stages as &$s) { $s['status'] = $s['stage']; }
        unset($s);
        $total = $this->fetchOne("SELECT COUNT(*) AS cnt FROM leads WHERE deleted_at IS NULL {$tsql}", $tparams);
        $won = $this->fetchOne("SELECT COUNT(*) AS cnt FROM leads WHERE deleted_at IS NULL AND status IN ('closed_won','converted') {$tsql}", $tparams);
        $rate = ($total['cnt']??0) > 0 ? round(($won['cnt']??0)/($total['cnt']??1)*100,1) : 0;
        return ['stages'=>$stages,'total'=>(int)($total['cnt']??0),'won'=>(int)($won['cnt']??0),'conversion_rate'=>$rate];
    }

    public function getLeadSummary()
    {
        $tsql = $this->tenantWhere();
        $tparams = $this->tVal();
        $byStatus = $this->fetchAll("SELECT status AS stage,COUNT(*) AS count FROM leads WHERE deleted_at IS NULL {$tsql} GROUP BY status ORDER BY FIELD(status,'new','contacted','qualified','viewing','negotiation','closed_won','closed_lost','on_hold')", $tparams);
        foreach ($byStatus as &$s) { $s['status'] = $s['stage']; }
        unset($s);
        return [
            'by_source' => $this->fetchAll("SELECT source AS lead_source,COUNT(*) AS count FROM leads WHERE deleted_at IS NULL {$tsql} GROUP BY source ORDER BY count DESC", $tparams),
            'by_priority' => $this->fetchAll("SELECT priority,COUNT(*) AS count FROM leads WHERE deleted_at IS NULL {$tsql} GROUP BY priority ORDER BY FIELD(priority,'hot','warm','cold','medium','dead')", $tparams),
            'by_status' => $byStatus,
        ];
    }

    /* ── OPERATIONS LOG ────────────────────────────────── */

    public function logOperation(array $data)
    {
        $insertData = $this->tenantInsertData();
        if (!empty($insertData)) {
            $columns = "log_date,log_type,colony_id,plot_id,description,amount,party_name,party_type,status,priority,assigned_to,completed_at,notes,created_by, tenant_id";
            $values = str_repeat('?,', 14) . '?';
            $params = [
                $data['log_date']??date('Y-m-d'), $data['log_type']??'other', $data['colony_id']??null, $data['plot_id']??null,
                $data['description']??'', $data['amount']??null, $data['party_name']??'', $data['party_type']??'other',
                $data['status']??'pending', $data['priority']??'medium', $data['assigned_to']??null,
                $data['completed_at']??null, $data['notes']??null, $data['created_by']??null, $this->tenantId()
            ];
        } else {
            $columns = "log_date,log_type,colony_id,plot_id,description,amount,party_name,party_type,status,priority,assigned_to,completed_at,notes,created_by";
            $values = str_repeat('?,', 13) . '?';
            $params = [
                $data['log_date']??date('Y-m-d'), $data['log_type']??'other', $data['colony_id']??null, $data['plot_id']??null,
                $data['description']??'', $data['amount']??null, $data['party_name']??'', $data['party_type']??'other',
                $data['status']??'pending', $data['priority']??'medium', $data['assigned_to']??null,
                $data['completed_at']??null, $data['notes']??null, $data['created_by']??null
            ];
        }
        return $this->execute("INSERT INTO daily_operations_log ($columns) VALUES ($values)", $params);
    }

    public function getOperationsLog($date = '', array $filters = [])
    {
        $sql = "SELECT dol.*,u.name AS assigned_name,c.name AS colony_name FROM daily_operations_log dol LEFT JOIN users u ON dol.assigned_to=u.id{$this->tJoin('u')} LEFT JOIN colonies c ON dol.colony_id=c.id WHERE 1=1" . $this->tenantWhereForAlias('dol');
        $params = array_merge($this->tVal(), $this->tVal()); $wh = [];
        if ($date) { $wh[]="dol.log_date=?"; $params[]=$date; }
        if (!empty($filters['log_type'])) { $wh[]="dol.log_type=?"; $params[]=$filters['log_type']; }
        if (!empty($filters['status'])) { $wh[]="dol.status=?"; $params[]=$filters['status']; }
        if ($wh) $sql .= " AND " . implode(' AND ',$wh);
        $sql .= " ORDER BY dol.log_date DESC,dol.created_at DESC";
        return $this->fetchAll($sql, $params);
    }

    /* ── REPORTS ───────────────────────────────────────── */

    public function getReportList()
    {
        return $this->fetchAll("SELECT * FROM report_definitions WHERE is_active=1" . $this->tenantWhere() . " ORDER BY report_name", $this->tVal());
    }

    public function executeReport($reportId, array $params, $executedBy)
    {
        $report = $this->fetchOne("SELECT * FROM report_definitions WHERE id=?" . $this->tenantWhere(), array_merge([$reportId], $this->tVal()));
        if (!$report) return ['error' => 'Report not found'];
        $insertData = $this->tenantInsertData();
        $columns = "report_id,executed_by,parameters_used,status";
        $values = "?,?,?,'running'";
        $execParams = [$reportId, $executedBy, json_encode($params)];
        if (!empty($insertData)) {
            $columns .= ", " . implode(', ', array_keys($insertData));
            $values .= ", ?";
            $execParams = array_merge($execParams, array_values($insertData));
        }
        $execId = $this->execute("INSERT INTO report_executions ($columns) VALUES ($values)", $execParams);
        try {
            $sql = $report['sql_template'];
            $pdoParams = [];
            foreach ($params as $key => $val) { $sql = str_replace(":$key", "?", $sql); $pdoParams[] = $val; }
            $result = $this->fetchAll($sql, $pdoParams);
            $rowCount = count($result);
            $this->execute("UPDATE report_executions SET end_time=NOW(),row_count=?,status='completed' WHERE id=?" . $this->tenantWhere(), array_merge([$rowCount, $execId], $this->tVal()));
            $this->execute("UPDATE report_definitions SET last_run_at=NOW() WHERE id=?" . $this->tenantWhere(), array_merge([$reportId], $this->tVal()));
            return ['rows'=>$result,'row_count'=>$rowCount,'execution_id'=>$execId];
        } catch (\Throwable $e) {
            $this->execute("UPDATE report_executions SET end_time=NOW(),status='failed',error_message=? WHERE id=?" . $this->tenantWhere(), array_merge([$e->getMessage(), $execId], $this->tVal()));
            return ['error'=>$e->getMessage()];
        }
    }

    public function getReportHistory($reportId, $limit = 20)
    {
        return $this->fetchAll("SELECT re.*,u.name AS executed_by_name FROM report_executions re LEFT JOIN users u ON re.executed_by=u.id{$this->tJoin('u')} WHERE re.report_id=?" . $this->tenantWhereForAlias('re') . " ORDER BY re.created_at DESC LIMIT $limit", array_merge($this->tVal(), [$reportId], $this->tVal()));
    }

    /* ── DASHBOARD ─────────────────────────────────────── */

    public function getDashboardStats()
    {
        $today = date('Y-m-d');
        $month = date('Y-m');
        $tsql = $this->tenantWhere();
        $tparams = $this->tVal();
        $todayOps = $this->fetchOne("SELECT COUNT(*) AS cnt FROM daily_operations_log WHERE log_date=?" . $tsql, array_merge([$today], $tparams));
        $activeLeads = $this->fetchOne("SELECT COUNT(*) AS cnt FROM leads WHERE deleted_at IS NULL AND status NOT IN ('closed_won','closed_lost','converted')" . $tsql, $tparams);
        $pendingLeaves = $this->fetchOne("SELECT COUNT(*) AS cnt FROM employee_leave_requests WHERE status='pending'" . $tsql, $tparams);
        $presentToday = $this->fetchOne("SELECT COUNT(*) AS cnt FROM employee_attendance WHERE attendance_date=?" . $tsql, array_merge([$today], $tparams));
        $totalEmp = $this->fetchOne("SELECT COUNT(*) AS cnt FROM users WHERE role='employee'" . $tsql, $tparams);
        $reportsMonth = $this->fetchOne("SELECT COUNT(*) AS cnt FROM report_executions WHERE DATE_FORMAT(created_at,'%Y-%m')=?" . $tsql, array_merge([$month], $tparams));
        $attendancePct = ($totalEmp['cnt']??0) > 0 ? round(($presentToday['cnt']??0)/($totalEmp['cnt']??1)*100,1) : 0;

        return [
            'today_ops'=>(int)($todayOps['cnt']??0),'active_leads'=>(int)($activeLeads['cnt']??0),
            'pending_leaves'=>(int)($pendingLeaves['cnt']??0),'attendance_pct'=>$attendancePct,
            'present_today'=>(int)($presentToday['cnt']??0),'total_employees'=>(int)($totalEmp['cnt']??0),
            'reports_this_month'=>(int)($reportsMonth['cnt']??0),
        ];
    }

    public function getEmployees()
    {
        return $this->fetchAll("SELECT id,name,email FROM users WHERE role='employee'{$this->tEnd()} ORDER BY name", $this->tVal());
    }

    public function getColonies()
    {
        return $this->fetchAll("SELECT id,name FROM colonies ORDER BY name");
    }

    public function getPlots($colonyId = 0)
    {
        if ($colonyId) return $this->fetchAll("SELECT id,plot_number AS plot_no FROM plots WHERE colony_id=? ORDER BY plot_number", [$colonyId]);
        return $this->fetchAll("SELECT id,plot_number AS plot_no FROM plots ORDER BY plot_number");
    }
}
