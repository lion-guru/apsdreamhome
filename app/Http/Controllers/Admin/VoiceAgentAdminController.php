<?php

namespace App\Http\Controllers\Admin;

use App\Traits\TenantAwareTrait;

class VoiceAgentAdminController extends AdminController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/admin';
        $this->data = [];
    }

    public function index()
    {
        $this->requireAdmin();
        $this->redirect('/admin/voice-users/dashboard');
    }

    public function dashboard()
    {
        $this->requireAdmin();

        try {
            $todayCalls = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_sessions WHERE DATE(created_at) = CURDATE()")['c'] ?? 0;
            $connected = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_sessions WHERE DATE(created_at) = CURDATE() AND status = 'completed'")['c'] ?? 0;
            $interested = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_sessions WHERE DATE(created_at) = CURDATE() AND (customer_response = 'interested' OR interest_level IN ('hot','warm'))")['c'] ?? 0;
            $bookings = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_extracted_leads WHERE auto_created_lead_id IS NOT NULL AND DATE(created_at) = CURDATE()")['c'] ?? 0;
        } catch (\Throwable $e) {
            $todayCalls = 0; $connected = 0; $interested = 0; $bookings = 0;
        }

        $conversionRate = $todayCalls > 0 ? round(($interested / $todayCalls) * 100, 1) : 0;

        try {
            $callTrend = $this->db->fetchAll("
                SELECT DATE(created_at) as date, 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM ai_call_sessions 
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC
            ");
        } catch (\Throwable $e) {
            $callTrend = [];
        }

        try {
            $leadSources = $this->db->fetchAll("
                SELECT interest_level, COUNT(*) as count 
                FROM ai_call_extracted_leads 
                GROUP BY interest_level
            ");
        } catch (\Throwable $e) {
            $leadSources = [];
        }

        try {
            $recentCalls = $this->db->fetchAll("
                SELECT s.*, l.name as lead_name, l.phone as lead_phone,
                       sc.script_name as script_name
                FROM ai_call_sessions s
                LEFT JOIN leads l ON l.id = s.lead_id
                LEFT JOIN ai_call_scripts sc ON sc.script_code = s.script_template AND sc.tenant_id = ?
                ORDER BY s.created_at DESC
                LIMIT 10
            ", [$this->tenantId()]);
        } catch (\Throwable $e) {
            error_log('VoiceAgentAdminController::dashboard recentCalls: ' . $e->getMessage());
            $recentCalls = [];
        }

        try {
            $avgRow = $this->db->fetch("SELECT AVG(duration_seconds) AS d FROM ai_call_sessions WHERE DATE(created_at) = CURDATE() AND duration_seconds > 0");
            $avgSec = (int)($avgRow['d'] ?? 0);
            $avgDuration = sprintf('%d:%02d', intdiv($avgSec, 60), $avgSec % 60);
        } catch (\Throwable $e) {
            $avgDuration = '0:00';
        }

        return $this->render('admin/voice-users/dashboard', [
            'page_title' => 'Voice users Dashboard',
            'today_calls' => $todayCalls,
            'connected' => $connected,
            'interested' => $interested,
            'bookings' => $bookings,
            'conversion_rate' => $conversionRate,
            'call_trend' => $callTrend,
            'lead_sources' => $leadSources,
            'stats' => [
                'total_calls' => (int)$todayCalls,
                'connected' => (int)$connected,
                'converted' => (int)$bookings,
                'avg_duration' => $avgDuration,
            ],
            'recentCalls' => $recentCalls,
        ]);
    }

    public function history()
    {
        $this->requireAdmin();

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $filters = [];
        $params = [];
        $where = '';

        if (!empty($_GET['status'])) {
            $where .= " AND s.status = ?";
            $params[] = $_GET['status'];
            $filters['status'] = $_GET['status'];
        }
        if (!empty($_GET['outcome'])) {
            $where .= " AND s.customer_response = ?";
            $params[] = $_GET['outcome'];
            $filters['outcome'] = $_GET['outcome'];
        }
        if (!empty($_GET['script'])) {
            $where .= " AND s.script_template = ?";
            $params[] = $_GET['script'];
            $filters['script'] = $_GET['script'];
        }
        if (!empty($_GET['date_from'])) {
            $where .= " AND DATE(s.created_at) >= ?";
            $params[] = $_GET['date_from'];
            $filters['date_from'] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $where .= " AND DATE(s.created_at) <= ?";
            $params[] = $_GET['date_to'];
            $filters['date_to'] = $_GET['date_to'];
        }
        if (!empty($_GET['search'])) {
            $where .= " AND (l.name LIKE ? OR l.phone LIKE ? OR s.phone LIKE ?)";
            $searchTerm = '%' . $_GET['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $filters['search'] = $_GET['search'];
        }

        try {
            $total = $this->db->fetch("
                SELECT COUNT(*) as c
                FROM ai_call_sessions s
                LEFT JOIN leads l ON l.id = s.lead_id
                WHERE 1=1 $where
            ", $params)['c'] ?? 0;

            $calls = $this->db->fetchAll("
                SELECT s.*, l.name as lead_name, l.phone as lead_phone, l.property_interest,
                       sc.script_name as script_name
                FROM ai_call_sessions s
                LEFT JOIN leads l ON l.id = s.lead_id
                LEFT JOIN ai_call_scripts sc ON sc.script_code = s.script_template AND sc.tenant_id = ?
                WHERE 1=1 $where
                ORDER BY s.created_at DESC
                LIMIT $perPage OFFSET $offset
            ", array_merge([$this->tenantId()], $params));
        } catch (\Throwable $e) {
            error_log('VoiceAgentAdminController::history: ' . $e->getMessage());
            $total = 0;
            $calls = [];
        }

        $totalPages = max(1, (int)ceil($total / $perPage));

        try {
            $scriptsList = $this->db->fetchAll("SELECT script_code, script_name FROM ai_call_scripts WHERE tenant_id = ? AND is_active = 1 ORDER BY script_name", [$this->tenantId()]);
        } catch (\Throwable $e) {
            $scriptsList = [];
        }

        return $this->render('admin/voice-users/history', [
            'page_title' => 'AI Call History',
            'calls' => $calls,
            'scripts_list' => $scriptsList,
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'offset' => $offset,
                'total' => (int)$total,
                'total_pages' => $totalPages,
            ],
        ]);
    }

    public function schedule()
    {
        $this->requireAdmin();

        try {
            $today = $this->db->fetch("SELECT COUNT(*) as c FROM ai_calling_schedule WHERE DATE(scheduled_date) = CURDATE() AND status = 'pending'")['c'] ?? 0;
            $pending = $this->db->fetch("SELECT COUNT(*) as c FROM ai_calling_schedule WHERE status = 'pending'")['c'] ?? 0;
            $completed = $this->db->fetch("SELECT COUNT(*) as c FROM ai_calling_schedule WHERE status = 'completed'")['c'] ?? 0;
            $failed = $this->db->fetch("SELECT COUNT(*) as c FROM ai_calling_schedule WHERE status = 'failed'")['c'] ?? 0;

            $scheduleItems = $this->db->fetchAll("
                SELECT s.*, l.name as lead_name, l.phone as lead_phone,
                       sc.script_name as script_name
                FROM ai_calling_schedule s
                LEFT JOIN leads l ON l.id = s.lead_id
                LEFT JOIN ai_call_scripts sc ON sc.script_code = s.script_template AND sc.tenant_id = ?
                ORDER BY s.scheduled_date ASC, s.scheduled_time ASC
                LIMIT 50
            ", [$this->tenantId()]);
        } catch (\Throwable $e) {
            $today = 0; $pending = 0; $completed = 0; $failed = 0; $scheduleItems = [];
        }

        try {
            $scriptsList = $this->db->fetchAll("SELECT script_code, script_name FROM ai_call_scripts WHERE tenant_id = ? AND is_active = 1 ORDER BY script_name", [$this->tenantId()]);
        } catch (\Throwable $e) {
            $scriptsList = [];
        }


        return $this->render('admin/voice-users/schedule', [
            'page_title' => 'Call Schedule',
            'upcomingCalls' => $scheduleItems,
            'scripts_list' => $scriptsList,
            'today_count' => $today,
            'pending' => $pending,
            'completed' => $completed,
            'failed' => $failed,
        ]);
    }

    public function scripts()
    {
        $this->requireAdmin();

        try {
            $scripts = $this->db->fetchAll("
                SELECT * FROM ai_call_scripts 
                ORDER BY is_active DESC, usage_count DESC
            ");
        } catch (\Throwable $e) {
            $scripts = [];
        }

        return $this->render('admin/voice-users/scripts', [
            'page_title' => 'Call Scripts',
            'scripts' => $scripts,
        ]);
    }

    public function extractedLeads()
    {
        $this->requireAdmin();

        $filters = [];
        $params = [];
        $where = '';

        if (!empty($_GET['interest_level'])) {
            $where .= " AND e.interest_level = ?";
            $params[] = $_GET['interest_level'];
            $filters['interest_level'] = $_GET['interest_level'];
        }
        if (!empty($_GET['timeline'])) {
            $where .= " AND e.buying_timeline = ?";
            $params[] = $_GET['timeline'];
            $filters['timeline'] = $_GET['timeline'];
        }
        if (!empty($_GET['quality_min'])) {
            $where .= " AND e.quality_score >= ?";
            $params[] = (int)$_GET['quality_min'];
            $filters['quality_min'] = (int)$_GET['quality_min'];
        }

        try {
            $totalExtracted = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_extracted_leads")['c'] ?? 0;
            $verified = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_extracted_leads WHERE is_verified = 1")['c'] ?? 0;
            $converted = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_extracted_leads WHERE auto_created_lead_id IS NOT NULL")['c'] ?? 0;
            $pendingReview = $this->db->fetch("SELECT COUNT(*) as c FROM ai_call_extracted_leads WHERE is_verified = 0 AND auto_created_lead_id IS NULL")['c'] ?? 0;

            $leads = $this->db->fetchAll("
                SELECT e.*, s.status as call_status, s.interest_level as call_interest,
                       s.sentiment_score, s.ai_summary
                FROM ai_call_extracted_leads e
                LEFT JOIN ai_call_sessions s ON s.id = e.call_session_id
                WHERE 1=1 $where
                ORDER BY e.quality_score DESC, e.created_at DESC
                LIMIT 100
            ", $params);
        } catch (\Throwable $e) {
            $totalExtracted = 0; $verified = 0; $converted = 0; $pendingReview = 0; $leads = [];
        }

        return $this->render('admin/voice-users/extracted-leads', [
            'page_title' => 'Extracted Leads',
            'total_extracted' => $totalExtracted,
            'verified' => $verified,
            'converted_to_leads' => $converted,
            'pending_review' => $pendingReview,
            'leads' => $leads,
            'filters' => $filters,
        ]);
    }

    public function settings()
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            try {
                $providerIn = $_POST['voice_provider'] ?? $_POST['provider'] ?? null;
                if ($providerIn !== null) {
                    $voice = json_decode((string)($this->db->fetch("SELECT settings FROM ai_settings WHERE service = 'voice_provider'")['settings'] ?? '{}'), true) ?: [];
                    $voice['provider'] = $providerIn;
                    $voice['default_script'] = $_POST['default_script'] ?? '';
                    $voice['max_duration'] = (int)($_POST['max_duration'] ?? 300);
                    $voice['max_retries'] = (int)($_POST['max_retries'] ?? 3);
                    $voice['retry_interval'] = (int)($_POST['retry_interval'] ?? 30);
                    $voice['concurrent_calls'] = (int)($_POST['concurrent_calls'] ?? 5);
                    $voice['tts_engine'] = $_POST['tts_engine'] ?? 'google';
                    $voice['stt_engine'] = $_POST['stt_engine'] ?? 'google';
                    $voice['voice'] = $_POST['voice'] ?? 'female';
                    // Blank secret fields keep the stored values (form never pre-fills them).
                    $apiSecret = trim((string)($_POST['api_secret'] ?? ''));
                    if ($apiSecret !== '') { $voice['api_secret'] = $apiSecret; }
                    $apiKey = trim((string)($_POST['api_key'] ?? ''));
                    if ($apiKey !== '') {
                        $this->db->execute("UPDATE ai_settings SET settings = ?, api_key = ? WHERE service = 'voice_provider'", [
                            json_encode($voice),
                            $apiKey
                        ]);
                    } else {
                        $this->db->execute("UPDATE ai_settings SET settings = ? WHERE service = 'voice_provider'", [
                            json_encode($voice)
                        ]);
                    }
                    $_SESSION['success'] = 'Voice provider settings saved';
                }
                if (isset($_POST['max_attempts'])) {
                    $this->db->execute("UPDATE ai_settings SET settings = ? WHERE service = 'schedule_settings'", [
                        json_encode([
                            'calling_hours_start' => $_POST['calling_hours_start'] ?? '09:00',
                            'calling_hours_end' => $_POST['calling_hours_end'] ?? '20:00',
                            'max_attempts' => (int)$_POST['max_attempts'],
                            'retry_interval' => (int)$_POST['retry_interval'],
                        ])
                    ]);
                    $_SESSION['success'] = 'Schedule settings saved';
                }
            } catch (\Throwable $e) {
                $_SESSION['error'] = 'Error saving settings: ' . $e->getMessage();
            }
            $this->redirect('/admin/voice-users/settings');
        }

        try {
            $voiceSettings = $this->db->fetch("SELECT * FROM ai_settings WHERE service = 'voice_provider'");
        } catch (\Throwable $e) {
            $voiceSettings = ['api_key' => '', 'settings' => '{}'];
        }

        try {
            $scheduleSettings = $this->db->fetch("SELECT * FROM ai_settings WHERE service = 'schedule_settings'");
        } catch (\Throwable $e) {
            $scheduleSettings = ['settings' => '{}'];
        }

        return $this->render('admin/voice-users/settings', [
            'page_title' => 'AI Calling Settings',
            'settings' => json_decode((string)($voiceSettings['settings'] ?? '{}'), true) ?: [],
            'voice_settings' => $voiceSettings,
            'schedule_settings' => $scheduleSettings,
        ]);
    }

    public function olnDashboard()
    {
        $this->requireAdmin();

        try {
            $newLeads = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'new'")['c'] ?? 0;
            $contacted = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'contacted'")['c'] ?? 0;
            $qualified = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'qualified'")['c'] ?? 0;
            $negotiation = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'negotiation'")['c'] ?? 0;
            $closedWon = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'closed_won'")['c'] ?? 0;
            $closedLost = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'closed_lost'")['c'] ?? 0;
            $nurture = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'nurture'")['c'] ?? 0;
            $proposal = $this->db->fetch("SELECT COUNT(*) as c FROM leads WHERE status = 'proposal'")['c'] ?? 0;

            $totalLeads = $newLeads + $contacted + $qualified + $proposal + $negotiation + $nurture;
            $conversionRate = $totalLeads > 0 ? round(($closedWon / $totalLeads) * 100, 1) : 0;
        } catch (\Throwable $e) {
            $newLeads = 0; $contacted = 0; $qualified = 0; $negotiation = 0;
            $closedWon = 0; $closedLost = 0; $nurture = 0; $proposal = 0;
            $totalLeads = 0; $conversionRate = 0;
        }

        try {
            $leadDetails = $this->db->fetchAll("
                SELECT id, name, phone, email, property_interest, budget,
                       status, priority, lead_score, created_at, last_activity_date,
                       assigned_to
                FROM leads
                ORDER BY FIELD(status, 'new','contacted','qualified','proposal','negotiation','nurture','closed_won','closed_lost'),
                         lead_score DESC
                LIMIT 100
            ");
        } catch (\Throwable $e) {
            $leadDetails = [];
        }

        try {
            $settings = $this->db->fetchAll("SELECT * FROM ai_settings WHERE service IN ('voice_provider','schedule_settings')");
        } catch (\Throwable $e) {
            $settings = [];
        }

        return $this->render('admin/voice-users/oln', [
            'page_title' => 'OLN - Online Lead Nurturing',
            'stage_new' => $newLeads,
            'stage_contacted' => $contacted,
            'stage_qualified' => $qualified,
            'stage_proposal' => $proposal,
            'stage_negotiation' => $negotiation,
            'stage_closed_won' => $closedWon,
            'stage_closed_lost' => $closedLost,
            'stage_nurture' => $nurture,
            'total_pipeline' => $totalLeads,
            'conversion_rate' => $conversionRate,
            'leads' => $leadDetails,
            'settings' => $settings,
        ]);
    }

    public function ajaxConvertLead()
    {
        $this->requireAdmin();
        header('Content-Type: application/json');

        $extractedId = (int)($_POST['extracted_id'] ?? 0);
        if (!$extractedId) {
            echo json_encode(['success' => false, 'message' => 'Invalid extracted lead ID']);
            exit;
        }

        $tid = (int)$this->tenantId();
        try {
            $extracted = $this->db->fetch("SELECT * FROM ai_call_extracted_leads WHERE id = ?", [$extractedId]);
            if (!$extracted) {
                echo json_encode(['success' => false, 'message' => 'Extracted lead not found']);
                exit;
            }

            if ($extracted['auto_created_lead_id']) {
                echo json_encode(['success' => false, 'message' => 'Already converted']);
                exit;
            }

            $existingLead = $this->db->fetch("SELECT id FROM leads WHERE phone = ?", [$extracted['extracted_phone']]);
            if ($existingLead) {
                $leadId = $existingLead['id'];
            } else {
                $detectedColony = \App\Services\Lead\LeadService::detectColonyInText(($extracted['extracted_location'] ?? '') . ' ' . ($extracted['extracted_requirements'] ?? ''));
                $this->db->execute("INSERT INTO leads (name, phone, email, budget_range, location_preference, colony_id, property_interest, status, source, notes, created_at, updated_at, tenant_id) VALUES (?, ?, ?, ?, ?, ?, ?, 'new', 'voice_agent', ?, NOW(), NOW(), ?)", [
                    $extracted['extracted_name'],
                    $extracted['extracted_phone'],
                    $extracted['extracted_email'] ?? '',
                    $extracted['extracted_budget'] ?? '',
                    $extracted['extracted_location'] ?? '',
                    $detectedColony['id'] ?? null,
                    $extracted['property_type_interest'] ?? '',
                    $extracted['extracted_requirements'] ?? '',
                    $tid,
                ]);
                $leadId = $this->db->lastInsertId();
                // Creation-time smart assignment (fairness-capped, no-op when already assigned).
                \App\Services\AI\SmartLeadAssignmentService::tryAssignNew((int)$leadId);
            }

            $this->db->execute("UPDATE ai_call_extracted_leads SET is_verified = 1, verified_by = ?, verified_at = NOW(), auto_created_lead_id = ? WHERE id = ? AND tenant_id = ?", [
                $_SESSION['admin_id'] ?? 0,
                $leadId,
                $extractedId,
                $tid,
            ]);

            echo json_encode(['success' => true, 'message' => 'Lead converted successfully', 'lead_id' => $leadId]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function rescheduleCall()
    {
        $this->requireAdmin();

        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        $newDate = $_POST['new_date'] ?? '';
        $newTime = $_POST['new_time'] ?? '';

        if (!$scheduleId || !$newDate) {
            $_SESSION['error'] = 'Invalid schedule data';
            $this->redirect('/admin/voice-users/schedule');
        }

        $tid = (int)$this->tenantId();
        try {
            $this->db->execute("UPDATE ai_calling_schedule SET scheduled_date = ?, scheduled_time = ?, status = 'pending', attempt_count = 0 WHERE id = ? AND tenant_id = ?", [$newDate, $newTime, $scheduleId, $tid]);
            $_SESSION['success'] = 'Call rescheduled';
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Error rescheduling: ' . $e->getMessage();
        }

        $this->redirect('/admin/voice-users/schedule');
    }

    public function cancelSchedule()
    {
        $this->requireAdmin();

        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        if (!$scheduleId) {
            $_SESSION['error'] = 'Invalid schedule ID';
            $this->redirect('/admin/voice-users/schedule');
        }

        $tid = (int)$this->tenantId();
        try {
            $this->db->execute("UPDATE ai_calling_schedule SET status = 'cancelled' WHERE id = ? AND tenant_id = ?", [$scheduleId, $tid]);
            $_SESSION['success'] = 'Call cancelled';
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Error cancelling: ' . $e->getMessage();
        }

        $this->redirect('/admin/voice-users/schedule');
    }

    public function bulkSchedule()
    {
        $this->requireAdmin();

        $leadIds = $_POST['lead_ids'] ?? [];
        $agentId = $_POST['script_code'] ?? $_POST['agent_id'] ?? '';
        $scheduleDate = $_POST['schedule_date'] ?? '';
        $scheduleTime = $_POST['schedule_time'] ?? '';

        if (empty($leadIds) || empty($agentId) || empty($scheduleDate)) {
            $_SESSION['error'] = 'Please select leads, a script and a date';
            $this->redirect('/admin/voice-users/schedule');
        }

        $tid = (int)$this->tenantId();
        $success = 0;
        foreach ((array)$leadIds as $leadId) {
            try {
                $lead = $this->db->fetch("SELECT id, name, phone FROM leads WHERE id = ?", [(int)$leadId]);
                if (!$lead) continue;

                $existing = $this->db->fetch("SELECT id FROM ai_calling_schedule WHERE lead_id = ? AND status='pending'", [(int)$leadId]);
                if ($existing) continue;

                $this->db->execute("INSERT INTO ai_calling_schedule (lead_id, phone, priority, scheduled_date, scheduled_time, ai_agent_id, status, max_attempts, created_by, created_at, tenant_id) VALUES (?, ?, 'medium', ?, ?, ?, 'pending', 3, ?, NOW(), ?)", [
                    $lead['id'],
                    $lead['phone'],
                    $scheduleDate,
                    $scheduleTime,
                    $agentId,
                    $_SESSION['admin_id'] ?? 0,
                    $tid,
                ]);
                $success++;
            } catch (\Throwable $e) { error_log('VoiceAgentAdminController bulkSchedule: ' . $e->getMessage()); }
        }

        $_SESSION['success'] = "$success leads scheduled for calling";
        $this->redirect('/admin/voice-users/schedule');
    }

    public function autoAssign()
    {
        $this->requireAdmin();

        try {
            $scripts = $this->db->fetchAll("SELECT script_code, script_name FROM ai_call_scripts WHERE tenant_id = ? AND is_active = 1 ORDER BY script_code", [$this->tenantId()]);
            $pendingLeads = $this->db->fetchAll("SELECT l.id, l.name, l.phone, l.property_interest FROM leads l LEFT JOIN ai_calling_schedule s ON s.lead_id = l.id AND s.status = 'pending' WHERE l.status IN ('new','contacted','nurture') AND s.id IS NULL LIMIT 50");
        } catch (\Throwable $e) {
            $scripts = []; $pendingLeads = [];
        }

        if (empty($scripts) || empty($pendingLeads)) {
            $_SESSION['error'] = 'No active scripts or leads to assign';
            $this->redirect('/admin/voice-users/schedule');
        }

        $tid = (int)$this->tenantId();
        $assigned = 0;
        $scriptIndex = 0;
        $scriptCount = count($scripts);

        foreach ($pendingLeads as $lead) {
            $script = $scripts[$scriptIndex % $scriptCount];
            $scriptIndex++;

            try {
                $this->db->execute("INSERT INTO ai_calling_schedule (lead_id, phone, priority, scheduled_date, scheduled_time, ai_agent_id, status, max_attempts, created_by, created_at, tenant_id) VALUES (?, ?, 'medium', CURDATE(), '10:00:00', ?, 'pending', 3, ?, NOW(), ?)", [
                    $lead['id'],
                    $lead['phone'],
                    $script['script_code'],
                    $_SESSION['admin_id'] ?? 0,
                    $tid,
                ]);
                $assigned++;
            } catch (\Throwable $e) { error_log('VoiceAgentAdminController autoAssign: ' . $e->getMessage()); }
        }

        $_SESSION['success'] = "$assigned leads scheduled in round-robin across scripts";
        $this->redirect('/admin/voice-users/schedule');
    }

    public function ajaxLeadTimeline()
    {
        $this->requireAdmin();
        header('Content-Type: application/json');

        $leadId = (int)($_GET['lead_id'] ?? 0);
        if (!$leadId) {
            echo json_encode(['success' => false, 'timeline' => []]);
            exit;
        }

        $timeline = [];

        try {
            $activities = $this->db->fetchAll("
                SELECT activity_type, description, created_at, subject
                FROM lead_activities 
                WHERE lead_id = ? 
                ORDER BY created_at DESC 
                LIMIT 20
            ", [$leadId]);
            foreach ($activities as $a) {
                $timeline[] = [
                    'type' => $a['activity_type'] ?? 'note',
                    'action' => $a['subject'] ?? ucfirst(str_replace('_', ' ', $a['activity_type'] ?? 'activity')),
                    'description' => $a['description'] ?? '',
                    'date' => date('d M Y h:i A', strtotime($a['created_at'] ?? 'now')),
                ];
            }
        } catch (\Throwable $e) { error_log('VoiceAgentAdminController ajaxLeadTimeline activities: ' . $e->getMessage()); }

        try {
            $calls = $this->db->fetchAll("
                SELECT status, customer_response, ai_summary, duration_seconds, created_at
                FROM ai_call_sessions 
                WHERE lead_id = ? 
                ORDER BY created_at DESC 
                LIMIT 10
            ", [$leadId]);
            foreach ($calls as $c) {
                $desc = 'Call ' . str_replace('_', ' ', $c['status'] ?? 'unknown');
                if (!empty($c['customer_response'])) {
                    $desc .= ' - ' . str_replace('_', ' ', $c['customer_response']);
                }
                if (!empty($c['ai_summary'])) {
                    $desc .= ': ' . mb_substr($c['ai_summary'], 0, 100);
                }
                $timeline[] = [
                    'type' => 'call',
                    'action' => 'Voice Call',
                    'description' => $desc,
                    'date' => date('d M Y h:i A', strtotime($c['created_at'] ?? 'now')),
                ];
            }
        } catch (\Throwable $e) { error_log('VoiceAgentAdminController ajaxLeadTimeline calls: ' . $e->getMessage()); }

        if (empty($timeline)) {
            $timeline[] = [
                'type' => 'note',
                'action' => 'Lead Created',
                'description' => 'Lead entered the system',
                'date' => date('d M Y'),
            ];
        }

        usort($timeline, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        echo json_encode(['success' => true, 'timeline' => $timeline]);
        exit;
    }

    /**
     * Live voice call monitor (Cluster 2 - 2026-06-05).
     * Shows in-progress and recent completed calls with controls.
     */
    public function live()
    {
        $this->requireAdmin();

        $sessions = [];
        try {
            $sessions = $this->db->fetchAll("
                SELECT s.*, l.name as lead_name, l.phone as lead_phone
                FROM ai_call_sessions s
                LEFT JOIN leads l ON l.id = s.lead_id
                ORDER BY s.id DESC
                LIMIT 50
            ");
        } catch (\Throwable $e) {
            error_log("VoiceAgentAdminController::live() session fetch failed: " . $e->getMessage());
        }

        $inProgress = array_filter($sessions, fn($s) => in_array($s['status'] ?? '', ['queued', 'ringing', 'in-progress'], true));
        $recent     = array_filter($sessions, fn($s) => in_array($s['status'] ?? '', ['completed', 'failed', 'busy', 'no-answer', 'canceled'], true));

        $stat = [
            'in_progress'     => count($inProgress),
            'completed'       => count(array_filter($recent, fn($s) => ($s['status'] ?? '') === 'completed')),
            'failed'          => count(array_filter($recent, fn($s) => in_array($s['status'] ?? '', ['failed', 'busy', 'no-answer'], true))),
            'with_recording'  => count(array_filter($sessions, fn($s) => !empty($s['recording_url']))),
        ];

        $this->render('admin/voice-agents/live', [
            'page_title'   => 'Live Voice Calls',
            'page_heading' => 'Live Voice Calls Monitor',
            'activePage'   => 'voice-agents-live',
            'sessions'     => $sessions,
            'inProgress'   => $inProgress,
            'recent'       => $recent,
            'stat'         => $stat,
        ]);
    }

    /**
     * Transfer an in-progress call to a different number.
     * Accepts POST {call_sid, to}.
     */
    public function transferCall()
    {
        $this->requireAdmin();

        $callSid = $_POST['call_sid'] ?? '';
        $to      = $_POST['to']      ?? '';

        if (!$callSid || !$to) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Missing call_sid or to']);
            exit;
        }

        try {
            $voice = new \App\Services\AI\VoiceService();
            $result = $voice->transferCall($callSid, $to);
            header('Content-Type: application/json');
            echo json_encode($result);
        } catch (\Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Hang up an in-progress call.
     * Accepts POST {call_sid}.
     */
    public function hangupCall()
    {
        $this->requireAdmin();

        $callSid = $_POST['call_sid'] ?? '';
        if (!$callSid) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Missing call_sid']);
            exit;
        }

        try {
            $voice = new \App\Services\AI\VoiceService();
            $result = $voice->hangupCall($callSid);
            header('Content-Type: application/json');
            echo json_encode($result);
        } catch (\Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }
}
