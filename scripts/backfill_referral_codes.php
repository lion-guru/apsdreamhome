<?php
/**
 * Backfill referral codes + MLM linkage for legacy users.
 *
 * Users created before registration auto-generated codes (seeded/admin
 * accounts) have referral_code NULL: they cannot be named as a sponsor
 * (lookups are by users.referral_code), MLM stats miss them, and app
 * surfaces show "Not issued yet". This script repairs, additively:
 *
 *  1. users.referral_code for referral-program roles still codeless
 *     (same APS+id generator as mobile registration, collision-checked
 *     against users + mlm_profiles + associate_profiles).
 *  2. associate_profiles.referral_code sync from users.
 *  3. mlm_profiles rows for associate/agent roles (mirrors
 *     UserRegistrationService::createMlmProfile).
 *  4. mlm_referrals rows from users.referred_by where missing.
 *  5. network_tree + mlm_network_tree rows (chronological, mirrors
 *     createNetworkTreeEntry) where missing.
 *  6. Sponsor counters recomputed from the linkage rows.
 *
 * Dry-run by default. Pass --execute to write.
 * Usage: php scripts/backfill_referral_codes.php [--execute]
 */

require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$execute = in_array('--execute', $argv, true);
$pdo = Database::getInstance()->getConnection();

$scopeRoles = [
    'customer', 'premium_customer', 'verified_customer', 'guest_customer',
    'investor', 'builder',
    'associate', 'senior_associate', 'associate_team_lead',
    'agent', 'senior_agent', 'sales_team_lead', 'franchise_owner',
];
$mlmRoles = ['associate', 'agent', 'senior_associate', 'associate_team_lead', 'senior_agent', 'sales_team_lead', 'franchise_owner'];
$userTypeMap = [
    'associate' => 'associate', 'senior_associate' => 'associate',
    'associate_team_lead' => 'associate', 'franchise_owner' => 'associate',
    'agent' => 'agent', 'senior_agent' => 'agent', 'sales_team_lead' => 'agent',
];

$inList = function (array $vals): string {
    return implode(',', array_fill(0, count($vals), '?'));
};

echo "=== Referral backfill" . ($execute ? " (EXECUTE)" : " (dry-run)") . " ===\n";
$failures = 0;

// ── 1. users.referral_code ──────────────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT id, role FROM users
     WHERE (referral_code IS NULL OR referral_code = '') AND role IN (" . $inList($scopeRoles) . ")
     ORDER BY id ASC"
);
$stmt->execute($scopeRoles);
$codeless = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
echo "1. Codeless in-scope users: " . count($codeless) . "\n";

$generated = []; // user_id => code (for dry-run simulation in later steps)
foreach ($codeless as $u) {
    $uid = (int)$u['id'];
    $code = null;
    for ($attempt = 0; $attempt < 6 && $code === null; $attempt++) {
        $candidate = 'APS' . str_pad((string)$uid, 5, '0', STR_PAD_LEFT);
        if ($attempt > 0) {
            $candidate .= (string)random_int(10, 99);
        }
        $taken = 0;
        foreach (['users', 'mlm_profiles', 'associate_profiles'] as $tbl) {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM {$tbl} WHERE referral_code = ?");
            $chk->execute([$candidate]);
            $taken += (int)$chk->fetchColumn();
        }
        if ($taken === 0) {
            $code = $candidate;
        }
    }
    if ($code === null) {
        echo "   !! could not generate unique code for user {$uid}\n";
        $failures++;
        continue;
    }
    $generated[$uid] = $code;
    if ($execute) {
        try {
            $pdo->prepare("UPDATE users SET referral_code = ? WHERE id = ? AND (referral_code IS NULL OR referral_code = '')")
                ->execute([$code, $uid]);
        } catch (\Throwable $e) {
            echo "   !! update failed for user {$uid}: " . $e->getMessage() . "\n";
            $failures++;
        }
    }
}
if (!$execute && count($generated) > 0) {
    echo "   examples: ";
    $shown = 0;
    foreach ($generated as $uid => $code) {
        if ($shown++ >= 5) break;
        echo "{$uid}->{$code} ";
    }
    echo "\n";
}
echo "   codes " . ($execute ? "written" : "would be written") . ": " . count($generated) . "\n";

