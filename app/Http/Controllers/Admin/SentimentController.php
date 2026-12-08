<?php

namespace App\Http\Controllers\Admin;

/**
 * SentimentController — heuristic customer-sentiment radar (Round-3,
 * built 2026-12-08).
 *
 * Rule-based keyword scoring over lead_activities descriptions ONLY
 * (the recorded interaction stream). This is deliberately NOT presented
 * as NLP: the exact wordlists (EN + Hinglish) are disclosed in the page
 * footer, scores are simple hit-count differences, and the 3-in-a-row
 * negative streak is a review prompt for managers — never an automated
 * action. Read-only, zero writes.
 */
class SentimentController extends AdminController
{
    private const NEGATIVE_WORDS = [
        'angry', 'furious', 'frustrated', 'annoyed', 'upset', 'disappointed', 'unhappy',
        'complaint', 'complain', 'refund', 'fraud', 'cheat', 'cheating', 'liar', 'lies',
        'worst', 'terrible', 'horrible', 'useless', 'waste', 'delay', 'delayed', 'late',
        'dissatisfied', 'problem', 'trouble', 'harass', 'police', 'court',
        'bekar', 'dhokha', 'dhokebaz', 'pareshan', 'gussa', 'shikayat', 'jhooth',
        'bakwaas', 'faltu', 'badtameez',
    ];
    private const POSITIVE_WORDS = [
        'happy', 'glad', 'satisfied', 'excellent', 'great', 'perfect', 'wonderful',
        'amazing', 'best', 'thank', 'thanks', 'grateful', 'helpful', 'supportive',
        'impressive', 'quick', 'fast',
        'accha', 'achha', 'badhiya', 'khush', 'dhanyavaad', 'shukriya', 'sahi',
        'zabardast', 'bharosa',
    ];

    private function scoreText(string $text): int
    {
        $lower = strtolower($text);
        $score = 0;
        foreach (self::NEGATIVE_WORDS as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/', $lower) === 1) {
                $score--;
            }
        }
        foreach (self::POSITIVE_WORDS as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/', $lower) === 1) {
                $score++;
            }
        }
        return $score;
    }

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $laTid = $tid > 1 ? ' AND la.tenant_id = ?' : '';
        $lTid = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $params = [];
        if ($tid > 1) {
            $params = [$tid, $tid];
        }

        $perLead = [];
        try {
            $activities = $this->db->fetchAll(
                "SELECT la.id, la.lead_id, la.description, la.created_at, la.activity_type,
                        l.name AS lead_name, l.phone AS lead_phone, l.status AS lead_status
                 FROM lead_activities la
                 JOIN leads l ON l.id = la.lead_id
                 WHERE l.deleted_at IS NULL{$laTid}{$lTid}
                 ORDER BY la.lead_id ASC, la.created_at ASC
                 LIMIT 5000",
                $params
            ) ?: [];

            foreach ($activities as $a) {
                $leadId = (int) $a['lead_id'];
                $score = $this->scoreText((string) ($a['description'] ?? ''));
                $label = $score > 0 ? 'positive' : ($score < 0 ? 'negative' : 'neutral');
                if (!isset($perLead[$leadId])) {
                    $perLead[$leadId] = [
                        'lead_id' => $leadId,
                        'lead_name' => $a['lead_name'] ?? ('Lead #' . $leadId),
                        'lead_phone' => $a['lead_phone'] ?? '',
                        'lead_status' => $a['lead_status'] ?? '',
                        'count' => 0,
                        'score_sum' => 0,
                        'negatives' => 0,
                        'positives' => 0,
                        'last_label' => 'neutral',
                        'last_at' => null,
                        'streak' => 0,
                        'events' => [],
                    ];
                }
                $perLead[$leadId]['count']++;
                $perLead[$leadId]['score_sum'] += $score;
                if ($label === 'negative') {
                    $perLead[$leadId]['negatives']++;
                } elseif ($label === 'positive') {
                    $perLead[$leadId]['positives']++;
                }
                $perLead[$leadId]['last_label'] = $label;
                $perLead[$leadId]['last_at'] = $a['created_at'];
                $perLead[$leadId]['events'][] = ['at' => $a['created_at'], 'label' => $label, 'score' => $score];
            }

            foreach ($perLead as $leadId => $row) {
                // Consecutive negatives counting back from the latest event.
                $streak = 0;
                foreach (array_reverse($row['events']) as $event) {
                    if ($event['label'] === 'negative') {
                        $streak++;
                    } else {
                        break;
                    }
                }
                $perLead[$leadId]['streak'] = $streak;
                $perLead[$leadId]['avg'] = round($row['score_sum'] / $row['count'], 2);
                // Trend: second-half avg minus first-half avg (needs >=4 events).
                $perLead[$leadId]['trend'] = null;
                if ($row['count'] >= 4) {
                    $half = intdiv($row['count'], 2);
                    $first = array_sum(array_column(array_slice($row['events'], 0, $half), 'score')) / $half;
                    $second = array_sum(array_column(array_slice($row['events'], $half), 'score')) / ($row['count'] - $half);
                    $perLead[$leadId]['trend'] = round($second - $first, 2);
                }
            }

            uasort($perLead, static function ($a, $b) {
                if ($a['streak'] !== $b['streak']) {
                    return $b['streak'] <=> $a['streak'];
                }
                return $a['avg'] <=> $b['avg'];
            });
            $perLead = array_slice($perLead, 0, 100, true);
        } catch (\Throwable $e) {
            error_log('SentimentController::index: ' . $e->getMessage());
        }

        $alertCount = 0;
        foreach ($perLead as $row) {
            if ($row['streak'] >= 3) {
                $alertCount++;
            }
        }

        return $this->render('admin/sentiment/index', [
            'page_title' => 'Customer Sentiment Radar',
            'per_lead' => $perLead,
            'alert_count' => $alertCount,
            'negative_words' => self::NEGATIVE_WORDS,
            'positive_words' => self::POSITIVE_WORDS,
        ]);
    }
}
