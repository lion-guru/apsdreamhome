<?php
/**
 * cron_ai_employee.php — AI employee worker.
 * Claims up to N pending tasks per active AI employee (resolved by role +
 * accepted task types, never by display name).
 * Usage: php scripts/cron_ai_employee.php [--tasks=3] [--dry-run]
 */
require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

use App\Services\AIEmployeeService;

$tasks = 3;
$dryRun = false;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--tasks=')) {
        $tasks = max(1, (int) substr($arg, 8));
    }
    if ($arg === '--dry-run') {
        $dryRun = true;
    }
}

$svc = new AIEmployeeService();
$db = App\Core\Database\Database::getInstance();

// Recover abandoned claims (worker crash/timeout) before doing anything.
$recovered = $svc->recoverStaleClaims();
if ($recovered > 0) {
    echo "recovered $recovered stale claimed task(s)\n";
}

// Ecosystem pre-pass: inquiry capture -> lead -> qualifier chain
// (telecaller -> qualifier) + due followup drafts (followup role).
// Employees are resolved by ROLE + accepted task type (#13), never by
// display name — renaming staff in the desk must not break the chains.
$telecaller = $svc->findActiveByRole('telecaller');
$vivaan = $svc->findActiveForTaskType('qualify_lead', 'qualifier');
$sahil = $svc->findActiveForTaskType('followup_draft', 'followup');

if ($telecaller && $vivaan) {
    $inqs = $db->fetchAll("SELECT * FROM inquiries WHERE is_read = 0 OR status IN ('new','pending') ORDER BY id ASC LIMIT 5") ?: [];
    echo "pre-pass ({$telecaller['name']}->qualifier): " . count($inqs) . " unread inquiries\n";
    foreach ($inqs as $q) {
        if ($dryRun) {
            printf("dry-run: would wire inquiry %d (%s) -> lead; queue qualify_lead for %s\n", $q['id'], $q['phone'] ?? 'no phone', $vivaan['name']);
            continue;
        }
        $leadId = App\Services\Lead\LeadService::wireFromInquiry([
            'name' => $q['name'] ?? '',
            'phone' => $q['phone'] ?? '',
            'email' => $q['email'] ?? '',
            'type' => $q['type'] ?? 'property_inquiry',
            'message' => $q['message'] ?? '',
        ]);
        if ($leadId) {
            $queuedId = $svc->enqueue((int) $vivaan['id'], 'qualify_lead', (int) $leadId, ['from_role' => 'telecaller', 'inquiry_id' => $q['id']]);
            if ($queuedId <= 0) {
                echo "inquiry {$q['id']} -> lead $leadId created; qualify_lead refused ({$vivaan['name']} task-type config) — inquiry left open\n";
                continue;
            }
            $db->execute("UPDATE inquiries SET is_read = 1, status = 'completed' WHERE id = ?", [$q['id']]);
            echo "inquiry {$q['id']} -> lead $leadId -> {$vivaan['name']} queued\n";

            // Speed-to-lead SLA: inquiry age at capture
            $waitMin = 0;
            if (!empty($q['created_at'])) {
                $waitMin = round((time() - strtotime($q['created_at'])) / 60, 1);
            }
            $db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by) VALUES (?, 'note', ?, '0')",
                [$leadId, "[speed-to-lead] Inquiry->lead in {$waitMin} min (SLA 15 min)" . ($waitMin > 15 ? ' — SLA BREACH' : '')]
            );
            if ($waitMin > 15) {
                echo "  SLA breach: {$waitMin} min (>15)\n";
            }
        }
    }
}

