<?php

namespace App\Services;

use PDO;
use Throwable;

/**
 * SponsorChangeService — reasoned, admin-approved sponsor (upline) transfers.
 *
 * Why this exists (real-life failure modes it prevents):
 *  - Wrong-code joins: a typo'd sponsor code at registration is correctable
 *    through the 'wrong_code_at_registration' category.
 *  - Mentor churn: mentor left the company / is inactive / gives no support —
 *    the member can move, but the company sees the reason before it happens.
 *  - Poaching / team theft: an outsider instigating a switch gets no silent
 *    path. Every request needs a category + a written reason, is reviewed by
 *    an admin who sees the requester's subtree size, and rapid re-switching
 *    is blocked by cooldowns (30d after rejection, 90d after an approved
 *    change). One pending request per user, no self-switching ever.
 *  - Cycle attacks: switching under one's own descendant is rejected.
 *
 * Execution (on approval, single transaction):
 *  users.referred_by, mlm_profiles.sponsor_user_id (+ sponsor_code),
 *  associate_profiles.sponsor_id, associates.sponsor_id,
 *  mlm_referrals direct row, mlm_network_tree parent/level for the whole
 *  subtree, legacy network_tree parent/root/level, and mlm_profiles
 *  counters for the from/to sponsors. The request row is the audit trail.
 *
 * MLM-role policy (owner directive, registration side): a signup without a
 * sponsor code attaches to the company root (APS0001) and activates at
 * once; this service is the ONLY way to change sponsor afterwards.
 */
class SponsorChangeService
{
    /** Categories a requester may pick. Keys are stored; labels are UI copy. */
    public const CATEGORIES = [
        'wrong_code_at_registration' => 'Galat code lag gaya tha (registration correction)',
        'mentor_left_company'        => 'Sponsor company chhod chuka hai',
        'mentor_inactive_no_support' => 'Sponsor inactive hai / support nahi milta',
        'mentor_unavailable'         => 'Sponsor lambe samay se unavailable hai',
        'project_city_change'        => 'Kaam ka project / sheher badal gaya',
        'company_reassignment'       => 'Company / admin ne reassignment kiya',
        'other'                      => 'Other (reason me detail likhein)',
    ];

    /** Roles whose sponsor may be changed / who may sponsor others (MLM family). */
    public const MLM_ROLES = ['associate', 'agent', 'senior_associate', 'senior_agent', 'associate_team_lead'];

    private const MIN_REASON_CHARS = 20;
    private const REJECT_COOLDOWN_DAYS = 30;
    private const APPROVED_GAP_DAYS = 90;
    private const MIN_ACCOUNT_AGE_DAYS = 7;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    /**
     * Current sponsor snapshot for the mobile "Change Sponsor" page.
     * Returns the error shape when the user row is missing.
     */
    public function currentSponsor(int $userId): array
    {
        $user = $this->fetchUser($userId);
        if (!$user) {
            return $this->err('User record not found', 404);
        }

        $sponsor = null;
        $sponsorId = (int)($user['referred_by'] ?: 0);
        if ($sponsorId > 0) {
            $row = $this->fetchUser($sponsorId);
            if ($row) {
                $sponsor = [
                    'id'             => (int)$row['id'],
                    'name'           => (string)($row['name'] ?? ''),
                    'code'           => (string)($row['referral_code'] ?? ''),
                    'role'           => (string)($row['role'] ?? ''),
                    'status'         => (string)($row['status'] ?? ''),
                    'is_company_root' => (($row['referral_code'] ?? '') === 'APS0001'
                        || (($row['email'] ?? '') === 'company@apsdreamhome.com')),
                ];
            }
        }

        $pending = null;
        $stmt = $this->pdo->prepare(
            "SELECT * FROM sponsor_change_requests WHERE user_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $pending = $this->present($row);
        }

        return $this->ok([
            'user_id'          => $userId,
            'role'             => (string)($user['role'] ?? ''),
            'current_sponsor'  => $sponsor,
            'pending_request'  => $pending,
            'category_options' => self::CATEGORIES,
            'min_reason_chars' => self::MIN_REASON_CHARS,
        ]);
    }

    public function myRequests(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM sponsor_change_requests WHERE user_id = ? ORDER BY id DESC LIMIT 50"
        );
        $stmt->execute([$userId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $out[] = $this->present($row);
        }
        return $this->ok($out);
    }

