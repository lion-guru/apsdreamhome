<?php

namespace App\Http\Controllers\Front;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * CustomerInsightsController — colony intelligence calculators (read-only).
 *
 * Scores are computed only from data already in the database (colony
 * amenities text, plot attributes, landmark distances) with the formula
 * shown on each page. No external data, no fabricated ratings.
 */
class CustomerInsightsController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
        $this->layout = 'layouts/customer';
    }

    private function requireCustomerLogin(): void
    {
        @session_start();
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
        $userType = $_SESSION['role'] ?? '';
        if ($userType !== '' && $userType !== 'customer') {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    private function colonyList(): array
    {
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        return $this->db->fetchAll(
            "SELECT id, name, city, state FROM colonies WHERE is_active = 1 AND deleted_at IS NULL{$tidSql} ORDER BY name",
            $tid > 1 ? [$tid] : []
        ) ?: [];
    }

    private function colonyOrNull(int $colonyId): ?array
    {
        if ($colonyId <= 0) {
            return null;
        }
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $row = $this->db->fetchOne(
            "SELECT * FROM colonies WHERE id = ? AND is_active = 1 AND deleted_at IS NULL{$tidSql} LIMIT 1",
            array_merge([$colonyId], $tid > 1 ? [$tid] : [])
        );
        return $row ?: null;
    }

    /**
     * Green score (0-100) from verifiable listing signals only:
     * amenity keywords (40) + park-facing plot share (30) + road width (15)
     * + location-data completeness (15). Formula shown on the page.
     */
    public function greenScore()
    {
        $this->requireCustomerLogin();
        $colonyId = (int) ($_GET['colony_id'] ?? 0);
        $colony = $this->colonyOrNull($colonyId);
        $result = null;

        if ($colony) {
            $tid = (int) TenantContext::getId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $agg = $this->db->fetchOne(
                "SELECT COUNT(*) as total,
                        SUM(CASE WHEN park_facing = 1 THEN 1 ELSE 0 END) as park_facing_count,
                        AVG(road_width_ft) as avg_road
                 FROM plots WHERE colony_id = ? AND deleted_at IS NULL{$tidSql}",
                array_merge([$colonyId], $tid > 1 ? [$tid] : [])
            ) ?: [];
            $totalPlots = (int) ($agg['total'] ?? 0);

            $text = strtolower((string) ($colony['amenities'] ?? '') . ' ' . (string) ($colony['key_highlights'] ?? ''));
            $keywords = ['park' => 'Park / garden', 'garden' => 'Garden', 'green' => 'Green cover', 'lake' => 'Lake / water body', 'solar' => 'Solar', 'rainwater' => 'Rainwater harvesting'];
            $hits = [];
            foreach ($keywords as $kw => $label) {
                if (strpos($text, $kw) !== false) {
                    $hits[] = $label;
                }
            }
            $amenityPts = min(40, count($hits) * 10);
            $parkShare = $totalPlots > 0 ? ((int) ($agg['park_facing_count'] ?? 0)) / $totalPlots : 0;
            $parkPts = (int) round($parkShare * 30);
            $avgRoad = (float) ($agg['avg_road'] ?? 0);
            $roadPts = $avgRoad >= 30 ? 15 : ($avgRoad >= 20 ? 10 : ($avgRoad >= 12 ? 5 : 0));
            $completeness = 0;
            if (!empty($colony['latitude']) && !empty($colony['longitude'])) {
                $completeness += 5;
            }
            if ((int) ($colony['available_plots'] ?? 0) > 0) {
                $completeness += 5;
            }
            if ((int) ($colony['total_plots'] ?? 0) > 0) {
                $completeness += 5;
            }

            $result = [
                'score' => $amenityPts + $parkPts + $roadPts + $completeness,
                'breakup' => [
                    ['label' => 'Green amenities mentioned (' . ($hits ? implode(', ', $hits) : 'none found') . ')', 'points' => $amenityPts, 'max' => 40],
                    ['label' => 'Park-facing plots share (' . $totalPlots . ' plots listed)', 'points' => $parkPts, 'max' => 30],
                    ['label' => 'Average road width ' . ($avgRoad ? round($avgRoad, 1) . ' ft' : 'not recorded'), 'points' => $roadPts, 'max' => 15],
                    ['label' => 'Location/inventory data completeness', 'points' => $completeness, 'max' => 15],
                ],
            ];
        }

        $this->render('user/calc/green', [
            'page_title' => 'Green Score',
            'colonies' => $this->colonyList(),
            'colony' => $colony,
            'result' => $result,
        ]);
    }

    /**
     * Neighborhood score (0-100) from nearest landmark distance per category
     * (hospital, school, market/mall, police, park), 20 points each.
     */
    public function neighborhoodScore()
    {
        $this->requireCustomerLogin();
        $colonyId = (int) ($_GET['colony_id'] ?? 0);
        $colony = $this->colonyOrNull($colonyId);
        $result = null;

        if ($colony) {
            $tid = (int) TenantContext::getId();
            $tidSql = $tid > 1 ? " AND d.tenant_id = ?" : "";
            $rows = $this->db->fetchAll(
                "SELECT lm.type, lm.name, MIN(d.distance_km) AS dist_km
                 FROM colony_landmark_distances d
                 JOIN landmarks lm ON lm.id = d.landmark_id
                 WHERE d.colony_id = ?{$tidSql}
                 GROUP BY lm.type, lm.name
                 ORDER BY lm.type, dist_km ASC",
                array_merge([$colonyId], $tid > 1 ? [$tid] : [])
            ) ?: [];

            $categories = [
                'hospital' => 'Hospital',
                'school' => 'School',
                'market' => 'Market / Mall',
                'police_station' => 'Police',
                'park' => 'Park',
            ];
            $nearest = [];
            foreach ($rows as $r) {
                $type = (string) ($r['type'] ?? '');
                $cat = ($type === 'mall') ? 'market' : $type;
                if (!isset($categories[$cat])) {
                    continue;
                }
                if (!isset($nearest[$cat]) || (float) $r['dist_km'] < (float) $nearest[$cat]['dist_km']) {
                    $nearest[$cat] = $r;
                }
            }

            $breakup = [];
            $total = 0;
            foreach ($categories as $cat => $label) {
                $dist = isset($nearest[$cat]) ? (float) $nearest[$cat]['dist_km'] : null;
                $pts = 0;
                if ($dist !== null) {
                    $pts = $dist <= 1 ? 20 : ($dist <= 2 ? 15 : ($dist <= 5 ? 10 : ($dist <= 10 ? 5 : 0)));
                }
                $total += $pts;
                $breakup[] = [
                    'label' => $label,
                    'nearest' => $nearest[$cat]['name'] ?? null,
                    'distance_km' => $dist,
                    'points' => $pts,
                    'max' => 20,
                ];
            }

            $result = ['score' => $total, 'breakup' => $breakup];
        }

        $this->render('user/calc/neighborhood', [
            'page_title' => 'Neighborhood Score',
            'colonies' => $this->colonyList(),
            'colony' => $colony,
            'result' => $result,
        ]);
    }

    /**
     * Construction progress for the logged-in customer's booked plots:
     * stage-wise rows from construction_progress (photo/geo data is
     * recorded by site teams elsewhere; this page only displays it).
     * Colonies without recorded progress show an honest empty state.
     */
    public function constructionTrack()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pb.status, pb.plot_id, pl.plot_number, pl.colony_id, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = pl.colony_id
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
             ORDER BY pb.created_at DESC
             LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $progressByPlot = [];
        $plotIds = array_values(array_filter(array_map(static fn($b) => (int) ($b['plot_id'] ?? 0), $bookings)));
        $colonyIds = array_values(array_unique(array_filter(array_map(static fn($b) => (int) ($b['colony_id'] ?? 0), $bookings))));
        if (!empty($plotIds) || !empty($colonyIds)) {
            $conditions = [];
            $params = [];
            if (!empty($plotIds)) {
                $conditions[] = 'cp.plot_id IN (' . implode(',', array_fill(0, count($plotIds), '?')) . ')';
                $params = array_merge($params, $plotIds);
            }
            if (!empty($colonyIds)) {
                $conditions[] = 'cp.colony_id IN (' . implode(',', array_fill(0, count($colonyIds), '?')) . ')';
                $params = array_merge($params, $colonyIds);
            }
            $rows = $this->db->fetchAll(
                "SELECT cp.plot_id, cp.colony_id, cp.stage, cp.progress_pct, cp.status, cp.expected_completion, cp.notes
                 FROM construction_progress cp
                 WHERE (" . implode(' OR ', $conditions) . ")
                 ORDER BY cp.created_at ASC",
                $params
            ) ?: [];
            foreach ($rows as $r) {
                $keyPlot = (int) ($r['plot_id'] ?? 0);
                if ($keyPlot > 0) {
                    $progressByPlot['plot:' . $keyPlot][] = $r;
                }
                $keyColony = (int) ($r['colony_id'] ?? 0);
                if ($keyColony > 0) {
                    $progressByPlot['colony:' . $keyColony][] = $r;
                }
            }
        }

        $this->render('user/calc/construction', [
            'page_title' => 'Construction Progress',
            'bookings' => $bookings,
            'progress_by_plot' => $progressByPlot,
        ]);
    }

    /**
     * Senior-friendly colony ranking by nearest hospital distance
     * (medical proximity is the dominant factor for plot buyers).
     */
    public function seniorFriendly()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND d.tenant_id = ?" : "";

        $rows = $this->db->fetchAll(
            "SELECT * FROM (
                SELECT c.id, c.name, c.city, c.state,
                       MIN(CASE WHEN lm.type = 'hospital' THEN d.distance_km END) AS hospital_km,
                       MIN(CASE WHEN lm.type = 'market' THEN d.distance_km END) AS market_km,
                       MIN(CASE WHEN lm.type = 'park' THEN d.distance_km END) AS park_km
                FROM colonies c
                LEFT JOIN colony_landmark_distances d ON d.colony_id = c.id
                LEFT JOIN landmarks lm ON lm.id = d.landmark_id
                WHERE c.is_active = 1 AND c.deleted_at IS NULL{$tidSql}
                GROUP BY c.id, c.name, c.city, c.state
             ) ranked
             ORDER BY (hospital_km IS NULL) ASC, hospital_km ASC
             LIMIT 50",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $this->render('user/calc/senior', [
            'page_title' => 'Senior Friendly Colonies',
            'rows' => $rows,
        ]);
    }
}