// Resell (owner-listing) inquiries -> lead -> qualifier, same chain as
// contact inquiries above. Scoped to listing_type='user' ONLY: the
// ~2.7k historical company inquiries stay untouched (no flood), while
// new Discover/chat inquiries become trackable CRM leads the AI
// qualifier drafts follow-ups for.
if ($vivaan) {
    $resells = $db->fetchAll("SELECT pi.*, up.name AS listing_name FROM property_inquiries pi LEFT JOIN user_properties up ON up.id = pi.listing_id WHERE pi.listing_type = 'user' AND pi.status = 'new' ORDER BY pi.id ASC LIMIT 5") ?: [];
    echo "resell pre-pass: " . count($resells) . " new resell inquiries\n";
    foreach ($resells as $q) {
        if ($dryRun) {
            printf("dry-run: would wire resell inquiry %d (%s, listing %s) -> lead; queue qualify_lead for %s\n", $q['id'], $q['phone'] ?? 'no phone', $q['listing_id'] ?? '?', $vivaan['name']);
            continue;
        }
        $leadId = App\Services\Lead\LeadService::wireFromInquiry([
            'name' => $q['name'] ?? '',
            'phone' => $q['phone'] ?? '',
            'email' => $q['email'] ?? '',
            'type' => 'property_inquiry',
            'property_interest' => $q['listing_name'] ?? ('Resell listing #' . ($q['listing_id'] ?? '')),
            'message' => trim(($q['message'] ?? '') . ' [Resell inquiry #' . $q['id'] . ', listing #' . ($q['listing_id'] ?? '') . ']'),
        ]);
        if ($leadId) {
            $queuedId = $svc->enqueue((int) $vivaan['id'], 'qualify_lead', (int) $leadId, ['inquiry_source' => 'resell', 'property_inquiry_id' => $q['id'], 'listing_id' => $q['listing_id']]);
            if ($queuedId <= 0) {
                echo "resell inquiry {$q['id']} -> lead $leadId created; qualify_lead refused ({$vivaan['name']} task-type config) — inquiry left new\n";
                continue;
            }
            $db->execute("UPDATE property_inquiries SET status = 'contacted' WHERE id = ?", [$q['id']]);
            echo "resell inquiry {$q['id']} -> lead $leadId -> {$vivaan['name']} queued\n";
            $waitMin = 0;
            if (!empty($q['created_at'])) {
                $waitMin = round((time() - strtotime($q['created_at'])) / 60, 1);
            }
            $db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by) VALUES (?, 'note', ?, '0')",
                [$leadId, "[resell speed-to-lead] Inquiry->lead in {$waitMin} min (SLA 15 min)" . ($waitMin > 15 ? ' — SLA BREACH' : '')]
            );
        }
    }
}

if ($sahil) {
    $due = $db->fetchAll("SELECT id, lead_id FROM followups WHERE status = 'pending' AND followup_date <= CURDATE() ORDER BY followup_date ASC LIMIT 3") ?: [];
    foreach ($due as $fu) {
        $leadId = (int) ($fu['lead_id'] ?? 0);
        // Orphan guard: never queue work for a hard-deleted/missing lead.
        if ($leadId <= 0 || !$svc->leadIsLive($leadId)) {
            echo "skip followup {$fu['id']}: lead {$leadId} missing or deleted\n";
            continue;
        }
        // Dedupe: one open task per followup (or per lead+type) is enough.
        $dup = $svc->findOpenDuplicate('followup_draft', $leadId, ['followup_id' => (int) $fu['id']]);
        if ($dup !== null) {
            echo "skip followup {$fu['id']}: task #{$dup} already open for this followup/lead\n";
            continue;
        }
        if ($dryRun) {
            printf("dry-run: would queue followup_draft for %s (followup %d, lead %d)\n", $sahil['name'], $fu['id'], $leadId);
            continue;
        }
        $svc->enqueue((int) $sahil['id'], 'followup_draft', $leadId, ['followup_id' => $fu['id']]);
        echo "followup {$fu['id']} (lead {$fu['lead_id']}) -> {$sahil['name']} queued\n";
    }
}

