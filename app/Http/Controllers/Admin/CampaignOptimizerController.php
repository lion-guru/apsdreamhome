<?php

namespace App\Http\Controllers\Admin;

/**
 * CampaignOptimizerController — read-only cross-campaign performance report
 * (backlog #16). Everything here is computed live from the recipient/log
 * tables; with zero sends recorded the page honestly shows empty states.
 * Winner suggestions are advisory only (minimum-sample guarded, selection
 * stays manual — nothing is ever auto-promoted or sent from this page).
 */
class CampaignOptimizerController extends AdminController
{
    private const MIN_SENDS_FOR_SUGGESTION = 30;

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $scoped = $tid > 1;

        $errors = [];
        $totals = ['campaigns' => 0, 'sent' => 0, 'opened' => 0, 'clicked' => 0];
        $leaderboard = [];
        $bestSubjects = [];
        $byHour = [];
        $byWeekday = [];
        $dripSteps = [];
        $variantCampaigns = [];

        // Tenant fragment helpers keep every query on the house convention
        // (tenant > 1 scoped with bound params, tenant 1 unscoped).
        $rcptFilter = $scoped ? ' AND r.tenant_id = ?' : '';
        $campFilter = $scoped ? ' AND c.tenant_id = ?' : '';
        $logFilter = $scoped ? ' AND l.tenant_id = ?' : '';
        $dripFilter = $scoped ? ' AND dc.tenant_id = ?' : '';
        $mailFilter = $scoped ? ' AND e.tenant_id = ?' : '';
        $tidParam = $scoped ? [$tid] : [];

        try {
            $row = $this->db->fetchOne(
                "SELECT (SELECT COUNT(*) FROM marketing_campaigns c WHERE 1 = 1{$campFilter}) AS campaigns,
                        (SELECT COUNT(*) FROM marketing_campaign_recipients r WHERE r.sent_at IS NOT NULL{$rcptFilter}) AS sent,
                        (SELECT COUNT(*) FROM marketing_campaign_recipients r WHERE r.opened_at IS NOT NULL{$rcptFilter}) AS opened,
                        (SELECT COUNT(*) FROM marketing_campaign_recipients r WHERE r.clicked_at IS NOT NULL{$rcptFilter}) AS clicked",
                array_merge($tidParam, $tidParam, $tidParam, $tidParam)
            ) ?: [];
            $totals = [
                'campaigns' => (int) ($row['campaigns'] ?? 0),
                'sent' => (int) ($row['sent'] ?? 0),
                'opened' => (int) ($row['opened'] ?? 0),
                'clicked' => (int) ($row['clicked'] ?? 0),
            ];
        } catch (\Throwable $e) {
            // Generic message in UI; detail stays in the server log only.
            $errors['totals'] = 'Data unavailable right now.';
            error_log('CampaignOptimizer::totals: ' . $e->getMessage());
        }

        try {
            $leaderboard = $this->db->fetchAll(
                "SELECT c.id, c.name, c.subject, c.status,
                        COUNT(r.id) AS recipients,
                        SUM(r.sent_at IS NOT NULL) AS sent,
                        SUM(r.opened_at IS NOT NULL) AS opened,
                        SUM(r.clicked_at IS NOT NULL) AS clicked
                 FROM marketing_campaigns c
                 LEFT JOIN marketing_campaign_recipients r ON r.campaign_id = c.id{$rcptFilter}
                 WHERE 1 = 1{$campFilter}
                 GROUP BY c.id, c.name, c.subject, c.status
                 ORDER BY sent DESC, c.id DESC
                 LIMIT 25",
                array_merge($tidParam, $tidParam)
            ) ?: [];
            foreach ($leaderboard as &$row) {
                $row['open_rate'] = self::rate((int) ($row['opened'] ?? 0), (int) ($row['sent'] ?? 0));
                $row['click_rate'] = self::rate((int) ($row['clicked'] ?? 0), (int) ($row['sent'] ?? 0));
            }
            unset($row);
        } catch (\Throwable $e) {
            $errors['leaderboard'] = 'Data unavailable right now.';
            error_log('CampaignOptimizer::leaderboard: ' . $e->getMessage());
        }

        try {
            $bestSubjects = $this->db->fetchAll(
                "SELECT c.subject AS subject,
                        COUNT(*) AS sent,
                        SUM(r.opened_at IS NOT NULL) AS opened,
                        SUM(r.clicked_at IS NOT NULL) AS clicked
                 FROM marketing_campaign_recipients r
                 JOIN marketing_campaigns c ON c.id = r.campaign_id
                 WHERE r.sent_at IS NOT NULL AND c.subject IS NOT NULL AND c.subject <> ''{$rcptFilter}{$campFilter}
                 GROUP BY c.subject
                 ORDER BY opened DESC, sent DESC
                 LIMIT 15",
                array_merge($tidParam, $tidParam)
            ) ?: [];
            foreach ($bestSubjects as &$row) {
                $row['open_rate'] = self::rate((int) ($row['opened'] ?? 0), (int) ($row['sent'] ?? 0));
            }
            unset($row);
        } catch (\Throwable $e) {
            $errors['subjects'] = 'Data unavailable right now.';
            error_log('CampaignOptimizer::subjects: ' . $e->getMessage());
        }