// ── 2. associate_profiles.referral_code sync ────────────────────────────
$syncCount = $pdo->query(
    "SELECT COUNT(*) FROM associate_profiles ap
     JOIN users u ON u.id = ap.user_id
     WHERE (ap.referral_code IS NULL OR ap.referral_code = '')
       AND u.referral_code IS NOT NULL AND u.referral_code <> ''"
)->fetchColumn();
echo "2. associate_profiles rows to sync: {$syncCount}\n";
if ($execute && (int)$syncCount > 0) {
    $pdo->exec(
        "UPDATE associate_profiles ap
         JOIN users u ON u.id = ap.user_id
         SET ap.referral_code = u.referral_code
         WHERE (ap.referral_code IS NULL OR ap.referral_code = '')
           AND u.referral_code IS NOT NULL AND u.referral_code <> ''"
    );
}

// ── 3. mlm_profiles for MLM roles ───────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT u.id, u.role, u.tenant_id, u.referral_code, u.referred_by
     FROM users u
     LEFT JOIN mlm_profiles mp ON mp.user_id = u.id
     WHERE mp.id IS NULL AND u.role IN (" . $inList($mlmRoles) . ")
     ORDER BY u.id ASC"
);
$stmt->execute($mlmRoles);
$missingProfiles = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
echo "3. MLM-role users missing mlm_profiles: " . count($missingProfiles) . "\n";
foreach ($missingProfiles as $u) {
    $uid = (int)$u['id'];
    $code = trim((string)($u['referral_code'] ?? '')) ?: ($generated[$uid] ?? null);
    if (!$code) {
        continue; // no code available (generation failed above) - skip
    }
    if ($execute) {
        try {
            $pdo->prepare(
                "INSERT INTO mlm_profiles (tenant_id, user_id, referral_code, sponsor_user_id, sponsor_code, user_type, current_level, total_team_size, direct_referrals, total_commission, pending_commission, lifetime_sales, verification_status, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, NULL, ?, 'associate', 0, 0, 0.00, 0.00, 0.00, 'pending', 'active', NOW(), NOW())"
            )->execute([
                (int)($u['tenant_id'] ?: 1),
                $uid,
                $code,
                $u['referred_by'] !== null ? (int)$u['referred_by'] : null,
                $userTypeMap[$u['role']] ?? 'associate',
            ]);
        } catch (\Throwable $e) {
            echo "   !! mlm_profiles insert failed for user {$uid}: " . $e->getMessage() . "\n";
            $failures++;
        }
    }
}

// ── 4. mlm_referrals from referred_by ───────────────────────────────────
$refRows = $pdo->query(
    "SELECT u.id AS referred_id, u.referred_by AS referrer_id, u.role, u.tenant_id
     FROM users u
     WHERE u.referred_by IS NOT NULL AND u.referred_by > 0
       AND NOT EXISTS (SELECT 1 FROM mlm_referrals r WHERE r.referred_user_id = u.id AND r.referrer_user_id = u.referred_by)
     ORDER BY u.id ASC"
)->fetchAll(PDO::FETCH_ASSOC) ?: [];
echo "4. mlm_referrals rows to insert: " . count($refRows) . "\n";
foreach ($refRows as $r) {
    if ($execute) {
        try {
            $pdo->prepare("INSERT INTO mlm_referrals (referrer_user_id, referred_user_id, referral_type, channel, tenant_id, created_at) VALUES (?, ?, ?, 'direct_link', ?, NOW())")
                ->execute([(int)$r['referrer_id'], (int)$r['referred_id'], (string)$r['role'], (int)($r['tenant_id'] ?: 1)]);
        } catch (\Throwable $e) {
            echo "   !! mlm_referrals insert failed for referred {$r['referred_id']}: " . $e->getMessage() . "\n";
            $failures++;
        }
    }
}

