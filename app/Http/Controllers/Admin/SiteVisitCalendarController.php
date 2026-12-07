<?php

namespace App\Http\Controllers\Admin;

/**
 * SiteVisitCalendarController — month calendar of site visits with
 * same-assignee conflict detection (read-only).
 *
 * Conflicts: two visits for the same assignee (assigned_to, else
 * agent_id) on the same date whose [visit_time, +duration) windows overlap.
 */
class SiteVisitCalendarController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $monthParam = (string) ($_GET['month'] ?? date('Y-m'));
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) !== 1) {
            $monthParam = date('Y-m');
        }
        [$year, $month] = array_map('intval', explode('-', $monthParam));
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));

        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND sv.tenant_id = ?" : "";
        $params = [$start, $end];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $visits = $this->db->fetchAll(
            "SELECT sv.id, sv.visit_date, sv.visit_time, sv.duration_minutes, sv.status,
                    sv.visitor_name, sv.assigned_to, sv.agent_id,
                    c.name AS colony_name, u.name AS assignee_name
             FROM site_visits sv
             LEFT JOIN colonies c ON c.id = sv.colony_id
             LEFT JOIN users u ON u.id = COALESCE(sv.assigned_to, sv.agent_id)
             WHERE sv.visit_date BETWEEN ? AND ?{$tidSql}
             ORDER BY sv.visit_date ASC, sv.visit_time ASC",
            $params
        ) ?: [];

        // Group by date + detect same-assignee overlaps.
        $byDate = [];
        $conflicts = [];
        $windows = []; // "assigneeId|date" => list of [startTs, endTs, visitId]
        foreach ($visits as $v) {
            $byDate[$v['visit_date']][] = $v;
            $assignee = (int) ($v['assigned_to'] ?: $v['agent_id'] ?: 0);
            if ($assignee <= 0 || empty($v['visit_time'])) {
                continue;
            }
            $startTs = strtotime($v['visit_date'] . ' ' . $v['visit_time']);
            $mins = max(15, (int) ($v['duration_minutes'] ?? 60));
            $endTs = $startTs + $mins * 60;
            $key = $assignee . '|' . $v['visit_date'];
            foreach ($windows[$key] ?? [] as [$oStart, $oEnd, $oId]) {
                if ($startTs < $oEnd && $oStart < $endTs) {
                    $conflicts[] = [
                        'assignee_id' => $assignee,
                        'assignee_name' => $v['assignee_name'] ?? ('#' . $assignee),
                        'date' => $v['visit_date'],
                        'visit_ids' => [(int) $oId, (int) $v['id']],
                    ];
                }
            }
            $windows[$key][] = [$startTs, $endTs, (int) $v['id']];
        }
        $conflictVisitIds = [];
        foreach ($conflicts as $c) {
            foreach ($c['visit_ids'] as $vid) {
                $conflictVisitIds[$vid] = true;
            }
        }

        $firstDow = (int) date('N', strtotime($start)); // 1=Mon..7=Sun
        $daysInMonth = (int) date('t', strtotime($start));
        $prevMonth = date('Y-m', strtotime($start . ' -1 month'));
        $nextMonth = date('Y-m', strtotime($start . ' +1 month'));

        return $this->render('admin/site_visits/calendar', [
            'page_title' => 'Site Visit Calendar',
            'month_param' => $monthParam,
            'month_label' => date('F Y', strtotime($start)),
            'by_date' => $byDate,
            'conflicts' => $conflicts,
            'conflict_visit_ids' => $conflictVisitIds,
            'first_dow' => $firstDow,
            'days_in_month' => $daysInMonth,
            'prev_month' => $prevMonth,
            'next_month' => $nextMonth,
            'total_visits' => count($visits),
        ]);
    }
}
