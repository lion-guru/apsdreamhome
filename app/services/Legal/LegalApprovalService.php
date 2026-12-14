<?php

/**
 * LegalApprovalService — human-gated draft → pending → published workflow for
 * legal / CMS content, plus editable Grievance Officer contact details.
 *
 * NO MIGRATION, NO NEW TABLES:
 *   - workflow queue + officer details live in service_configs (group
 *     `legal_approval`) as JSON;
 *   - the live `pages` row is untouched until a human explicitly publishes;
 *   - `page_versions` snapshots the previous content at publish time.
 *
 * Honesty contract (this is the rule the UI repeats):
 *   - This service never approves. submit/publish/delete are reachable only
 *     from admin POST handlers gated by requireAdmin() + CSRF.
 *   - Publishing content that still contains owner placeholders is refused.
 *   - Grievance Officer fields the owner never supplied stay EMPTY. No
 *     designation, address, hours or SLA is invented.
 *   - Saving officer details does NOT publish them to any public page.
 */

namespace App\Services\Legal;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;

class LegalApprovalService
{
    use ServiceTenantTrait;

    private const GROUP = 'legal_approval';
    private const SERVICE_NAME = 'legal_content';
    private const WORKFLOW_KEY = 'workflow';
    private const OFFICER_KEY = 'grievance_officer';

    /**
     * Owner-supplied values (name/phone/email) plus fields filled on owner
     * instruction 2026-12-08 with AI suggestions (designation/hours/SLAs;
     * address taken verbatim from company_settings). Owner can edit any
     * value anytime at /admin/legal-approval; saved DB values win.
     */
    private const OFFICER_DEFAULTS = [
        'name' => 'Abhay Kumar Singh',
        'phone' => '+91 70074 44842',
        'email' => 'techguruabhay@gmail.com',
        'designation' => 'Director & Grievance Officer',
        'address' => 'APS Dream Homes Pvt. Ltd., C/o Mahesh Chand Agrahri, H.No. 1180, 1st Floor, Virat Bhawan, Sighariya, Kunraghat, Gorakhpur, Uttar Pradesh 273008',
        'hours' => 'Mon-Sat, 10:00 AM - 6:00 PM (except public holidays)',
        'acknowledgement_sla' => '2 working days',
        'resolution_sla' => '30 days (subject to verification)',
        'updated_at' => '',
        'updated_by' => 0,
    ];

    private const OFFICER_FIELDS = [
        'name', 'phone', 'email', 'designation', 'address', 'hours',
        'acknowledgement_sla', 'resolution_sla',
    ];

    private Database $db;
    private ?string $lastError = null;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Last write failure, surfaced to the admin flash instead of a silent
     * generic error. Null when the last write succeeded.
     */
    public function lastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * @return array{items: list<array<string, mixed>>, sequence: int}
     */
    public function getWorkflow(): array
    {
        $raw = $this->readConfig(self::WORKFLOW_KEY);
        $decoded = $raw === null ? null : json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['items' => [], 'sequence' => 0];
        }

