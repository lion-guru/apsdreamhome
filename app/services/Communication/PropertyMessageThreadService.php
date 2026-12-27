<?php

namespace App\Services\Communication;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;

/**
 * Shared buyer-seller thread logic for property_messages.
 *
 * One implementation serves the customer portal and the associate portal
 * (both use users.id as the actor). Every query is tenant-scoped when the
 * active tenant is not the default tenant, matching
 * TenantAwareTrait::tenantWhere().
 */
class PropertyMessageThreadService
{
    private Database $db;
    private int $tenantId;

    public function __construct(?Database $db = null, ?int $tenantId = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->tenantId = $tenantId ?? (class_exists(TenantContext::class) ? TenantContext::getId() : 1);
    }

    public function getTenantId(): int
    {
        return $this->tenantId;
    }

    /**
     * Tenant filter for a table alias: [' AND alias.tenant_id = ?', [tid]] or ['', []].
     *
     * @return array{0: string, 1: array<int, int>}
     */
    private function tenantClause(string $alias): array
    {
        if ($this->tenantId <= 1) {
            return ['', []];
        }
        return [" AND {$alias}.tenant_id = ?", [$this->tenantId]];
    }

    /**
     * Threads for the inbox: inquiries I sent + inquiries on my listings.
     *
     * @return array{sent: array<int, array<string, mixed>>, received: array<int, array<string, mixed>>}
     */
    public function listThreads(int $userId): array
    {
        $sent = [];
        $received = [];

        [$pmTenantSql, $pmTenantParams] = $this->tenantClause('pm');
        [$piTenantSql, $piTenantParams] = $this->tenantClause('pi');
        [$upTenantSql, $upTenantParams] = $this->tenantClause('up');

        try {
            $params = array_merge(
                [$userId],
                $pmTenantParams,
                [$userId, $userId],
                $pmTenantParams,
                [$userId],
                $piTenantParams
            );
            $sent = $this->db->fetchAll("
                SELECT pi.*, COALESCE(
                         NULLIF(CASE WHEN up.metadata LIKE '{%' THEN JSON_UNQUOTE(JSON_EXTRACT(up.metadata, '$.title')) END, ''),
                         CASE WHEN up.posted_by_type = 'owner' THEN NULLIF(up.name, '') END,
                         NULLIF(TRIM(CONCAT(
                           CASE WHEN IFNULL(up.property_type,'') <> '' THEN CONCAT(UCASE(LEFT(REPLACE(up.property_type,'_',' '),1)), SUBSTRING(REPLACE(up.property_type,'_',' '),2)) ELSE '' END,
                           CASE WHEN IFNULL(up.location,'') <> '' THEN CONCAT(' in ', up.location) ELSE '' END
                         )), '')
                       ) AS listing_title, up.user_id AS owner_id, u.name AS owner_name,
                       (SELECT COUNT(*) FROM property_messages pm
                         WHERE pm.receiver_id = ?
                           AND pm.property_id = COALESCE(pi.property_id, pi.listing_id){$pmTenantSql}) AS unread_count,
                       (SELECT pm.message FROM property_messages pm
                         WHERE pm.property_id = COALESCE(pi.property_id, pi.listing_id)
                           AND (pm.sender_id = ? OR pm.receiver_id = ?){$pmTenantSql}
                         ORDER BY pm.created_at DESC, pm.id DESC LIMIT 1) AS last_message
                FROM property_inquiries pi
                LEFT JOIN user_properties up ON up.id = pi.listing_id AND pi.listing_type = 'user'
                LEFT JOIN users u ON u.id = up.user_id
                WHERE pi.user_id = ?{$piTenantSql}
                ORDER BY pi.created_at DESC LIMIT 50
            ", $params) ?: [];
        } catch (\Throwable $e) {
            error_log('PropertyMessageThreadService::listThreads sent: ' . $e->getMessage());
        }

        try {
            $params = array_merge(
                [$userId],
                $pmTenantParams,
                [$userId],
                $upTenantParams,
                $piTenantParams
            );
            $received = $this->db->fetchAll("
                SELECT pi.*, u.name AS inquirer_name,
                       (SELECT COUNT(*) FROM property_messages pm
                         WHERE pm.receiver_id = ?
                           AND pm.property_id = pi.listing_id{$pmTenantSql}) AS unread_count
                FROM property_inquiries pi
                LEFT JOIN users u ON u.id = pi.user_id
                WHERE pi.listing_type = 'user'
                  AND pi.listing_id IN (SELECT up.id FROM user_properties up WHERE up.user_id = ?{$upTenantSql}){$piTenantSql}
                ORDER BY pi.created_at DESC LIMIT 50
            ", $params) ?: [];
        } catch (\Throwable $e) {
            error_log('PropertyMessageThreadService::listThreads received: ' . $e->getMessage());
        }

        return ['sent' => $sent, 'received' => $received];
    }

    /**
     * Single thread with membership check; marks inbound messages as read.
     *
     * @return array{inquiry: array<string, mixed>|null, messages: array<int, array<string, mixed>>, other_id: int, error: string|null}
     */
    public function getThread(int $inquiryId, int $userId): array
    {
        $result = ['inquiry' => null, 'messages' => [], 'other_id' => 0, 'error' => null];

        [$piTenantSql, $piTenantParams] = $this->tenantClause('pi');
        [$pmTenantSql, $pmTenantParams] = $this->tenantClause('pm');

        try {
            $inquiry = $this->db->fetch("
                SELECT pi.*, COALESCE(
                         NULLIF(CASE WHEN up.metadata LIKE '{%' THEN JSON_UNQUOTE(JSON_EXTRACT(up.metadata, '$.title')) END, ''),
                         CASE WHEN up.posted_by_type = 'owner' THEN NULLIF(up.name, '') END,
                         NULLIF(TRIM(CONCAT(
                           CASE WHEN IFNULL(up.property_type,'') <> '' THEN CONCAT(UCASE(LEFT(REPLACE(up.property_type,'_',' '),1)), SUBSTRING(REPLACE(up.property_type,'_',' '),2)) ELSE '' END,
                           CASE WHEN IFNULL(up.location,'') <> '' THEN CONCAT(' in ', up.location) ELSE '' END
                         )), '')
                       ) AS listing_title, up.user_id AS owner_id, u.name AS owner_name,
                       p.title AS property_title
                FROM property_inquiries pi
                LEFT JOIN user_properties up ON up.id = pi.listing_id AND pi.listing_type = 'user'
                LEFT JOIN users u ON u.id = up.user_id
                LEFT JOIN properties p ON p.id = pi.property_id
                WHERE pi.id = ?{$piTenantSql} LIMIT 1
            ", array_merge([$inquiryId], $piTenantParams));
        } catch (\Throwable $e) {
            error_log('PropertyMessageThreadService::getThread inquiry: ' . $e->getMessage());
            $inquiry = false;
        }

        if (!$inquiry) {
            $result['error'] = 'Thread not found.';
            return $result;
        }

        $isOwner = ((int)($inquiry['owner_id'] ?? 0)) === $userId;
        $isInquirer = ((int)($inquiry['user_id'] ?? 0)) === $userId;
        if (!$isOwner && !$isInquirer) {
            $result['error'] = 'You are not part of this conversation.';
            return $result;
        }

        $propKey = $inquiry['property_id'] ?? $inquiry['listing_id'];
        $messages = [];
        try {
            $messages = $this->db->fetchAll("
                SELECT pm.*, u.name AS sender_name FROM property_messages pm
                LEFT JOIN users u ON u.id = pm.sender_id
                WHERE pm.property_id = ? AND (pm.sender_id = ? OR pm.receiver_id = ?){$pmTenantSql}
                ORDER BY pm.created_at ASC, pm.id ASC LIMIT 100
            ", array_merge([$propKey, $userId, $userId], $pmTenantParams)) ?: [];
            $this->db->query(
                "UPDATE property_messages SET is_read = 1
                  WHERE receiver_id = ? AND property_id = ? AND (is_read IS NULL OR is_read = 0){$pmTenantSql}",
                array_merge([$userId, $propKey], $pmTenantParams)
            );
        } catch (\Throwable $e) {
            error_log('PropertyMessageThreadService::getThread messages: ' . $e->getMessage());
        }

        $result['inquiry'] = $inquiry;
        $result['messages'] = $messages;
        $result['other_id'] = $isOwner ? (int)($inquiry['user_id'] ?? 0) : (int)($inquiry['owner_id'] ?? 0);

        return $result;
    }

    /**
     * Insert a reply into a thread the user belongs to.
     *
     * @param array<string, mixed> $sender
     * @return array{ok: bool, error: string|null, other_id: int}
     */
    public function reply(int $inquiryId, int $userId, string $message, array $sender = []): array
    {
        $result = ['ok' => false, 'error' => null, 'other_id' => 0];

        $message = trim($message);
        if ($message === '') {
            $result['error'] = 'Message cannot be empty.';
            return $result;
        }

        [$piTenantSql, $piTenantParams] = $this->tenantClause('pi');

        try {
            $inquiry = $this->db->fetch("
                SELECT pi.*, up.user_id AS owner_id FROM property_inquiries pi
                LEFT JOIN user_properties up ON up.id = pi.listing_id AND pi.listing_type = 'user'
                WHERE pi.id = ?{$piTenantSql} LIMIT 1
            ", array_merge([$inquiryId], $piTenantParams));

            if (!$inquiry) {
                $result['error'] = 'Thread not found.';
                return $result;
            }

            $isOwner = ((int)($inquiry['owner_id'] ?? 0)) === $userId;
            $isInquirer = ((int)($inquiry['user_id'] ?? 0)) === $userId;
            if (!$isOwner && !$isInquirer) {
                $result['error'] = 'You are not part of this conversation.';
                return $result;
            }

            $otherId = $isOwner ? (int)($inquiry['user_id'] ?? 0) : (int)($inquiry['owner_id'] ?? 0);
            $result['other_id'] = $otherId;
            if ($otherId <= 0) {
                $result['error'] = 'The other party has no account yet — they will be notified by SMS/WhatsApp.';
                return $result;
            }

            $propKey = $inquiry['property_id'] ?? $inquiry['listing_id'];
            $this->db->query(
                "INSERT INTO property_messages (property_id, sender_id, receiver_id, message, tenant_id) VALUES (?, ?, ?, ?, ?)",
                [$propKey, $userId, $otherId, mb_substr($message, 0, 2000), $this->tenantId]
            );
            $result['ok'] = true;

            // Best-effort push; a notification failure never fails the reply.
            try {
                (new PushNotificationService())->sendToUser($otherId, [
                    'title' => 'New Message',
                    'body' => ($sender['name'] ?? 'Someone') . ': ' . mb_substr($message, 0, 50),
                    'data' => ['type' => 'property_message', 'property_id' => (string)$propKey],
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]);
            } catch (\Throwable $e) {
                error_log('PropertyMessageThreadService::reply push: ' . $e->getMessage());
            }
        } catch (\Throwable $e) {
            error_log('PropertyMessageThreadService::reply: ' . $e->getMessage());
            $result['error'] = 'Failed to send. Please try again.';
        }

        return $result;
    }

    /**
     * Unread property messages addressed to this user.
     */
    public function unreadCount(int $userId): int
    {
        [$pmTenantSql, $pmTenantParams] = $this->tenantClause('pm');
        try {
            $row = $this->db->fetch(
                "SELECT COUNT(*) AS cnt FROM property_messages pm
                  WHERE pm.receiver_id = ? AND (pm.is_read IS NULL OR pm.is_read = 0){$pmTenantSql}",
                array_merge([$userId], $pmTenantParams)
            );
            return (int)($row['cnt'] ?? 0);
        } catch (\Throwable $e) {
            error_log('PropertyMessageThreadService::unreadCount: ' . $e->getMessage());
            return 0;
        }
    }
}
