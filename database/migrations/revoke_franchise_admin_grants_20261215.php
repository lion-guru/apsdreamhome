<?php
/**
 * Migration: revoke franchise_owner's broad admin-panel menu grants.
 * Date: 2026-12-15. Owner-ordered ("apne hisab se dekh lo aur fix karo").
 *
 * Audit evidence (2026-12-14): franchise_owner held 164 can_view grants —
 * more than finance_director (90) or accountant (69) — including
 * disbursement queue, payouts, MLM withdrawals/clawbacks, users,
 * site-settings and WhatsApp config surfaces. Franchise partners work
 * through the scoped /franchise/* portal (own guards, users.franchise_id
 * scoping); they need zero /admin/* grants. Landing after revoke:
 * requireAdmin denies -> /admin/dashboard -> RoleBasedDashboard ->
 * /franchise/dashboard (no loop; verified by live probe).
 *
 * Idempotent: DELETE is guarded by role; a re-run deletes 0 rows.
 * Reversible: re-seed grants via Admin → Menu Permissions UI if ever needed.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$before = (int)$pdo->query("SELECT COUNT(*) FROM admin_role_menu_permissions WHERE role = 'franchise_owner'")->fetchColumn();
echo "franchise_owner grants before: {$before}\n";

$stmt = $pdo->prepare("DELETE FROM admin_role_menu_permissions WHERE role = 'franchise_owner'");
$stmt->execute();
$deleted = $stmt->rowCount();
echo "deleted: {$deleted}\n";

$after = (int)$pdo->query("SELECT COUNT(*) FROM admin_role_menu_permissions WHERE role = 'franchise_owner'")->fetchColumn();
echo "franchise_owner grants after: {$after}\n";
echo "Revoke franchise admin grants completed.\n";
