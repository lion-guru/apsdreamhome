<?php
/**
 * Global reference modules (decision 2026-12-18).
 *
 * POLICY: `global_table => true` is allowed ONLY for reference/dictionary or
 * platform-config tables that hold no per-tenant rows, no money balances, no
 * PII and no secrets. Such modules are READ-ONLY by design (no actions, no
 * create/edit forms). Tables that hold a tenant's operational or financial
 * rows but lack `tenant_id` (messenger_messages - the queue table; the
 * township logs, ivr_flows, chart_of_accounts and ai_employee_tasks were
 * migrated on 2026-12-22) are deliberately NOT exposed - they need a
 * tenant_id migration plus an insert-path audit.
 */
return [
    'locations-states' => [
        'label' => 'States Management',
        'section' => 'colonies',
        'web_url' => '/admin/locations/states',
        'source' => [
            'table' => 'states', 'pk' => 'id', 'tenant_column' => null, 'soft_delete' => null,
            // Geography reference data shared by every tenant.
            'global_table' => true,
        ],
        'list' => [
            'columns' => ['id', 'name', 'code', 'is_active'],
            'search' => ['name', 'code'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['name', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'country_id', 'name', 'code', 'is_active'],
        ],
        'actions' => [],
        'read_only_reason' => 'Shared reference data - edits stay on the web configuration desk.',
    ],
    'locations-districts' => [
        'label' => 'Districts Board',
        'section' => 'colonies',
        'web_url' => '/admin/locations/districts',
        'source' => [
            'table' => 'districts', 'pk' => 'id', 'tenant_column' => null, 'soft_delete' => null,
            'global_table' => true, // geography reference data
        ],
        'list' => [
            'columns' => ['id', 'state_id', 'name', 'code', 'is_active'],
            'search' => ['name', 'code'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['name', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'state_id', 'name', 'code', 'is_active'],
        ],
        'actions' => [],
        'read_only_reason' => 'Shared reference data - edits stay on the web configuration desk.',
    ],
    'roles-reference' => [
        'label' => 'Roles',
        'section' => 'users',
        'web_url' => '/admin/roles',
        'source' => [
            'table' => 'roles', 'pk' => 'id', 'tenant_column' => null, 'soft_delete' => null,
            'global_table' => true, // platform RBAC dictionary (id, name only)
        ],
        'list' => [
            'columns' => ['id', 'name'],
            'search' => ['name'],
            'filters' => [],
            'order' => ['name', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'name'],
        ],
        'actions' => [],
        'read_only_reason' => 'Role definitions are platform-level; permissions are managed on the web RBAC desk.',
    ],
    'mlm-levels' => [
        'label' => 'MLM Level Settings',
        'section' => 'mlm',
        'web_url' => '/admin/mlm-settings/levels',
        'source' => [
            'table' => 'mlm_levels', 'pk' => 'id', 'tenant_column' => null, 'soft_delete' => null,
            'global_table' => true, // plan configuration shared by the MLM engine
        ],
        'list' => [
            'columns' => ['id', 'level_number', 'level_name', 'commission_rate', 'min_business', 'max_business'],
            'search' => ['level_name'],
            'filters' => [],
            'order' => ['level_number', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'plan_id', 'level', 'name', 'level_number', 'level_name',
                'direct_commission_percentage', 'team_commission_percentage',
                'matching_bonus_percentage', 'leadership_bonus_percentage',
                'joining_fee', 'monthly_maintenance', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Plan configuration - changes affect the whole MLM engine and stay on the web desk.',
    ],
];