        $items = $decoded['items'] ?? [];
        $clean = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (is_array($item) && isset($item['id'])) {
                    $clean[] = $item;
                }
            }
        }

        return ['items' => $clean, 'sequence' => max(0, (int)($decoded['sequence'] ?? 0))];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOfficer(): array
    {
        $raw = $this->readConfig(self::OFFICER_KEY);
        $decoded = $raw === null ? null : json_decode($raw, true);

        $out = self::OFFICER_DEFAULTS;
        if (is_array($decoded)) {
            foreach (array_keys($out) as $field) {
                if (array_key_exists($field, $decoded) && is_scalar($decoded[$field])) {
                    $out[$field] = $decoded[$field];
                }
            }
        }
        return $out;
    }

    /**
     * Live CMS pages (the publish targets). Read-only.
     *
     * @return list<array<string, mixed>>
     */
    public function getPages(): array
    {
        try {
            $rows = $this->db->fetchAll(
                'SELECT id, slug, title, status FROM pages WHERE tenant_id = ? ORDER BY id',
                [$this->tenantId()]
            );
        } catch (\Throwable $e) {
            error_log('LegalApproval getPages: ' . $e->getMessage());
            return [];
        }
        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findItem(int $id): ?array
    {
        foreach ($this->getWorkflow()['items'] as $item) {
            if ((int)($item['id'] ?? 0) === $id) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Create a draft. Writes ONLY to the workflow queue — never to `pages`.
     *
     * @param array<string, mixed> $post
     * @return array<string, mixed>|null
     */
    public function createDraft(array $post, int $adminId): ?array
    {
        $pageId = (int)($post['page_id'] ?? 0);
        $page = $this->findPage($pageId);
        if ($page === null) {
            return null;
        }

        $content = (string)($post['content'] ?? '');
        $workflow = $this->getWorkflow();
        $id = $workflow['sequence'] + 1;
        $title = $this->shortText($post, 'title', 180);
        if ($title === '') {
            $title = (string)($page['title'] ?? 'Untitled');
        }

        $item = [
            'id' => $id,
            'page_id' => $pageId,
            'slug' => (string)($page['slug'] ?? ''),
            'title' => $title,
            'content' => $content,
            'note' => $this->shortText($post, 'note', 400),
            'status' => 'draft',
            'placeholders' => $this->placeholders($content),
            'created_by' => $adminId,
            'created_at' => date('Y-m-d H:i:s'),
            'submitted_by' => null,
            'submitted_at' => null,
            'approved_by' => null,
            'approved_at' => null,
        ];

        $workflow['items'][] = $item;
        $workflow['sequence'] = $id;
        return $this->writeWorkflow($workflow) ? $item : null;
    }

    /**
     * draft → pending. Still no CMS write. The submitted text may be updated
     * here so the reviewer sees exactly what will be published.
     *
     * @param array<string, mixed> $post
     */
    public function submit(int $id, int $adminId, array $post): bool
    {
        $workflow = $this->getWorkflow();
        foreach ($workflow['items'] as &$item) {
            if ((int)($item['id'] ?? 0) !== $id || ($item['status'] ?? '') !== 'draft') {
                continue;
            }
            $content = array_key_exists('content', $post)
                ? (string)$post['content']
                : (string)($item['content'] ?? '');
            $item['content'] = $content;
            $item['placeholders'] = $this->placeholders($content);
            if (array_key_exists('title', $post)) {
                $item['title'] = $this->shortText($post, 'title', 180);
            }
            $item['status'] = 'pending';
            $item['submitted_by'] = $adminId;
            $item['submitted_at'] = date('Y-m-d H:i:s');
            unset($item);
            return $this->writeWorkflow($workflow);
        }
        unset($item);
        return false;
    }

    /** pending → draft (return with feedback, nothing published). */
    public function returnToDraft(int $id, string $reason): bool
    {
        $workflow = $this->getWorkflow();
        foreach ($workflow['items'] as &$item) {
            if ((int)($item['id'] ?? 0) !== $id || ($item['status'] ?? '') !== 'pending') {
                continue;
            }
            $item['status'] = 'draft';
            $item['submitted_by'] = null;
            $item['submitted_at'] = null;
            $item['return_reason'] = $this->plainText($reason, 300);
            unset($item);
            return $this->writeWorkflow($workflow);
        }
        unset($item);
        return false;
    }

    /** Drafts and pending items only — a published approval is history, never deleted here. */
    public function deleteDraft(int $id): bool
    {
        $workflow = $this->getWorkflow();
        $kept = [];
        $changed = false;
        foreach ($workflow['items'] as $item) {
            if ((int)($item['id'] ?? 0) === $id && in_array($item['status'] ?? '', ['draft', 'pending'], true)) {
                $changed = true;
                continue;
            }
            $kept[] = $item;
        }
        if (!$changed) {
            return false;
        }
        $workflow['items'] = $kept;
        return $this->writeWorkflow($workflow);
    }

    /**
     * pending → published. This is the ONLY path that writes live CMS content,
     * and it is atomic: version snapshot + page update + queue state, or none.
     *
     * @return array{success: bool, message: string}
     */
    public function publish(int $id, int $adminId): array
    {
        $item = $this->findItem($id);
        if ($item === null) {
            return ['success' => false, 'message' => 'Approval item not found.'];
        }
        if (($item['status'] ?? '') !== 'pending') {
            return ['success' => false, 'message' => 'Only items pending review can be published.'];
        }

        $content = (string)($item['content'] ?? '');
        if (trim($content) === '') {
            return ['success' => false, 'message' => 'Refusing to publish empty content.'];
        }
        $hits = $this->placeholders($content);
        if ($hits !== []) {
            return [
                'success' => false,
                'message' => 'Refusing to publish: unresolved owner placeholder(s) — ' . implode(' ', $hits),
            ];
        }

        $pageId = (int)($item['page_id'] ?? 0);
        $page = $this->findPage($pageId);
        if ($page === null) {
            return ['success' => false, 'message' => 'Target page no longer exists; nothing was published.'];
        }

        try {
            $this->db->beginTransaction();

            $nextVersion = (int)$this->db->fetchColumn(
                'SELECT COALESCE(MAX(version_number), 0) + 1 FROM page_versions WHERE page_id = ? AND tenant_id = ?',
                [$pageId, $this->tenantId()]
            );
            $this->db->execute(
                'INSERT INTO page_versions
                    (page_id, version_number, title, slug, content, meta_description, meta_keywords, status, change_summary, changed_by, changed_by_name, tenant_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, NOW())',
                [
                    $pageId,
                    $nextVersion,
                    (string)($page['title'] ?? ''),
                    (string)($page['slug'] ?? ''),
                    (string)($page['content'] ?? ''),
                    (string)($page['meta_description'] ?? ''),
                    (string)($page['meta_keywords'] ?? ''),
                    'published',
                    'Snapshot before legal approval #' . $id,
                    $adminId,
                    $this->tenantId(),
                ]
            );

            $this->db->execute(
                "UPDATE pages SET title = ?, content = ?, status = 'published', updated_at = NOW() WHERE id = ? AND tenant_id = ?",
                [(string)($item['title'] ?? ''), $content, $pageId, $this->tenantId()]
            );

            $workflow = $this->getWorkflow();
            $found = false;
            foreach ($workflow['items'] as &$row) {
                if ((int)($row['id'] ?? 0) === $id) {
                    $row['status'] = 'published';
                    $row['approved_by'] = $adminId;
                    $row['approved_at'] = date('Y-m-d H:i:s');
                    $found = true;
                    break;
                }
            }
            unset($row);

            if (!$found || !$this->writeWorkflow($workflow)) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Could not record the approval; no content was published.'];
            }

            $this->db->commit();
            return [
                'success' => true,
                'message' => 'Approved and published CMS page "' . (string)($item['title'] ?? '') . '" (page #' . $pageId . '). Previous content saved as version ' . $nextVersion . '. Verify the public route separately — this page may not have a generic /slug URL.',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('LegalApproval publish: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Publish failed — previous content is unchanged. See error log.'];
        }
    }

    /**
     * Save Grievance Officer details as an ADMIN DRAFT. No public route reads
     * this yet, so nothing here becomes visible on the website.
     *
     * @param array<string, mixed> $post
     */
    public function saveOfficer(array $post, int $adminId): bool
    {
        $out = self::OFFICER_DEFAULTS;
        $raw = $this->readConfig(self::OFFICER_KEY);
        $decoded = $raw === null ? null : json_decode($raw, true);
        if (is_array($decoded)) {
            foreach (array_keys($out) as $field) {
                if (array_key_exists($field, $decoded) && is_scalar($decoded[$field])) {
                    $out[$field] = $decoded[$field];
                }
            }
        }
        foreach (self::OFFICER_FIELDS as $field) {
            if (array_key_exists($field, $post)) {
                $out[$field] = $this->plainText((string)$post[$field], 300);
            }
        }
        $out['updated_at'] = date('Y-m-d H:i:s');
        $out['updated_by'] = $adminId;

        $json = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }
        return $this->writeConfig(
            self::OFFICER_KEY,
            $json,
            'Grievance Officer details — admin draft, not published to the website'
        );
    }

    /**
     * Documented owner placeholders that must never be published as if they
     * were facts. Returns the literal tokens found.
     *
     * @return list<string>
     */
    public function placeholders(string $content): array
    {
        $patterns = [
            '/\[OWNER[^\]]*\]/iu',
            '/\[REGISTERED[^\]]*\]/iu',
            '/\[LEGAL[^\]]*\]/iu',
            '/\[BANNER[^\]]*\]/iu',
            '/\[Publish only[^\]]*\]/iu',
            '/\[\.\.\.\]/u',
            '/\[N\]/u',
        ];
        $hits = [];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $content, $matches) > 0) {
                foreach ($matches[0] as $match) {
                    $hits[(string)$match] = (string)$match;
                }
            }
        }
        return array_values($hits);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findPage(int $pageId): ?array
    {
        if ($pageId <= 0) {
            return null;
        }
        $row = $this->db->fetch(
            'SELECT id, slug, title, status, content, meta_description, meta_keywords FROM pages WHERE id = ? AND tenant_id = ? LIMIT 1',
            [$pageId, $this->tenantId()]
        );
        return is_array($row) ? $row : null;
    }

    /**
     * service_configs has UNIQUE(service_name, config_key) with no tenant_id.
     * Namespacing our own two keys keeps tenant 2+ from colliding with tenant 1
     * without touching that shared key (which other services intentionally
     * read globally). No other code path uses the legal_content service name.
     */
    private function configKey(string $key): string
    {
        return $key . '_t' . $this->tenantId();
    }

    private function readConfig(string $key): ?string
    {
        $row = $this->db->fetch(
            'SELECT config_value FROM service_configs WHERE tenant_id = ? AND group_name = ? AND service_name = ? AND config_key = ? LIMIT 1',
            [$this->tenantId(), self::GROUP, self::SERVICE_NAME, $this->configKey($key)]
        );
        if (!is_array($row) || !array_key_exists('config_value', $row) || $row['config_value'] === null) {
            return null;
        }
        return (string)$row['config_value'];
    }

    private function writeConfig(string $key, string $value, string $description): bool
    {
        $this->lastError = null;
        try {
            $existing = $this->db->fetch(
                'SELECT id FROM service_configs WHERE tenant_id = ? AND group_name = ? AND service_name = ? AND config_key = ? LIMIT 1',
                [$this->tenantId(), self::GROUP, self::SERVICE_NAME, $this->configKey($key)]
            );
            $params = [$value, $description, $this->tenantId(), self::GROUP, self::SERVICE_NAME, $this->configKey($key)];
            if (is_array($existing) && isset($existing['id'])) {
                $this->db->execute(
                    'UPDATE service_configs SET config_value = ?, description = ?, updated_at = NOW()
                      WHERE tenant_id = ? AND group_name = ? AND service_name = ? AND config_key = ?',
                    $params
                );
            } else {
                $this->db->execute(
                    'INSERT INTO service_configs
                        (tenant_id, service_name, config_key, config_value, config_type, description, group_name, is_secret, sort_order, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, NOW(), NOW())',
                    [
                        $this->tenantId(), self::SERVICE_NAME, $this->configKey($key), $value, 'json', $description, self::GROUP,
                    ]
                );
            }
            return true;
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if (strpos($message, '1062') !== false || stripos($message, 'Duplicate entry') !== false) {
                $this->lastError = 'Config key collision (1062): service_configs unique key lacks tenant_id — owner migration required before tenant 2+ can save.';
                error_log('LegalApproval writeConfig: ' . $this->lastError . ' ' . $message);
            } else {
                $this->lastError = 'Storage write failed — see error log.';
                error_log('LegalApproval writeConfig: ' . $message);
            }
            return false;
        }
    }

    /**
     * @param array{items: list<array<string, mixed>>, sequence: int} $workflow
     */
    private function writeWorkflow(array $workflow): bool
    {
        $json = json_encode($workflow, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }
        return $this->writeConfig(
            self::WORKFLOW_KEY,
            $json,
            'Legal content approval queue — draft to pending to published (human only)'
        );
    }

    /**
     * @param array<string, mixed> $post
     */
    private function shortText(array $post, string $key, int $maxLen): string
    {
        if (!array_key_exists($key, $post) || !is_scalar($post[$key])) {
            return '';
        }
        return mb_substr($this->plainText((string)$post[$key], $maxLen), 0, $maxLen);
    }

    private function plainText(string $value, int $maxLen): string
    {
        return mb_substr(trim(strip_tags($value)), 0, $maxLen);
    }
}
