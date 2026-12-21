<?php
/**
 * EMI interest-free offer revocation (dry-run unless --live)
 *
 * Ends the 36-month interest-free offer for bookings where:
 *  - the customer has 3 consecutive missed installments, or
 *  - registration is done,
 * by rebuilding the remaining unpaid installments with interest. Blocked
 * (reported, never forced) when an unpaid row has a partial payment or a
 * pending payment receipt.
 *
 * Usage: php scripts/cron_emi_offer_revocation.php [--live]
 * Exit code: 0 always (a blocked booking is reported, not a failure).
 */

require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\Finance\InterestFreeRevocationService;

$live = in_array('--live', $argv ?? [], true);
$pdo = Database::getInstance()->getConnection();

$bookings = $pdo->query(
    "SELECT DISTINCT booking_id FROM booking_payment_schedules
      WHERE waived_interest > 0 AND deleted_at IS NULL
      ORDER BY booking_id"
)->fetchAll(PDO::FETCH_COLUMN) ?: [];

echo 'emi offer revocation (' . ($live ? 'LIVE' : 'dry-run') . "): " . count($bookings) . " booking(s) with waived interest\n";

$svc = new InterestFreeRevocationService($pdo);
$revoked = 0;
foreach ($bookings as $bid) {
    $bid = (int)$bid;
    $eval = $svc->evaluate($bid);
    if (empty($eval['offer_applied'])) {
        continue;
    }
    printf(
        "  booking %d: offer_live=yes missed=%d registration=%s revoke=%s%s\n",
        $bid,
        (int)$eval['consecutive_missed'],
        !empty($eval['registration_done']) ? 'yes' : 'no',
        !empty($eval['should_revoke']) ? 'YES' : 'no',
        !empty($eval['blocked']) ? ' blocked=' . $eval['blocked'] : ''
    );
    if (empty($eval['should_revoke']) || !empty($eval['blocked'])) {
        continue;
    }
    if (!$live) {
        echo "    dry-run: would rebuild the remaining installments with interest\n";
        continue;
    }
    $res = $svc->revoke($bid);
    if (!empty($res['success'])) {
        $revoked++;
        echo "    REVOKED rows={$res['rows']} principal={$res['principal']} reason={$res['reason']}\n";
    } else {
        echo "    FAILED: " . ($res['error'] ?? 'unknown') . "\n";
    }
}

echo "done. revoked: {$revoked}\n";
exit(0);