    public function adminList(string $status = 'pending', int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $where = '';
        $params = [];
        if ($status !== '' && $status !== 'all') {
            $where = 'WHERE r.status = ?';
            $params[] = $status;
        }
        $order = $status === 'pending' ? 'r.created_at ASC' : 'r.created_at DESC';
        $stmt = $this->pdo->prepare(
            "SELECT r.*, u.name AS requester_name, u.phone AS requester_phone, u.role AS requester_role,
                    f.name AS from_sponsor_name, t.name AS to_sponsor_name
             FROM sponsor_change_requests r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN users f ON f.id = r.from_sponsor_id
             JOIN users t ON t.id = r.to_sponsor_id
             {$where}
             ORDER BY {$order}
             LIMIT {$limit}"
        );
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $item = $this->present($row);
            $item['requester_name'] = (string)($row['requester_name'] ?? '');
            $item['requester_phone'] = (string)($row['requester_phone'] ?? '');
            $item['requester_role'] = (string)($row['requester_role'] ?? '');
            $item['from_sponsor_name'] = $row['from_sponsor_name'] !== null ? (string)$row['from_sponsor_name'] : null;
            $item['to_sponsor_name'] = (string)($row['to_sponsor_name'] ?? '');
            // Desk context: how much team moves if this is approved.
            $item['subtree_size'] = $this->subtreeMlmCount((int)$row['user_id']);
            $out[] = $item;
        }
        return $this->ok($out);
    }

    // ------------------------------------------------------------------
    // Submit / cancel (requester side)
    // ------------------------------------------------------------------

    public function submit(int $userId, string $sponsorCode, string $category, string $reason): array
    {
        $user = $this->fetchUser($userId);
        if (!$user) {
            return $this->err('User record not found', 404);
        }
        if (!in_array((string)($user['role'] ?? ''), self::MLM_ROLES, true)) {
            return $this->err('Sponsor change is available for associate/agent accounts only', 403);
        }

        $code = strtoupper(trim($sponsorCode));
        $category = trim($category);
        $reason = trim($reason);

        if ($code === '') {
            return $this->err('New sponsor code is required', 422);
        }
        if (!isset(self::CATEGORIES[$category])) {
            return $this->err('Invalid category', 422);
        }
        if ($this->len($reason) < self::MIN_REASON_CHARS) {
            return $this->err('Reason must be at least ' . self::MIN_REASON_CHARS . ' characters — clearly likhein ki sponsor kyun badalna hai', 422);
        }

        // Target sponsor must exist, be active, and actually hold a code.
        $stmt = $this->pdo->prepare(
            "SELECT id, name, role, status, referral_code FROM users WHERE referral_code = ? LIMIT 1"
        );
        $stmt->execute([$code]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$target) {
            return $this->err('Invalid sponsor code — koi user is code ke saath nahi mila', 422);
        }
        if ((string)($target['status'] ?? '') !== 'active') {
            return $this->err('This sponsor account is not active', 422);
        }
        $targetId = (int)$target['id'];
        if ($targetId === $userId) {
            return $this->err('You cannot sponsor yourself', 422);
        }
        $targetRole = (string)($target['role'] ?? '');
        if (!in_array($targetRole, self::MLM_ROLES, true) && !in_array($targetRole, ['admin', 'super_admin'], true)) {
            return $this->err('This code cannot be used as an MLM sponsor', 422);
        }

        $currentSponsorId = (int)($user['referred_by'] ?: 0) ?: null;
        if ($currentSponsorId !== null && $targetId === $currentSponsorId) {
            return $this->err('This is already your sponsor', 422);
        }

        if ($this->wouldCreateCycle($userId, $targetId)) {
            return $this->err('This sponsor is inside your own team — cycle banega, change allowed nahi hai', 422);
        }

        // One pending request at a time.
        $stmt = $this->pdo->prepare(
            "SELECT id FROM sponsor_change_requests WHERE user_id = ? AND status = 'pending' LIMIT 1"
        );
        $stmt->execute([$userId]);
        if ($stmt->fetchColumn()) {
            return $this->err('Your previous request is still pending — admin decision ke baad hi nayi request daal sakte hain', 409);
        }

        // Cooldowns (anti-poaching / anti-shopping).
        $stmt = $this->pdo->prepare(
            "SELECT status, reviewed_at, executed_at FROM sponsor_change_requests
             WHERE user_id = ? AND status IN ('rejected','approved')
             ORDER BY COALESCE(executed_at, reviewed_at, created_at) DESC LIMIT 1"
        );
        $stmt->execute([$userId]);
        $last = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($last) {
            $when = (string)($last['executed_at'] ?: $last['reviewed_at'] ?: '');
            $days = $last['status'] === 'approved' ? self::APPROVED_GAP_DAYS : self::REJECT_COOLDOWN_DAYS;
            if ($when !== '' && strtotime($when) > time() - ($days * 86400)) {
                $eligible = date('d M Y', strtotime($when) + ($days * 86400));
                return $this->err(
                    $last['status'] === 'approved'
                        ? 'Last sponsor change approved tha. Agli request ' . $eligible . ' ke baad daal sakte hain (90 din gap).'
                        : 'Last request reject hui thi aur review note request history me hai. Nayi request ' . $eligible . ' ke baad daal sakte hain (30 din cooldown).',
                    409
                );
            }
            if ($category === 'wrong_code_at_registration' && $last['status'] === 'approved') {
                return $this->err('Registration correction sirf ek baar hota hai — pehle hi sponsor change ho chuka hai', 422);
            }
        }

        // Brand-new accounts: only the wrong-code correction is immediate;
        // every other move waits a week (stops day-one poaching scripts).
        if ($category !== 'wrong_code_at_registration' && !empty($user['created_at'])) {
            if (strtotime((string)$user['created_at']) > time() - (self::MIN_ACCOUNT_AGE_DAYS * 86400)) {
                return $this->err('Account naya hai. Sponsor change request 7 din baad daal sakte hain — galat code correction turant possible hai.', 422);
            }
        }

        $fromCode = null;
        if ($currentSponsorId !== null) {
            $stmt = $this->pdo->prepare("SELECT referral_code FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$currentSponsorId]);
            $fromCode = ($stmt->fetchColumn() ?: null) ?: null;
        }

        $tenantId = (int)($user['tenant_id'] ?? 1);
        if ($tenantId < 1) {
            $tenantId = 1;
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO sponsor_change_requests
             (tenant_id, user_id, from_sponsor_id, from_sponsor_code, to_sponsor_id, to_sponsor_code, category, reason, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())"
        );
        $stmt->execute([$tenantId, $userId, $currentSponsorId, $fromCode, $targetId, (string)$target['referral_code'], $category, $reason]);
        $id = (int)$this->pdo->lastInsertId();

        error_log("[SponsorChange] request #{$id} submitted user={$userId} from=" . ($currentSponsorId ?: 'null') . " to={$targetId} category={$category}");

        $stmt = $this->pdo->prepare("SELECT * FROM sponsor_change_requests WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $this->ok($this->present($stmt->fetch(PDO::FETCH_ASSOC) ?: []), 'Sponsor change request submitted — admin approval ke baad hi sponsor badlega');
    }

    public function cancel(int $userId, int $requestId): array
    {
        $stmt = $this->pdo->prepare(
            "UPDATE sponsor_change_requests SET status = 'cancelled', updated_at = NOW()
             WHERE id = ? AND user_id = ? AND status = 'pending'"
        );
        $stmt->execute([$requestId, $userId]);
        if ($stmt->rowCount() < 1) {
            return $this->err('Request not found, or it was already decided', 404);
        }
        error_log("[SponsorChange] request #{$requestId} cancelled by user={$userId}");
        return $this->ok(['id' => $requestId], 'Request cancelled');
    }

    // ------------------------------------------------------------------
    // Decide (admin side) — approval executes the transfer atomically
    // ------------------------------------------------------------------

    public function decide(int $adminId, int $requestId, bool $approve, string $note): array
    {
        $note = trim($note);

        if (!$approve) {
            $stmt = $this->pdo->prepare(
                "SELECT user_id, tenant_id, to_sponsor_code FROM sponsor_change_requests WHERE id = ? LIMIT 1"
            );
            $stmt->execute([$requestId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                return $this->err('Request not found or already decided', 404);
            }
            $stmt = $this->pdo->prepare(
                "UPDATE sponsor_change_requests SET status = 'rejected', reviewed_by = ?, review_note = ?, reviewed_at = NOW(), updated_at = NOW()
                 WHERE id = ? AND status = 'pending'"
            );
            $stmt->execute([$adminId, $note !== '' ? $note : null, $requestId]);
            if ($stmt->rowCount() < 1) {
                return $this->err('Request not found or already decided', 404);
            }
            $this->notifyMember(
                (int)$existing['user_id'],
                max(1, (int)($existing['tenant_id'] ?? 1)),
                'Sponsor Change Rejected',
                'Aapki sponsor change request (' . ($existing['to_sponsor_code'] ?? '') . ') reject ho gayi.'
                    . ($note !== '' ? ' Review note: ' . $note . '.' : '')
                    . ' 30 din baad nayi request daal sakte hain.',
                $requestId
            );
            error_log("[SponsorChange] request #{$requestId} REJECTED by admin={$adminId}");
            return $this->ok(['id' => $requestId, 'status' => 'rejected'], 'Request rejected');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM sponsor_change_requests WHERE id = ? AND status = 'pending' FOR UPDATE");
            $stmt->execute([$requestId]);
            $req = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$req) {
                $this->pdo->rollBack();
                return $this->err('Request not found or already decided', 404);
            }

            $userId = (int)$req['user_id'];
            $toId = (int)$req['to_sponsor_id'];

            $user = $this->fetchUser($userId);
            $to = $this->fetchUser($toId);
            if (!$user || !$to) {
                $this->pdo->rollBack();
                return $this->err('Requester or target sponsor no longer exists', 422);
            }
            if ((string)($to['status'] ?? '') !== 'active') {
                $this->pdo->rollBack();
                return $this->err('Target sponsor is no longer active — request execute nahi ho sakta. Reject karke note likhein.', 422);
            }

            $fromId = (int)($user['referred_by'] ?: 0) ?: null;
            if ($fromId !== null && $fromId === $toId) {
                $this->pdo->rollBack();
                return $this->err('User pehle se is sponsor ke under hai', 422);
            }
            if ($this->wouldCreateCycle($userId, $toId)) {
                $this->pdo->rollBack();
                return $this->err('Cycle banega — target sponsor ab requester ki team me hai. Execute nahi kiya.', 422);
            }

            $tenantId = (int)($req['tenant_id'] ?? $user['tenant_id'] ?? 1);
            if ($tenantId < 1) {
                $tenantId = 1;
            }
            $toCode = (string)($to['referral_code'] ?? $req['to_sponsor_code']);
            $fromCode = null;
            if ($fromId !== null) {
                $fromRow = $this->fetchUser($fromId);
                $fromCode = $fromRow ? (string)($fromRow['referral_code'] ?? '') : null;
            }

            // Subtree (descendants) via the canonical mlm tree.
            $descendants = $this->descendantsMlm($userId);
            $subtreeSize = count($descendants) + 1;

            // Level delta in each tree (target/parents may lack rows,
            // e.g. the company root admin has no tree row — delta 0 then).
            $deltaMlm = $this->levelDelta('mlm_network_tree', 'associate_id', $userId, $toId);
            $deltaLegacy = $this->levelDelta('network_tree', 'associate_id', $userId, $toId);

            // users.referred_by — the field every sponsor lookup reads.
            $this->pdo->prepare("UPDATE users SET referred_by = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$toId, $userId]);

            // mlm profile + legacy profile rows (0 rows touched when absent).
            $this->pdo->prepare("UPDATE mlm_profiles SET sponsor_user_id = ?, sponsor_code = ?, updated_at = NOW() WHERE user_id = ?")
                ->execute([$toId, $toCode, $userId]);
            $this->pdo->prepare("UPDATE associate_profiles SET sponsor_id = ? WHERE user_id = ?")
                ->execute([$toId, $userId]);
            $this->pdo->prepare("UPDATE associates SET sponsor_id = ? WHERE user_id = ?")
                ->execute([$toId, $userId]);

            // Direct-referral row: re-point it (insert when a legacy user
            // somehow has none, so counts stay consistent).
            $upd = $this->pdo->prepare("UPDATE mlm_referrals SET referrer_user_id = ? WHERE referred_user_id = ?");
            $upd->execute([$toId, $userId]);
            if ($upd->rowCount() < 1) {
                $this->pdo->prepare(
                    "INSERT INTO mlm_referrals (referrer_user_id, referred_user_id, referral_type, channel, tenant_id, created_at)
                     VALUES (?, ?, 'sponsor_change', 'admin_approved_transfer', ?, NOW())"
                )->execute([$toId, $userId, $tenantId]);
            }

            // mlm_network_tree: reparent the user, shift subtree levels.
            $this->pdo->prepare("UPDATE mlm_network_tree SET sponsor_id = ?, parent_id = ?, level = level + ? WHERE associate_id = ?")
                ->execute([$toId, $toId, $deltaMlm, $userId]);
            if ($deltaMlm !== 0 && $descendants !== []) {
                $ph = implode(',', array_fill(0, count($descendants), '?'));
                $stmt = $this->pdo->prepare("UPDATE mlm_network_tree SET level = level + ? WHERE associate_id IN ({$ph})");
                $stmt->execute(array_merge([$deltaMlm], $descendants));
            }

            // Legacy binary network_tree: reparent + root/level shift.
            $this->pdo->prepare("UPDATE network_tree SET parent_id = ? WHERE associate_id = ?")
                ->execute([$toId, $userId]);
            $legacyRootId = $this->legacyRootIdAfterMove($userId, $toId, $deltaLegacy);
            if ($legacyRootId !== null) {
                $this->pdo->prepare("UPDATE network_tree SET root_id = ? WHERE associate_id = ?")
                    ->execute([$legacyRootId, $userId]);
                if ($descendants !== []) {
                    $legacyDesc = $this->descendantsLegacy($userId);
                    if ($legacyDesc !== []) {
                        $ph = implode(',', array_fill(0, count($legacyDesc), '?'));
                        $stmt = $this->pdo->prepare("UPDATE network_tree SET root_id = ?, level = level + ? WHERE associate_id IN ({$ph})");
                        $stmt->execute(array_merge([$legacyRootId, $deltaLegacy], $legacyDesc));
                    }
                }
            }
            if ($deltaLegacy !== 0) {
                $this->pdo->prepare("UPDATE network_tree SET level = level + ? WHERE associate_id = ?")
                    ->execute([$deltaLegacy, $userId]);
            }

            // Sponsor counters: mirror the registration increments, extended
            // to the whole moved subtree; floored at zero.
            $this->adjustCounters($fromId, -1, -$subtreeSize);
            $this->adjustCounters($toId, 1, $subtreeSize);

            $this->pdo->prepare(
                "UPDATE sponsor_change_requests
                 SET status = 'approved', reviewed_by = ?, review_note = ?, reviewed_at = NOW(), executed_at = NOW(),
                     from_sponsor_id = ?, from_sponsor_code = ?, updated_at = NOW()
                 WHERE id = ?"
            )->execute([$adminId, $note !== '' ? $note : null, $fromId, $fromCode, $requestId]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("[SponsorChange] decide approve #{$requestId} failed: " . $e->getMessage());
            return $this->err('Sponsor change execute nahi hua — ' . $e->getMessage(), 500);
        }

        $this->notifyMember(
            $userId,
            $tenantId,
            'Sponsor Change Approved',
            'Aapka naya sponsor ' . (($to['name'] ?? '') !== '' ? $to['name'] . ' ' : '') . '(' . $toCode . ') hai. '
                . 'Aapki poori team saath move ho gayi hai. Details Change Sponsor page par dekhein.',
            $requestId
        );
        // Outgoing sponsor bhi jaankari rakhe (bina reason leak kiye —
        // member ke shabd purane sponsor tak nahi jaate).
        if ($fromId !== null && $fromId !== $toId) {
            $this->notifyMember(
                $fromId,
                $tenantId,
                'Team Member Sponsor Change',
                (($user['name'] ?? 'Ek member')) . ' ka sponsor badal gaya hai (code ' . ($fromCode ?? '') . ' se ' . $toCode . '). '
                    . 'Ye company record ke liye suchna hai — koi action nahi chahiye. Details admin desk par hain.',
                $requestId
            );
        }
        // Post-commit consistency: legacy binary-tree counts for both
        // ancestor chains + rank re-evaluation for the two sponsors.
        $this->recomputeLegacyCounts($fromId, $toId, $userId);
        try {
            $rankSvc = new \App\Services\RankEvaluationService();
            if ($fromId !== null) {
                $rankSvc->evaluate($fromId);
            }
            $rankSvc->evaluate($toId);
        } catch (Throwable $rankError) {
            error_log('[SponsorChange] rank re-evaluate failed: ' . $rankError->getMessage());
        }
        error_log("[SponsorChange] request #{$requestId} APPROVED+EXECUTED by admin={$adminId} user={$userId} from=" . ($fromId ?: 'null') . " to={$toId} subtree={$subtreeSize}");
        return $this->ok(['id' => $requestId, 'status' => 'approved', 'user_id' => $userId], 'Sponsor change approved and executed');
    }

    /**
     * Admin-initiated transfer (company reassignment): an admin moves a
     * member directly, without waiting for a member request — e.g. when a
     * sponsor has left and the downline needs a new home. Creates the same
     * audit request row (status pending, category company_reassignment)
     * and immediately executes it through decide(), so validation,
     * subtree movement, counters, notifications and audit are identical
     * to the member-request path. The one-pending guard still applies:
     * a member with an open request must be decided through the desk.
     * Member-side cooldowns deliberately do NOT apply (admin decision).
     */
    public function adminTransfer(int $adminId, int $memberId, int $toSponsorId, string $note): array
    {
        $note = trim($note);

        $member = $this->fetchUser($memberId);
        if (!$member) {
            return $this->err('Member not found', 404);
        }
        if (!in_array((string)($member['role'] ?? ''), self::MLM_ROLES, true)) {
            return $this->err('Sirf associate/agent members ka sponsor badal sakta hai', 422);
        }
        if ((string)($member['status'] ?? '') !== 'active') {
            return $this->err('Member account active nahi hai — pehle account status dekhein', 422);
        }

        $to = $this->fetchUser($toSponsorId);
        if (!$to) {
            return $this->err('Target sponsor not found', 404);
        }
        if ((string)($to['status'] ?? '') !== 'active') {
            return $this->err('Target sponsor account active nahi hai', 422);
        }
        if ($toSponsorId === $memberId) {
            return $this->err('Member khud apna sponsor nahi ban sakta', 422);
        }
        $toRole = (string)($to['role'] ?? '');
        if (!in_array($toRole, self::MLM_ROLES, true) && !in_array($toRole, ['admin', 'super_admin'], true)) {
            return $this->err('Ye user MLM sponsor nahi ban sakta', 422);
        }

        $fromId = (int)($member['referred_by'] ?: 0) ?: null;
        if ($fromId !== null && $fromId === $toSponsorId) {
            return $this->err('Member pehle se is sponsor ke under hai', 422);
        }
        if ($this->wouldCreateCycle($memberId, $toSponsorId)) {
            return $this->err('Cycle banega — target sponsor member ki apni team me hai', 422);
        }

        $stmt = $this->pdo->prepare(
            "SELECT id FROM sponsor_change_requests WHERE user_id = ? AND status = 'pending' LIMIT 1"
        );
        $stmt->execute([$memberId]);
        if ($stmt->fetchColumn()) {
            return $this->err('Member ki ek request pehle se pending hai — use desk se decide karein, phir transfer karein', 409);
        }

        $fromCode = null;
        if ($fromId !== null) {
            $fromCode = (string)($this->fetchUser($fromId)['referral_code'] ?? '') ?: null;
        }
        $tenantId = max(1, (int)($member['tenant_id'] ?? 1));
        $reason = $note !== '' ? $note : 'Company/admin reassignment (admin desk se transfer)';

        $stmt = $this->pdo->prepare(
            "INSERT INTO sponsor_change_requests
             (tenant_id, user_id, from_sponsor_id, from_sponsor_code, to_sponsor_id, to_sponsor_code, category, reason, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 'company_reassignment', ?, 'pending', NOW())"
        );
        $stmt->execute([$tenantId, $memberId, $fromId, $fromCode, $toSponsorId, (string)($to['referral_code'] ?? ''), $reason]);
        $requestId = (int)$this->pdo->lastInsertId();

        error_log("[SponsorChange] admin-transfer request #{$requestId} created by admin={$adminId} member={$memberId} to={$toSponsorId}");

        $result = $this->decide($adminId, $requestId, true, $note !== '' ? $note : 'Company/admin reassignment');
        if (!empty($result['ok'])) {
            $result['data']['request_id'] = $requestId;
            $result['message'] = 'Admin transfer executed';
        } else {
            $result['request_id'] = $requestId;
        }
        return $result;
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /**
     * Best-effort decision notification to the member. The decision itself
     * is authoritative (already committed) — a notification failure is
     * logged, never rolled back over.
     */
    private function notifyMember(int $userId, int $tenantId, string $title, string $message, int $requestId): void
    {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, action_url, tenant_id, created_at)
                 VALUES (?, 'sponsor_change', ?, ?, ?, 'sponsor_change_request', '/change-sponsor', ?, NOW())"
            );
            $stmt->execute([$userId, $title, $message, $requestId, max(1, $tenantId)]);
        } catch (Throwable $e) {
            error_log("[SponsorChange] notify failed for user={$userId} request=#{$requestId}: " . $e->getMessage());
        }
    }

    private function fetchUser(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, name, email, phone, role, status, referral_code, referred_by, tenant_id, created_at FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * True when making $potentialSponsorId the sponsor of $userId would put
     * an ancestor inside its own subtree. Walks both referral chains:
     * users.referred_by and mlm_network_tree.parent_id (data can diverge
     * on legacy rows; either hit means cycle).
     */
    private function wouldCreateCycle(int $userId, int $potentialSponsorId): bool
    {
        if ($userId === $potentialSponsorId) {
            return true;
        }

        // referred_by chain
        $current = $potentialSponsorId;
        $visited = [];
        for ($i = 0; $i < 100; $i++) {
            if (in_array($current, $visited, true)) {
                break;
            }
            $visited[] = $current;
            $stmt = $this->pdo->prepare("SELECT referred_by FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$current]);
            $parent = $stmt->fetchColumn();
            if (!$parent) {
                break;
            }
            if ((int)$parent === $userId) {
                return true;
            }
            $current = (int)$parent;
        }

        // mlm tree parent chain
        $current = $potentialSponsorId;
        $visited = [];
        for ($i = 0; $i < 100; $i++) {
            if (in_array($current, $visited, true)) {
                break;
            }
            $visited[] = $current;
            $stmt = $this->pdo->prepare("SELECT parent_id FROM mlm_network_tree WHERE associate_id = ? LIMIT 1");
            $stmt->execute([$current]);
            $parent = $stmt->fetchColumn();
            if (!$parent) {
                break;
            }
            if ((int)$parent === $userId) {
                return true;
            }
            $current = (int)$parent;
        }

        return false;
    }

    /** Descendant user ids (excluding $userId) in the mlm tree, BFS. */
    private function descendantsMlm(int $userId): array
    {
        return $this->descendants('mlm_network_tree', $userId);
    }

    private function descendantsLegacy(int $userId): array
    {
        return $this->descendants('network_tree', $userId);
    }

    /**
     * Recompute legacy binary-tree left/right counts+BV for every ancestor
     * of the outgoing and incoming sponsor chains after a move. The moved
     * user's own subtree is unchanged, so it is excluded. Best-effort per
     * node: counts are display/qualification data, never money movement.
     */
    private function recomputeLegacyCounts(?int $fromId, int $toId, int $userId): void
    {
        try {
            $ancestors = [];
            foreach ([$fromId, $toId] as $start) {
                $cur = $start;
                $guard = 0;
                while ($cur !== null && $cur > 0 && $guard++ < 100 && !isset($ancestors[$cur])) {
                    $ancestors[(int)$cur] = true;
                    $stmt = $this->pdo->prepare("SELECT parent_id FROM network_tree WHERE associate_id = ? LIMIT 1");
                    $stmt->execute([$cur]);
                    $parent = $stmt->fetchColumn();
                    $cur = $parent ? (int)$parent : null;
                }
            }
            unset($ancestors[$userId]);
            foreach (array_keys($ancestors) as $aid) {
                try {
                    $this->recomputeLegacyNodeCounts((int)$aid);
                } catch (Throwable $nodeError) {
                    error_log("[SponsorChange] legacy count recompute failed node={$aid}: " . $nodeError->getMessage());
                }
            }
        } catch (Throwable $e) {
            error_log('[SponsorChange] legacy counts recompute failed: ' . $e->getMessage());
        }
    }

    private function recomputeLegacyNodeCounts(int $aid): void
    {
        $stmt = $this->pdo->prepare("SELECT associate_id, position FROM network_tree WHERE parent_id = ?");
        $stmt->execute([$aid]);
        $children = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $leftCount = 0;
        $rightCount = 0;
        $leftBv = 0.0;
        $rightBv = 0.0;
        foreach ($children as $child) {
            $childId = (int)$child['associate_id'];
            $subtree = array_merge([$childId], $this->descendantsLegacy($childId));
            $ph = implode(',', array_fill(0, count($subtree), '?'));
            $bvStmt = $this->pdo->prepare("SELECT COALESCE(SUM(personal_bv), 0) FROM network_tree WHERE associate_id IN ({$ph})");
            $bvStmt->execute($subtree);
            $bv = (float)$bvStmt->fetchColumn();
            if (($child['position'] ?? '') === 'right') {
                $rightCount += count($subtree);
                $rightBv += $bv;
            } else {
                $leftCount += count($subtree);
                $leftBv += $bv;
            }
        }

        $this->pdo->prepare(
            "UPDATE network_tree SET total_left_count = ?, total_right_count = ?, total_left_bv = ?, total_right_bv = ? WHERE associate_id = ?"
        )->execute([$leftCount, $rightCount, $leftBv, $rightBv, $aid]);
    }

    private function descendants(string $table, int $userId): array
    {
        $found = [];
        $visited = [$userId => true];
        $queue = [$userId];
        $stmt = $this->pdo->prepare("SELECT associate_id FROM {$table} WHERE parent_id = ?");
        while ($queue !== []) {
            $parent = array_shift($queue);
            $stmt->execute([$parent]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: [] as $child) {
                $child = (int)$child;
                if ($child <= 0 || isset($visited[$child])) {
                    continue;
                }
                $visited[$child] = true;
                $found[] = $child;
                $queue[] = $child;
            }
        }
        return $found;
    }

    private function subtreeMlmCount(int $userId): int
    {
        return count($this->descendantsMlm($userId)) + 1;
    }

    /** Level shift if the user moves under $toId in the given tree; 0 when either row is missing. */
    private function levelDelta(string $table, string $keyCol, int $userId, int $toId): int
    {
        $stmt = $this->pdo->prepare("SELECT level FROM {$table} WHERE {$keyCol} = ? LIMIT 1");
        $stmt->execute([$userId]);
        $userLevel = $stmt->fetchColumn();
        if ($userLevel === false || $userLevel === null) {
            return 0;
        }
        $stmt->execute([$toId]);
        $toLevel = $stmt->fetchColumn();
        if ($toLevel === false || $toLevel === null) {
            return 0;
        }
        return ((int)$toLevel + 1) - (int)$userLevel;
    }

    /** Legacy tree root the moved subtree belongs to after the move (target's root when present). */
    private function legacyRootIdAfterMove(int $userId, int $toId, int $delta): ?int
    {
        $stmt = $this->pdo->prepare("SELECT root_id FROM network_tree WHERE associate_id = ? LIMIT 1");
        $stmt->execute([$toId]);
        $toRoot = $stmt->fetchColumn();
        if ($toRoot !== false && $toRoot !== null) {
            return (int)$toRoot;
        }
        $stmt->execute([$userId]);
        $ownRoot = $stmt->fetchColumn();
        return ($ownRoot !== false && $ownRoot !== null) ? (int)$ownRoot : null;
    }

    private function adjustCounters(?int $sponsorId, int $directDelta, int $teamDelta): void
    {
        if ($sponsorId === null || $sponsorId <= 0) {
            return;
        }
        if ($directDelta === 0 && $teamDelta === 0) {
            return;
        }
        $this->pdo->prepare(
            "UPDATE mlm_profiles
             SET direct_referrals = GREATEST(direct_referrals + ?, 0),
                 total_team_size = GREATEST(total_team_size + ?, 0),
                 updated_at = NOW()
             WHERE user_id = ?"
        )->execute([$directDelta, $teamDelta, $sponsorId]);
    }

    private function present(array $row): array
    {
        return [
            'id'                => (int)($row['id'] ?? 0),
            'user_id'           => (int)($row['user_id'] ?? 0),
            'from_sponsor_id'   => !empty($row['from_sponsor_id']) ? (int)$row['from_sponsor_id'] : null,
            'from_sponsor_code' => $row['from_sponsor_code'] ?? null,
            'to_sponsor_id'     => (int)($row['to_sponsor_id'] ?? 0),
            'to_sponsor_code'   => (string)($row['to_sponsor_code'] ?? ''),
            'category'          => (string)($row['category'] ?? ''),
            'category_label'    => self::CATEGORIES[(string)($row['category'] ?? '')] ?? (string)($row['category'] ?? ''),
            'reason'            => (string)($row['reason'] ?? ''),
            'status'            => (string)($row['status'] ?? ''),
            'reviewed_by'       => !empty($row['reviewed_by']) ? (int)$row['reviewed_by'] : null,
            'review_note'       => $row['review_note'] ?? null,
            'reviewed_at'       => $row['reviewed_at'] ?? null,
            'executed_at'       => $row['executed_at'] ?? null,
            'created_at'        => $row['created_at'] ?? null,
        ];
    }

    private function len(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    }

    private function ok($data, string $message = 'Success'): array
    {
        return ['ok' => true, 'data' => $data, 'message' => $message, 'code' => 200];
    }

    private function err(string $error, int $code): array
    {
        return ['ok' => false, 'error' => $error, 'code' => $code];
    }
}
