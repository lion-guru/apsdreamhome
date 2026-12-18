<?php
/**
 * Admin Module Engine registry expansion - HUB closure pass.
 *
 * Only /admin sidebar URLs that the parity ledger still lists as HUB were
 * considered, and only screens that are a real list/detail over a single
 * table with a live tenant_id column were registered here.
 *
 * Every table and column below was verified against the live schema
 * (information_schema, read-only):
 *   - rera_applications   : tenant_id, deleted_at
 *   - audit_logs          : tenant_id
 *   - ai_call_sessions    : tenant_id
 *
 * Deliberately NOT registered (the native section hub stays the destination):
 *   - dashboards/analytics/reports/calculators (erp, ceo, cfo, sales, finance,
 *     lead-to-cash, agent-heatmap, sentiment, lead-fairness, commission-preview,
 *     document-expiry, plot-costs, pricing-preview, analytics-v2, marketing-roi,
 *     campaign-optimizer, smart-registration, colony pipelines, RAG desk, ...);
 *   - provider/config/secret/RBAC screens (service-configs, webhooks,
 *     social-media account tokens, api-keys, gateways, 2fa, roles,
 *     menu-permissions, company-credentials, ai-management/integrations, ...);
 *   - import/upload/generator/tool screens (bulk/property-import, pdfs,
 *     legal/ai-composer, bhulekh, land-plot-link, ivr-flows, custom-features);
 *   - lists over global tables without tenant_id (locations/states,
 *     locations/districts, chart-of-accounts, commission-plans,
 *     mlm-settings/levels, tenants, ai-employees, messenger messages,
 *     township log desks);
 *   - filtered users views already covered by the users module and not
 *     expressible as a fixed filter (mlm/associates, associate-extensions,
 *     business/associates).
 */

return [
    // ─────────────────────────── PROJECTS / LEGAL ───────────────────────────
    'rera-applications' => [
        'label' => 'RERA Registration Desk',
        'section' => 'projects',
        'web_url' => '/admin/rera-registrations',
        'source' => ['table' => 'rera_applications', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'application_no', 'colony_id', 'stage', 'authority', 'applied_date', 'registered_number', 'registered_date'],
            'search' => ['application_no', 'registered_number', 'authority', 'ca_cs_name'],
            'filters' => [
                'stage' => [
                    'preparation' => 'Preparation', 'docs_collecting' => 'Documents collecting',
                    'filed' => 'Filed', 'scrutiny' => 'Scrutiny',
                    'query_raised' => 'Query raised', 'registered' => 'Registered',
                    'rejected' => 'Rejected', 'on_hold' => 'On hold',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'colony_id', 'rera_project_id', 'stage', 'authority', 'application_no',
                'applied_date', 'registered_number', 'registered_date', 'validity_date',
                'govt_fee_amount', 'govt_fee_paid', 'professional_fee_amount', 'professional_fee_paid',
                'ca_cs_name', 'assigned_to', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'RERA filings, queries and registration updates move government fees and legal commitments; they stay on the RERA desk.',
    ],

    // ─────────────────────────── SETTINGS / COMPLIANCE ───────────────────────────
    'activity-log' => [
        'label' => 'Activity History Log',
        'section' => 'settings',
        'web_url' => '/admin/activity-log',
        'source' => ['table' => 'audit_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'action', 'action_type', 'entity_type', 'entity_id', 'user_id', 'status', 'created_at'],
            'search' => ['action', 'entity_type', 'description', 'user_role'],
            'filters' => [
                'action_type' => [
                    'create' => 'Create', 'read' => 'Read', 'update' => 'Update', 'delete' => 'Delete',
                    'login' => 'Login', 'logout' => 'Logout', 'export' => 'Export', 'import' => 'Import',
                    'print' => 'Print', 'approve' => 'Approve', 'reject' => 'Reject',
                    'payment' => 'Payment', 'commission' => 'Commission',
                ],
                'status' => ['success' => 'Success', 'failed' => 'Failed', 'pending' => 'Pending'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'user_role', 'action', 'action_type', 'entity_type', 'entity_id',
                'description', 'ip_address', 'request_method', 'request_url', 'status',
                'error_message', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Audit logs are an append-only compliance trail; nothing is editable.',
    ],

    // ─────────────────────────── AI / AI_TECH ───────────────────────────
    'ai-calling-call-logs' => [
        'label' => 'Voice Call Logs',
        'section' => 'ai_tech',
        'web_url' => '/admin/ai-calling/call-logs',
        'source' => ['table' => 'ai_call_sessions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'session_id', 'phone', 'agent_name', 'call_type', 'status', 'duration_seconds', 'sentiment', 'created_at'],
            'search' => ['session_id', 'phone', 'agent_name'],
            'filters' => [
                'status' => [
                    'scheduled' => 'Scheduled', 'in_progress' => 'In progress',
                    'completed' => 'Completed', 'failed' => 'Failed', 'no_answer' => 'No answer',
                ],
                'call_type' => ['outbound' => 'Outbound', 'inbound' => 'Inbound'],
                'sentiment' => ['positive' => 'Positive', 'neutral' => 'Neutral', 'negative' => 'Negative'],
                'interest_level' => ['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold', 'none' => 'None'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'session_id', 'lead_id', 'agent_name', 'phone', 'call_type', 'status',
                'interest_level', 'customer_response', 'outcome', 'duration_seconds', 'sentiment',
                'sentiment_score', 'ai_summary', 'follow_up_required', 'follow_up_date',
                'scheduled_at', 'started_at', 'ended_at', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Placing calls and writing call outcomes is a live external effect; it stays on the AI calling desk.',
    ],
];
