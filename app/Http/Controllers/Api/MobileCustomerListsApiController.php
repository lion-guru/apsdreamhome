<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * Mobile customer lists: property-alert preferences + saved searches.
 *
 * Alerts are stored as one property_alerts row per user
 * (alert_type='preferences', criteria=JSON payload) — the mobile page
 * edits a single preference set, not a list of alert rules.
 * Saved searches mirror the web saved_searches rows (own rows only).
 * Identity always comes from the verified Bearer token.
 */
class MobileCustomerListsApiController extends BaseController
{
    use TenantAwareTrait;

    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    private function authUserId(): int
    {
        $uid = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$uid) {
            $this->jsonError('Authentication required', 401);
        }
        return $uid;
    }

    private function body(): array
    {
        $json = json_decode((string)(file_get_contents('php://input') ?: ''), true);
        return is_array($json) ? $json : $_POST;
    }

    /** GET /user/alerts — my preference set ({} when none saved yet). */
    public function alertsGet()
    {
        try {
            $uid = $this->authUserId();
            $tid = max(1, $this->tenantId());
            $stmt = $this->db->prepare(
                "SELECT criteria FROM property_alerts
                 WHERE user_id = ? AND tenant_id = ? AND alert_type = 'preferences'
                 ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$uid, $tid]);
            $criteria = $stmt->fetchColumn();
            $data = [];
            if (is_string($criteria) && $criteria !== '') {
                $decoded = json_decode($criteria, true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
            $this->jsonSuccess($data);
        } catch (\Throwable $e) {
            error_log('MobileCustomerListsApiController::alertsGet: ' . $e->getMessage());
            $this->jsonError('Failed to load alert preferences', 500);
        }
    }

    /** POST /user/alerts — create my preference set. */
    public function alertsCreate()
    {
        try {
            $uid = $this->authUserId();
            $tid = max(1, $this->tenantId());
            $payload = $this->body();
            // Replace any existing preference row (one set per user).
            $del = $this->db->prepare(
                "DELETE FROM property_alerts WHERE user_id = ? AND tenant_id = ? AND alert_type = 'preferences'"
            );
            $del->execute([$uid, $tid]);
            $ins = $this->db->prepare(
                "INSERT INTO property_alerts (user_id, alert_type, criteria, is_active, tenant_id)
                 VALUES (?, 'preferences', ?, 1, ?)"
            );
            $ins->execute([$uid, json_encode($payload), $tid]);
            $this->jsonSuccess(
                ['id' => (int) $this->db->lastInsertId()],
                'Alert preferences saved'
            );
        } catch (\Throwable $e) {
            error_log('MobileCustomerListsApiController::alertsCreate: ' . $e->getMessage());
            $this->jsonError('Failed to save alert preferences', 500);
        }
    }

    /** PUT /user/alerts/{id} — update my preference row by id. */
    public function alertsUpdate($id)
    {
        try {
            $uid = $this->authUserId();
            $tid = max(1, $this->tenantId());
            $id = (int) $id;
            $payload = $this->body();
            $upd = $this->db->prepare(
                "UPDATE property_alerts SET criteria = ?
                 WHERE id = ? AND user_id = ? AND tenant_id = ? AND alert_type = 'preferences'"
            );
            $upd->execute([json_encode($payload), $id, $uid, $tid]);
            if ($upd->rowCount() === 0) {
                $this->jsonError('Alert preferences not found', 404);
            }
            $this->jsonSuccess(['id' => $id], 'Alert preferences saved');
        } catch (\Throwable $e) {
            error_log('MobileCustomerListsApiController::alertsUpdate: ' . $e->getMessage());
            $this->jsonError('Failed to save alert preferences', 500);
        }
    }

    /** GET /user/saved-searches — my saved searches (newest first). */
    public function savedSearchesList()
    {
        try {
            $uid = $this->authUserId();
            $tid = max(1, $this->tenantId());
            $stmt = $this->db->prepare(
                "SELECT * FROM saved_searches
                 WHERE user_id = ? AND tenant_id = ?
                 ORDER BY updated_at DESC, id DESC"
            );
            $stmt->execute([$uid, $tid]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $this->jsonSuccess($rows);
        } catch (\Throwable $e) {
            error_log('MobileCustomerListsApiController::savedSearchesList: ' . $e->getMessage());
            $this->jsonError('Failed to load saved searches', 500);
        }
    }

    /** PUT /user/saved-searches/{id} — toggle email alerts on my search. */
    public function savedSearchUpdate($id)
    {
        try {
            $uid = $this->authUserId();
            $tid = max(1, $this->tenantId());
            $id = (int) $id;
            $payload = $this->body();
            if (!array_key_exists('email_alerts', $payload)) {
                $this->jsonError('Nothing to update', 400);
            }
            $upd = $this->db->prepare(
                "UPDATE saved_searches SET email_alerts = ?, updated_at = NOW()
                 WHERE id = ? AND user_id = ? AND tenant_id = ?"
            );
            $upd->execute([!empty($payload['email_alerts']) ? 1 : 0, $id, $uid, $tid]);
            if ($upd->rowCount() === 0) {
                $this->jsonError('Saved search not found', 404);
            }
            $this->jsonSuccess(['id' => $id], 'Saved search updated');
        } catch (\Throwable $e) {
            error_log('MobileCustomerListsApiController::savedSearchUpdate: ' . $e->getMessage());
            $this->jsonError('Failed to update saved search', 500);
        }
    }

    /** DELETE /user/saved-searches/{id} — remove my saved search. */
    public function savedSearchDelete($id)
    {
        try {
            $uid = $this->authUserId();
            $tid = max(1, $this->tenantId());
            $id = (int) $id;
            $del = $this->db->prepare(
                "DELETE FROM saved_searches WHERE id = ? AND user_id = ? AND tenant_id = ?"
            );
            $del->execute([$id, $uid, $tid]);
            if ($del->rowCount() === 0) {
                $this->jsonError('Saved search not found', 404);
            }
            $this->jsonSuccess(['id' => $id], 'Search deleted');
        } catch (\Throwable $e) {
            error_log('MobileCustomerListsApiController::savedSearchDelete: ' . $e->getMessage());
            $this->jsonError('Failed to delete saved search', 500);
        }
    }
}