        try {
            $hourRows = $this->db->fetchAll(
                "SELECT HOUR(r.sent_at) AS bucket, COUNT(*) AS sent, SUM(r.opened_at IS NOT NULL) AS opened
                 FROM marketing_campaign_recipients r
                 WHERE r.sent_at IS NOT NULL{$rcptFilter}
                 GROUP BY bucket ORDER BY bucket ASC",
                $tidParam
            ) ?: [];
            foreach ($hourRows as $r) {
                $byHour[(int) $r['bucket']] = ['sent' => (int) $r['sent'], 'opened' => (int) ($r['opened'] ?? 0)];
            }
            $dayRows = $this->db->fetchAll(
                "SELECT DAYOFWEEK(r.sent_at) AS bucket, COUNT(*) AS sent, SUM(r.opened_at IS NOT NULL) AS opened
                 FROM marketing_campaign_recipients r
                 WHERE r.sent_at IS NOT NULL{$rcptFilter}
                 GROUP BY bucket ORDER BY bucket ASC",
                $tidParam
            ) ?: [];
            foreach ($dayRows as $r) {
                $byWeekday[(int) $r['bucket']] = ['sent' => (int) $r['sent'], 'opened' => (int) ($r['opened'] ?? 0)];
            }
        } catch (\Throwable $e) {
            $errors['sendtime'] = 'Data unavailable right now.';
            error_log('CampaignOptimizer::sendtime: ' . $e->getMessage());
        }

        try {
            $dripSteps = $this->db->fetchAll(
                "SELECT dc.name AS campaign_name, e.sequence_order, e.subject,
                        COUNT(*) AS sent, SUM(l.opened_at IS NOT NULL) AS opened
                 FROM drip_email_log l
                 JOIN drip_emails e ON e.id = l.email_id
                 JOIN drip_campaigns dc ON dc.id = l.campaign_id
                 WHERE l.status = 'sent'{$logFilter}{$mailFilter}{$dripFilter}
                 GROUP BY l.email_id, dc.name, e.sequence_order, e.subject
                 ORDER BY dc.name ASC, e.sequence_order ASC
                 LIMIT 50",
                array_merge($tidParam, $tidParam, $tidParam)
            ) ?: [];
            foreach ($dripSteps as &$row) {
                $row['open_rate'] = self::rate((int) ($row['opened'] ?? 0), (int) ($row['sent'] ?? 0));
            }
            unset($row);
        } catch (\Throwable $e) {
            $errors['drip_steps'] = 'Data unavailable right now.';
            error_log('CampaignOptimizer::dripSteps: ' . $e->getMessage());
        }

        try {
            $abCampaigns = $this->db->fetchAll(
                "SELECT dc.id, dc.name FROM drip_campaigns dc
                 WHERE dc.is_ab_test = 1{$dripFilter}
                 ORDER BY dc.id DESC LIMIT 10",
                $tidParam
            ) ?: [];
            foreach ($abCampaigns as $camp) {
                $variants = $this->db->fetchAll(
                    "SELECT COALESCE(l.variant, '') AS variant,
                            COUNT(*) AS sent,
                            SUM(l.opened_at IS NOT NULL) AS opened,
                            SUM(l.clicked_at IS NOT NULL) AS clicked
                     FROM drip_email_log l
                     WHERE l.campaign_id = ? AND l.status = 'sent'{$logFilter}
                     GROUP BY l.variant
                     ORDER BY sent DESC",
                    array_merge([(int) $camp['id']], $tidParam)
                ) ?: [];
                $totalSent = 0;
                foreach ($variants as &$v) {
                    $totalSent += (int) $v['sent'];
                    $v['open_rate'] = self::rate((int) ($v['opened'] ?? 0), (int) $v['sent']);
                }
                unset($v);
                $variantCampaigns[] = [
                    'name' => (string) ($camp['name'] ?? ''),
                    'total_sent' => $totalSent,
                    'variants' => $variants,
                    'suggestion' => self::suggestWinner($variants, $totalSent),
                ];
            }
        } catch (\Throwable $e) {
            $errors['variants'] = 'Data unavailable right now.';
            error_log('CampaignOptimizer::variants: ' . $e->getMessage());
        }

        return $this->render('admin/campaign_optimizer/index', [
            'page_title' => 'Campaign Optimizer',
            'errors' => $errors,
            'totals' => $totals,
            'leaderboard' => $leaderboard,
            'bestSubjects' => $bestSubjects,
            'byHour' => $byHour,
            'byWeekday' => $byWeekday,
            'dripSteps' => $dripSteps,
            'variantCampaigns' => $variantCampaigns,
            'minSends' => self::MIN_SENDS_FOR_SUGGESTION,
        ]);
    }

    private static function rate(int $num, int $den): ?float
    {
        return $den > 0 ? round(100.0 * $num / $den, 1) : null;
    }

    /**
     * Advisory-only winner suggestion: requires the minimum sample and a
     * strict open-rate lead. Returns null (no suggestion) otherwise.
     */
    private static function suggestWinner(array $variants, int $totalSent): ?string
    {
        if ($totalSent < self::MIN_SENDS_FOR_SUGGESTION || count($variants) < 2) {
            return null;
        }
        $best = null;
        $bestRate = -1.0;
        $tied = false;
        foreach ($variants as $v) {
            $rate = $v['open_rate'] ?? null;
            if ($rate === null) {
                continue;
            }
            if ((float) $rate > $bestRate) {
                $bestRate = (float) $rate;
                $best = $v;
                $tied = false;
            } elseif ((float) $rate === $bestRate) {
                $tied = true;
            }
        }
        if ($best === null || $tied) {
            return null;
        }
        $label = ((string) ($best['variant'] ?? '')) !== '' ? (string) $best['variant'] : '(base)';
        return "Variant {$label} leads on open rate ({$bestRate}%) across {$totalSent} sends — suggestion only, selection stays manual.";
    }
}