// EMI nudges (data-ready guard: only overdue WITH user) — finance-role
// employee accepting notify_stale tasks (#13). Money-adjacent: resolved
// STRICTLY by role, never the cross-role fallback (a paused finance seat
// must leave the task pending, not hand EMI drafts to a telecaller).
$financeSeat = $svc->findActiveByRoleForType('finance', 'notify_stale');
if (!$financeSeat) {
    echo "emi nudges skipped: no active finance seat accepting notify_stale\n";
} else {
    $overdue = $db->fetchAll("SELECT s.id, pb.customer_id AS user_id, (s.amount - COALESCE(s.paid_amount, 0)) AS amount
                              FROM booking_payment_schedules s
                              JOIN plot_bookings pb ON pb.id = s.booking_id
                              WHERE s.status IN ('pending','overdue','partial') AND s.due_date < CURDATE()
                                AND pb.customer_id IS NOT NULL AND s.deleted_at IS NULL
                              ORDER BY s.due_date ASC LIMIT 3") ?: [];
    foreach ($overdue as $od) {
        $dup = $svc->findOpenDuplicate('notify_stale', 0, ['schedule_id' => (int) $od['id']]);
        if ($dup !== null) {
            // If the open EMI task sits on a non-finance seat it can never run
            // (role policy). Move it to the finance seat instead of leaving it
            // pending forever.
            $moved = $dryRun ? false : $svc->reassignOpenTask((int) $dup, (int) $financeSeat['id']);
            echo "skip emi {$od['id']}: task #{$dup} already open for this schedule"
                . ($moved ? " - reassigned to {$financeSeat['name']}" : '') . "\n";
            continue;
        }
        if ($dryRun) {
            printf("dry-run: would queue notify_stale for %s (schedule %d, user %d, Rs %s)\n", $financeSeat['name'], $od['id'], $od['user_id'], $od['amount']);
            continue;
        }
        $svc->enqueue((int) $financeSeat['id'], 'notify_stale', 0, ['schedule_id' => $od['id'], 'user_id' => $od['user_id'], 'amount' => $od['amount']]);
        echo "emi overdue {$od['id']} (user {$od['user_id']}, Rs {$od['amount']}) -> {$financeSeat['name']} queued\n";
    }
}

$employees = $db->fetchAll("SELECT * FROM ai_employees WHERE status = 'active' ORDER BY id");
if (empty($employees)) {
    echo "No active AI employees — activate via /admin/ai-employee\n";
    exit(0);
}

foreach ($employees as $emp) {
    echo "=== {$emp['name']} ({$emp['role']}) ===\n";
    for ($i = 1; $i <= $tasks; $i++) {
        if ($dryRun) {
            // Mirror the worker approval gate: unapproved manual tasks are
            // shown as awaiting, never as "would run".
            $pend = $db->fetchAll("SELECT id, type, lead_id, payload FROM ai_employee_tasks WHERE employee_id = ? AND status = 'pending' ORDER BY id ASC LIMIT 10", [$emp['id']]) ?: [];
            $next = null;
            $refused = 0;
            $awaiting = 0;
            foreach ($pend as $cand) {
                // Mirror runNext(): task types disabled for this employee are skipped.
                if (!$svc->employeeAllowsType($emp, (string) ($cand['type'] ?? ''))) { continue; }
                $pl = json_decode((string) ($cand['payload'] ?? ''), true) ?: [];
                $ap = $pl['_approval'] ?? null;
                if (!empty($ap['required']) && ($ap['status'] ?? '') !== 'approved') { $awaiting++; continue; }
                // Mirror runNext(): money-adjacent tasks never run on a foreign seat.
                $seat = $svc->seatMayRunTask($emp, $cand);
                if (!$seat['allowed']) { $refused++; continue; }
                $next = $cand;
                break;
            }
            if (!$next) {
                echo "dry-run: queue empty" . ($awaiting ? " ({$awaiting} awaiting approval)" : "") . ($refused ? " ({$refused} blocked by role policy)" : "") . "\n";
                break;
            }
            $orphan = (int) ($next['lead_id'] ?? 0) > 0 && !$svc->leadIsLive((int) $next['lead_id'])
                ? " — WARNING: lead {$next['lead_id']} is missing/deleted, the run would fail"
                : "";
            echo "dry-run: would run task {$next['id']} ({$next['type']}, lead {$next['lead_id']}){$orphan}\n";
            // Nothing is consumed in a dry run; show one task per employee, not N copies.
            break;
        }
        $r = $svc->runNext((int) $emp['id']);
        if (empty($r['success'])) {
            echo "run $i: " . ($r['error'] ?? 'no work') . "\n";
            break;
        }
        echo "task {$r['task_id']} done\n";
    }
}

// Persist the derived workload cache once per worker run (never from a GET page).
if (!$dryRun) {
    $svc->refreshWorkload();
}
exit(0);
