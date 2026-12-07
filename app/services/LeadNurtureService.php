<?php

namespace App\Services;

use App\Core\Database\Database;

/**
 * LeadNurtureService — bulk enrollment sweep for drip nurture campaigns.
 *
 * Complements (does not replace) CampaignService::autoEnrollNewLeads(),
 * which enrolls a single just-created lead into ONE new_lead campaign at
 * intake time (Admin\LeadController::store). Leads created through any
 * other path — or created before a campaign was activated — never get
 * that call. This service sweeps ACTIVE campaigns and enrolls every
 * eligible lead that is not already enrolled in the campaign.
 *
 * Enrollment recording only: this service never sends email/SMS/WhatsApp.
 * Sending stays with the existing drip processing machinery.
 *
 * Idempotent: candidates are selected with a NOT EXISTS guard on
 * (campaign_id, lead_id), so re-running enrolls 0 new leads.
 *
 * Insert parity with CampaignService::enroll(): next_send_at is derived
 * from the first active drip_emails step (delay_days/delay_hours), and
 * drip_campaigns.total_enrolled is incremented per inserted row, so the
 * recorded counters match what the intake-time path produces.
 */
class LeadNurtureService
{
    private Database $db;

    /** Lazily resolved: does leads have a customer_id column? (null until probed) */
    private ?bool $leadsHasCustomerId = null;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Enroll not-yet-enrolled leads into ACTIVE 'new_lead' drip campaigns.
     *
     * Tenant scoping follows the codebase convention: the tenant filter is
     * applied only when $tenantId > 1 (tenant 1 is the unscoped/superadmin
     * view). Enrollment rows always carry the campaign's own tenant_id.
     *
     * Other ACTIVE trigger types (property_inquiry, inactive_lead,
     * post_visit, post_purchase, manual) are reported count-only:
     * 'candidates' sizes the same not-yet-enrolled email-lead pool for
     * planning, but nothing is enrolled for them (documented limitation).
     *
     * @return array{enrolled: int, skipped: int, campaigns: array<int, array{
     *     campaign_id: int, name: string, trigger_event: string, status: string,
     *     candidates: int, enrolled: int, skipped: int, lead_ids: array<int, int>
     * }>}
     */
    public function enrollNewLeads(int $tenantId, bool $dryRun, int $limit = 200): array
    {
        $limit = max(0, min(1000, $limit));
        $scoped = $tenantId > 1;

        $campaignSql = "SELECT id, tenant_id, name, trigger_event, status
                        FROM drip_campaigns
                        WHERE status = 'active'" . ($scoped ? " AND tenant_id = ?" : "") . "
                        ORDER BY id ASC";
        $campaigns = $this->db->fetchAll($campaignSql, $scoped ? [$tenantId] : []) ?: [];

        $enrolledTotal = 0;
        $skippedTotal = 0;
        $report = [];

        foreach ($campaigns as $campaign) {
            $campaignId = (int) ($campaign['id'] ?? 0);
            $campaignTenantId = (int) ($campaign['tenant_id'] ?? $tenantId);
            $trigger = (string) ($campaign['trigger_event'] ?? '');

            $alreadyEnrolled = $this->countAlreadyEnrolled($campaignId, $tenantId, $scoped);
            $skippedTotal += $alreadyEnrolled;

            if ($trigger !== 'new_lead') {
                // Count-only: same candidate pool, sized for planning; never enrolled here.
                $candidates = $this->findCandidates($campaignId, $tenantId, $scoped, $limit, true);
                $report[] = [
                    'campaign_id' => $campaignId,
                    'name' => (string) ($campaign['name'] ?? ''),
                    'trigger_event' => $trigger,
                    'status' => (string) ($campaign['status'] ?? ''),
                    'candidates' => count($candidates),
                    'enrolled' => 0,
                    'skipped' => $alreadyEnrolled,
                    'lead_ids' => array_map(static fn (array $l): int => (int) $l['id'], $candidates),
                ];
                continue;
            }

            $candidates = $this->findCandidates($campaignId, $tenantId, $scoped, $limit, false);
            $enrolled = 0;
            $leadIds = [];

            if (!$dryRun && $candidates !== []) {
                $nextSendAt = $this->firstStepSendAt($campaignId);
                foreach ($candidates as $lead) {
                    try {
                        $nurtureUserId = $lead['nurture_user_id'] ?? null;
                        $rawName = $lead['name'] ?? null;
                        $leadName = is_string($rawName) && $rawName !== '' ? $rawName : null;
                        $this->db->execute(
                            "INSERT INTO drip_enrollments
                                (tenant_id, campaign_id, lead_id, user_id, email, name, status, current_step, total_sent, next_send_at, enrolled_at)
                             VALUES (?, ?, ?, ?, ?, ?, 'active', 0, 0, ?, NOW())",
                            [
                                $campaignTenantId,
                                $campaignId,
                                (int) $lead['id'],
                                is_numeric($nurtureUserId) ? (int) $nurtureUserId : null,
                                (string) $lead['email'],
                                $leadName,
                                $nextSendAt,
                            ]
                        );
                        $this->db->execute(
                            "UPDATE drip_campaigns SET total_enrolled = total_enrolled + 1 WHERE id = ?",
                            [$campaignId]
                        );
                        $enrolled++;
                        $leadIds[] = (int) $lead['id'];
                    } catch (\Throwable $e) {
                        $alreadyEnrolled++;
                        $skippedTotal++;
                        error_log("LeadNurtureService: enroll failed campaign=$campaignId lead=" . (int) $lead['id'] . ": " . $e->getMessage());
                    }
                }
            } else {
                $leadIds = array_map(static fn (array $l): int => (int) $l['id'], $candidates);
            }

            $enrolledTotal += $enrolled;
            $report[] = [
                'campaign_id' => $campaignId,
                'name' => (string) ($campaign['name'] ?? ''),
                'trigger_event' => $trigger,
                'status' => (string) ($campaign['status'] ?? ''),
                'candidates' => count($candidates),
                'enrolled' => $enrolled,
                'skipped' => $alreadyEnrolled,
                'lead_ids' => $leadIds,
            ];
        }

        return [
            'enrolled' => $enrolledTotal,
            'skipped' => $skippedTotal,
            'campaigns' => $report,
        ];
    }

