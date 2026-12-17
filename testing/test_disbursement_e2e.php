<?php
require dirname(__DIR__) . '/config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\DisbursementService;

$db = Database::getInstance();
$pdo = $db->getConnection();
$svc = new DisbursementService($db);
$ts = date('His') . rand(100, 999);
$tenant = 1;

$counts = fn() => [
    'requests' => (int) $pdo->query("SELECT COUNT(*) FROM disbursement_requests")->fetchColumn(),
    'transitions' => (int) $pdo->query("SELECT COUNT(*) FROM disbursement_transitions")->fetchColumn(),
    'releases' => (int) $pdo->query("SELECT COUNT(*) FROM disbursement_releases")->fetchColumn(),
    'bills' => (int) $pdo->query("SELECT COUNT(*) FROM contractor_bills")->fetchColumn(),
    'progress' => (int) $pdo->query("SELECT COUNT(*) FROM construction_progress")->fetchColumn(),
    'wo' => (int) $pdo->query("SELECT COUNT(*) FROM construction_work_orders")->fetchColumn(),
];
$before = $counts();
echo 'before: ' . json_encode($before) . "\n";

$billId = $progressId = $woId = $reqId = 0;
$evidenceRel = 'probes/disb_evidence_' . $ts . '.jpg';
$storageApp = realpath(dirname(__DIR__) . '/storage/app') ?: (dirname(__DIR__) . '/storage/app');
try {
    // Evidence photo (verify() checks it exists under storage/app with sha256)
    if (!is_dir($storageApp . '/probes')) { @mkdir($storageApp . '/probes', 0775, true); }
    file_put_contents($storageApp . '/' . $evidenceRel, "probe-evidence-$ts");

    $plotId = (int) $pdo->query("SELECT id FROM plots WHERE colony_id = 2 LIMIT 1")->fetchColumn();

    $pdo->exec("INSERT INTO construction_work_orders (tenant_id, colony_id, order_number, contractor_name, contractor_phone, work_title, work_category, contract_amount, retention_pct, tds_pct, status, created_at)
                VALUES ($tenant, 2, 'PROBE-WO-DISB-$ts', 'Probe Disb Co', '9876500000', 'Probe disb work', 'general', 1000000, 5.00, 1.00, 'active', NOW())");
    $woId = (int) $pdo->lastInsertId();

    $pdo->exec("INSERT INTO contractor_bills (tenant_id, work_order_id, bill_number, gross_amount, retention_amount, tds_amount, net_payable_amount, paid_amount, status, bill_date, created_at)
                VALUES ($tenant, $woId, 'PROBE-RA-DISB-$ts', 100000, 5000, 1000, 94000, 0, 'approved', CURDATE(), NOW())");
    $billId = (int) $pdo->lastInsertId();

    $pdo->exec("INSERT INTO construction_progress (tenant_id, plot_id, colony_id, stage, progress_pct, status, contractor_name, photo_path, created_at, updated_at)
                VALUES ($tenant, $plotId, 2, 'foundation', 10.00, 'in_progress', 'Probe Disb Co', '$evidenceRel', NOW(), NOW())");
    $progressId = (int) $pdo->lastInsertId();
    echo "setup: wo=$woId bill=$billId progress=$progressId evidence=$evidenceRel\n";

    // 1) segregation: maker cannot verify own request
    $sub = $svc->submit($billId, $progressId, 1, 'admin', $tenant);
    echo 'submit: ' . ($sub['success'] ? 'OK id=' . $sub['id'] . ' status=' . $sub['status'] : 'FAIL: ' . $sub['error']) . "\n";
    $reqId = (int) ($sub['id'] ?? 0);
    if (!$reqId) { throw new RuntimeException('submit failed'); }
    $own = $svc->verify($reqId, 1, 'admin', $tenant, null, null, null);
    echo 'maker-verifies-own blocked: ' . (!$own['success'] ? 'OK (' . $own['error'] . ')' : 'FAIL') . "\n";

    // 2) verify
    $ver = $svc->verify($reqId, 2, 'admin', $tenant, null, null, null);
    echo 'verify: ' . ($ver['success'] ? 'OK status=' . ($ver['status'] ?? '') : 'FAIL: ' . $ver['error']) . "\n";

    // 3) segregation: verifier cannot approve
    $seg = $svc->approve($reqId, 2, 'finance_manager', $tenant);
    echo 'verifier-approves blocked: ' . (!$seg['success'] ? 'OK (' . $seg['error'] . ')' : 'FAIL') . "\n";

    // 4) checker1 (band A -> approved_for_payment directly)
    $c1 = $svc->approve($reqId, 3, 'finance_manager', $tenant);
    echo 'checker1: ' . ($c1['success'] ? 'OK status=' . ($c1['status'] ?? '') : 'FAIL: ' . $c1['error']) . "\n";

    // 5) segregation: checker cannot release
    $relSeg = $svc->release($reqId, 3, 'accountant', $tenant, 'PROBEUTR-SEG-' . $ts);
    echo 'checker-releases blocked: ' . (!$relSeg['success'] ? 'OK (' . $relSeg['error'] . ')' : 'FAIL') . "\n";

    // 6) release by a distinct releaser
    $rel = $svc->release($reqId, 4, 'accountant', $tenant, 'PROBEUTR-' . $ts);
    echo 'release: ' . ($rel['success'] ? 'OK status=' . ($rel['status'] ?? '') : 'FAIL: ' . $rel['error']) . "\n";
    $bill = $pdo->fetchOne("SELECT status, paid_amount FROM contractor_bills WHERE id = ?", [$billId]);
    echo "bill after: status={$bill['status']} paid={$bill['paid_amount']} (expect paid/94000)\n";
    $rel2 = $svc->release($reqId, 4, 'accountant', $tenant, 'PROBEUTR2-' . $ts);
    echo 'double-release blocked: ' . (!$rel2['success'] ? 'OK' : 'FAIL') . "\n";

    // ===== Band C: checker1 -> checker2 -> CFO final -> release =====
    // gross 600000 -> retention 30000 + tds 6000 -> net 564000 (> 5L = band C).
    // Fresh evidence row: the photo-hash guard rightly blocks reusing band A's photo.
    $evidenceRel2 = 'probes/disb_evidence_c_' . $ts . '.jpg';
    file_put_contents($storageApp . '/' . $evidenceRel2, "probe-evidence-c-$ts");
    $pdo->exec("INSERT INTO construction_progress (tenant_id, plot_id, colony_id, stage, progress_pct, status, contractor_name, photo_path, created_at, updated_at)
                VALUES ($tenant, $plotId, 2, 'plinth', 20.00, 'in_progress', 'Probe Disb Co', '$evidenceRel2', NOW(), NOW())");
    $progressId2 = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO contractor_bills (tenant_id, work_order_id, bill_number, gross_amount, retention_amount, tds_amount, net_payable_amount, paid_amount, status, bill_date, created_at)
                VALUES ($tenant, $woId, 'PROBE-RA-DISBC-$ts', 600000, 30000, 6000, 564000, 0, 'approved', CURDATE(), NOW())");
    $billId2 = (int) $pdo->lastInsertId();
    $sub2 = $svc->submit($billId2, $progressId2, 1, 'admin', $tenant);
    $reqId2 = (int) ($sub2['id'] ?? 0);
    echo 'C submit: ' . ($sub2['success'] ? 'OK id=' . $reqId2 : 'FAIL: ' . $sub2['error']) . "\n";
    if (!$reqId2) { throw new RuntimeException('band C submit failed'); }
    $ver2 = $svc->verify($reqId2, 2, 'admin', $tenant, 26.7606, 83.3732, 10.0);
    echo 'C verify: ' . ($ver2['success'] ? 'OK status=' . ($ver2['status'] ?? '') : 'FAIL: ' . $ver2['error']) . "\n";
    $c1b = $svc->approve($reqId2, 3, 'finance_manager', $tenant);
    echo 'C checker1: ' . ($c1b['success'] ? 'OK status=' . ($c1b['status'] ?? '') : 'FAIL: ' . $c1b['error']) . "\n";
    $c2b = $svc->approve($reqId2, 4, 'finance_head', $tenant, 'Geo distance accepted for probe');
    echo 'C checker2: ' . ($c2b['success'] ? 'OK status=' . ($c2b['status'] ?? '') : 'FAIL: ' . $c2b['error']) . "\n";
    $fin = $svc->approve($reqId2, 5, 'cfo', $tenant);
    echo 'C CFO final: ' . ($fin['success'] ? 'OK status=' . ($fin['status'] ?? '') : 'FAIL: ' . $fin['error']) . "\n";
    $relC = $svc->release($reqId2, 6, 'accountant', $tenant, 'PROBEUTR-C-' . $ts);
    echo 'C release: ' . ($relC['success'] ? 'OK status=' . ($relC['status'] ?? '') : 'FAIL: ' . $relC['error']) . "\n";
    $bill2 = $pdo->fetchOne("SELECT status, paid_amount FROM contractor_bills WHERE id = ?", [$billId2]);
    echo "C bill after: status={$bill2['status']} paid={$bill2['paid_amount']} (expect paid/564000)\n";
} catch (Throwable $e) {
    echo 'EX: ' . $e->getMessage() . "\n";
} finally {
    // Cleanup: only probe rows
    try {
        foreach (array_filter([$reqId, $reqId2 ?? 0]) as $rid) {
            $pdo->exec("DELETE FROM disbursement_releases WHERE disbursement_id = $rid");
            $pdo->exec("DELETE FROM disbursement_transitions WHERE disbursement_id = $rid");
            $pdo->exec("DELETE FROM disbursement_requests WHERE id = $rid");
        }
        foreach (array_filter([$billId, $billId2 ?? 0]) as $bid) { $pdo->exec("DELETE FROM contractor_bills WHERE id = $bid"); }
        foreach (array_filter([$progressId, $progressId2 ?? 0]) as $pid) { $pdo->exec("DELETE FROM construction_progress WHERE id = $pid"); }
        if ($woId) { $pdo->exec("DELETE FROM construction_work_orders WHERE id = $woId"); }
        @unlink($storageApp . '/' . $evidenceRel);
        if (!empty($evidenceRel2)) { @unlink($storageApp . '/' . $evidenceRel2); }
    } catch (Throwable $e) { echo 'cleanup EX: ' . $e->getMessage() . "\n"; }
}
$after = $counts();
echo 'after: ' . json_encode($after) . "\n";
echo ($after === $before ? "COUNTS RESTORED\n" : "COUNT MISMATCH - INVESTIGATE\n");
