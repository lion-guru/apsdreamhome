<?php

namespace App\Http\Controllers\Admin;

/**
 * LawyerAiAgentController - lawyer-type AI assistant for legal desk (advisory only).
 *
 * Surfaces pending RERA/NOC/GDA/legal work, reminders and draft suggestions.
 * It NEVER publishes legal text, never invents RERA/NOC/GDA numbers, and never
 * replaces human lawyer/legal desk review.
 */
class LawyerAiAgentController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();

        $missingReraColonies = $this->missingReraColonies($tid);
        $reraPending = $this->pendingReraApplications($tid);
        $deadlines = $this->deadlineItems($tid);
        $expiringDocs = $this->expiringDocuments($tid);
        $pendingNocs = $this->pendingNocs($tid);
        $pendingBuilders = $this->pendingBuilders($tid);

        $overdueDeadlines = array_values(array_filter($deadlines, static fn($r) => ($r['_bucket'] ?? '') === 'overdue'));
        $dueSoonDeadlines = array_values(array_filter($deadlines, static fn($r) => ($r['_bucket'] ?? '') === 'due_soon'));
        $gdaDeadlines = array_values(array_filter($deadlines, static fn($r) => in_array(strtolower((string) ($r['legal_type'] ?? '')), ['gda_authority','gda','authority'], true) && ($r['_bucket'] ?? '') !== 'other'));

        $summary = [
            'missing_rera_colonies' => count($missingReraColonies),
            'rera_applications_pending' => count($reraPending),
            'deadlines_overdue' => count($overdueDeadlines),
            'deadlines_due_soon' => count($dueSoonDeadlines),
            'gda_authority_pending' => count($gdaDeadlines),
            'documents_expiring' => count($expiringDocs),
            'noc_pending' => count($pendingNocs),
            'builder_pending' => count($pendingBuilders),
        ];
        $summary['total_pending'] = array_sum($summary);

        $suggestions = $this->buildSuggestions($summary, $missingReraColonies, $overdueDeadlines, $dueSoonDeadlines, $expiringDocs, $pendingNocs, $pendingBuilders, $gdaDeadlines);
        $knowledge = $this->knowledgePack();
        $rag = $this->ragStatus();

        return $this->render('admin/lawyer_ai_agent/index', [
            'page_title' => 'Lawyer AI Agent (Advisory)',
            'summary' => $summary,
            'missing_rera_colonies' => $missingReraColonies,
            'rera_pending' => $reraPending,
            'overdue_deadlines' => $overdueDeadlines,
            'due_soon_deadlines' => $dueSoonDeadlines,
            'gda_deadlines' => $gdaDeadlines,
            'expiring_docs' => $expiringDocs,
            'pending_nocs' => $pendingNocs,
            'pending_builders' => $pendingBuilders,
            'suggestions' => $suggestions,
            'knowledge' => $knowledge,
            'rag' => $rag,
        ]);
    }

    private function missingReraColonies(int $tid): array
    {
        try {
            $tidSql = $tid > 1 ? ' AND c.tenant_id = ?' : '';
            $rows = $this->db->fetchAll(
                "SELECT c.id, c.name, c.city, c.state, c.status, c.rera_number
                 FROM colonies c
                 WHERE c.deleted_at IS NULL{$tidSql}
                   AND (c.rera_number IS NULL OR TRIM(c.rera_number) = '' OR UPPER(TRIM(c.rera_number)) = 'PENDING-VERIFICATION')
                 ORDER BY c.name LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
            foreach ($rows as &$r) { $r['_issue'] = 'RERA number missing/pending verification'; }
            unset($r);
            return $rows;
        } catch (\Throwable $e) {
            error_log('LawyerAiAgentController::missingReraColonies: ' . $e->getMessage());
            return [];
        }
    }

    private function pendingReraApplications(int $tid): array
    {
        try {
            $tidSql = $tid > 1 ? ' AND ra.tenant_id = ?' : '';
            return $this->db->fetchAll(
                "SELECT ra.id, ra.application_no, ra.stage, ra.authority, ra.applied_date, ra.registered_number,
                        ra.validity_date, ra.assigned_to, c.name AS colony_name
                 FROM rera_applications ra
                 LEFT JOIN colonies c ON c.id = ra.colony_id
                 WHERE ra.deleted_at IS NULL{$tidSql}
                   AND (ra.stage IS NULL OR LOWER(ra.stage) NOT IN ('registered', 'closed', 'completed'))
                 ORDER BY COALESCE(ra.applied_date, ra.created_at) DESC
                 LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('LawyerAiAgentController::pendingReraApplications: ' . $e->getMessage());
            return [];
        }
    }

    private function deadlineItems(int $tid): array
    {
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $rows = $this->db->fetchAll(
                "SELECT id, title, description, legal_type, deadline_date, assigned_to, status
                 FROM legal_deadlines
                 WHERE 1=1{$tidSql}
                 ORDER BY deadline_date ASC LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
            $today = date('Y-m-d');
            $soon = date('Y-m-d', strtotime('+30 days'));
            foreach ($rows as &$r) {
                $d = (string) ($r['deadline_date'] ?? '');
                $status = strtolower(trim((string) ($r['status'] ?? '')));
                $done = in_array($status, ['done', 'completed', 'closed', 'resolved'], true);
                $r['_bucket'] = 'other';
                if (!$done && $d !== '') {
                    if ($d < $today) $r['_bucket'] = 'overdue';
                    elseif ($d <= $soon) $r['_bucket'] = 'due_soon';
                }
            }
            unset($r);
            return $rows;
        } catch (\Throwable $e) {
            error_log('LawyerAiAgentController::deadlineItems: ' . $e->getMessage());
            return [];
        }
    }

    private function expiringDocuments(int $tid): array
    {
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $today = date('Y-m-d');
            $soon = date('Y-m-d', strtotime('+30 days'));
            return $this->db->fetchAll(
                "SELECT id, title, document_type, entity_type, entity_id, expiry_date, expires_at, status
                 FROM legal_documents
                 WHERE deleted_at IS NULL{$tidSql}
                   AND (
                     (expiry_date IS NOT NULL AND expiry_date <> '' AND expiry_date <= ?)
                     OR (expires_at IS NOT NULL AND expires_at <> '' AND DATE(expires_at) <= ?)
                   )
                 ORDER BY COALESCE(expiry_date, DATE(expires_at)) ASC
                 LIMIT 200",
                $tid > 1 ? [$tid, $soon, $soon] : [$soon, $soon]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('LawyerAiAgentController::expiringDocuments: ' . $e->getMessage());
            return [];
        }
    }

    private function pendingNocs(int $tid): array
    {
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            return $this->db->fetchAll(
                "SELECT id, booking_id, plot_id, user_id, purpose, status, requested_by, created_at
                 FROM noc_requests
                 WHERE 1=1{$tidSql} AND LOWER(COALESCE(status,'')) IN ('pending','requested','submitted','in_review')
                 ORDER BY created_at DESC LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('LawyerAiAgentController::pendingNocs: ' . $e->getMessage());
            return [];
        }
    }

    private function pendingBuilders(int $tid): array
    {
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $rows = $this->db->fetchAll(
                "SELECT id, firm_name, contact_person, phone, city, pan_number, gst_number, rera_number, status, created_at
                 FROM builder_applications
                 WHERE 1=1{$tidSql} AND LOWER(COALESCE(status,'')) IN ('pending','submitted','under_review','review')
                 ORDER BY created_at DESC LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
            foreach ($rows as &$r) {
                $missing = [];
                foreach (['pan_number' => 'PAN', 'gst_number' => 'GST', 'rera_number' => 'RERA'] as $k => $label) {
                    $v = trim((string) ($r[$k] ?? ''));
                    if ($v === '' || strtoupper($v) === 'PENDING-VERIFICATION') $missing[] = $label;
                }
                $r['_missing_docs'] = $missing;
            }
            unset($r);
            return $rows;
        } catch (\Throwable $e) {
            error_log('LawyerAiAgentController::pendingBuilders: ' . $e->getMessage());
            return [];
        }
    }

    private function buildSuggestions(array $summary, array $missingReraColonies, array $overdueDeadlines, array $dueSoonDeadlines, array $expiringDocs, array $pendingNocs, array $pendingBuilders, array $gdaDeadlines): array
    {
        $s = [];
        $s[] = ['priority' => 'high', 'title' => 'Human lawyer/legal desk review boundary', 'body' => 'AI draft/suggestion only. Legal desk/lawyer must verify facts, documents, dates, and law before sending, filing, or publishing anything.'];
        if ($summary['missing_rera_colonies'] > 0) {
            $names = array_slice(array_map(static fn($r) => (string) ($r['name'] ?? ''), $missingReraColonies), 0, 5);
            $s[] = ['priority' => 'high', 'title' => 'RERA numbers missing', 'body' => 'Collect real RERA registration numbers from legal desk/owner for: ' . implode(', ', array_filter($names)) . (count($missingReraColonies) > 5 ? '...' : '') . '. Do not publish guessed numbers. Keep "Pending verification" until NOC/registration proof is received.'];
        }
        if ($summary['rera_applications_pending'] > 0) {
            $s[] = ['priority' => 'high', 'title' => 'RERA applications pending', 'body' => 'Open RERA Registration desk for each pending application. Confirm stage, authority, applied date, govt/professional fee proof, and next follow-up date. Escalate applications with no movement for 7+ days.'];
        }
        if ($summary['deadlines_overdue'] > 0) {
            $s[] = ['priority' => 'critical', 'title' => 'Overdue legal deadlines', 'body' => 'Assign owner and due action today. For each overdue item: confirm current status with lawyer, record evidence file/note, and set next date. Do not mark done without proof.'];
        }
        if ($summary['deadlines_due_soon'] > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'Deadlines due in 30 days', 'body' => 'Prepare documents in advance: checklist, responsible person, evidence, and filing date. Send reminder to assignee and legal desk.'];
        }
        if ($summary['documents_expiring'] > 0) {
            $s[] = ['priority' => 'high', 'title' => 'Legal documents expiring', 'body' => 'Verify renewal/validity with issuing authority. Upload renewed copy and update expiry date only after legal desk confirms.'];
        }
        if ($summary['noc_pending'] > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'NOC requests pending', 'body' => 'Check booking/payment/dues status before NOC. Legal desk should verify title/encumbrance and issue NOC only after conditions are met.'];
        }
        if ($summary['builder_pending'] > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'Builder onboarding pending', 'body' => 'Verify PAN/GST/RERA and project authority docs before approval. Keep builder status pending until legal/KYC checks complete.'];
        }
        if ($summary['gda_authority_pending'] > 0) {
            $s[] = ['priority' => 'high', 'title' => 'GDA/Authority deadlines pending', 'body' => 'GDA/LDA/development-authority deadlines are due/overdue. Open Legal Deadlines filter (GDA/Authority) and assign owner + next action with proof.'];
        }
        if ($summary['total_pending'] === 0) {
            $s[] = ['priority' => 'low', 'title' => 'No pending legal items detected', 'body' => 'No pending items were detected by current rules. Still run periodic legal desk review for GDA/authority notices, court dates, and physical file verification.'];
        }
        $s[] = ['priority' => 'medium', 'title' => 'GDA / authority follow-up', 'body' => 'If any colony/project needs GDA/LDA/development-authority approval, add it as a legal deadline with authority name, file number, due date, and assignee so it appears in reminders.'];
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
                ? ('Chunks/index: ' . (string) $chunks . '. Use for reference only; legal facts must be verified.')
                : 'Use for reference only; legal facts must be verified by legal desk/lawyer.';
        } catch (\Throwable $e) {
            error_log('LawyerAiAgentController::ragStatus: ' . $e->getMessage());
            $out['detail'] = 'RAG health check failed. Use manual legal desk verification.';
        }
        return $out;
    }

    private function knowledgePack(): array
    {
        return [
            [
                'title' => 'RERA verification (UP/India)',
                'items' => [
                    'Collect real RERA registration number/certificate from promoter/owner; do not guess or publish placeholder numbers.',
                    'Verify on official UP-RERA portal before marking verified; store proof document/link and verifier name/date.',
                    'If missing, keep status "Pending verification" and show only "Available on request / verify with legal desk" to public.',
                    'For every project/colony: record authority, application number, stage, validity date, and next follow-up date.',
                ],
            ],
            [
                'title' => 'GDA/LDA/Development Authority workflow',
                'items' => [
                    'Track authority name (GDA/LDA/other), file/application number, submission date, due/hearing date, and responsible owner.',
                    'For overdue item: contact authority/lawyer same day, record note + evidence, set next action date; do not mark done without proof.',
                    'Keep layout/map/approval/NOC copies in Legal Documents with expiry/validity where applicable.',
                ],
            ],
            [
                'title' => 'NOC / registry / sale-deed checks',
                'items' => [
                    'Before NOC: verify booking/payment/dues, identity/KYC, plot allotment, and legal title/encumbrance status.',
                    'Issue NOC only after legal desk confirms conditions met; keep signed copy and request trail.',
                    'Registry/sale-deed drafts must be reviewed by lawyer; confirm party names, plot/area, consideration, and govt charges.',
                ],
            ],
            [
                'title' => 'Document & deadline controls',
                'items' => [
                    'Maintain expiry for approvals/NOCs/agreements; alert 30 days before expiry.',
                    'Every deadline needs owner, due date, status, evidence file/note, and next action.',
                    'GDA/authority notices and court dates must be entered as legal deadlines immediately.',
                ],
            ],
            [
                'title' => 'Drafting / customer-safety rules',
                'items' => [
                    'Drafts are advisory only. Lawyer/legal desk approves before sending/filing/publishing.',
                    'No false "verified/approved/RERA registered" claim without proof.',
                    'Use facts table: project, party, document ID, date, amount, authority, evidence source.',
                ],
            ],
        ];
    }
}