    /**
     * Eligible leads not already enrolled in the campaign, oldest first.
     * $countOnly is unused for selection (same pool); kept explicit at call
     * sites to document that non-new_lead triggers are never enrolled.
     *
     * @return array<int, array<string, mixed>>
     */
    private function findCandidates(int $campaignId, int $tenantId, bool $scoped, int $limit, bool $countOnly): array
    {
        $userExpr = $this->leadsHasCustomerId() ? 'l.customer_id AS nurture_user_id' : 'NULL AS nurture_user_id';
        $sql = "SELECT l.id, l.email, l.name, $userExpr
                FROM leads l
                WHERE l.deleted_at IS NULL
                  AND l.email IS NOT NULL AND TRIM(l.email) <> ''"
                . ($scoped ? " AND l.tenant_id = ?" : "")
                . " AND NOT EXISTS (
                        SELECT 1 FROM drip_enrollments e
                        WHERE e.campaign_id = ? AND e.lead_id = l.id
                    )
                ORDER BY l.created_at ASC, l.id ASC
                LIMIT ?";
        $params = $scoped ? [$tenantId, $campaignId, $limit] : [$campaignId, $limit];

        return $this->db->fetchAll($sql, $params) ?: [];
    }

    /** Eligible leads already enrolled in this campaign (idempotency evidence). */
    private function countAlreadyEnrolled(int $campaignId, int $tenantId, bool $scoped): int
    {
        $sql = "SELECT COUNT(*) AS c
                FROM leads l
                WHERE l.deleted_at IS NULL
                  AND l.email IS NOT NULL AND TRIM(l.email) <> ''"
                . ($scoped ? " AND l.tenant_id = ?" : "")
                . " AND EXISTS (
                        SELECT 1 FROM drip_enrollments e
                        WHERE e.campaign_id = ? AND e.lead_id = l.id
                    )";
        $params = $scoped ? [$tenantId, $campaignId] : [$campaignId];
        $row = $this->db->fetch($sql, $params);

        return (int) ($row['c'] ?? 0);
    }

    /**
     * First drip step's send time, mirroring CampaignService::enroll():
     * now + first active email's delay; plain now when the campaign has
     * no steps yet (or drip_emails is unavailable).
     */
    private function firstStepSendAt(int $campaignId): string
    {
        try {
            $row = $this->db->fetch(
                "SELECT delay_days, delay_hours FROM drip_emails
                 WHERE campaign_id = ? AND is_active = 1
                 ORDER BY sequence_order ASC LIMIT 1",
                [$campaignId]
            );
            if ($row) {
                $delay = ((int) ($row['delay_days'] ?? 0) * 86400) + ((int) ($row['delay_hours'] ?? 0) * 3600);

                return date('Y-m-d H:i:s', time() + $delay);
            }
        } catch (\Throwable $e) {
            error_log("LeadNurtureService: first-step lookup failed campaign=$campaignId: " . $e->getMessage());
        }

        return date('Y-m-d H:i:s');
    }

    private function leadsHasCustomerId(): bool
    {
        if ($this->leadsHasCustomerId === null) {
            $this->leadsHasCustomerId = false;
            try {
                $cols = $this->db->fetchAll("SHOW COLUMNS FROM leads") ?: [];
                foreach ($cols as $col) {
                    if (strcasecmp((string) ($col['Field'] ?? ''), 'customer_id') === 0) {
                        $this->leadsHasCustomerId = true;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                error_log("LeadNurtureService: leads column probe failed: " . $e->getMessage());
            }
        }

        return $this->leadsHasCustomerId;
    }
}
