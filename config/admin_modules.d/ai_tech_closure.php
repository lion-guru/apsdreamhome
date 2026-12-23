<?php
/**
 * Admin Module Engine registry expansion - AI / AI_TECH closure pass.
 *
 * Only /admin sidebar URLs that the parity ledger still lists as HUB in the
 * ai_tech section (31 entries) - plus AI desks from other sections - were
 * considered. A module is registered only when the screen is a real
 * list/detail desk over a single table that has a live tenant_id column.
 *
 * Every table and column below was verified against the live schema
 * (information_schema, read-only):
 *   - ai_knowledge_base : tenant_id, visibility enum('public','staff','admin'),
 *                         no soft-delete column; the `metadata` blob is
 *                         deliberately never exposed.
 *
 * Registered after a deep pass (the earlier coarse pass had grouped it with
 * analytics pages): /admin/rag renders a per-document inventory of
 * ai_knowledge_base (title/source/tags/visibility/active + chunk and version
 * counts) with a document versions detail page.
 *
 * Deliberately NOT registered (the native section hub stays the destination):
 *   - dashboards / analytics / consoles: /admin/iot (stats + device previews;
 *     device/automation CRUD lives on non-sidebar subpages), /admin/voice-calling,
 *     /admin/push-notifications (templates + campaigns are already MODULEs),
 *     /admin/agentic-ai (agent stats dashboard; conversations/logs subpages are
 *     not sidebar entries), /admin/voice-analytics, /admin/telecalling/dashboard,
 *     /admin/ai-system, /admin/ai-calling (+ /dashboard, /health,
 *     /call-analytics), /admin/sim-calling, /admin/voice-agents,
 *     /admin/ai-analytics/insights, /admin/ai-morning-brief,
 *     /admin/security-test (latest-run console);
 *   - menu/hub pages with no table: /admin/ai/hub, /admin/ai-management;
 *   - chat/tool/calculator pages: /admin/ai/executive-assistant,
 *     /admin/custom-features (neighborhood analytics, investment calculator),
 *     /admin/ai-system/qualifier (filtered leads tool - the unqualified filter
 *     is not expressible in a descriptor) and /admin/ai-system/market-report;
 *   - provider/config/secret pages: /admin/ai-management/integrations
 *     (encrypted API-key column; is_active toggle is its only workflow),
 *     /admin/ai-management/usage-analytics (stub), and (other sections)
 *     /admin/ai_settings, /admin/voice-pipeline, /admin/image-ai;
 *   - /admin/smart-registration : analytics-first dashboard (stat cards,
 *     role/channel charts) over smart_registration_sessions; OTP codes and
 *     session tokens are sensitive and the sessions table is secondary;
 *   - /admin/ai-management/context-memory : ai_context_memory does not exist
 *     in the live database (honest empty state);
 *   - tables without tenant_id (since migrated, 2026-12-22): /admin/ivr-flows
 *     (ivr_flows, ivr_flow_steps), /admin/ai-employee (ai_employees);
 *     ai_employee_tasks migrated 2026-12-22;
 *   - /admin/ai-calling/auto-dialer : operational console over the same
 *     ai_calling_schedule queue already registered as ai-calling-schedule,
 *     with call-placing actions;
 *   - /admin/voice-scheduler, /admin/executive-briefing,
 *     /admin/code-review-schedule : dashboards / markdown report lists.
 */

return [
    // ─────────────────────────── AI / AI_TECH ───────────────────────────
    'ai-rag-knowledge' => [
        'label' => 'RAG Knowledge Base',
        'section' => 'ai_tech',
        'web_url' => '/admin/rag',
        'web_prefix' => '/admin/rag',
        'source' => ['table' => 'ai_knowledge_base', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'source', 'visibility', 'is_active', 'created_at'],
            'search' => ['title', 'source', 'tags'],
            'filters' => [
                'visibility' => ['public' => 'Public', 'staff' => 'Staff', 'admin' => 'Admin'],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            // Narrow table (11 columns): tenant_id and the sensitive
            // `metadata` blob are excluded, leaving 9 honest columns.
            'columns' => ['id', 'title', 'content', 'source', 'tags', 'visibility', 'is_active', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'required' => true, 'max' => 20000],
                    'source' => ['label' => 'Source', 'type' => 'text', 'max' => 100, 'default' => 'manual'],
                    'tags' => ['label' => 'Tags', 'type' => 'textarea', 'max' => 20000, 'help' => 'Comma-separated tags or a JSON list'],
                    'visibility' => ['label' => 'Visibility', 'type' => 'select', 'options' => ['public' => 'Public', 'staff' => 'Staff', 'admin' => 'Admin'], 'default' => 'admin'],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // `metadata` stays off the form: it holds internal embedding data
            // and is filtered as a sensitive column by the API.
            'edit' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'max' => 255],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 20000],
                    'source' => ['label' => 'Source', 'type' => 'text', 'max' => 100],
                    'tags' => ['label' => 'Tags', 'type' => 'textarea', 'max' => 20000],
                    'visibility' => ['label' => 'Visibility', 'type' => 'select', 'options' => ['public' => 'Public', 'staff' => 'Staff', 'admin' => 'Admin']],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Document upload, version rollback and the embedding-model switch stay on the RAG web desk.',
    ],
];
