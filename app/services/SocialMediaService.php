<?php

namespace App\Services;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;
use Exception;

class SocialMediaService
{
    use ServiceTenantTrait;

    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ==================== ACCOUNT MANAGEMENT ====================

    public function getAccounts(array $filters = []): array
    {
        $sql = "SELECT sa.*,
            (SELECT COUNT(*) FROM social_media_leads WHERE account_id = sa.id) as leads_count,
            (SELECT COUNT(*) FROM social_media_campaigns WHERE account_id = sa.id AND status = 'active') as active_campaigns,
            (SELECT MAX(started_at) FROM social_media_sync_log WHERE account_id = sa.id) as last_sync_at
            FROM social_media_accounts sa
            WHERE 1=1";
        $params = [];

        if (!empty($filters['platform'])) {
            $sql .= " AND sa.platform = ?";
            $params[] = $filters['platform'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND sa.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['user_id'])) {
            $sql .= " AND sa.user_id = ?";
            $params[] = $filters['user_id'];
        }

        $sql .= $this->tenantSqlForAlias("sa") . " ORDER BY sa.created_at DESC";
        return $this->db->fetchAll($sql, $params) ?: [];
    }

    public function getAccount(int $id): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT * FROM social_media_accounts WHERE id = ?" . $this->tenantSql(),
            [$id]
        );
        return $row ?: null;
    }

    public function createAccount(array $data): int
    {
        $insertData = $this->tenantInsertData();
        $cols = "user_id, platform, account_id, account_name, account_type, access_token,
             refresh_token, token_expires_at, scopes, status, metadata";
        $vals = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
        $params = [
            $data['user_id'] ?? null,
            $data['platform'],
            $data['account_id'] ?? '',
            $data['account_name'],
            $data['account_type'] ?? 'business_page',
            $data['access_token'] ?? null,
            $data['refresh_token'] ?? null,
            $data['token_expires_at'] ?? null,
            isset($data['scopes']) ? json_encode($data['scopes']) : null,
            $data['status'] ?? 'connected',
            isset($data['metadata']) ? json_encode($data['metadata']) : null,
        ];
        if (!empty($insertData)) {
            $cols .= ", " . implode(', ', array_keys($insertData));
            $vals .= ", " . str_repeat('?,', count($insertData) - 1) . '?';
            $params = array_merge($params, array_values($insertData));
        }

        $sql = "INSERT INTO social_media_accounts ($cols) VALUES ($vals)";
        $this->db->execute($sql, $params);
        return (int)$this->db->lastInsertId();
    }

    public function updateAccount(int $id, array $data): bool
    {
        $allowed = ['account_name', 'account_type', 'access_token', 'refresh_token', 'token_expires_at', 'scopes', 'status', 'metadata'];
        $set = [];
        $params = [];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $set[] = "`$field` = ?";
                $val = $data[$field];
                if (in_array($field, ['scopes', 'metadata']) && !is_null($val)) {
                    $val = json_encode($val);
                }
                $params[] = $val;
            }
        }

        if (empty($set)) return false;

        $params[] = $id;
        $sql = "UPDATE social_media_accounts SET " . implode(', ', $set) . ", updated_at = NOW() WHERE id = ?" . $this->tenantSql();
        $this->db->execute($sql, $params);
        return true;
    }

    public function deleteAccount(int $id): bool
    {
        $this->db->execute("DELETE FROM social_media_accounts WHERE id = ?" . $this->tenantSql(), [$id]);
        return true;
    }

    // ==================== LEAD SYNC ====================

    public function syncLeads(int $accountId, array $options = []): array
    {
        $account = $this->getAccount($accountId);
        if (!$account) throw new Exception("Account not found: $accountId");

        $this->logSync($accountId, 'leads', 'started');

        try {
            $leads = $this->fetchLeadsFromPlatform($account, $options);
            $stats = ['fetched' => count($leads), 'new' => 0, 'updated' => 0];

            foreach ($leads as $lead) {
                $result = $this->upsertLead($accountId, $lead);
                if ($result === 'insert') $stats['new']++;
                elseif ($result === 'update') $stats['updated']++;
            }

            $this->logSync($accountId, 'leads', 'completed', $stats['fetched'], $stats['new'], $stats['updated']);

            $this->db->execute(
                "UPDATE social_media_accounts SET last_sync_at = NOW() WHERE id = ?",
                [$accountId]
            );

            return ['success' => true, 'stats' => $stats];

        } catch (\Throwable $e) {
            $this->logSync($accountId, 'leads', 'failed', 0, 0, 0, $e->getMessage());
            throw $e;
        }
    }

    private function fetchLeadsFromPlatform(array $account, array $options): array
    {
        $platform = $account['platform'];
        $since = $options['since'] ?? date('Y-m-d H:i:s', strtotime('-7 days'));

        switch ($platform) {
            case 'facebook':
            case 'instagram':
                return $this->fetchFacebookLeads($account, $since);
            case 'linkedin':
                return $this->fetchLinkedInLeads($account, $since);
            case 'whatsapp_business':
                return $this->fetchWhatsAppLeads($account, $since);
            default:
                return [];
        }
    }

    private function fetchFacebookLeads(array $account, string $since): array
    {
        $appId = $this->getConfig('fb_app_id');
        $appSecret = $this->getConfig('fb_app_secret');
        if (!$appId || !$appSecret || !$account['access_token']) return [];

        $url = "https://graph.facebook.com/v18.0/{$account['account_id']}/leadgen_forms";
        $params = ['access_token' => $account['access_token'], 'fields' => 'id,name'];

        $forms = $this->httpGet($url, $params);
        $allLeads = [];

        foreach (($forms['data'] ?? []) as $form) {
            $leadUrl = "https://graph.facebook.com/v18.0/{$form['id']}/leads";
            $leadParams = [
                'access_token' => $account['access_token'],
                'fields' => 'id,field_data,created_time,ad_id,form_id',
                'filtering' => json_encode([['field' => 'created_time', 'operator' => 'GREATER_THAN', 'value' => strtotime($since)]])
            ];
            $leads = $this->httpGet($leadUrl, $leadParams);
            foreach (($leads['data'] ?? []) as $lead) {
                $allLeads[] = $this->normalizeFacebookLead($lead, $form['id'], $form['name']);
            }
        }
        return $allLeads;
    }

    private function normalizeFacebookLead(array $lead, string $formId, string $formName): array
    {
        $data = [
            'platform_lead_id' => $lead['id'],
            'form_id' => $formId,
            'form_name' => $formName,
            'raw_fields' => [],
        ];
        foreach (($lead['field_data'] ?? []) as $field) {
            $key = strtolower($field['name']);
            $val = $field['values'][0] ?? '';
            if (str_contains($key, 'email')) $data['email'] = $val;
            elseif (str_contains($key, 'phone') || str_contains($key, 'mobile')) $data['phone'] = $val;
            elseif (str_contains($key, 'name')) $data['full_name'] = $val;
            elseif (str_contains($key, 'city') || str_contains($key, 'location')) $data['city'] = $val;
            elseif (str_contains($key, 'state')) $data['state'] = $val;
            elseif (str_contains($key, 'budget')) {
                $num = preg_replace('/[^0-9.]/', '', $val);
                if ($num) $data['budget_min'] = (float)$num;
            }
            $data['raw_fields'][$key] = $val;
        }
        $data['created_at_platform'] = $lead['created_time'] ?? date('c');
        $data['source_ad'] = $lead['ad_id'] ?? null;
        return $data;
    }

    private function fetchLinkedInLeads(array $account, string $since): array
    {
        $clientId = $this->getConfig('li_client_id');
        $clientSecret = $this->getConfig('li_client_secret');
        if (!$clientId || !$clientSecret || !$account['access_token']) return [];
        return [];
    }

    private function fetchWhatsAppLeads(array $account, string $since): array
    {
        $phoneId = $this->getConfig('wa_phone_id');
        $token = $this->getConfig('wa_token');
        if (!$phoneId || !$token) return [];
        return [];
    }

    private function upsertLead(int $accountId, array $lead): string
    {
        $existing = $this->db->fetchOne(
            "SELECT id FROM social_media_leads WHERE account_id = ? AND platform_lead_id = ?" . $this->tenantSql(),
            [$accountId, $lead['platform_lead_id']]
        );

        $data = [
            'platform' => $lead['platform'] ?? null,
            'form_name' => $lead['form_name'] ?? null,
            'full_name' => $lead['full_name'] ?? null,
            'email' => $lead['email'] ?? null,
            'phone' => $lead['phone'] ?? null,
            'city' => $lead['city'] ?? null,
            'state' => $lead['state'] ?? null,
            'budget_min' => $lead['budget_min'] ?? null,
            'budget_max' => $lead['budget_max'] ?? null,
            'source_ad' => $lead['source_ad'] ?? null,
            'raw_data' => json_encode($lead['raw_fields'] ?? []),
        ];

        if ($existing) {
            $tid = $this->isTenantScoped() ? $this->tenantId() : null;
            $set = [];
            $params = [];
            foreach ($data as $col => $val) {
                $set[] = "$col = ?";
                $params[] = $val;
            }
            $params[] = $existing['id'];
            $sql = "UPDATE social_media_leads SET " . implode(', ', $set) . ", updated_at=NOW() WHERE id = ?";
            if ($tid) { $sql .= " AND tenant_id = ?"; $params[] = $tid; }
            $this->db->execute($sql, $params);
            return 'update';
        }

        $insertData = $this->tenantInsertData();
        $cols = "account_id, platform_lead_id, form_name, full_name, email, phone, city, state, budget_min, budget_max, source_ad, raw_data, status";
        $vals = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new'";
        $params = [$accountId, $lead['platform_lead_id'], $data['form_name'], $data['full_name'], $data['email'], $data['phone'], $data['city'], $data['state'], $data['budget_min'], $data['budget_max'], $data['source_ad'], $data['raw_data']];
        if (!empty($insertData)) {
            $cols .= ", " . implode(', ', array_keys($insertData));
            $vals .= ", " . str_repeat('?,', count($insertData) - 1) . '?';
            $params = array_merge($params, array_values($insertData));
        }

        $this->db->execute(
            "INSERT INTO social_media_leads ($cols, created_at) VALUES ($vals, NOW())",
            $params
        );
        return 'insert';
    }

    public function getLeads(array $filters = [], int $page = 1, int $limit = 20): array
    {
        $sql = "SELECT l.*, a.platform, a.account_name FROM social_media_leads l JOIN social_media_accounts a ON a.id = l.account_id WHERE 1=1";
        $params = [];

        if (!empty($filters['account_id'])) { $sql .= " AND l.account_id = ?"; $params[] = $filters['account_id']; }
        if (!empty($filters['status'])) { $sql .= " AND l.status = ?"; $params[] = $filters['status']; }
        if (!empty($filters['platform'])) { $sql .= " AND a.platform = ?"; $params[] = $filters['platform']; }
        if (!empty($filters['search'])) { $sql .= " AND (l.full_name LIKE ? OR l.email LIKE ? OR l.phone LIKE ?)"; $term = "%{$filters['search']}%"; $params[] = $term; $params[] = $term; $params[] = $term; }

        $countSql = "SELECT COUNT(*) as c FROM social_media_leads l JOIN social_media_accounts a ON a.id = l.account_id WHERE 1=1";
        $countParams = [];
        $cw = '';
        if (!empty($filters['account_id'])) { $cw .= " AND l.account_id = ?"; $countParams[] = $filters['account_id']; }
        if (!empty($filters['status'])) { $cw .= " AND l.status = ?"; $countParams[] = $filters['status']; }
        if (!empty($filters['platform'])) { $cw .= " AND a.platform = ?"; $countParams[] = $filters['platform']; }
        if (!empty($filters['search'])) { $cw .= " AND (l.full_name LIKE ? OR l.email LIKE ? OR l.phone LIKE ?)"; $term = "%{$filters['search']}%"; $countParams[] = $term; $countParams[] = $term; $countParams[] = $term; }

        $countSql .= $this->tenantSqlForAlias("l");
        $total = (int)($this->db->fetchOne($countSql . $cw, $countParams)['c'] ?? 0);

        $sql .= $this->tenantSqlForAlias("l") . " ORDER BY l.created_at DESC";
        $offset = ($page - 1) * $limit;
        $sql .= " LIMIT $limit OFFSET $offset";

        $data = $this->db->fetchAll($sql, $params) ?: [];

        return ['data' => $data, 'total' => $total, 'page' => $page, 'limit' => $limit];
    }

    public function updateLeadStatus(int $leadId, string $status, int $assignedTo = null): bool
    {
        $sql = "UPDATE social_media_leads SET status = ?, last_activity_at = NOW()";
        $params = [$status];
        if ($assignedTo) { $sql .= ", assigned_to = ?"; $params[] = $assignedTo; }
        $sql .= " WHERE id = ?" . $this->tenantSql(); $params[] = $leadId;
        $this->db->execute($sql, $params);
        return true;
    }

    public function assignLead(int $leadId, int $userId): bool
    {
        $this->db->execute("UPDATE social_media_leads SET assigned_to = ?, last_activity_at = NOW() WHERE id = ?" . $this->tenantSql(), [$userId, $leadId]);
        return true;
    }

    // ==================== CAMPAIGN MANAGEMENT ====================

    public function getCampaigns(int $accountId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM social_media_campaigns WHERE account_id = ? ORDER BY created_at DESC",
            [$accountId]
        ) ?: [];
    }

    public function createCampaign(int $accountId, array $data): int
    {
        $insertData = $this->tenantInsertData();
        $cols = "account_id, platform_campaign_id, platform, name, objective, status, daily_budget, lifetime_budget, start_date, end_date, targeting, creative_preview";
        $vals = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
        $params = [
            $accountId,
            $data['platform_campaign_id'] ?? '',
            $data['platform'] ?? 'facebook',
            $data['name'],
            $data['objective'] ?? 'lead_generation',
            $data['status'] ?? 'active',
            $data['daily_budget'] ?? null,
            $data['lifetime_budget'] ?? null,
            $data['start_date'] ?? null,
            $data['end_date'] ?? null,
            isset($data['targeting']) ? json_encode($data['targeting']) : null,
            isset($data['creative_preview']) ? json_encode($data['creative_preview']) : null,
        ];
        if (!empty($insertData)) {
            $cols .= ", " . implode(', ', array_keys($insertData));
            $vals .= ", " . str_repeat('?,', count($insertData) - 1) . '?';
            $params = array_merge($params, array_values($insertData));
        }

        $sql = "INSERT INTO social_media_campaigns ($cols) VALUES ($vals)";
        $this->db->execute($sql, $params);
        return (int)$this->db->lastInsertId();
    }

    // ==================== AI CONTENT AGENT ====================

    /**
     * Generate social content drafts from REAL operational signals (colony
     * availability, latest site photo) via the free AI engines. Drafts land
     * as social_media_posts rows with status 'draft' — nothing is published
     * without admin approval. Fabricated numbers/prices/RERA claims are
     * forbidden by prompt contract; only the supplied signals may be used.
     *
     * @return array{created:int,ids:list<int>,engine:string,dry_run:bool,reason?:string,preview?:array}
     */
    public function generateDrafts(int $limit = 3, bool $dryRun = false): array
    {
        $limit = max(1, min(6, $limit));
        $tid = $this->tenantId();
        $scoped = $tid > 1;
        $params = $scoped ? [$tid] : [];

        $colonies = $this->db->fetchAll(
            "SELECT c.name, COUNT(p.id) AS available
             FROM colonies c
             LEFT JOIN plots p ON p.colony_id = c.id AND p.status = 'available'
             WHERE c.deleted_at IS NULL" . ($scoped ? " AND c.tenant_id = ?" : "") . "
             GROUP BY c.id, c.name
             ORDER BY available DESC, c.id ASC
             LIMIT 4",
            $params
        ) ?: [];
        $colonies = array_values(array_filter($colonies, static fn ($c) => (int) ($c['available'] ?? 0) > 0));
        if ($colonies === []) {
            return ['created' => 0, 'ids' => [], 'engine' => 'none', 'dry_run' => $dryRun, 'reason' => 'no colonies with available plots'];
        }

        $latestPhoto = $this->db->fetchOne(
            "SELECT cp.stage, cp.created_at, c.name AS colony_name
             FROM construction_progress cp
             LEFT JOIN colonies c ON c.id = cp.colony_id
             WHERE cp.photo_path IS NOT NULL AND cp.photo_path <> ''" . ($scoped ? " AND cp.tenant_id = ?" : "") . "
             ORDER BY cp.created_at DESC LIMIT 1",
            $params
        );

        $themes = [
            'colony spotlight: highlight one colony by name with its real available plot count',
            'site progress: share that construction is progressing (stage: ' . (string) ($latestPhoto['stage'] ?? 'ongoing') . ') without inventing dates',
            'buyer awareness tip about Gorakhpur plots (registration documents to verify), no prices',
            'company trust post about APS Dream Homes Private Limited Gorakhpur (est. 2022), no invented awards or numbers',
        ];
        $theme = $themes[(int) date('z') % count($themes)];

        $signalLines = [];
        foreach ($colonies as $c) {
            $signalLines[] = '- ' . $c['name'] . ': ' . (int) $c['available'] . ' plots available';
        }
        $prompt = "You are the social media copywriter for APS Dream Homes Pvt Ltd, Gorakhpur (real estate).\n"
            . "Write {$limit} original social posts for today. Theme: {$theme}.\n"
            . "REAL SIGNALS — use ONLY these facts, invent nothing else (no prices, discounts, possession dates, RERA numbers, awards, or customer names):\n"
            . implode("\n", $signalLines) . "\n"
            . ($latestPhoto ? '- Latest site progress photo: ' . ($latestPhoto['colony_name'] ?? 'site') . ', stage ' . ($latestPhoto['stage'] ?? '') . ', ' . ($latestPhoto['created_at'] ?? '') . "\n" : '')
            . "Language: Hinglish mix (Hindi + English) is welcome. Each post: platform facebook|instagram|youtube, content_type post|reel_script|story|text, title, body (2-4 lines, call-to-action to visit/call, NO specific price unless in signals), hashtags (space-separated, no # needed).\n"
            . "Reply ONLY with JSON: {\"posts\":[{\"platform\":\"facebook\",\"content_type\":\"post\",\"title\":\"...\",\"body\":\"...\",\"hashtags\":\"...\"}]}";

        $engines = \App\Services\AI\FreeAIEngines::getInstance();
        $out = $engines->generate($prompt, ['max_tokens' => 1200, 'temperature' => 0.8], 'social');
        $engine = (string) ($out['engine'] ?? 'none');
        $text = trim((string) ($out['text'] ?? ''));
        if ($text === '' || $engine === 'none') {
            return ['created' => 0, 'ids' => [], 'engine' => $engine, 'dry_run' => $dryRun, 'reason' => 'no AI engine available'];
        }

        $posts = $this->parseDraftPosts($text, $limit);
        if ($dryRun) {
            return ['created' => 0, 'ids' => [], 'engine' => $engine, 'dry_run' => true, 'preview' => $posts];
        }

        $ids = [];
        foreach ($posts as $post) {
            $ids[] = $this->createPost([], [
                'platform' => $post['platform'],
                'post_content' => $post['body'],
                'image_url' => null,
                'post_url' => null,
                'posted_by' => null,
                'scheduled_date' => null,
                'status' => 'draft',
            ]);
        }
        return ['created' => count($ids), 'ids' => $ids, 'engine' => $engine, 'dry_run' => false];
    }

    /**
     * Parse the model's JSON post list; fall back to one instagram text post
     * from raw text when JSON is unusable.
     *
     * @return list<array{platform:string,body:string}>
     */
    private function parseDraftPosts(string $text, int $limit): array
    {
        $json = null;
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded) && isset($decoded['posts']) && is_array($decoded['posts'])) {
                $json = $decoded['posts'];
            }
        }
        $posts = [];
        if (is_array($json)) {
            foreach ($json as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $platform = (string) ($item['platform'] ?? 'instagram');
                if (!in_array($platform, ['facebook', 'instagram', 'youtube'], true)) {
                    $platform = 'instagram';
                }
                $bodyParts = [];
                if (!empty($item['title'])) {
                    $bodyParts[] = trim((string) $item['title']);
                }
                if (!empty($item['body'])) {
                    $bodyParts[] = trim((string) $item['body']);
                }
                if (!empty($item['hashtags'])) {
                    $bodyParts[] = trim((string) $item['hashtags']);
                }
                $body = trim(implode("\n\n", $bodyParts));
                if (mb_strlen($body) < 20) {
                    continue;
                }
                $posts[] = ['platform' => $platform, 'body' => mb_substr($body, 0, 2000)];
                if (count($posts) >= $limit) {
                    break;
                }
            }
        }
        if ($posts === []) {
            $clean = trim(preg_replace('/^```(?:json)?|```$/m', '', $text) ?? '');
            if (mb_strlen($clean) >= 20) {
                $posts[] = ['platform' => 'instagram', 'body' => mb_substr($clean, 0, 2000)];
            }
        }
        return $posts;
    }

    /** Draft queue for the admin desk (optionally filtered by status). */
    public function getDrafts(string $status = 'draft', int $limit = 50): array
    {
        $sql = "SELECT * FROM social_media_posts WHERE status = ?" . $this->tenantSql() . " ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$status, max(1, min(100, $limit))]) ?: [];
    }

    /** Approve/schedule/publish a post row (tenant-scoped status update). */
    public function setPostStatus(int $postId, string $status, ?string $scheduledDate = null, ?string $postUrl = null): bool
    {
        if (!in_array($status, ['draft', 'scheduled', 'published', 'failed'], true)) {
            return false;
        }
        $tid = $this->tenantId();
        $params = [$status, $scheduledDate, $postUrl, $postId];
        $tidSql = '';
        if ($tid > 1) {
            $tidSql = ' AND tenant_id = ?';
            $params[] = $tid;
        }
        $stmt = $this->db->prepare("UPDATE social_media_posts SET status = ?, scheduled_date = ?, post_url = ? WHERE id = ?{$tidSql}");
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function deleteDraft(int $postId): bool
    {
        $tid = $this->tenantId();
        $stmt = $this->db->prepare("DELETE FROM social_media_posts WHERE id = ? AND status = 'draft'" . ($tid > 1 ? " AND tenant_id = ?" : ""));
        $stmt->execute($tid > 1 ? [$postId, $tid] : [$postId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Resolve Facebook page credentials: env first, then the admin settings
     * store (Social Media Settings paste-once values). The Instagram user
     * id (linked Business/Creator account) resolves the same way.
     *
     * @return array{page_id:string,token:string,ig_user_id:string}
     */
    public function metaCredentials(): array
    {
        $pageId = trim((string) getenv('META_FB_PAGE_ID'));
        $token = trim((string) getenv('META_ACCESS_TOKEN'));
        $igUserId = trim((string) getenv('META_IG_USER_ID'));
        if ($pageId === '' || $token === '' || $igUserId === '') {
            try {
                $rows = $this->db->fetchAll(
                    "SELECT content_key, content_value FROM site_content WHERE section = 'social_media' AND content_key IN ('meta_fb_page_id', 'meta_fb_page_token', 'meta_ig_user_id')"
                ) ?: [];
                foreach ($rows as $row) {
                    if ($row['content_key'] === 'meta_fb_page_id' && trim((string) ($row['content_value'] ?? '')) !== '') {
                        $pageId = trim((string) $row['content_value']);
                    }
                    if ($row['content_key'] === 'meta_fb_page_token' && trim((string) ($row['content_value'] ?? '')) !== '') {
                        $token = trim((string) $row['content_value']);
                    }
                    if ($row['content_key'] === 'meta_ig_user_id' && trim((string) ($row['content_value'] ?? '')) !== '') {
                        $igUserId = trim((string) $row['content_value']);
                    }
                }
            } catch (\Throwable $e) {
                error_log('SocialMediaService settings fallback: ' . $e->getMessage());
            }
        }
        return ['page_id' => $pageId, 'token' => $token, 'ig_user_id' => $igUserId];
    }

    public function isMetaConfigured(): bool
    {
        $creds = $this->metaCredentials();
        return $creds['page_id'] !== '' && $creds['token'] !== '';
    }

    /**
     * Live-check the configured Facebook page token (GET page name).
     * Returns the page name on success; Meta's own error text on failure.
     *
     * @return array{success:bool,message:string,page_name?:string}
     */
    public function testMetaConnection(): array
    {
        ['page_id' => $pageId, 'token' => $token] = $this->metaCredentials();
        if ($pageId === '' || $token === '') {
            return ['success' => false, 'message' => 'Not configured yet — paste Page ID + Page Token below and save first.'];
        }
        try {
            $ch = curl_init('https://graph.facebook.com/v21.0/' . urlencode($pageId) . '?fields=name&access_token=' . urlencode($token));
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
            ]);
            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $decoded = is_string($response) ? json_decode($response, true) : null;
            if ($httpCode === 200 && is_array($decoded) && !empty($decoded['name'])) {
                return [
                    'success' => true,
                    'message' => 'Connected — auto-post ready for page "' . (string) $decoded['name'] . '".',
                    'page_name' => (string) $decoded['name'],
                ];
            }
            $metaError = '';
            if (is_array($decoded) && isset($decoded['error']['message'])) {
                $metaError = ' Meta says: ' . mb_substr((string) $decoded['error']['message'], 0, 180);
            }
            return ['success' => false, 'message' => 'Connection failed (HTTP ' . $httpCode . ').' . $metaError];
        } catch (\Throwable $e) {
            error_log('SocialMediaService::testMetaConnection: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Connection test failed: ' . $e->getMessage()];
        }
    }

    /**
     * Publish to Instagram via the Graph API media-container flow:
     * POST /{ig-user-id}/media (image_url + caption) -> container id,
     * then POST /{ig-user-id}/media_publish with creation_id.
     * Requires: IG Business/Creator account linked to the FB Page,
     * instagram_basic + instagram_content_publish on the token, and a
     * publicly reachable image_url on the post (IG has no text-only posts).
     * Missing prerequisites return an honest hint WITHOUT marking the
     * post failed, so it stays scheduled for retry after setup.
     *
     * @param array<string,mixed> $post
     * @return array{success:bool,message:string}
     */
    private function publishInstagram(array $post): array
    {
        $creds = $this->metaCredentials();
        $igId = $creds['ig_user_id'];
        $token = $creds['token'];
        if ($igId === '' || $token === '') {
            return ['success' => false, 'message' => 'Instagram not linked yet. Link the IG Business/Creator account to your Facebook Page, then paste its Instagram User ID in Social Media Settings (with a token that includes instagram_content_publish).'];
        }
        $imageUrl = trim((string) ($post['image_url'] ?? ''));
        if ($imageUrl === '') {
            return ['success' => false, 'message' => 'Instagram needs a public photo URL on this post (text-only posts are not supported by the API). Attach an image URL to the draft, or post it manually.'];
        }

        $postId = (int) ($post['id'] ?? 0);
        try {
            // Step 1: create media container.
            [$code1, $dec1] = $this->graphPost($igId . '/media', [
                'image_url' => $imageUrl,
                'caption' => (string) ($post['post_content'] ?? ''),
                'access_token' => $token,
            ]);
            $containerId = is_array($dec1) ? (string) ($dec1['id'] ?? '') : '';
            if ($code1 !== 200 || $containerId === '') {
                $this->setPostStatus($postId, 'failed');
                $metaError = is_array($dec1) && isset($dec1['error']['message']) ? ' Meta says: ' . mb_substr((string) $dec1['error']['message'], 0, 180) : '';
                return ['success' => false, 'message' => 'Instagram container error (HTTP ' . $code1 . ').' . $metaError];
            }

            // Step 2: publish the container.
            [$code2, $dec2] = $this->graphPost($igId . '/media_publish', [
                'creation_id' => $containerId,
                'access_token' => $token,
            ]);
            $mediaId = is_array($dec2) ? (string) ($dec2['id'] ?? '') : '';
            if ($code2 !== 200 || $mediaId === '') {
                $this->setPostStatus($postId, 'failed');
                $metaError = is_array($dec2) && isset($dec2['error']['message']) ? ' Meta says: ' . mb_substr((string) $dec2['error']['message'], 0, 180) : '';
                return ['success' => false, 'message' => 'Instagram publish error (HTTP ' . $code2 . ').' . $metaError];
            }

            // Best-effort permalink fetch (public post URL for the record).
            $permalink = null;
            [$code3, $dec3] = $this->graphGet($mediaId . '?fields=permalink', $token);
            if ($code3 === 200 && is_array($dec3) && !empty($dec3['permalink'])) {
                $permalink = (string) $dec3['permalink'];
            }
            $this->setPostStatus($postId, 'published', null, $permalink);
            return ['success' => true, 'message' => 'Posted to Instagram' . ($permalink !== null ? ': ' . $permalink : '.')];
        } catch (\Throwable $e) {
            error_log('SocialMediaService::publishInstagram: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Instagram publish failed: ' . $e->getMessage()];
        }
    }

    /** @return array{0:int,1:array<string,mixed>|null} [httpCode, decoded] */
    private function graphPost(string $path, array $params): array
    {
        $ch = curl_init('https://graph.facebook.com/v21.0/' . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_POSTFIELDS => http_build_query($params),
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($response) ? json_decode($response, true) : null;
        return [$httpCode, is_array($decoded) ? $decoded : null];
    }

    /** @return array{0:int,1:array<string,mixed>|null} [httpCode, decoded] */
    private function graphGet(string $path, string $token): array
    {
        $ch = curl_init('https://graph.facebook.com/v21.0/' . $path . '&access_token=' . urlencode($token));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($response) ? json_decode($response, true) : null;
        return [$httpCode, is_array($decoded) ? $decoded : null];
    }

    /**
     * Attempt a real Facebook page post when Meta credentials are configured.
     * Instagram uses publishInstagram() (linked Business/Creator account +
     * public image). YouTube auto-upload is not wired (needs Google OAuth
     * app review) — it returns an honest manual hint.
     *
     * @return array{success:bool,message:string}
     */
    public function attemptPost(int $postId): array
    {
        $tid = $this->tenantId();
        $post = $this->db->fetchOne(
            "SELECT * FROM social_media_posts WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1",
            $tid > 1 ? [$postId, $tid] : [$postId]
        );
        if (!$post) {
            return ['success' => false, 'message' => 'Post not found.'];
        }
        if (($post['status'] ?? '') !== 'scheduled') {
            return ['success' => false, 'message' => 'Only scheduled (approved) posts can be published.'];
        }
        $platform = (string) ($post['platform'] ?? '');
        if ($platform === 'instagram') {
            return $this->publishInstagram($post);
        }
        if ($platform !== 'facebook') {
            return ['success' => false, 'message' => 'Auto-posting is wired for Facebook and Instagram. Post this manually on ' . $platform . ' and mark it posted.'];
        }
        ['page_id' => $pageId, 'token' => $token] = $this->metaCredentials();
        if ($pageId === '' || $token === '') {
            return ['success' => false, 'message' => 'Auto-post not configured. Paste Page ID + Page Token in Social Media Settings (or set META_FB_PAGE_ID / META_ACCESS_TOKEN env), then Publish again — or post manually and mark published.'];
        }
        try {
            $ch = curl_init('https://graph.facebook.com/v21.0/' . urlencode($pageId) . '/feed');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_POSTFIELDS => http_build_query([
                    'message' => (string) ($post['post_content'] ?? ''),
                    'access_token' => $token,
                ]),
            ]);
            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $decoded = is_string($response) ? json_decode($response, true) : null;
            $fbId = is_array($decoded) ? (string) ($decoded['id'] ?? '') : '';
            if ($httpCode === 200 && $fbId !== '') {
                $this->setPostStatus($postId, 'published', null, 'https://www.facebook.com/' . $fbId);
                return ['success' => true, 'message' => 'Posted to Facebook: https://www.facebook.com/' . $fbId];
            }
            $this->setPostStatus($postId, 'failed');
            $metaError = '';
            if (is_array($decoded) && isset($decoded['error']['message'])) {
                $metaError = ' Meta says: ' . mb_substr((string) $decoded['error']['message'], 0, 180);
            }
            return ['success' => false, 'message' => 'Facebook API error (HTTP ' . $httpCode . ').' . $metaError];
        } catch (\Throwable $e) {
            error_log('SocialMediaService::attemptPost: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Auto-post failed: ' . $e->getMessage()];
        }
    }

    // ==================== POSTS / CONTENT ====================

    public function createPost(array $accountId, array $data): int
    {
        $insertData = $this->tenantInsertData();
        $cols = "platform, post_content, image_url, post_url, posted_by, scheduled_date, status";
        $vals = "?, ?, ?, ?, ?, ?, ?";
        $params = [
            $data['platform'] ?? 'facebook',
            $data['post_content'] ?? '',
            $data['image_url'] ?? null,
            $data['post_url'] ?? null,
            $data['posted_by'] ?? null,
            $data['scheduled_date'] ?? null,
            $data['status'] ?? 'draft',
        ];
        if (!empty($insertData)) {
            $cols .= ", " . implode(', ', array_keys($insertData));
            $vals .= ", " . str_repeat('?,', count($insertData) - 1) . '?';
            $params = array_merge($params, array_values($insertData));
        }

        $sql = "INSERT INTO social_media_posts ($cols, engagement_likes, engagement_shares, engagement_comments, created_at) VALUES ($vals, 0, 0, 0, NOW())";
        $this->db->execute($sql, $params);
        return (int)$this->db->lastInsertId();
    }

    public function getPosts(int $limit = 20): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM social_media_posts" . $this->tenantSql() . " ORDER BY created_at DESC LIMIT ?",
            [$limit]
        ) ?: [];
    }

    // ==================== ANALYTICS / INSIGHTS ====================

    public function getAccountInsights(int $accountId, string $period = '7d'): array
    {
        $since = $this->periodToDate($period);
        $leads = $this->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count FROM social_media_leads WHERE account_id = ? AND created_at >= ?" . $this->tenantSql() . " GROUP BY DATE(created_at) ORDER BY date",
            [$accountId, $since]
        );

        $totalLeads = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads WHERE account_id = ?" . $this->tenantSql(), [$accountId])['c'] ?? 0;
        $newLeads = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads WHERE account_id = ? AND status = 'new'" . $this->tenantSql(), [$accountId])['c'] ?? 0;
        $contacted = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads WHERE account_id = ? AND status = 'contacted'" . $this->tenantSql(), [$accountId])['c'] ?? 0;
        $converted = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads WHERE account_id = ? AND status IN ('converted', 'qualified')" . $this->tenantSql(), [$accountId])['c'] ?? 0;

        $account = $this->getAccount($accountId);
        $leadsByStatus = $this->db->fetchAll(
            "SELECT status, COUNT(*) as count FROM social_media_leads WHERE account_id = ?" . $this->tenantSql() . " GROUP BY status",
            [$accountId]
        );

        return [
            'account' => $account,
            'period' => $period,
            'total_leads' => (int)$totalLeads,
            'new_leads' => (int)$newLeads,
            'contacted' => (int)$contacted,
            'converted' => (int)$converted,
            'conversion_rate' => $totalLeads > 0 ? round(($converted / $totalLeads) * 100, 1) : 0,
            'leads_trend' => $leads,
            'leads_by_status' => $leadsByStatus,
        ];
    }

    public function getAllCampaigns(): array
    {
        return $this->db->fetchAll(
            "SELECT c.*, a.account_name FROM social_media_campaigns c" . $this->tenantSqlForAlias("c") . "
              LEFT JOIN social_media_accounts a ON a.id = c.account_id" . $this->tenantSqlForAlias("a") . "
              ORDER BY c.created_at DESC"
        ) ?: [];
    }

    public function getAllInsights(string $period = '7d'): array
    {
        $since = $this->periodToDate($period);
        $tid = $this->tenantId();
        $leads = $this->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count FROM social_media_leads WHERE created_at >= ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " GROUP BY DATE(created_at) ORDER BY date",
            $tid > 1 ? [$since, $tid] : [$since]
        );
        $tp = $tid > 1 ? [$tid] : [];
        $totalLeads = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads" . ($tid > 1 ? " WHERE tenant_id = ?" : ""), $tp)['c'] ?? 0;
        $newLeads = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads WHERE status = 'new'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp)['c'] ?? 0;
        $contacted = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads WHERE status = 'contacted'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp)['c'] ?? 0;
        $converted = $this->db->fetchOne("SELECT COUNT(*) as c FROM social_media_leads WHERE status IN ('converted', 'qualified')" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tp)['c'] ?? 0;
        $leadsByStatus = $this->db->fetchAll("SELECT status, COUNT(*) as count FROM social_media_leads" . ($tid > 1 ? " WHERE tenant_id = ?" : "") . " GROUP BY status", $tp);
        $leadsByAccount = $this->db->fetchAll(
            "SELECT a.account_name, COUNT(*) as count FROM social_media_leads l
             LEFT JOIN social_media_accounts a ON a.id = l.account_id" . ($tid > 1 ? " WHERE l.tenant_id = ?" : "") . "
             GROUP BY l.account_id ORDER BY count DESC",
            $tp
        );
        return [
            'account' => null,
            'period' => $period,
            'total_leads' => (int)$totalLeads,
            'new_leads' => (int)$newLeads,
            'contacted' => (int)$contacted,
            'converted' => (int)$converted,
            'conversion_rate' => $totalLeads > 0 ? round(($converted / $totalLeads) * 100, 1) : 0,
            'leads_trend' => $leads,
            'leads_by_status' => $leadsByStatus,
            'leads_by_account' => $leadsByAccount,
        ];
    }

    // ==================== HELPERS ====================

    private function getConfig(string $key): ?string
    {
        $row = $this->db->fetchOne(
            "SELECT content_value FROM site_content WHERE section = 'social_media' AND content_key = ?",
            [$key]
        );
        return $row['content_value'] ?? null;
    }

    private function httpGet(string $url, array $params): array
    {
        $ch = curl_init($url . '?' . http_build_query($params));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_SSL_VERIFYPEER => false]);
        $resp = curl_exec($ch);
        curl_close($ch);
        return json_decode($resp, true) ?: [];
    }

    private function logSync(int $accountId, string $type, string $status, int $fetched = 0, int $new = 0, int $updated = 0, string $error = null): void
    {
        $insertData = $this->tenantInsertData();
        $cols = "account_id, sync_type, status, records_fetched, records_new, records_updated, error_message";
        $vals = "?, ?, ?, ?, ?, ?, ?";
        $params = [$accountId, $type, $status, $fetched, $new, $updated, $error];
        if (!empty($insertData)) {
            $cols .= ", " . implode(', ', array_keys($insertData));
            $vals .= ", " . str_repeat('?,', count($insertData) - 1) . '?';
            $params = array_merge($params, array_values($insertData));
        }

        $this->db->execute(
            "INSERT INTO social_media_sync_log ($cols, completed_at) VALUES ($vals, ?)",
            array_merge($params, [$status !== 'started' ? date('Y-m-d H:i:s') : null])
        );
    }

    private function periodToDate(string $period): string
    {
        return match($period) {
            '1d' => date('Y-m-d', strtotime('-1 day')),
            '7d' => date('Y-m-d', strtotime('-7 days')),
            '30d' => date('Y-m-d', strtotime('-30 days')),
            '90d' => date('Y-m-d', strtotime('-90 days')),
            default => date('Y-m-d', strtotime('-7 days')),
        };
    }
}
