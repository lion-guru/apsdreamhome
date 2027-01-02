<?php

namespace App\Http\Controllers\Admin;

use App\Services\FarmerAcquisitionService;
use App\Services\Land\BhulekhFetchService;
use App\Core\Database\Database;
use PDO;

/**
 * Farmer Land Acquisition Bainama & Milestone Compensation Disbursement Desk
 */
class FarmerAcquisitionController extends AdminController
{
    private FarmerAcquisitionService $acquisitionService;

    public function __construct()
    {
        parent::__construct();
        $this->acquisitionService = new FarmerAcquisitionService();
    }

    public function index()
    {
        $this->requireAdmin();

        $status = trim((string)($_GET['status'] ?? 'all'));
        $colonyId = !empty($_GET['colony_id']) ? (int)$_GET['colony_id'] : null;

        $db = Database::getInstance();
        $pdo = $db->getConnection();

        $sql = "SELECT fla.*, c.name AS colony_name
                FROM farmer_land_acquisitions fla
                LEFT JOIN colonies c ON fla.target_colony_id = c.id
                WHERE 1=1";
        $params = [];
        $tid = 1;
        if (class_exists('\App\Core\Middleware\TenantContext')) {
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
        }
        if ($tid > 1) {
            $sql .= " AND fla.tenant_id = ?";
            $params[] = $tid;
        }

        if ($colonyId) {
            $sql .= " AND fla.target_colony_id = ?";
            $params[] = $colonyId;
        }
        if ($status !== 'all') {
            $sql .= " AND fla.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY fla.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $acquisitions = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $stats = $this->acquisitionService->getSummaryStats();
        $coloniesStmt = $pdo->prepare("SELECT id, name FROM colonies WHERE is_active = 1" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name ASC");
        $coloniesStmt->execute($tid > 1 ? [$tid] : []);
        $colonies = $coloniesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->render('admin/land_acquisition/index', [
            'page_title' => 'Farmer Land Acquisition & Bainama Milestones Desk',
            'acquisitions' => $acquisitions,
            'stats' => $stats,
            'colonies' => $colonies,
            'current_colony' => $colonyId,
            'current_status' => $status
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = 1;
        if (class_exists('\App\Core\Middleware\TenantContext')) {
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
        }
        $data = [
            'tenant_id' => $tid,
            'target_colony_id' => !empty($_POST['target_colony_id']) ? (int)$_POST['target_colony_id'] : null,
            'farmer_name' => trim((string)($_POST['farmer_name'] ?? '')),
            'farmer_phone' => trim((string)($_POST['farmer_phone'] ?? '')),
            'farmer_aadhaar' => trim((string)($_POST['farmer_aadhaar'] ?? '')),
            'farmer_pan' => trim((string)($_POST['farmer_pan'] ?? '')),
            'bank_account_no' => trim((string)($_POST['bank_account_no'] ?? '')),
            'bank_ifsc' => trim((string)($_POST['bank_ifsc'] ?? '')),
            'bank_name' => trim((string)($_POST['bank_name'] ?? '')),
            'mauza_village' => trim((string)($_POST['mauza_village'] ?? '')),
            'tehsil' => trim((string)($_POST['tehsil'] ?? 'Sadar')),
            'district' => trim((string)($_POST['district'] ?? 'Gorakhpur')),
            'gata_number' => trim((string)($_POST['gata_number'] ?? '')),
            'fasli_year' => trim((string)($_POST['fasli_year'] ?? '1431-1436 Fasli')),
            'khatauni_verified' => !empty($_POST['khatauni_verified']) ? 1 : 0,
            'area_bigha' => (float)($_POST['area_bigha'] ?? 0.0),
            'rate_per_bigha' => (float)($_POST['rate_per_bigha'] ?? 0.0),
            'agreement_date' => !empty($_POST['agreement_date']) ? $_POST['agreement_date'] : date('Y-m-d'),
            'target_registry_date' => !empty($_POST['target_registry_date']) ? $_POST['target_registry_date'] : date('Y-m-d', strtotime('+6 months')),
            'remarks' => trim((string)($_POST['remarks'] ?? ''))
        ];

        $res = $this->acquisitionService->createAcquisition($data);
        if ($res['success']) {
            $_SESSION['flash_success'] = "Land acquisition registered: {$res['deal_token']}";
        } else {
            $_SESSION['flash_error'] = $res['message'];
        }

        $this->redirect('/admin/farmer-acquisitions');
    }

    public function show($id)
    {
        $this->requireAdmin();
        $id = (int)$id;

        $acq = $this->acquisitionService->getAcquisitionDetails($id);
        if (!$acq) {
            $_SESSION['flash_error'] = 'Acquisition deal not found.';
            $this->redirect('/admin/farmer-acquisitions');
        }

        $milestones = $this->acquisitionService->getMilestones($id);

        $this->render('admin/land_acquisition/show', [
            'page_title' => 'Land Deal — Gata ' . htmlspecialchars($acq['gata_number']) . ' (' . htmlspecialchars($acq['farmer_name']) . ')',
            'acquisition' => $acq,
            'milestones' => $milestones
        ]);
    }

    public function disburseMilestone($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $mId = (int)$id;
        $acqId = (int)($_POST['acquisition_id'] ?? 0);

        $payoutData = [
            'payment_mode' => trim((string)($_POST['payment_mode'] ?? 'rtgs')),
            'payment_ref' => trim((string)($_POST['payment_ref'] ?? '')),
            'tds_deducted' => (float)($_POST['tds_deducted'] ?? 0.0),
            'disbursed_at' => !empty($_POST['disbursed_at']) ? $_POST['disbursed_at'] : date('Y-m-d')
        ];

        $mode = strtolower((string)$payoutData['payment_mode']);
        if ($mode !== 'cash' && trim((string)$payoutData['payment_ref']) === '') {
            $_SESSION['flash_error'] = 'Bank UTR / cheque reference is required for non-cash farmer disbursement.';
            $this->redirect($acqId > 0 ? '/admin/farmer-acquisitions/' . $acqId : '/admin/farmer-acquisitions');
            return;
        }

        $res = $this->acquisitionService->disburseMilestone($mId, $payoutData);
        if ($res['success']) {
            // Best-effort cashbook trail
            try {
                $voucherNo = (string)($res['voucher_token'] ?? ('FARM-' . $mId));
                $exists = $this->db->fetchOne("SELECT id FROM daily_cash_book WHERE reference_type = 'farmer_milestone' AND voucher_number = ? LIMIT 1", [$voucherNo]);
                if (!$exists) {
                    $this->db->insert('daily_cash_book', [
                        'tenant_id' => (int)$this->tenantId() ?: 1,
                        'transaction_date' => (string)($payoutData['disbursed_at'] ?: date('Y-m-d')),
                        'transaction_type' => 'payment',
                        'category' => 'farmer_acquisition',
                        'amount' => (float)($res['amount'] ?? 0),
                        'payment_mode' => $mode ?: null,
                        'reference_type' => 'farmer_milestone',
                        'reference_id' => $mId,
                        'description' => mb_substr('Farmer acquisition disbursement | milestone=' . $mId . ' | acquisition=' . $acqId . ' | ref=' . $payoutData['payment_ref'], 0, 500),
                        'voucher_number' => $voucherNo,
                        'recorded_by' => (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0) ?: null,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (\Throwable $e) {
                error_log('FarmerAcquisitionController::disburseMilestone cashbook: ' . $e->getMessage());
            }
            $_SESSION['flash_success'] = "Milestone payment disbursed. Voucher: {$res['voucher_token']}";
        } else {
            $_SESSION['flash_error'] = $res['message'];
        }

        if ($acqId > 0) {
            $this->redirect('/admin/farmer-acquisitions/' . $acqId);
        } else {
            $this->redirect('/admin/farmer-acquisitions');
        }
    }

    public function updateStatus($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $id = (int)$id;
        $status = trim((string)($_POST['status'] ?? 'bayana_agreement'));
        $remarks = trim((string)($_POST['remarks'] ?? ''));

        $this->acquisitionService->updateStatus($id, $status, $remarks);
        $_SESSION['flash_success'] = 'Deal status updated to ' . str_replace('_', ' ', $status);
        $this->redirect('/admin/farmer-acquisitions/' . $id);
    }

    public function printVoucher($id)
    {
        $this->requireAdmin();
        $id = (int)$id;

        $db = Database::getInstance();
        $sql = "SELECT fcm.*, fla.deal_token, fla.farmer_name, fla.farmer_phone, fla.farmer_aadhaar,
                       fla.farmer_pan, fla.bank_account_no, fla.bank_ifsc, fla.bank_name,
                       fla.mauza_village, fla.tehsil, fla.district, fla.gata_number,
                       fla.area_bigha, fla.area_sqft, c.name AS colony_name
                FROM farmer_compensation_milestones fcm
                JOIN farmer_land_acquisitions fla ON fcm.acquisition_id = fla.id
                LEFT JOIN colonies c ON fla.target_colony_id = c.id
                WHERE fcm.id = ?
                LIMIT 1";
        $voucher = $db->fetch($sql, [$id]);

        if (!$voucher) {
            http_response_code(404);
            echo "Payment voucher not found.";
            exit;
        }

        $this->view('admin/land_acquisition/voucher_print', [
            'voucher' => $voucher,
            'page_title' => 'Land Compensation Payout Voucher #' . ($voucher['voucher_token'] ?? $voucher['id'])
        ]);
    }

    /**
     * S258 Plot-Gata-Kisan Link Desk.
     * One screen joining plots.gata_number <-> land_parcels.khasra_no
     * <-> farmer_land_holdings <-> land_deals. Zero new tables.
     */
    public function plotGataLink()
    {
        $this->requireAdmin();
        $colonyId = !empty($_GET['colony_id']) ? (int)$_GET['colony_id'] : 6;

        $pdo = Database::getInstance()->getConnection();

        $cols = $pdo->query("SELECT id, name, is_active FROM colonies ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $colony = null;
        foreach ($cols as $c) {
            if ((int)$c['id'] === $colonyId) { $colony = $c; break; }
        }
        if (!$colony) {
            $_SESSION['flash_error'] = 'Colony not found.';
            $this->redirect('/admin/farmer-acquisitions');
        }

        $st = $pdo->prepare("SELECT * FROM land_parcels WHERE colony_id = ? ORDER BY khasra_no ASC");
        $st->execute([$colonyId]);
        $parcels = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $st = $pdo->prepare("SELECT gata_number, COUNT(*) AS c, COALESCE(SUM(area_sqft),0) AS sqft,
                COALESCE(SUM(status = 'available'),0) AS av, COALESCE(SUM(status = 'booked'),0) AS bk,
                COALESCE(SUM(status = 'sold'),0) AS so, COALESCE(SUM(total_price),0) AS val
            FROM plots WHERE colony_id = ? AND deleted_at IS NULL GROUP BY gata_number");
        $st->execute([$colonyId]);
        $agg = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $a) {
            $agg[(string)($a['gata_number'] ?? '')] = $a;
        }

        $khasras = array_values(array_unique(array_column($parcels, 'khasra_no')));
        $holdings = [];
        if ($khasras) {
            $ph = implode(',', array_fill(0, count($khasras), '?'));
            $st = $pdo->prepare("SELECT * FROM farmer_land_holdings WHERE khasra_number IN ($ph)");
            $st->execute($khasras);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $h) {
                $holdings[$h['khasra_number']][] = $h;
            }
        }

        $fids = [];
        foreach ($holdings as $lst) {
            foreach ($lst as $h) {
                if (!empty($h['farmer_id'])) $fids[(int)$h['farmer_id']] = true;
            }
        }
        $fnames = [];
        if ($fids) {
            $ph = implode(',', array_fill(0, count($fids), '?'));
            foreach (['farmers', 'farmer_profiles'] as $t) {
                try {
                    $st = $pdo->prepare("SELECT * FROM `$t` WHERE id IN ($ph)");
                    $st->execute(array_keys($fids));
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $f) {
                        $nm = $f['full_name'] ?? $f['name'] ?? $f['farmer_name'] ?? null;
                        $fnames[$t . ':' . $f['id']] = $nm ?: ('#' . $f['id']);
                    }
                } catch (\Throwable $e) { /* table may not exist — skip */ }
            }
        }

        $st = $pdo->prepare("SELECT * FROM land_deals WHERE colony_id = ? ORDER BY id DESC");
        $st->execute([$colonyId]);
        $deals = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $st = $pdo->prepare("SELECT id, plot_number, block, area_sqft, status FROM plots
            WHERE colony_id = ? AND deleted_at IS NULL AND status = 'available' AND land_parcel_id IS NULL
            ORDER BY plot_number ASC LIMIT 200");
        $st->execute([$colonyId]);
        $unlinked = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $orphans = [];
        foreach ($agg as $g => $a) {
            if ($g === '') continue;
            $found = false;
            foreach ($parcels as $pc) {
                if ((string)$pc['khasra_no'] === (string)$g) { $found = true; break; }
            }
            if (!$found) $orphans[] = $a;
        }
        $nullGata = $agg[''] ?? null;

        $linked = 0; $tAcres = 0.0; $tPlots = 0;
        foreach ($parcels as $pc) {
            $tAcres += (float)($pc['area_acres'] ?? 0);
            $g = (string)$pc['khasra_no'];
            if (isset($agg[$g])) $linked += (int)$agg[$g]['c'];
        }
        foreach ($agg as $a) $tPlots += (int)$a['c'];
        $adv = 0.0; $bal = 0.0;
        foreach ($deals as $d) {
            $adv += (float)($d['advance_paid'] ?? 0);
            $bal += (float)($d['balance_amount'] ?? 0);
        }

        $this->render('admin/land_acquisition/plot_gata_link', [
            'page_title' => 'Plot-Gata-Kisan Link — ' . $colony['name'],
            'colonies' => $cols,
            'colony' => $colony,
            'colony_id' => $colonyId,
            'parcels' => $parcels,
            'agg' => $agg,
            'holdings' => $holdings,
            'fnames' => $fnames,
            'deals' => $deals,
            'unlinked' => $unlinked,
            'orphans' => $orphans,
            'null_gata' => $nullGata,
            'stats' => [
                'parcels' => count($parcels), 'acres' => $tAcres,
                'plots' => $tPlots, 'linked' => $linked,
                'advance' => $adv, 'balance' => $bal,
            ],
        ]);
    }

    public function updateParcelOwner()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $colonyId = (int)($_POST['colony_id'] ?? 6);
        $back = '/admin/land-plot-link?colony_id=' . $colonyId;
        $pid = (int)($_POST['parcel_id'] ?? 0);
        $name = trim((string)($_POST['owner_name'] ?? ''));
        $phone = trim((string)($_POST['owner_phone'] ?? ''));
        if ($pid <= 0 || $name === '') {
            $_SESSION['flash_error'] = 'Parcel + owner (kisan) name required.';
            $this->redirect($back);
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) {
            $_SESSION['flash_error'] = 'Phone number invalid.';
            $this->redirect($back);
        }
        $pdo = Database::getInstance()->getConnection();
        $tid = 1;
        if (class_exists('\App\Core\Middleware\TenantContext')) {
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
        }
        $st = $pdo->prepare("UPDATE land_parcels SET owner_name = ?, owner_phone = ? WHERE id = ? AND tenant_id = ?");
        $st->execute([$name, ($phone !== '' ? $phone : null), $pid, $tid]);
        $_SESSION['flash_success'] = $st->rowCount()
            ? "Kisan naam update ho gaya (parcel #$pid)."
            : 'Koi badlav nahi (parcel mila nahi?).';
        $this->redirect($back);
    }

    public function linkPlotParcel()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $colonyId = (int)($_POST['colony_id'] ?? 6);
        $back = '/admin/land-plot-link?colony_id=' . $colonyId;
        $plotId = (int)($_POST['plot_id'] ?? 0);
        $parcelId = (int)($_POST['parcel_id'] ?? 0);
        if ($plotId <= 0 || $parcelId <= 0) {
            $_SESSION['flash_error'] = 'Plot + gata (parcel) dono chuno.';
            $this->redirect($back);
        }
        $pdo = Database::getInstance()->getConnection();
        $st = $pdo->prepare("SELECT id, khasra_no, colony_id FROM land_parcels WHERE id = ? LIMIT 1");
        $st->execute([$parcelId]);
        $parcel = $st->fetch(PDO::FETCH_ASSOC);
        $st = $pdo->prepare("SELECT id, plot_number, colony_id, status FROM plots WHERE id = ? LIMIT 1");
        $st->execute([$plotId]);
        $plot = $st->fetch(PDO::FETCH_ASSOC);
        if (!$parcel || !$plot) {
            $_SESSION['flash_error'] = 'Plot ya parcel nahi mila.';
            $this->redirect($back);
        }
        if ((int)$parcel['colony_id'] !== (int)$plot['colony_id'] || (int)$plot['colony_id'] !== $colonyId) {
            $_SESSION['flash_error'] = 'Plot aur gata alag colony ke hain — link nahi hoga.';
            $this->redirect($back);
        }
        if ($plot['status'] !== 'available') {
            $_SESSION['flash_error'] = 'Sirf available plot ka gata link badlo (booked/sold history freeze hai). Plot ' . $plot['plot_number'] . ' = ' . $plot['status'] . '.';
            $this->redirect($back);
        }
        $st = $pdo->prepare("UPDATE plots SET land_parcel_id = ?, gata_number = ? WHERE id = ?");
        $st->execute([$parcelId, $parcel['khasra_no'], $plotId]);
        $_SESSION['flash_success'] = 'Plot ' . $plot['plot_number'] . ' ab ' . $parcel['khasra_no'] . ' se linked.';
        $this->redirect($back);
    }

    // ============================================================
    // BHULEKH FETCH DESK (owner order 2026-12-05)
    // Cache/fetch-job management. Candidate rows are sequence neighbours
    // ONLY — never verified data. Promotion to land_parcels never moves
    // money (land_deals) and never auto-verifies.
    // ============================================================

    private function bhulekhService(): BhulekhFetchService
    {
        $pdo = Database::getInstance()->getPdo();
        if ($pdo === null) {
            throw new \RuntimeException('Database connection unavailable.');
        }
        return new BhulekhFetchService($pdo);
    }

    private function bhulekhBack(int $colonyId): string
    {
        return '/admin/bhulekh?colony_id=' . $colonyId;
    }

    private function bhulekhUserId(): ?int
    {
        $id = (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function bhulekhTenantId(): int
    {
        if (class_exists('\App\Core\Middleware\TenantContext')) {
            return (int)\App\Core\Middleware\TenantContext::getId();
        }
        return 1;
    }

    public function bhulekhDesk()
    {
        $this->requireAdmin();
        $svc = $this->bhulekhService();

        $pdo = Database::getInstance()->getConnection();
        $st = $pdo->prepare("SELECT id, name, is_active FROM colonies WHERE tenant_id = ? ORDER BY name ASC");
        $st->execute([$this->bhulekhTenantId()]);
        $cols = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $colonyId = !empty($_GET['colony_id']) ? (int)$_GET['colony_id'] : 6;
        $ownedIds = array_map(static fn($c) => (int)$c['id'], $cols);
        if (!in_array($colonyId, $ownedIds, true)) {
            $colonyId = $ownedIds[0] ?? 6;
        }

        $this->render('admin/land_acquisition/bhulekh_desk', [
            'page_title' => 'Bhulekh Fetch Desk',
            'colonies' => $cols,
            'colony_id' => $colonyId,
            'defaults' => $svc->defaultsForColony($colonyId),
            'records' => $svc->listRecords($colonyId, 250),
            'jobs' => $svc->listJobs(25),
            'stats' => $svc->stats(),
            'suggestions' => $svc->suggestions($colonyId),
        ]);
    }

    public function bhulekhSeed()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $colonyId = (int)($_POST['colony_id'] ?? 6);
        $radiusRaw = trim((string)($_POST['radius'] ?? ''));
        $radius = $radiusRaw === '' ? null : max(1, min(25, (int)$radiusRaw));
        try {
            $r = $this->bhulekhService()->seedCandidates($colonyId, $radius);
            $_SESSION['flash_success'] = 'Candidates save: ' . $r['created'] . ' naye, ' . $r['existing']
                . ' pehle se the (' . $r['village'] . ', gata ' . implode(',', $r['centres']) . ' ke aas-paas ±' . $r['radius']
                . '), ' . $r['linked'] . ' existing parcel cache se linked. Ye UNVERIFIED hain — fetch karke verify karo.';
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('bhulekhSeed: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Candidate seed fail — details server log me hain.';
        }
        $this->redirect($this->bhulekhBack($colonyId));
    }

    public function bhulekhQueue()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $colonyId = (int)($_POST['colony_id'] ?? 6);
        $svc = $this->bhulekhService();
        $def = $svc->defaultsForColony($colonyId);
        $gata = trim((string)($_POST['gata_number'] ?? ''));
        if ($gata === '') {
            $_SESSION['flash_error'] = 'Gata number required hai.';
            $this->redirect($this->bhulekhBack($colonyId));
        }
        $district = trim((string)($_POST['district'] ?? '')) ?: $def['district'];
        $tehsil = trim((string)($_POST['tehsil'] ?? '')) ?: $def['tehsil'];
        $village = trim((string)($_POST['village'] ?? '')) ?: $def['village'];
        $fasli = trim((string)($_POST['fasli_year'] ?? ''));
        try {
            $jobId = $svc->createFetchJob($colonyId, $gata, $district, $tehsil, $village, $fasli, $this->bhulekhUserId());
            $_SESSION['flash_success'] = 'Fetch job #' . $jobId . ' queued (Gata ' . BhulekhFetchService::normalizeGata($gata)
                . ', ' . $village . '). Asli fetch worker se chalega: php scripts/bhulekh_worker.php --job=' . $jobId
                . ' --live — captcha operator dega, agent khud solve nahi karega.';
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('bhulekhQueue: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Job queue fail — details server log me hain.';
        }
        $this->redirect($this->bhulekhBack($colonyId));
    }

    public function bhulekhUpdate()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $recordId = (int)($_POST['record_id'] ?? 0);
        $colonyId = (int)($_POST['colony_id'] ?? 6);
        if ($recordId <= 0) {
            $_SESSION['flash_error'] = 'Record id missing.';
            $this->redirect($this->bhulekhBack($colonyId));
        }
        $fields = [];
        foreach (['district', 'tehsil', 'village', 'gata_number', 'fasli_year', 'khata_number',
            'khatauni_no', 'lagan', 'mutation_status', 'notes', 'total_area_acres', 'total_area_sqft'] as $k) {
            if (array_key_exists($k, $_POST)) {
                $fields[$k] = trim((string)$_POST[$k]);
            }
        }
        // Owners: one per line "Name | Father | Hissa". The textarea is
        // always submitted (prefilled), so an empty parse means the admin
        // deliberately cleared owners. updateRecord() is the single write
        // path (it handles source/status transitions itself).
        if (array_key_exists('owners_text', $_POST)) {
            $ownersText = trim((string)$_POST['owners_text']);
            $owners = [];
            foreach (preg_split('/\r\n|\r|\n/', $ownersText) ?: [] as $line) {
                $parts = array_map('trim', explode('|', $line));
                if (($parts[0] ?? '') === '') {
                    continue;
                }
                $owners[] = [
                    'name' => $parts[0],
                    'father' => $parts[1] ?? '',
                    'share' => $parts[2] ?? '',
                ];
            }
            $fields['owners_json'] = json_encode($owners, JSON_UNESCAPED_UNICODE);
        }
        try {
            $this->bhulekhService()->updateRecord($recordId, $fields);
            $_SESSION['flash_success'] = 'Bhulekh record #' . $recordId . ' update ho gaya (verified tha to wapas parsed ho gaya hai — dobara Verify karo).';
        } catch (\Throwable $e) {
            error_log('bhulekhUpdate: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Update save nahi hua — ' . $e->getMessage();
        }
        $this->redirect($this->bhulekhBack($colonyId));
    }

    public function bhulekhVerify()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $recordId = (int)($_POST['record_id'] ?? 0);
        $colonyId = (int)($_POST['colony_id'] ?? 6);
        try {
            $this->bhulekhService()->verifyRecord($recordId, $this->bhulekhUserId());
            $_SESSION['flash_success'] = 'Record #' . $recordId . ' Bhulekh-verified mark ho gaya.';
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        $this->redirect($this->bhulekhBack($colonyId));
    }

    public function bhulekhLink()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $recordId = (int)($_POST['record_id'] ?? 0);
        $colonyId = (int)($_POST['colony_id'] ?? 0);
        $acres = (float)($_POST['acquired_acres'] ?? 0);
        $sqftRaw = trim((string)($_POST['acquired_sqft'] ?? ''));
        $sqft = $sqftRaw === '' ? null : (float)$sqftRaw;
        $shareRaw = trim((string)($_POST['share_pct'] ?? ''));
        $share = $shareRaw === '' ? null : (float)$shareRaw;
        if ($recordId <= 0 || $colonyId <= 0) {
            $_SESSION['flash_error'] = 'Record + colony dono chuno.';
            $this->redirect($this->bhulekhBack($colonyId > 0 ? $colonyId : 6));
        }
        if ($acres <= 0 && ($sqft === null || $sqft <= 0)) {
            $_SESSION['flash_error'] = 'Acquired area (acre ya sqft) me se kuch to likho — partial hissa bhi yahi se judta hai.';
            $this->redirect($this->bhulekhBack($colonyId));
        }
        try {
            $pid = $this->bhulekhService()->linkParcel($recordId, $colonyId, $acres, $sqft, $share);
            $_SESSION['flash_success'] = 'Parcel #' . $pid . ' colony se linked (acquired hissa save). Ab Plot–Gata–Kisan desk me dikhega.';
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('bhulekhLink: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Link fail — details server log me hain.';
        }
        $this->redirect($this->bhulekhBack($colonyId));
    }

    public function bhulekhUpload()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $colonyId = (int)($_POST['colony_id'] ?? 6);
        $back = $this->bhulekhBack($colonyId);
        $svc = $this->bhulekhService();
        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['flash_error'] = 'Pehle khatauni file (HTML ya JSON) choose karo.';
            $this->redirect($back);
        }
        if ((int)($file['size'] ?? 0) > 5 * 1024 * 1024) {
            $_SESSION['flash_error'] = 'File 5 MB se badi hai.';
            $this->redirect($back);
        }
        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['html', 'htm', 'json', 'pdf', 'png', 'jpg', 'jpeg'], true)) {
            $_SESSION['flash_error'] = 'Sirf .html / .json (parse) ya .pdf/.png/.jpg (evidence) file chalegi.';
            $this->redirect($back);
        }
        $mime = (string)(mime_content_type((string)$file['tmp_name']) ?: '');
        $allowedMimes = [
            'json' => ['application/json', 'text/plain'],
            'pdf' => ['application/pdf'],
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
        ];
        $mimeOk = isset($allowedMimes[$ext])
            ? in_array($mime, $allowedMimes[$ext], true)
            : in_array($mime, ['text/html', 'application/xhtml+xml'], true);
        if (!$mimeOk) {
            $_SESSION['flash_error'] = 'File type is extension se match nahi karti (' . $mime . ').';
            $this->redirect($back);
        }

        $relDir = 'storage/app/bhulekh/uploads';
        $absDir = dirname(__DIR__, 4) . '/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0775, true);
        }
        if (!file_exists($absDir . '/.htaccess')) {
            file_put_contents($absDir . '/.htaccess', "Require all denied\n");
        }
        if (!file_exists($absDir . '/index.html')) {
            file_put_contents($absDir . '/index.html', '');
        }
        $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $absDir . '/' . $storedName;
        if (!move_uploaded_file((string)$file['tmp_name'], $dest)) {
            $_SESSION['flash_error'] = 'Upload save nahi hua.';
            $this->redirect($back);
        }
        $relPath = $relDir . '/' . $storedName;

        try {
            $recordId = (int)($_POST['record_id'] ?? 0);
            if ($recordId <= 0) {
                $def = $svc->defaultsForColony($colonyId);
                $rec = $svc->upsertCandidate([
                    'district' => trim((string)($_POST['district'] ?? '')) ?: $def['district'],
                    'tehsil' => trim((string)($_POST['tehsil'] ?? '')) ?: $def['tehsil'],
                    'village' => trim((string)($_POST['village'] ?? '')) ?: $def['village'],
                    'gata' => trim((string)($_POST['gata_number'] ?? '')),
                    'colony_id' => $colonyId, 'relation_type' => 'seed_gata', 'related_gata' => null,
                ]);
                $recordId = (int)$rec['id'];
            }
            if (in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true)) {
                // Portal-independent path for slow Bhulekh/BhuNaksha: the file
                // is stored as evidence only — no data is invented from it,
                // status/source stay as-is until the admin fills the desk.
                $svc->attachEvidence($recordId, $relPath);
                $_SESSION['flash_success'] = 'Evidence file record #' . $recordId . ' par jud gayi (status nahi badla). Kisan naam/area desk me Edit se bharo, phir Verify karo.';
            } else {
                if ($ext === 'json') {
                    $decoded = json_decode((string)file_get_contents($dest), true);
                    if (!is_array($decoded)) {
                        throw new \RuntimeException('JSON file padh nahi paya.');
                    }
                    $parsed = isset($decoded['parsed']) && is_array($decoded['parsed']) ? $decoded['parsed'] : $decoded;
                    $parsed['raw'] = $decoded;
                } else {
                    $parsed = $svc->parseManualHtml($dest);
                }
                $svc->ingestParsed($recordId, $parsed, $relPath, 'manual_upload');
                $_SESSION['flash_success'] = 'Khatauni file record #' . $recordId . ' par save ho gayi (status: parsed, verified nahi). Desk me naam/area check karke Verify karo.';
            }
        } catch (\RuntimeException $e) {
            @unlink($dest);
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            @unlink($dest);
            error_log('bhulekhUpload: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Upload ingest fail — details server log me hain.';
        }
        $this->redirect($back);
    }
}
