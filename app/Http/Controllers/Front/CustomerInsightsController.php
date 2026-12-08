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
     * Per-plot Vastu guidance score (0-100) from recorded plot data:
     * facing (50, traditional guidance table disclosed in the view),
     * shape regularity from width/length (20), corner + road width (15),
     * park-facing aspect (15). Guidance only — not a factual/certified claim;
     * unknown inputs score 0 for that component and are labelled as such.
     */
    public function vastuScore()
    {
        $this->requireCustomerLogin();
        $colonyId = (int) ($_GET['colony_id'] ?? 0);
        $colony = $this->colonyOrNull($colonyId);
        $result = null;

        if ($colony) {
            $tid = (int) TenantContext::getId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $rows = $this->db->fetchAll(
                "SELECT id, plot_number, facing, corner_plot, park_facing, road_width_ft, width_ft, length_ft
                 FROM plots WHERE colony_id = ? AND deleted_at IS NULL{$tidSql}
                 ORDER BY id ASC LIMIT 500",
                array_merge([$colonyId], $tid > 1 ? [$tid] : [])
            ) ?: [];

            $facingTable = [
                'northeast' => 50, 'north' => 45, 'east' => 45,
                'southeast' => 35, 'northwest' => 35,
                'west' => 25, 'south' => 25, 'southwest' => 20,
            ];
            $normalizeFacing = static function ($facing): string {
                $f = strtolower(preg_replace('/[^a-z]/', '', (string) $facing) ?? '');
                $aliases = ['ne' => 'northeast', 'nw' => 'northwest', 'se' => 'southeast', 'sw' => 'southwest', 'n' => 'north', 's' => 'south', 'e' => 'east', 'w' => 'west'];
                return $aliases[$f] ?? $f;
            };

            $scored = [];
            $facingRecorded = 0;
            foreach ($rows as $p) {
                $facingKey = $normalizeFacing($p['facing'] ?? '');
                $facingPts = $facingTable[$facingKey] ?? 0;
                if ($facingKey !== '') {
                    $facingRecorded++;
                }

                $w = (float) ($p['width_ft'] ?? 0);
                $l = (float) ($p['length_ft'] ?? 0);
                if ($w > 0 && $l > 0) {
                    $ratio = min($w, $l) / max($w, $l);
                    $shapePts = $ratio >= 0.8 ? 20 : ($ratio >= 0.6 ? 14 : ($ratio >= 0.4 ? 8 : 4));
                    $shapeNote = round($w, 1) . ' × ' . round($l, 1) . ' ft';
                } else {
                    $shapePts = 0;
                    $shapeNote = 'dimensions not recorded';
                }

                $cornerRoadPts = 0;
                if ((int) ($p['corner_plot'] ?? 0) === 1) {
                    $cornerRoadPts += 10;
                }
                $road = (float) ($p['road_width_ft'] ?? 0);
                $cornerRoadPts += $road >= 30 ? 5 : ($road >= 20 ? 3 : 0);

                $parkPts = (int) ($p['park_facing'] ?? 0) === 1 ? 15 : 0;

                $scored[] = [
                    'plot_number' => (string) ($p['plot_number'] ?? ('#' . (int) $p['id'])),
                    'facing' => $facingKey !== '' ? ucfirst($facingKey) : 'not recorded',
                    'shape_note' => $shapeNote,
                    'score' => $facingPts + $shapePts + $cornerRoadPts + $parkPts,
                    'breakup' => [
                        ['label' => 'Facing (' . ($facingKey !== '' ? ucfirst($facingKey) : 'not recorded') . ')', 'points' => $facingPts, 'max' => 50],
                        ['label' => 'Shape regularity (' . $shapeNote . ')', 'points' => $shapePts, 'max' => 20],
                        ['label' => 'Corner plot + road width (' . ($road ? round($road, 1) . ' ft road' : 'road width not recorded') . ')', 'points' => $cornerRoadPts, 'max' => 15],
                        ['label' => 'Park-facing aspect', 'points' => $parkPts, 'max' => 15],
                    ],
                ];
            }

            usort($scored, static fn ($a, $b) => $b['score'] <=> $a['score']);
            $totalScore = array_sum(array_column($scored, 'score'));
            $result = [
                'count' => count($scored),
                'facing_recorded' => $facingRecorded,
                'average' => $scored !== [] ? (int) round($totalScore / count($scored)) : 0,
                'top' => array_slice($scored, 0, 10),
            ];
        }

        $this->render('user/calc/vastu', [
            'page_title' => 'Vastu Guidance Score',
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
     * Referral gamification: my referral codes/status, points balance and
     * tier ladder progress (tiers from referral_tiers, thresholds are
     * min_referrals). Read-only.
     */
    public function referrals()
    {
        $this->requireCustomerLogin();
        $uid = (int) $_SESSION['user_id'];
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = [$uid];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $myReferrals = $this->db->fetchAll(
            "SELECT id, referred_email, status, referral_code, created_at, converted_at
             FROM referrals WHERE referrer_id = ?{$tidSql} ORDER BY created_at DESC LIMIT 50",
            $params
        ) ?: [];
        $totalReferrals = count($myReferrals);
        $converted = count(array_filter($myReferrals, static fn($r) => ($r['status'] ?? '') === 'converted'));

        $pointsRow = $this->db->fetchOne(
            "SELECT COALESCE(SUM(points), 0) AS balance FROM loyalty_points WHERE user_id = ?{$tidSql}",
            $params
        );
        $tiers = $this->db->fetchAll(
            "SELECT tier_key, label, min_referrals, bonus_per_referral, bonus_on_booking, color, perks
             FROM referral_tiers WHERE is_active = 1{$tidSql} ORDER BY sort_order ASC",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $currentTier = null;
        $nextTier = null;
        foreach ($tiers as $t) {
            if ($totalReferrals >= (int) ($t['min_referrals'] ?? 0)) {
                $currentTier = $t;
            } elseif ($nextTier === null) {
                $nextTier = $t;
            }
        }

        $this->render('user/calc/referrals', [
            'page_title' => 'My Referrals',
            'referrals' => $myReferrals,
            'total_referrals' => $totalReferrals,
            'converted' => $converted,
            'points_balance' => (int) ($pointsRow['balance'] ?? 0),
            'tiers' => $tiers,
            'current_tier' => $currentTier,
            'next_tier' => $nextTier,
        ]);
    }

    /**
     * Insurance catalogue (active plans) + my policies. Read-only:
     * purchase happens through existing assisted channels, no fake checkout.
     */
    public function insurance()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $plans = $this->db->fetchAll(
            "SELECT id, plan_code, plan_name, plan_category, description, coverage_amount,
                    premium_monthly, premium_yearly, insurer_name, features
             FROM insurance_plans WHERE is_active = 1{$tidSql} ORDER BY display_order ASC, id ASC",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $myPolicies = $this->db->fetchAll(
            "SELECT p.policy_number, p.sum_insured, p.premium_amount, p.start_date, p.end_date, p.status, pl.plan_name
             FROM insurance_policies p
             LEFT JOIN insurance_plans pl ON pl.id = p.plan_id
             WHERE p.user_id = ?{$tidSql}
             ORDER BY p.created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/insurance', [
            'page_title' => 'Insurance Plans',
            'plans' => $plans,
            'my_policies' => $myPolicies,
        ]);
    }

    /**
     * Snagging: report defects on my booked plot and track their status.
     * Inserts into defect_reports keyed by booking id (same semantics as
     * the admin possession defect flow).
     */
    public function snagging()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pl.plot_number, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = pl.colony_id
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $myBookingIds = array_map(static fn($b) => (int) $b['id'], $bookings);
        $reports = [];
        if (!empty($myBookingIds)) {
            $reports = $this->db->fetchAll(
                "SELECT d.id, d.property_id, d.defect_type, d.description, d.severity, d.status, d.created_at,
                        d.photo_path, d.assigned_at, v.vendor_name AS assigned_vendor_name
                 FROM defect_reports d
                 LEFT JOIN vendors v ON v.id = d.assigned_vendor_id
                 WHERE d.reported_by = ? AND d.property_id IN (" . implode(',', array_fill(0, count($myBookingIds), '?')) . ")
                 ORDER BY d.created_at DESC LIMIT 50",
                array_merge([(int) $_SESSION['user_id']], $myBookingIds)
            ) ?: [];
        }

        $this->render('user/calc/snagging', [
            'page_title' => 'Report a Defect (Snagging)',
            'bookings' => $bookings,
            'reports' => $reports,
        ]);
    }

    public function submitSnagging()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $defectType = trim((string) ($_POST['defect_type'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $severity = (string) ($_POST['severity'] ?? 'medium');
        if (!in_array($severity, ['low', 'medium', 'high', 'critical'], true)) {
            $severity = 'medium';
        }

        $booking = $bookingId > 0 ? $this->db->fetchOne(
            "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND deleted_at IS NULL LIMIT 1",
            [$bookingId, (int) $_SESSION['user_id']]
        ) : null;

        if (!$booking || $defectType === '' || $description === '') {
            $this->setFlash('error', 'Please pick your booking and describe the defect.');
            $this->redirect('/user/snagging');
            return;
        }

        // Optional defect photo (R2-27): validated image upload stored under
        // storage/app/snagging_photos with a random name; served only to the
        // reporting customer (snaggingPhoto) and admins.
        $photoPath = null;
        $upload = $_FILES['photo'] ?? null;
        if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file((string) ($upload['tmp_name'] ?? ''));
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                || (int) ($upload['size'] ?? 0) > 5 * 1024 * 1024
                || !isset($mimeMap[$mime])
            ) {
                $this->setFlash('error', 'Photo must be a JPG, PNG or WebP image up to 5MB.');
                $this->redirect('/user/snagging');
                return;
            }
            $dir = dirname(__DIR__, 4) . '/storage/app/snagging_photos';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $name = bin2hex(random_bytes(16)) . '.' . $mimeMap[$mime];
            if (!move_uploaded_file((string) $upload['tmp_name'], $dir . '/' . $name)) {
                $this->setFlash('error', 'Photo upload failed — please retry or submit without a photo.');
                $this->redirect('/user/snagging');
                return;
            }
            $photoPath = 'snagging_photos/' . $name;
        }

        $this->db->insert('defect_reports', [
            'property_id' => $bookingId,
            'reported_by' => (int) $_SESSION['user_id'],
            'defect_type' => mb_substr($defectType, 0, 100),
            'description' => mb_substr($description, 0, 2000),
            'severity' => $severity,
            'priority' => $severity,
            'status' => 'open',
            'photo_path' => $photoPath,
            'tenant_id' => (int) TenantContext::getId(),
        ]);

        $this->setFlash('success', 'Defect reported — our team will inspect and update its status here.');
        $this->redirect('/user/snagging');
    }

    /** Serve a defect photo to its reporting customer only (owner-checked). */
    public function snaggingPhoto($id)
    {
        $this->requireCustomerLogin();
        $row = $this->db->fetchOne(
            "SELECT photo_path FROM defect_reports WHERE id = ? AND reported_by = ? AND photo_path IS NOT NULL LIMIT 1",
            [(int) $id, (int) $_SESSION['user_id']]
        );
        if (!$row) {
            http_response_code(404);
            exit('Not found');
        }
        $base = realpath(dirname(__DIR__, 4) . '/storage/app');
        $relative = ltrim((string) $row['photo_path'], '/');
        $file = $base !== false ? realpath($base . '/' . $relative) : false;
        if ($file === false || strpos($file, $base) !== 0 || !is_file($file)) {
            http_response_code(404);
            exit('Not found');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            http_response_code(404);
            exit('Not found');
        }
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=300');
        readfile($file);
        exit;
    }

    /**
     * Society maintenance dues for the logged-in customer (read-only list
     * from maintenance_dues; billing itself happens in existing flows).
     */
    public function societyDues()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND d.tenant_id = ?" : "";
        $params = [(int) $_SESSION['user_id']];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $dues = $this->db->fetchAll(
            "SELECT d.bill_month, d.bill_year, d.base_amount, d.water_charges, d.security_charges,
                    d.other_charges, d.total_due, d.paid_amount, d.status, d.due_date, d.paid_at,
                    c.name AS colony_name
             FROM maintenance_dues d
             LEFT JOIN colonies c ON c.id = d.colony_id
             WHERE d.customer_id = ?{$tidSql}
             ORDER BY d.bill_year DESC, d.bill_month DESC LIMIT 36",
            $params
        ) ?: [];

        $totals = $this->db->fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN status = 'pending' THEN total_due ELSE 0 END), 0) AS outstanding,
                    COALESCE(SUM(paid_amount), 0) AS paid_total
             FROM maintenance_dues WHERE customer_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""),
            $params
        ) ?: [];

        $this->render('user/calc/society', [
            'page_title' => 'Society Maintenance Dues',
            'dues' => $dues,
            'outstanding' => (float) ($totals['outstanding'] ?? 0),
            'paid_total' => (float) ($totals['paid_total'] ?? 0),
        ]);
    }

    /**
     * RERA complaint helper: step-by-step guide + auto-filled complaint
     * letter preview from the customer's own booking. Nothing is filed
     * or sent from here — the customer files on the state RERA portal.
     */
    public function reraHelper()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pb.created_at, pb.status, c.name AS colony_name, c.rera_number, c.city, c.state
             FROM plot_bookings pb
             LEFT JOIN colonies c ON c.id = pb.colony_id
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        // Placeholder RERA numbers must never reach public views (probe-enforced):
        // expose only a display-safe value ('' when missing/placeholder).
        foreach ($bookings as &$bk) {
            $rera = trim((string) ($bk['rera_number'] ?? ''));
            $bk['rera_display'] = ($rera !== '' && stripos($rera, 'PENDING-VERIFICATION') === false) ? $rera : '';
        }
        unset($bk);

        $letter = null;
        $bookingId = (int) ($_GET['booking_id'] ?? 0);
        $issue = trim((string) ($_GET['issue'] ?? ''));
        $relief = trim((string) ($_GET['relief'] ?? ''));
        if ($bookingId > 0 && $issue !== '') {
            foreach ($bookings as $b) {
                if ((int) $b['id'] === $bookingId) {
                    $userRow = $this->db->fetchOne(
                        "SELECT name, email, phone FROM users WHERE id = ? LIMIT 1",
                        [(int) $_SESSION['user_id']]
                    ) ?: [];
                    $letter = [
                        'booking' => $b,
                        'customer_name' => $userRow['name'] ?? 'Customer',
                        'customer_email' => $userRow['email'] ?? '',
                        'customer_phone' => $userRow['phone'] ?? '',
                        'issue' => mb_substr($issue, 0, 2000),
                        'relief' => mb_substr($relief, 0, 1000),
                        'date' => date('d-m-Y'),
                    ];
                    break;
                }
            }
        }

        $this->render('user/calc/rera_helper', [
            'page_title' => 'RERA Complaint Helper',
            'bookings' => $bookings,
            'letter' => $letter,
        ]);
    }

    /**
     * Legal services catalogue (active rows from legal_services). Read-only.
     */
    public function legalServices()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $services = $this->db->fetchAll(
            "SELECT id, title, slug, description, features, process, documents
             FROM legal_services WHERE status = 'active'{$tidSql} ORDER BY sort_order ASC, id ASC",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $myEnquiries = $this->db->fetchAll(
            "SELECT le.id, le.subject, le.status, le.created_at, ls.title AS service_title
             FROM legal_enquiries le
             LEFT JOIN legal_services ls ON ls.id = le.legal_service_id
             WHERE le.user_id = ?" . ($tid > 1 ? " AND le.tenant_id = ?" : "") . "
             ORDER BY le.created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/legal_services', [
            'page_title' => 'Legal Services',
            'services' => $services,
            'my_enquiries' => $myEnquiries,
        ]);
    }

    /**
     * Legal consultation enquiry (R2-7): customer raises an enquiry against
     * a catalogue service; the legal desk tracks it in admin. Enquiry only —
     * no legal advice is generated by the system.
     */
    public function submitLegalEnquiry()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        $tid = (int) TenantContext::getId();

        $serviceId = (int) ($_POST['legal_service_id'] ?? 0);
        $subject = mb_substr(trim((string) ($_POST['subject'] ?? '')), 0, 200);
        $message = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 2000);
        $preferredDate = trim((string) ($_POST['preferred_date'] ?? ''));

        $service = null;
        if ($serviceId > 0) {
            $service = $this->db->fetchOne(
                "SELECT id FROM legal_services WHERE id = ? AND status = 'active'" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1",
                $tid > 1 ? [$serviceId, $tid] : [$serviceId]
            );
        }
        $dateOk = $preferredDate === '' || (preg_match('/^\d{4}-\d{2}-\d{2}$/', $preferredDate) && strtotime($preferredDate) !== false && $preferredDate >= date('Y-m-d'));

        if (!$service || $subject === '' || !$dateOk) {
            $this->setFlash('error', 'Please pick a service, add a subject, and choose a future preferred date (optional).');
            $this->redirect('/user/legal-services');
            return;
        }

        $this->db->insert('legal_enquiries', [
            'tenant_id' => $tid,
            'user_id' => (int) $_SESSION['user_id'],
            'legal_service_id' => $serviceId,
            'subject' => $subject,
            'message' => $message,
            'preferred_date' => $preferredDate !== '' ? $preferredDate : null,
            'status' => 'pending',
        ]);

        $this->setFlash('success', 'Legal enquiry submitted — our legal desk will respond here with status updates.');
        $this->redirect('/user/legal-services');
    }

    /**
     * Plot resale: list my resale submission form (from my own bookings)
     * and my submitted listings with moderation status. Submissions go
     * to admin review (status pending) before becoming visible.
     */
    public function resale()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pl.plot_number, pl.area_sqft, pl.plot_type, pl.total_price,
                    c.name AS colony_name, c.city
             FROM plot_bookings pb
             JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = pl.colony_id
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $myListings = $this->db->fetchAll(
            "SELECT id, title, location, asking_price, status, created_at
             FROM resell_properties
             WHERE user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . "
             ORDER BY created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/resale', [
            'page_title' => 'Resell My Plot',
            'bookings' => $bookings,
            'my_listings' => $myListings,
        ]);
    }

    public function submitResale()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        $tid = (int) TenantContext::getId();
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $asking = max(0.0, (float) ($_POST['asking_price'] ?? 0));

        $booking = $bookingId > 0 ? $this->db->fetchOne(
            "SELECT pb.id, pb.plot_id, pl.plot_number, pl.area_sqft, pl.plot_type, pl.total_price,
                    c.name AS colony_name, c.city
             FROM plot_bookings pb
             JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = pl.colony_id
             WHERE pb.id = ? AND pb.customer_id = ? AND pb.deleted_at IS NULL LIMIT 1",
            [$bookingId, (int) $_SESSION['user_id']]
        ) : null;

        if (!$booking || $asking <= 0) {
            $this->setFlash('error', 'Select one of your bookings and enter a valid asking price.');
            $this->redirect('/user/resell');
            return;
        }

        $title = 'Plot ' . ($booking['plot_number'] ?? '') . ' — ' . ($booking['colony_name'] ?? 'Resale plot');
        $location = trim(((string) ($booking['colony_name'] ?? '')) . ' ' . ((string) ($booking['city'] ?? '')));
        $this->db->insert('resell_properties', [
            'tenant_id' => $tid,
            'user_id' => (int) $_SESSION['user_id'],
            'property_type' => (string) ($booking['plot_type'] ?? 'residential'),
            'title' => mb_substr($title, 0, 200),
            'description' => mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 2000),
            'location' => mb_substr($location, 0, 200),
            'area_sqft' => (int) ($booking['area_sqft'] ?? 0),
            'asking_price' => $asking,
            'original_price' => (float) ($booking['total_price'] ?? 0),
            'status' => 'pending',
        ]);

        $this->setFlash('success', 'Resale listing submitted for admin review.');
        $this->redirect('/user/resell');
    }

    /**
     * Verified vendor directory (active vendors; filters by type).
     * Read-only listing — engagement happens through existing vendor flows.
     */
    public function vendors()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $type = trim((string) ($_GET['type'] ?? ''));

        $where = "status = 'active'{$tidSql}";
        $params = $tid > 1 ? [$tid] : [];
        if (in_array($type, ['contractor', 'supplier', 'service_provider', 'consultant', 'transport', 'other'], true)) {
            $where .= " AND vendor_type = ?";
            $params[] = $type;
        }

        $vendors = $this->db->fetchAll(
            "SELECT id, vendor_name, vendor_type, city, state, rating, payment_terms
             FROM vendors WHERE {$where} ORDER BY vendor_type ASC, vendor_name ASC LIMIT 100",
            $params
        ) ?: [];

        $this->render('user/calc/vendors', [
            'page_title' => 'Verified Vendors',
            'vendors' => $vendors,
            'type_filter' => $type,
        ]);
    }

    /**
     * Moving & packing request (R2-8): customer describes a move; the admin
     * desk assigns a vendor from the register. Quotes/payments stay manual
     * desk conversations — this records the request and tracking only.
     */
    public function moving()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pl.plot_number, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = pl.colony_id
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL" . ($tid > 1 ? " AND pb.tenant_id = ?" : "") . "
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $myRequests = $this->db->fetchAll(
            "SELECT id, from_city, to_city, move_date, status, created_at
             FROM moving_requests
             WHERE user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . "
             ORDER BY created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/moving', [
            'page_title' => 'Moving & Packing',
            'bookings' => $bookings,
            'my_requests' => $myRequests,
        ]);
    }

    public function submitMoving()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        $tid = (int) TenantContext::getId();

        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $fromCity = mb_substr(trim((string) ($_POST['from_city'] ?? '')), 0, 120);
        $toCity = mb_substr(trim((string) ($_POST['to_city'] ?? '')), 0, 120);
        $moveDate = trim((string) ($_POST['move_date'] ?? ''));

        $bookingOk = $bookingId === 0 || $this->db->fetchOne(
            "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND deleted_at IS NULL LIMIT 1",
            [$bookingId, (int) $_SESSION['user_id']]
        );
        $dateOk = $moveDate === '' || (preg_match('/^\d{4}-\d{2}-\d{2}$/', $moveDate) && strtotime($moveDate) !== false && $moveDate >= date('Y-m-d'));

        if (!$bookingOk || $fromCity === '' || $toCity === '' || !$dateOk) {
            $this->setFlash('error', 'Please add moving-from and moving-to cities and a future move date (optional).');
            $this->redirect('/user/moving');
            return;
        }

        $this->db->insert('moving_requests', [
            'tenant_id' => $tid,
            'user_id' => (int) $_SESSION['user_id'],
            'booking_id' => $bookingId > 0 ? $bookingId : null,
            'from_city' => $fromCity,
            'to_city' => $toCity,
            'move_date' => $moveDate !== '' ? $moveDate : null,
            'items_summary' => mb_substr(trim((string) ($_POST['items_summary'] ?? '')), 0, 500),
            'budget' => mb_substr(trim((string) ($_POST['budget'] ?? '')), 0, 100),
            'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000),
            'status' => 'pending',
        ]);

        $this->setFlash('success', 'Moving request submitted — our desk will assign a vendor and update status here.');
        $this->redirect('/user/moving');
    }

    /**
     * Photography/videography booking request (R2-56): customer raises a
     * shoot request (own booking or general), tracks status; the admin
     * media desk assigns a crew/vendor. No payment is taken here.
     */
    public function mediaBooking()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pl.plot_number, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, pl.colony_id)
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL" . ($tid > 1 ? " AND pb.tenant_id = ?" : "") . "
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $myRequests = $this->db->fetchAll(
            "SELECT id, service_type, preferred_date, location_text, status, created_at
             FROM media_service_requests
             WHERE customer_id = ?{$tidSql}
             ORDER BY created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/media_booking', [
            'page_title' => 'Book Photography / Videography',
            'bookings' => $bookings,
            'my_requests' => $myRequests,
        ]);
    }

    public function submitMediaBooking()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $serviceType = (string) ($_POST['service_type'] ?? '');
        $preferredDate = trim((string) ($_POST['preferred_date'] ?? ''));
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $locationText = mb_substr(trim((string) ($_POST['location_text'] ?? '')), 0, 255);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        if (!in_array($serviceType, ['photography', 'videography', 'photo_video'], true)) {
            $this->setFlash('error', 'Please choose a service type.');
            $this->redirect('/user/media-booking');
            return;
        }
        $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $preferredDate);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $preferredDate || $preferredDate < date('Y-m-d')) {
            $this->setFlash('error', 'Please choose a valid future date.');
            $this->redirect('/user/media-booking');
            return;
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }

        if ($bookingId > 0) {
            $ownSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $own = $this->db->fetchOne(
                "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND deleted_at IS NULL{$ownSql} LIMIT 1",
                array_merge([$bookingId, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
            );
            if (!$own) {
                $this->setFlash('error', 'Selected booking was not found under your account.');
                $this->redirect('/user/media-booking');
                return;
            }
        }

        try {
            $this->db->insert('media_service_requests', [
                'tenant_id' => $tid,
                'customer_id' => (int) $_SESSION['user_id'],
                'booking_id' => $bookingId > 0 ? $bookingId : null,
                'service_type' => $serviceType,
                'preferred_date' => $preferredDate,
                'location_text' => $locationText !== '' ? $locationText : null,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Media booking request submitted. Our desk will confirm crew and timing subject to availability — watch the status below.');
        } catch (\Throwable $e) {
            error_log('CustomerInsightsController::submitMediaBooking: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the request. Please try again.');
        }
        $this->redirect('/user/media-booking');
    }

    /**
     * Customer document locker (backlog #3): upload own KYC/property
     * documents into user_documents (verification_status starts pending for
     * the desk), list/download/delete own files only. Uploads follow the
     * construction-capture rules: finfo MIME whitelist (JPG/PNG/WebP/PDF),
     * max 5MB, server-generated random names under storage/app (outside web
     * root); client filenames are never trusted.
     */
    public function documentLocker()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $tagFilter = mb_substr(trim((string) ($_GET['tag'] ?? '')), 0, 100);

        // Qualified columns throughout: the acknowledgement/share joins also
        // carry tenant_id/user_id, so unqualified names error for tenant > 1.
        $where = "ud.user_id = ?" . ($tid > 1 ? " AND ud.tenant_id = ?" : "");
        $params = [(int) $_SESSION['user_id']];
        if ($tid > 1) {
            $params[] = $tid;
        }
        if ($tagFilter !== '') {
            $where .= " AND ud.tags LIKE ?";
            $params[] = '%' . $tagFilter . '%';
        }

        $documents = $this->db->fetchAll(
            "SELECT ud.id, ud.document_type, ud.document_name, ud.tags, ud.verification_status, ud.created_at,
                    a.acknowledged_at AS ack_at
             FROM user_documents ud
             LEFT JOIN document_acknowledgements a ON a.document_id = ud.id AND a.user_id = ud.user_id
             WHERE {$where}
             ORDER BY ud.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        $shareSql = $tid > 1 ? " AND s.tenant_id = ?" : "";
        $shares = $this->db->fetchAll(
            "SELECT s.id, s.document_id, s.expires_at, s.access_count, s.last_accessed_at, d.document_name
             FROM document_share_links s
             JOIN user_documents d ON d.id = s.document_id
             WHERE s.user_id = ? AND s.revoked_at IS NULL AND s.expires_at > NOW(){$shareSql}
             ORDER BY s.expires_at ASC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/document_locker', [
            'page_title' => 'My Document Locker',
            'documents' => $documents,
            'shares' => $shares,
            'tag_filter' => $tagFilter,
        ]);
    }

    /**
     * Document organizer: my locker documents grouped by type, with
     * type/tag/status facets and search. Filters run in SQL; facet
     * counts come from my full document set so they stay stable
     * while filtering. Tags are edited via the existing locker
     * endpoint (POST /user/document-locker/{id}/tags).
     */
    public function documentOrganizer()
    {
        $this->requireCustomerLogin();
        $uid = (int) $_SESSION['user_id'];
        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $tidParams = $tid > 1 ? [$tid] : [];

        $typeFilter = mb_substr(trim((string) ($_GET['type'] ?? '')), 0, 80);
        $statusFilter = mb_substr(trim((string) ($_GET['status'] ?? '')), 0, 40);
        $tagFilter = mb_substr(trim((string) ($_GET['tag'] ?? '')), 0, 100);
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 120);

        $typeCounts = [];
        $statusCounts = [];
        $tagCounts = [];
        $documents = [];

        try {
            $baseWhere = "user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "");
            $baseParams = array_merge([$uid], $tidParams);

            foreach ($this->db->fetchAll(
                "SELECT COALESCE(NULLIF(document_type, ''), 'other') AS k, COUNT(*) AS c
                 FROM user_documents WHERE {$baseWhere} GROUP BY k ORDER BY c DESC",
                $baseParams
            ) ?: [] as $r) {
                $typeCounts[(string) $r['k']] = (int) $r['c'];
            }
            foreach ($this->db->fetchAll(
                "SELECT COALESCE(NULLIF(verification_status, ''), 'pending') AS k, COUNT(*) AS c
                 FROM user_documents WHERE {$baseWhere} GROUP BY k ORDER BY c DESC",
                $baseParams
            ) ?: [] as $r) {
                $statusCounts[(string) $r['k']] = (int) $r['c'];
            }
            foreach ($this->db->fetchAll(
                "SELECT tags FROM user_documents WHERE {$baseWhere} AND tags IS NOT NULL AND tags <> '' LIMIT 500",
                $baseParams
            ) ?: [] as $r) {
                foreach (explode(',', (string) ($r['tags'] ?? '')) as $t) {
                    $t = trim($t);
                    if ($t !== '') {
                        $tagCounts[$t] = ($tagCounts[$t] ?? 0) + 1;
                    }
                }
            }
            arsort($tagCounts);

            $where = $baseWhere;
            $params = $baseParams;
            if ($typeFilter !== '') {
                $where .= " AND COALESCE(NULLIF(document_type, ''), 'other') = ?";
                $params[] = $typeFilter;
            }
            if ($statusFilter !== '') {
                $where .= " AND COALESCE(NULLIF(verification_status, ''), 'pending') = ?";
                $params[] = $statusFilter;
            }
            if ($tagFilter !== '') {
                $where .= " AND tags LIKE ?";
                $params[] = '%' . $tagFilter . '%';
            }
            if ($q !== '') {
                $where .= " AND document_name LIKE ?";
                $params[] = '%' . $q . '%';
            }
            $documents = $this->db->fetchAll(
                "SELECT id, document_type, document_name, tags, verification_status, created_at
                 FROM user_documents WHERE {$where}
                 ORDER BY COALESCE(NULLIF(document_type, ''), 'other') ASC, created_at DESC LIMIT 200",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('CustomerInsightsController::documentOrganizer failed: ' . $e->getMessage());
        }

        $grouped = [];
        foreach ($documents as $d) {
            $grouped[(string) ($d['document_type'] ?: 'other')][] = $d;
        }

        $this->render('user/calc/document_organizer', [
            'page_title' => 'Document Organizer',
            'grouped' => $grouped,
            'type_counts' => $typeCounts,
            'status_counts' => $statusCounts,
            'tag_counts' => $tagCounts,
            'filters' => ['type' => $typeFilter, 'status' => $statusFilter, 'tag' => $tagFilter, 'q' => $q],
            'total' => (int) array_sum($typeCounts),
        ]);
    }

    /**
     * Customer health score: transparent weighted factors computed
     * from my real records only. Every factor shows its numerator,
     * denominator and weight on the page; factors with no data are
     * excluded and the total is renormalized over the rest (labelled
     * "based on N of 4 factors") rather than silently scoring zero.
     * Weights are a display convention, printed on the page — they
     * are not a credit decision.
     */
    public function customerHealthScore()
    {
        $this->requireCustomerLogin();
        $uid = (int) $_SESSION['user_id'];
        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $ownBooking = "(pb.customer_id = ? OR pb.user_id = ?)";

        $factors = [];

        // 1. Payment regularity (weight 40): paid / due installments.
        try {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS due_total,
                        SUM(CASE WHEN s.status = 'paid' THEN 1 ELSE 0 END) AS due_paid
                 FROM booking_payment_schedules s
                 JOIN plot_bookings pb ON pb.id = s.booking_id
                 WHERE s.tenant_id = ? AND {$ownBooking} AND s.due_date <= CURDATE() AND s.deleted_at IS NULL",
                [$tid, $uid, $uid]
            ) ?: [];
            $due = (int) ($row['due_total'] ?? 0);
            if ($due > 0) {
                $paid = (int) ($row['due_paid'] ?? 0);
                $factors[] = [
                    'key' => 'payments', 'label' => 'Payment regularity',
                    'detail' => $paid . ' of ' . $due . ' due installments paid on schedule',
                    'percent' => (int) round($paid * 100 / $due), 'weight' => 40,
                ];
            }
        } catch (\Throwable $e) {
            error_log('customerHealthScore payments factor failed: ' . $e->getMessage());
        }

        // 2. Documents verified (weight 25).
        try {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) AS verified
                 FROM user_documents WHERE user_id = ? AND tenant_id = ?",
                [$uid, $tid]
            ) ?: [];
            $total = (int) ($row['total'] ?? 0);
            if ($total > 0) {
                $verified = (int) ($row['verified'] ?? 0);
                $factors[] = [
                    'key' => 'documents', 'label' => 'Documents verified',
                    'detail' => $verified . ' of ' . $total . ' locker documents verified by the desk',
                    'percent' => (int) round($verified * 100 / $total), 'weight' => 25,
                ];
            }
        } catch (\Throwable $e) {
            error_log('customerHealthScore documents factor failed: ' . $e->getMessage());
        }

        // 3. Booking health (weight 20): bookings not cancelled/lost.
        try {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status NOT IN ('cancelled', 'closed_lost') THEN 1 ELSE 0 END) AS active
                 FROM plot_bookings WHERE tenant_id = ? AND (customer_id = ? OR user_id = ?)",
                [$tid, $uid, $uid]
            ) ?: [];
            $total = (int) ($row['total'] ?? 0);
            if ($total > 0) {
                $active = (int) ($row['active'] ?? 0);
                $factors[] = [
                    'key' => 'bookings', 'label' => 'Booking health',
                    'detail' => $active . ' of ' . $total . ' bookings active (not cancelled/lost)',
                    'percent' => (int) round($active * 100 / $total), 'weight' => 20,
                ];
            }
        } catch (\Throwable $e) {
            error_log('customerHealthScore bookings factor failed: ' . $e->getMessage());
        }

        // 4. Support resolution (weight 15): tickets no longer open.
        // Customer tickets live in support_tickets (user_id); the
        // similarly-named helpdesk_tickets table is the EMPLOYEE
        // helpdesk (employee_id) — querying it here 1054'd and the
        // factor silently never computed. Fixed 2026-12-09.
        try {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status NOT IN ('open', 'pending', 'in_progress') THEN 1 ELSE 0 END) AS resolved
                 FROM support_tickets WHERE user_id = ? AND tenant_id = ?",
                [$uid, $tid]
            ) ?: [];
            $total = (int) ($row['total'] ?? 0);
            if ($total > 0) {
                $resolved = (int) ($row['resolved'] ?? 0);
                $factors[] = [
                    'key' => 'support', 'label' => 'Support resolution',
                    'detail' => $resolved . ' of ' . $total . ' support tickets moved past open (closed/resolved/in-progress-done states)',
                    'percent' => (int) round($resolved * 100 / $total), 'weight' => 15,
                ];
            }
        } catch (\Throwable $e) {
            error_log('customerHealthScore support factor failed: ' . $e->getMessage());
        }

        $weightSum = array_sum(array_column($factors, 'weight'));
        $score = null;
        if ($weightSum > 0) {
            $weighted = 0;
            foreach ($factors as $f) {
                $weighted += $f['percent'] * $f['weight'];
            }
            $score = (int) round($weighted / $weightSum);
        }

        $this->render('user/calc/customer_health_score', [
            'page_title' => 'My Health Score',
            'factors' => $factors,
            'score' => $score,
            'factors_used' => count($factors),
        ]);
    }

    /**
     * Create an expiring share link for one of my documents (backlog #5).
     * The raw token is shown to the owner exactly once (flash); only its
     * SHA-256 hash is stored. Anyone with the link can download until
     * expiry or revoke — treat it like a password.
     */
    public function createShare($id)
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $doc = $this->db->fetchOne(
            "SELECT id FROM user_documents WHERE id = ? AND user_id = ?{$tidSql} LIMIT 1",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!$doc) {
            $this->setFlash('error', 'Document not found.');
            $this->redirect('/user/document-locker');
            return;
        }

        $days = (int) ($_POST['expiry_days'] ?? 7);
        if (!in_array($days, [1, 7, 30], true)) {
            $days = 7;
        }
        $token = bin2hex(random_bytes(32));
        $this->db->insert('document_share_links', [
            'tenant_id' => $tid,
            'document_id' => (int) $id,
            'user_id' => (int) $_SESSION['user_id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + $days * 86400),
        ]);
        $shareUrl = rtrim((string) BASE_URL, '/') . '/share/' . $token;
        $this->setFlash('success', 'Share link created (expires in ' . $days . ' day(s)). Copy it now — it will not be shown again: ' . $shareUrl);
        $this->redirect('/user/document-locker');
    }

    public function revokeShare($id)
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $ownShare = $this->db->fetchOne(
            "SELECT id FROM document_share_links WHERE id = ? AND user_id = ? AND revoked_at IS NULL{$tidSql} LIMIT 1",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!$ownShare) {
            $this->setFlash('error', 'Share link not found or already revoked.');
            $this->redirect('/user/document-locker');
            return;
        }
        $this->db->execute(
            "UPDATE document_share_links SET revoked_at = NOW() WHERE id = ? AND user_id = ? AND revoked_at IS NULL{$tidSql}",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        $this->setFlash('success', 'Share link revoked.');
        $this->redirect('/user/document-locker');
    }

    /**
     * Public capability download by token — no login required. Invalid,
     * expired or revoked tokens all return the same 404 (no oracle).
     */
    public function publicShareDownload($token)
    {
        $token = strtolower(trim((string) $token));
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            http_response_code(404);
            exit('Link invalid or expired');
        }
        $link = $this->db->fetchOne(
            "SELECT s.document_id, s.expires_at, s.revoked_at, d.document_path, d.document_name
             FROM document_share_links s
             JOIN user_documents d ON d.id = s.document_id AND d.tenant_id = s.tenant_id
             WHERE s.token_hash = ? LIMIT 1",
            [hash('sha256', $token)]
        );
        if (!$link || !empty($link['revoked_at']) || strtotime((string) $link['expires_at']) <= time()) {
            http_response_code(404);
            exit('Link invalid or expired');
        }
        $this->db->execute(
            "UPDATE document_share_links SET access_count = access_count + 1, last_accessed_at = NOW() WHERE token_hash = ?",
            [hash('sha256', $token)]
        );
        $this->streamDocumentFile((string) $link['document_path'], (string) ($link['document_name'] ?? 'document'));
    }

    private function streamDocumentFile(string $relativePath, string $downloadName): void
    {
        // Containment: the resolved file must live under storage/app
        // (defense against a poisoned document_path containing ../).
        $storageBase = realpath(dirname(__DIR__, 4) . '/storage/app');
        $absolutePath = $storageBase !== false ? realpath($storageBase . '/' . ltrim($relativePath, '/')) : false;
        if ($absolutePath === false || $storageBase === false || !str_starts_with($absolutePath, rtrim($storageBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || !is_file($absolutePath)) {
            http_response_code(404);
            exit('Document not found');
        }
        $downloadName = basename($downloadName);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($absolutePath));
        readfile($absolutePath);
        exit;
    }

    public function updateDocumentTags($id)
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $tags = mb_substr(trim((string) ($_POST['tags'] ?? '')), 0, 255);
        $tags = str_replace(['<', '>'], '', $tags);

        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $ownDoc = $this->db->fetchOne(
            "SELECT id FROM user_documents WHERE id = ? AND user_id = ?{$tidSql} LIMIT 1",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!$ownDoc) {
            $this->setFlash('error', 'Document not found.');
            $this->redirect('/user/document-locker');
            return;
        }
        $this->db->execute(
            "UPDATE user_documents SET tags = ? WHERE id = ? AND user_id = ?{$tidSql}",
            array_merge([$tags !== '' ? $tags : null, (int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        $this->setFlash('success', 'Tags updated.');
        $this->redirect('/user/document-locker');
    }

    /**
     * Record an acknowledgement that I have viewed my document (backlog #1
     * v1). Honest scope: this is an acknowledgement log entry (timestamp/IP/
     * user-agent), NOT a legally valid electronic signature — no sign
     * provider is wired and the UI says so. First acknowledgement wins
     * (unique per document+user); repeats are idempotent no-ops.
     */
    public function acknowledgeDocument($id)
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $ownDoc = $this->db->fetchOne(
            "SELECT id FROM user_documents WHERE id = ? AND user_id = ?{$tidSql} LIMIT 1",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!$ownDoc) {
            $this->setFlash('error', 'Document not found.');
            $this->redirect('/user/document-locker');
            return;
        }

        try {
            $this->db->insert('document_acknowledgements', [
                'tenant_id' => $tid,
                'document_id' => (int) $id,
                'user_id' => (int) $_SESSION['user_id'],
                'ip_address' => mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
                'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
                'acknowledged_at' => date('Y-m-d H:i:s'),
            ]);
            $this->setFlash('success', 'Acknowledgement recorded. (This is a viewing acknowledgement log entry, not a legal e-signature.)');
        } catch (\Throwable $e) {
            // Unique key hit = already acknowledged; idempotent success.
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $this->setFlash('success', 'You have already acknowledged this document.');
            } else {
                error_log('CustomerInsightsController::acknowledgeDocument: ' . $e->getMessage());
                $this->setFlash('error', 'Could not record the acknowledgement. Please try again.');
            }
        }
        $this->redirect('/user/document-locker');
    }

    public function uploadDocument()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $allowedTypes = ['pan', 'aadhaar', 'passport', 'income_proof', 'bank_statement', 'property_doc', 'other'];
        $docType = (string) ($_POST['document_type'] ?? '');
        if (!in_array($docType, $allowedTypes, true)) {
            $this->setFlash('error', 'Please choose a document type.');
            $this->redirect('/user/document-locker');
            return;
        }

        if (empty($_FILES['document']) || !is_uploaded_file($_FILES['document']['tmp_name'] ?? '')) {
            $this->setFlash('error', 'Please choose a file to upload.');
            $this->redirect('/user/document-locker');
            return;
        }
        $file = $_FILES['document'];
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->setFlash('error', 'Upload failed. Please try again.');
            $this->redirect('/user/document-locker');
            return;
        }
        if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > 5 * 1024 * 1024) {
            $this->setFlash('error', 'File must be between 1 byte and 5 MB.');
            $this->redirect('/user/document-locker');
            return;
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        if (!isset($mimeMap[$mime])) {
            $this->setFlash('error', 'Only JPG, PNG, WebP or PDF files are accepted.');
            $this->redirect('/user/document-locker');
            return;
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }

        // Per-user quota (authenticated storage-DoS guard): max 100
        // documents and 100 MB total per customer.
        $quotaSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $existingDocs = $this->db->fetchAll(
            "SELECT document_path FROM user_documents WHERE user_id = ?{$quotaSql}",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];
        if (count($existingDocs) >= 100) {
            $this->setFlash('error', 'Document locker limit reached (100 documents). Delete old documents first.');
            $this->redirect('/user/document-locker');
            return;
        }
        $usedBytes = 0;
        foreach ($existingDocs as $existingDoc) {
            $existingPath = dirname(__DIR__, 4) . '/storage/app/' . ltrim((string) ($existingDoc['document_path'] ?? ''), '/');
            if (is_file($existingPath)) {
                $usedBytes += (int) filesize($existingPath);
            }
        }
        if ($usedBytes + (int) $file['size'] > 100 * 1024 * 1024) {
            $this->setFlash('error', 'Document locker storage limit reached (100 MB). Delete old documents first.');
            $this->redirect('/user/document-locker');
            return;
        }

        $relativeDir = 'customer_documents/' . date('Y/m');
        $absoluteDir = dirname(__DIR__, 4) . '/storage/app/' . $relativeDir;
        if (!is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0775, true);
        }
        $storedName = bin2hex(random_bytes(16)) . '.' . $mimeMap[$mime];
        $absolutePath = $absoluteDir . '/' . $storedName;
        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
            $this->setFlash('error', 'Could not store the file. Please try again.');
            $this->redirect('/user/document-locker');
            return;
        }

        $originalName = mb_substr(basename((string) ($file['name'] ?? 'document')), 0, 200);
        try {
            $this->db->insert('user_documents', [
                'tenant_id' => $tid,
                'user_id' => (int) $_SESSION['user_id'],
                'document_type' => $docType,
                'document_name' => $originalName !== '' ? $originalName : 'document',
                'document_path' => $relativeDir . '/' . $storedName,
                'verification_status' => 'pending',
            ]);
            // Locker -> OCR pipeline registration (best-effort, never blocks
            // the upload): mirror the file into ocr_documents so the OCR desk
            // can extract fields; auto-process only when an engine exists.
            try {
                $ocrTypeMap = [
                    'aadhaar' => 'aadhar',
                    'pan' => 'pan',
                    'passport' => 'passport',
                    'income_proof' => 'salary_slip',
                    'bank_statement' => 'bank_statement',
                    'property_doc' => 'other',
                    'other' => 'other',
                ];
                $this->db->insert('ocr_documents', [
                    'tenant_id' => $tid,
                    'document_type' => $ocrTypeMap[$docType],
                    'file_path' => '/storage/app/' . $relativeDir . '/' . $storedName,
                    'file_name' => $storedName,
                    'original_name' => $originalName !== '' ? $originalName : 'document',
                    'file_size' => (int) $file['size'],
                    'mime_type' => $mime,
                    'ocr_status' => 'pending',
                    'validation_status' => 'pending',
                    'uploaded_by' => (int) $_SESSION['user_id'],
                ]);
                $ocrId = (int) ($this->db->fetchOne("SELECT LAST_INSERT_ID() AS id")['id'] ?? 0);
                if ($ocrId > 0) {
                    $ocrService = new \App\Services\OcrService($this->db);
                    if (!empty($ocrService->ocrEngineStatus()['available'])) {
                        $ocrService->processDocument($ocrId);
                    }
                }
            } catch (\Throwable $e) {
                error_log('CustomerInsightsController locker OCR registration: ' . $e->getMessage());
            }
            $this->setFlash('success', 'Document uploaded. Our team will verify it and update the status here.');
        } catch (\Throwable $e) {
            @unlink($absolutePath);
            error_log('CustomerInsightsController::uploadDocument: ' . $e->getMessage());
            $this->setFlash('error', 'Could not save the document. Please try again.');
        }
        $this->redirect('/user/document-locker');
    }

    public function downloadDocument($id)
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $row = $this->db->fetchOne(
            "SELECT document_path, document_name FROM user_documents WHERE id = ? AND user_id = ?{$tidSql} LIMIT 1",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!$row || empty($row['document_path'])) {
            http_response_code(404);
            exit('Document not found');
        }
        $this->streamDocumentFile((string) $row['document_path'], (string) ($row['document_name'] ?? 'document'));
    }

    public function deleteDocument($id)
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $row = $this->db->fetchOne(
            "SELECT document_path FROM user_documents WHERE id = ? AND user_id = ?{$tidSql} LIMIT 1",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!$row) {
            $this->setFlash('error', 'Document not found.');
            $this->redirect('/user/document-locker');
            return;
        }
        $this->db->execute(
            "DELETE FROM user_documents WHERE id = ? AND user_id = ?{$tidSql}",
            array_merge([(int) $id, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!empty($row['document_path'])) {
            $storageBase = realpath(dirname(__DIR__, 4) . '/storage/app');
            $absolutePath = $storageBase !== false ? realpath($storageBase . '/' . ltrim((string) $row['document_path'], '/')) : false;
            if ($absolutePath !== false && $storageBase !== false && str_starts_with($absolutePath, rtrim($storageBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) && is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }
        $this->setFlash('success', 'Document deleted.');
        $this->redirect('/user/document-locker');
    }

    /**
     * Renovation enquiry (R2-34): customer describes scope/budget/start for
     * their booked property; admin desk assigns a vendor and tracks status.
     * No quote or payment commitment is made in-system.
     */
    public function renovation()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pl.plot_number, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, pl.colony_id)
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL" . ($tid > 1 ? " AND pb.tenant_id = ?" : "") . "
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $myRequests = $this->db->fetchAll(
            "SELECT id, scope, budget_range, preferred_start, status, created_at
             FROM renovation_requests
             WHERE customer_id = ?{$tidSql}
             ORDER BY created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/renovation', [
            'page_title' => 'Renovation Enquiry',
            'bookings' => $bookings,
            'my_requests' => $myRequests,
        ]);
    }

    public function submitRenovation()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $scope = (string) ($_POST['scope'] ?? '');
        $preferredStart = trim((string) ($_POST['preferred_start'] ?? ''));
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $budgetRange = mb_substr(trim((string) ($_POST['budget_range'] ?? '')), 0, 50);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        if (!in_array($scope, ['full_home', 'interior', 'exterior', 'kitchen', 'bathroom', 'other'], true)) {
            $this->setFlash('error', 'Please choose a renovation scope.');
            $this->redirect('/user/renovation');
            return;
        }
        $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $preferredStart);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $preferredStart || $preferredStart < date('Y-m-d')) {
            $this->setFlash('error', 'Please choose a valid future preferred start date.');
            $this->redirect('/user/renovation');
            return;
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        if ($bookingId > 0) {
            $ownSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $own = $this->db->fetchOne(
                "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND deleted_at IS NULL{$ownSql} LIMIT 1",
                array_merge([$bookingId, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
            );
            if (!$own) {
                $this->setFlash('error', 'Selected booking was not found under your account.');
                $this->redirect('/user/renovation');
                return;
            }
        }

        try {
            $this->db->insert('renovation_requests', [
                'tenant_id' => $tid,
                'customer_id' => (int) $_SESSION['user_id'],
                'booking_id' => $bookingId > 0 ? $bookingId : null,
                'scope' => $scope,
                'budget_range' => $budgetRange !== '' ? $budgetRange : null,
                'preferred_start' => $preferredStart,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Renovation enquiry submitted. Our desk will confirm vendor and timeline subject to availability.');
        } catch (\Throwable $e) {
            error_log('CustomerInsightsController::submitRenovation: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the enquiry. Please try again.');
        }
        $this->redirect('/user/renovation');
    }

    /**
     * Home-loan application register (R2-40): customer submits amount /
     * tenure / income / bank preference; desk tracks status. Tracking only —
     * sanction is solely the bank/NBFC's decision, nothing is promised here.
     */
    public function loanApplication()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pl.plot_number, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, pl.colony_id)
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL" . ($tid > 1 ? " AND pb.tenant_id = ?" : "") . "
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $myApplications = $this->db->fetchAll(
            "SELECT id, loan_amount, tenure_years, monthly_income, bank_preference, status, created_at
             FROM loan_applications
             WHERE customer_id = ?{$tidSql}
             ORDER BY created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/loan_application', [
            'page_title' => 'Home Loan Application',
            'bookings' => $bookings,
            'my_applications' => $myApplications,
        ]);
    }

    public function submitLoanApplication()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $loanAmount = (float) ($_POST['loan_amount'] ?? 0);
        $tenureYears = (int) ($_POST['tenure_years'] ?? 0);
        $monthlyIncome = (float) ($_POST['monthly_income'] ?? 0);
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $bankPreference = mb_substr(trim((string) ($_POST['bank_preference'] ?? '')), 0, 100);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        if ($loanAmount <= 0 || $loanAmount > 100000000) {
            $this->setFlash('error', 'Please enter a valid loan amount (up to ₹10 crore).');
            $this->redirect('/user/loan-application');
            return;
        }
        if ($tenureYears < 1 || $tenureYears > 30) {
            $this->setFlash('error', 'Tenure must be between 1 and 30 years.');
            $this->redirect('/user/loan-application');
            return;
        }
        if (!is_finite($monthlyIncome) || $monthlyIncome < 0 || $monthlyIncome > 10000000) {
            $this->setFlash('error', 'Monthly income must be between 0 and ₹1 crore.');
            $this->redirect('/user/loan-application');
            return;
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        if ($bookingId > 0) {
            $ownSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $own = $this->db->fetchOne(
                "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND deleted_at IS NULL{$ownSql} LIMIT 1",
                array_merge([$bookingId, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
            );
            if (!$own) {
                $this->setFlash('error', 'Selected booking was not found under your account.');
                $this->redirect('/user/loan-application');
                return;
            }
        }

        try {
            $this->db->insert('loan_applications', [
                'tenant_id' => $tid,
                'customer_id' => (int) $_SESSION['user_id'],
                'booking_id' => $bookingId > 0 ? $bookingId : null,
                'loan_amount' => round($loanAmount, 2),
                'tenure_years' => $tenureYears,
                'monthly_income' => $monthlyIncome > 0 ? round($monthlyIncome, 2) : null,
                'bank_preference' => $bankPreference !== '' ? $bankPreference : null,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Loan application submitted for desk tracking. Sanction is solely the bank/NBFC decision after their verification — please watch the status below.');
        } catch (\Throwable $e) {
            error_log('CustomerInsightsController::submitLoanApplication: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the application. Please try again.');
        }
        $this->redirect('/user/loan-application');
    }

    /**
     * Rental enquiry (R2-41 v1): requirement register only — no leases,
     * agreements or rent collection are created here (legal-gated).
     */
    public function rentalEnquiry()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $myEnquiries = $this->db->fetchAll(
            "SELECT id, city, property_type, budget_monthly, preferred_from, status, created_at
             FROM rental_enquiries
             WHERE customer_id = ?{$tidSql}
             ORDER BY created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/rental_enquiry', [
            'page_title' => 'Rental Enquiry',
            'my_enquiries' => $myEnquiries,
        ]);
    }

    public function submitRentalEnquiry()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $city = mb_substr(trim((string) ($_POST['city'] ?? '')), 0, 100);
        $propertyType = (string) ($_POST['property_type'] ?? '');
        $preferredFrom = trim((string) ($_POST['preferred_from'] ?? ''));
        $budgetMonthly = (float) ($_POST['budget_monthly'] ?? 0);
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        if ($city === '') {
            $this->setFlash('error', 'Please enter the preferred city/area.');
            $this->redirect('/user/rental-enquiry');
            return;
        }
        if (!in_array($propertyType, ['plot', 'house', 'flat', 'commercial', 'other'], true)) {
            $this->setFlash('error', 'Please choose a property type.');
            $this->redirect('/user/rental-enquiry');
            return;
        }
        $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $preferredFrom);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $preferredFrom || $preferredFrom < date('Y-m-d')) {
            $this->setFlash('error', 'Please choose a valid future preferred move-in date.');
            $this->redirect('/user/rental-enquiry');
            return;
        }
        if (!is_finite($budgetMonthly) || $budgetMonthly < 0 || $budgetMonthly > 10000000) {
            $this->setFlash('error', 'Monthly budget must be between 0 and ₹1 crore.');
            $this->redirect('/user/rental-enquiry');
            return;
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }

        try {
            $this->db->insert('rental_enquiries', [
                'tenant_id' => $tid,
                'customer_id' => (int) $_SESSION['user_id'],
                'city' => $city,
                'property_type' => $propertyType,
                'budget_monthly' => $budgetMonthly > 0 ? round($budgetMonthly, 2) : null,
                'preferred_from' => $preferredFrom,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Rental enquiry submitted. Our desk will contact you with suitable options if available.');
        } catch (\Throwable $e) {
            error_log('CustomerInsightsController::submitRentalEnquiry: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the enquiry. Please try again.');
        }
        $this->redirect('/user/rental-enquiry');
    }

    /**
     * Insurance claims (Round-3 #1): file a claim against my own policy
     * and track its desk review status. Policies/plans already existed
     * (catalogue + enrol); this adds claim filing only. The final claim
     * decision and any payout stay with the insurer/desk — this system
     * records the filing and the recorded outcome.
     */
    private const CLAIM_TYPES = ['damage', 'theft', 'fire', 'water', 'other'];

    public function insuranceClaims()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND p.tenant_id = ?" : "";

        $myPolicies = $this->db->fetchAll(
            "SELECT p.id, p.policy_number, p.status, p.start_date, p.end_date, p.sum_insured, pl.plan_name
             FROM insurance_policies p
             LEFT JOIN insurance_plans pl ON pl.id = p.plan_id
             WHERE p.user_id = ?{$tidSql}
             ORDER BY p.created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $tidSqlC = $tid > 1 ? " AND c.tenant_id = ?" : "";
        $myClaims = $this->db->fetchAll(
            "SELECT c.id, c.claim_type, c.incident_date, c.estimated_loss, c.description,
                    c.status, c.payout_amount, c.admin_notes, c.created_at, p.policy_number
             FROM insurance_claims c
             LEFT JOIN insurance_policies p ON p.id = c.policy_id
             WHERE c.customer_id = ?{$tidSqlC}
             ORDER BY c.created_at DESC LIMIT 20",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/insurance_claims', [
            'page_title' => 'Insurance Claims',
            'my_policies' => $myPolicies,
            'my_claims' => $myClaims,
        ]);
    }

    public function submitInsuranceClaim()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $policyId = (int) ($_POST['policy_id'] ?? 0);
        $claimType = (string) ($_POST['claim_type'] ?? '');
        $incidentDate = trim((string) ($_POST['incident_date'] ?? ''));
        $estimatedLoss = (float) ($_POST['estimated_loss'] ?? 0);
        $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 2000);

        $back = '/user/insurance-claims';
        if (!in_array($claimType, self::CLAIM_TYPES, true)) {
            $this->setFlash('error', 'Please choose a claim type.');
            $this->redirect($back);
            return;
        }
        if ($description === '') {
            $this->setFlash('error', 'Please describe what happened (damage/theft details).');
            $this->redirect($back);
            return;
        }
        $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $incidentDate);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $incidentDate || $incidentDate > date('Y-m-d')) {
            $this->setFlash('error', 'Incident date must be a valid date not in the future.');
            $this->redirect($back);
            return;
        }
        if (!is_finite($estimatedLoss) || $estimatedLoss < 0 || $estimatedLoss > 100000000) {
            $this->setFlash('error', 'Estimated loss must be between 0 and ₹10 crore.');
            $this->redirect($back);
            return;
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $policy = $this->db->fetchOne(
            "SELECT id, status, start_date, end_date, sum_insured FROM insurance_policies
             WHERE id = ? AND user_id = ?{$tidSql} LIMIT 1",
            array_merge([$policyId, (int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        );
        if (!$policy) {
            $this->setFlash('error', 'That policy was not found on your account.');
            $this->redirect($back);
            return;
        }
        if (!empty($policy['start_date']) && $incidentDate < (string) $policy['start_date']) {
            $this->setFlash('error', 'Incident date is before this policy started (' . $policy['start_date'] . ').');
            $this->redirect($back);
            return;
        }
        if (!empty($policy['end_date']) && $incidentDate > (string) $policy['end_date']) {
            $this->setFlash('error', 'Incident date is after this policy ended (' . $policy['end_date'] . ').');
            $this->redirect($back);
            return;
        }

        try {
            $this->db->insert('insurance_claims', [
                'tenant_id' => $tid,
                'policy_id' => (int) $policy['id'],
                'customer_id' => (int) $_SESSION['user_id'],
                'claim_type' => $claimType,
                'incident_date' => $incidentDate,
                'estimated_loss' => $estimatedLoss > 0 ? round($estimatedLoss, 2) : null,
                'description' => $description,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Claim filed. Our insurance desk will review it and update you here — supporting documents (e.g. photos, FIR where applicable) will be asked for during review.');
        } catch (\Throwable $e) {
            error_log('CustomerInsightsController::submitInsuranceClaim: ' . $e->getMessage());
            $this->setFlash('error', 'Could not file the claim. Please try again.');
        }
        $this->redirect($back);
    }

    /**
     * Investment portfolio (Round-3): one-page summary of my bookings —
     * paid-to-date from the payment schedule, pending installments, next
     * due, and a clearly-labelled current-value ESTIMATE (colony average
     * listed ₹/sqft × plot area, same basis as Instant Valuation) shown
     * only when plot area and colony pricing data exist. Read-only.
     */
    public function investmentPortfolio()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pb.status, pb.created_at,
                    pb.total_plot_value, pb.booking_amount,
                    p.plot_number, p.area_sqft, p.total_price AS plot_listed_price,
                    c.id AS colony_id, c.name AS colony_name, c.city AS colony_city
             FROM plot_bookings pb
             LEFT JOIN plots p ON p.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, p.colony_id)
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $rows = [];
        $totals = ['paid' => 0.0, 'agreement' => 0.0, 'estimate' => 0.0, 'estimate_count' => 0];
        $psfByColony = [];
        foreach ($bookings as $b) {
            $bid = (int) $b['id'];
            $agg = $this->db->fetchOne(
                "SELECT COALESCE(SUM(paid_amount), 0) AS paid_total,
                        COALESCE(SUM(amount), 0) AS scheduled_total,
                        SUM(CASE WHEN status IN ('pending','overdue','partial') THEN 1 ELSE 0 END) AS pending_count,
                        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) AS overdue_count
                 FROM booking_payment_schedules WHERE booking_id = ?",
                [$bid]
            ) ?: [];
            $nextDue = $this->db->fetchOne(
                "SELECT due_date, amount, status FROM booking_payment_schedules
                 WHERE booking_id = ? AND status IN ('pending','overdue','partial')
                 ORDER BY due_date ASC LIMIT 1",
                [$bid]
            );

            $estimate = null;
            $psf = null;
            $area = (float) ($b['area_sqft'] ?? 0);
            $colonyId = (int) ($b['colony_id'] ?? 0);
            if ($area > 0 && $colonyId > 0) {
                if (!array_key_exists($colonyId, $psfByColony)) {
                    $plotTid = $tid > 1 ? " AND p.tenant_id = ?" : "";
                    $row = $this->db->fetchOne(
                        "SELECT AVG(COALESCE(NULLIF(p.final_price_per_sqft, 0), p.price_per_sqft)) AS avg_psf,
                                COUNT(*) AS plots_used
                         FROM plots p
                         WHERE p.colony_id = ? AND p.area_sqft > 0 AND p.deleted_at IS NULL
                           AND (p.final_price_per_sqft > 0 OR p.price_per_sqft > 0){$plotTid}",
                        array_merge([$colonyId], $tid > 1 ? [$tid] : [])
                    );
                    $psfByColony[$colonyId] = [
                        'psf' => (float) ($row['avg_psf'] ?? 0),
                        'plots_used' => (int) ($row['plots_used'] ?? 0),
                    ];
                }
                $psf = $psfByColony[$colonyId]['psf'];
                if ($psf > 0) {
                    $estimate = round($psf * $area, 2);
                }
            }

            $paid = round((float) ($agg['paid_total'] ?? 0), 2);
            $agreement = (float) ($b['total_plot_value'] ?? 0);
            $rows[] = [
                'booking' => $b,
                'paid' => $paid,
                'scheduled_total' => round((float) ($agg['scheduled_total'] ?? 0), 2),
                'pending_count' => (int) ($agg['pending_count'] ?? 0),
                'overdue_count' => (int) ($agg['overdue_count'] ?? 0),
                'next_due' => $nextDue ?: null,
                'estimate' => $estimate,
                'estimate_psf' => $psf,
                'estimate_plots_used' => $psfByColony[$colonyId]['plots_used'] ?? 0,
            ];
            $totals['paid'] += $paid;
            $totals['agreement'] += $agreement;
            if ($estimate !== null) {
                $totals['estimate'] += $estimate;
                $totals['estimate_count']++;
            }
        }

        $this->render('user/calc/portfolio', [
            'page_title' => 'My Investment Portfolio',
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    /**
     * Smart-home catalogue (iot_device_catalog) + devices installed on
     * my booked plots. Read-only v1 (no purchase/install transaction).
     */
    public function smartHome()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $catalog = $this->db->fetchAll(
            "SELECT id, name, category, manufacturer, model, protocol, description
             FROM iot_device_catalog WHERE is_active = 1{$tidSql} ORDER BY category ASC, name ASC",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $myPlotIds = array_map(
            static fn($b) => (int) ($b['plot_id'] ?? 0),
            $this->db->fetchAll(
                "SELECT plot_id FROM plot_bookings WHERE customer_id = ? AND plot_id IS NOT NULL",
                [(int) $_SESSION['user_id']]
            ) ?: []
        );
        $myDevices = [];
        if (!empty($myPlotIds)) {
            $myDevices = $this->db->fetchAll(
                "SELECT id, name, category, status, location FROM iot_devices
                 WHERE property_id IN (" . implode(',', array_fill(0, count($myPlotIds), '?')) . ")
                 ORDER BY name ASC LIMIT 50",
                $myPlotIds
            ) ?: [];
        }

        $this->render('user/calc/smart_home', [
            'page_title' => 'Smart Home',
            'catalog' => $catalog,
            'my_devices' => $myDevices,
        ]);
    }

    /**
     * Society grievances for the logged-in customer: submit + track own
     * complaints (township_resident_grievances; SLA deadline by priority).
     */
    public function societyGrievances()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pl.plot_number, COALESCE(pb.colony_id, pl.colony_id) AS colony_id, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, pl.colony_id)
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL" . ($tid > 1 ? " AND pb.tenant_id = ?" : "") . "
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $mine = $this->db->fetchAll(
            "SELECT id, ticket_token, category, priority, title, status, sla_deadline, created_at
             FROM township_resident_grievances
             WHERE customer_id = ?{$tidSql}
             ORDER BY created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $this->render('user/calc/grievances', [
            'page_title' => 'Society Grievances',
            'bookings' => $bookings,
            'reports' => $mine,
        ]);
    }

    public function submitGrievance()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $category = (string) ($_POST['category'] ?? 'other');
        $priority = (string) ($_POST['priority'] ?? 'medium');
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if (!in_array($category, ['water_supply', 'drainage_sanitation', 'street_lighting', 'road_civil_work', 'park_horticulture', 'security_gate', 'other'], true)) {
            $category = 'other';
        }
        if (!in_array($priority, ['low', 'medium', 'high', 'emergency'], true)) {
            $priority = 'medium';
        }

        $booking = $bookingId > 0 ? $this->db->fetchOne(
            "SELECT pb.plot_id, COALESCE(pb.colony_id, pl.colony_id) AS colony_id
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             WHERE pb.id = ? AND pb.customer_id = ? AND pb.deleted_at IS NULL LIMIT 1",
            [$bookingId, (int) $_SESSION['user_id']]
        ) : null;

        if (!$booking || empty($booking['colony_id']) || $title === '' || $description === '') {
            $this->setFlash('error', 'Please pick your booking and describe the issue.');
            $this->redirect('/user/society-grievances');
            return;
        }

        $slaHours = ['emergency' => 24, 'high' => 72, 'medium' => 168, 'low' => 336][$priority];
        $token = 'GRV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->insert('township_resident_grievances', [
            'tenant_id' => (int) TenantContext::getId(),
            'ticket_token' => $token,
            'customer_id' => (int) $_SESSION['user_id'],
            'colony_id' => (int) $booking['colony_id'],
            'plot_id' => !empty($booking['plot_id']) ? (int) $booking['plot_id'] : null,
            'category' => $category,
            'priority' => $priority,
            'title' => mb_substr($title, 0, 200),
            'description' => mb_substr($description, 0, 4000),
            'status' => 'open',
            'sla_deadline' => date('Y-m-d H:i:s', time() + $slaHours * 3600),
        ]);

        $this->setFlash('success', 'Grievance recorded (' . $token . '). Our team will respond within the SLA shown in your list.');
        $this->redirect('/user/society-grievances');
    }

    /**
     * Will-draft helper: printable succession draft from my booking's
     * nominee details (nominee fields live on plot_bookings and are
     * maintained via the passbook nominee flow). Draft only — a legally
     * valid will needs advocate review/notarisation; nothing is filed.
     */
    public function willDraft()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pb.nominee_name, pb.nominee_relation, pb.guardian_name,
                    pl.plot_number, c.name AS colony_name, u.name AS customer_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, pl.colony_id)
             LEFT JOIN users u ON u.id = pb.customer_id
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
             ORDER BY pb.created_at DESC LIMIT 50",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $selected = null;
        $wantId = (int) ($_GET['booking_id'] ?? 0);
        if ($wantId > 0) {
            foreach ($bookings as $b) {
                if ((int) $b['id'] === $wantId) {
                    $selected = $b;
                    break;
                }
            }
        }

        $this->render('user/calc/will_draft', [
            'page_title' => 'Will Draft Helper',
            'bookings' => $bookings,
            'selected' => $selected,
        ]);
    }

    /**
     * Colony community directory: fellow residents in my booking colonies.
     * Names are partially masked (first name + last initial) — directory
     * visibility without exposing full identities to other customers.
     */
    public function community()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $myColonies = $this->db->fetchAll(
            "SELECT DISTINCT COALESCE(pb.colony_id, pl.colony_id) AS colony_id, c.name AS colony_name
             FROM plot_bookings pb
             LEFT JOIN plots pl ON pl.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = COALESCE(pb.colony_id, pl.colony_id)
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $residents = [];
        foreach ($myColonies as $mc) {
            $cid = (int) ($mc['colony_id'] ?? 0);
            if ($cid <= 0) {
                continue;
            }
            $rows = $this->db->fetchAll(
                "SELECT u.id, u.name, COUNT(pb2.id) AS bookings_count
                 FROM plot_bookings pb2
                 JOIN users u ON u.id = pb2.customer_id
                 WHERE pb2.deleted_at IS NULL
                   AND COALESCE(pb2.colony_id, (SELECT colony_id FROM plots WHERE plots.id = pb2.plot_id)) = ?
                   AND pb2.customer_id <> ?
                 GROUP BY u.id, u.name
                 ORDER BY u.name ASC
                 LIMIT 100",
                [$cid, (int) $_SESSION['user_id']]
            ) ?: [];
            foreach ($rows as &$r) {
                $parts = preg_split('/\s+/', trim((string) ($r['name'] ?? ''))) ?: [];
                $first = $parts[0] ?? 'Resident';
                $lastInitial = isset($parts[count($parts) - 1]) && count($parts) > 1 ? strtoupper(substr((string) end($parts), 0, 1)) . '.' : '';
                $r['display_name'] = trim($first . ' ' . $lastInitial);
                $r['colony_name'] = $mc['colony_name'] ?? '';
                $r['colony_id'] = $cid;
            }
            unset($r);
            $residents = array_merge($residents, $rows);
        }

        $this->render('user/calc/community', [
            'page_title' => 'My Colony Community',
            'colonies' => $myColonies,
            'residents' => $residents,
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
                "SELECT cp.id, cp.plot_id, cp.colony_id, cp.stage, cp.progress_pct, cp.status, cp.expected_completion, cp.notes, cp.photo_path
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
