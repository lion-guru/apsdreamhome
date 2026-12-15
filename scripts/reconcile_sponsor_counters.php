<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * reconcile_sponsor_counters.php — sponsor/MLM counter drift audit.
 *
 * Four tables carry sponsor truth (users.referred_by, mlm_profiles,
 * mlm_referrals, mlm_network_tree) and every registration/transfer path
 * must keep them in sync. This audit reads all four and reports drift:
 *
 *   1. mlm_profiles.direct_referrals vs COUNT(mlm_referrals) — derived
 *      counter, DETERMINISTIC. Fixed only with --execute.
 *   2. users.referred_by vs mlm_profiles.sponsor_user_id mismatch —
 *      report only (needs a human decision on which side is right).
 *   3. users.referred_by vs mlm_network_tree.parent_id mismatch
 *      (parent_id=1 legacy placeholders excluded) — report only.
 *   4. mlm_profiles.total_team_size vs live subtree size — report only.
 *      total_team_size is increment-based history (register +1/direct,
 *      transfer ±subtree), NOT a pure subtree count; never auto-fixed.
 *
 * Usage:
 *   php scripts/reconcile_sponsor_counters.php            (dry-run report)
 *   php scripts/reconcile_sponsor_counters.php --execute  (fix check 1 only)
 */

require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$execute = in_array('--execute', $argv ?? [], true);

$db = Database::getInstance();
$pdo = $db->getConnection();

echo $execute ? "=== RECONCILE (EXECUTE: direct_referrals only) ===\n" : "=== RECONCILE (DRY-RUN) ===\n";

// 1) direct_referrals drift
$drift = $db->fetchAll(
    "SELECT mp.user_id, mp.direct_referrals AS stored,
            (SELECT COUNT(*) FROM mlm_referrals r WHERE r.referrer_user_id = mp.user_id) AS actual
     FROM mlm_profiles mp
     WHERE mp.direct_referrals <> (SELECT COUNT(*) FROM mlm_referrals r WHERE r.referrer_user_id = mp.user_id)
     ORDER BY mp.user_id ASC LIMIT 50"
) ?: [];
$totalDrift = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM mlm_profiles mp
     WHERE mp.direct_referrals <> (SELECT COUNT(*) FROM mlm_referrals r WHERE r.referrer_user_id = mp.user_id)"
);
echo "[1] direct_referrals drift rows: {$totalDrift}\n";
foreach ($drift as $r) {
    echo "    user={$r['user_id']} stored={$r['stored']} actual={$r['actual']}\n";
}
if ($execute && $totalDrift > 0) {
    $pdo->prepare(
        "UPDATE mlm_profiles mp
         SET direct_referrals = (SELECT COUNT(*) FROM mlm_referrals r WHERE r.referrer_user_id = mp.user_id),
             updated_at = NOW()
         WHERE mp.direct_referrals <> (SELECT COUNT(*) FROM mlm_referrals r WHERE r.referrer_user_id = mp.user_id)"
    )->execute();
    $after = (int)$db->fetchColumn(
        "SELECT COUNT(*) FROM mlm_profiles mp
         WHERE mp.direct_referrals <> (SELECT COUNT(*) FROM mlm_referrals r WHERE r.referrer_user_id = mp.user_id)"
    );
    echo "[1] EXECUTED: direct_referrals recomputed; remaining drift rows: {$after}\n";
}

// 2) referred_by vs sponsor_user_id mismatch (both set, different)
$mismatch2 = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM users u JOIN mlm_profiles mp ON mp.user_id = u.id
     WHERE u.referred_by IS NOT NULL AND mp.sponsor_user_id IS NOT NULL
       AND u.referred_by <> mp.sponsor_user_id"
);
echo "[2] referred_by vs sponsor_user_id mismatches (report only): {$mismatch2}\n";
if ($mismatch2 > 0) {
    $rows = $db->fetchAll(
        "SELECT u.id, u.referred_by, mp.sponsor_user_id
         FROM users u JOIN mlm_profiles mp ON mp.user_id = u.id
         WHERE u.referred_by IS NOT NULL AND mp.sponsor_user_id IS NOT NULL
           AND u.referred_by <> mp.sponsor_user_id
         ORDER BY u.id ASC LIMIT 10"
    ) ?: [];
    foreach ($rows as $r) {
        echo "    user={$r['id']} referred_by={$r['referred_by']} sponsor_user_id={$r['sponsor_user_id']}\n";
    }
}

// 3) referred_by vs tree parent mismatch (parent_id=1 legacy placeholder excluded)
$mismatch3 = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM users u JOIN mlm_network_tree t ON t.associate_id = u.id
     WHERE u.referred_by IS NOT NULL AND t.parent_id IS NOT NULL AND t.parent_id <> 1
       AND t.parent_id <> u.referred_by"
);
echo "[3] referred_by vs mlm tree parent mismatches (report only): {$mismatch3}\n";

// 4) total_team_size vs subtree size (aggregate only — semantics differ)
$agg = $db->fetchOne(
    "SELECT COUNT(*) AS profiles,
            SUM(CASE WHEN mp.total_team_size <> COALESCE(sub.cnt, 0) THEN 1 ELSE 0 END) AS differing
     FROM mlm_profiles mp
     LEFT JOIN (
        SELECT parent_id, COUNT(*) AS cnt FROM mlm_network_tree GROUP BY parent_id
     ) sub ON sub.parent_id = mp.user_id"
) ?: [];
echo "[4] total_team_size vs direct-children count: profiles=" . ($agg['profiles'] ?? 0)
    . " differing=" . ($agg['differing'] ?? 0)
    . " (report only — increment-based semantics, never auto-fixed)\n";

echo "done" . ($execute ? " (executed)" : " (dry-run — re-run with --execute to fix check 1)") . "\n";