// ── 5. Network trees (chronological, mirrors createNetworkTreeEntry) ───
$stmt = $pdo->prepare(
    "SELECT u.id, u.role, u.tenant_id, u.referred_by, u.created_at
     FROM users u
     LEFT JOIN mlm_network_tree t ON t.associate_id = u.id
     WHERE t.id IS NULL AND u.role IN (" . $inList($mlmRoles) . ")
     ORDER BY u.created_at ASC, u.id ASC"
);
$stmt->execute($mlmRoles);
$missingTrees = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
echo "5. MLM users missing network tree rows: " . count($missingTrees) . "\n";

$treeInsert = function (array $u) use ($pdo): void {
    $uid = (int)$u['id'];
    $sponsorId = $u['referred_by'] !== null ? (int)$u['referred_by'] : null;
    $rootId = $uid;
    $parentId = null;
    $level = 1;
    $position = 'left';
    if ($sponsorId) {
        $st = $pdo->prepare("SELECT root_id, level FROM network_tree WHERE associate_id = ? LIMIT 1");
        $st->execute([$sponsorId]);
        $sponsorTree = $st->fetch(PDO::FETCH_ASSOC);
        if ($sponsorTree) {
            $rootId = (int)$sponsorTree['root_id'];
            $parentId = $sponsorId;
            $level = (int)$sponsorTree['level'] + 1;
            $lc = $pdo->prepare("SELECT COUNT(*) FROM network_tree WHERE parent_id = ? AND position = 'left'");
            $lc->execute([$sponsorId]);
            $leftCount = (int)$lc->fetchColumn();
            $rc = $pdo->prepare("SELECT COUNT(*) FROM network_tree WHERE parent_id = ? AND position = 'right'");
            $rc->execute([$sponsorId]);
            $rightCount = (int)$rc->fetchColumn();
            $position = $leftCount <= $rightCount ? 'left' : 'right';
        }
    }
    $pdo->prepare("INSERT INTO network_tree (associate_id, root_id, parent_id, level, position, total_left_count, total_right_count, total_left_bv, total_right_bv, personal_bv, is_active, joined_at, updated_at) VALUES (?, ?, ?, ?, ?, 0, 0, 0.00, 0.00, 0.00, 1, NOW(), NOW())")
        ->execute([$uid, $rootId, $parentId, $level, $position]);
    $pdo->prepare("INSERT INTO mlm_network_tree (tenant_id, associate_id, sponsor_id, parent_id, level) VALUES (?, ?, ?, ?, ?)")
        ->execute([(int)($u['tenant_id'] ?: 1), $uid, $sponsorId, $parentId ?? 1, $level]);
};
foreach ($missingTrees as $u) {
    if ($execute) {
        try {
            $treeInsert($u);
        } catch (\Throwable $e) {
            echo "   !! tree insert failed for user {$u['id']}: " . $e->getMessage() . "\n";
            $failures++;
        }
    }
}

// ── 6. Sponsor counters recompute ───────────────────────────────────────
$sponsorIds = [];
foreach ($refRows as $r) {
    $sponsorIds[(int)$r['referrer_id']] = true;
}
foreach ($missingTrees as $u) {
    if (!empty($u['referred_by'])) {
        $sponsorIds[(int)$u['referred_by']] = true;
    }
}
echo "6. Sponsor counters to recompute: " . count($sponsorIds) . "\n";
if ($execute) {
    foreach (array_keys($sponsorIds) as $sid) {
        try {
            $c1 = $pdo->prepare("SELECT COUNT(*) FROM mlm_referrals WHERE referrer_user_id = ?");
            $c1->execute([$sid]);
            $directs = (int)$c1->fetchColumn();
            $c2 = $pdo->prepare("SELECT COUNT(*) FROM mlm_network_tree WHERE parent_id = ?");
            $c2->execute([$sid]);
            $team = (int)$c2->fetchColumn();
            $pdo->prepare("UPDATE mlm_profiles SET direct_referrals = ?, total_team_size = ?, updated_at = NOW() WHERE user_id = ?")
                ->execute([$directs, $team, $sid]);
        } catch (\Throwable $e) {
            echo "   !! counter recompute failed for sponsor {$sid}: " . $e->getMessage() . "\n";
            $failures++;
        }
    }
}

echo "Failures: {$failures}\n";
echo $execute ? "EXECUTED.\n" : "Dry-run only — nothing written. Re-run with --execute.\n";
