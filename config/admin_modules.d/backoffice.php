<?php
/**
 * Admin Module Engine registry expansion - back-office sections.
 *
 * Sidebar sections: mlm, legal, marketing, ai/ai_tech, communication,
 * operations, reports, services, valuations, cms, settings, system, saas,
 * users, dashboards and back-office URLs from main.
 *
 * Every descriptor below was derived from the live sidebar URL -> routes/web.php
 * -> controller method -> the table that method actually lists, and every
 * table/column was verified against information_schema (read-only).
 *
 * Rules honoured here:
 *   - tenant_column is the table's real tenant_id (never a literal);
 *   - only explicit column allow-lists (no passwords, tokens, OTP/2FA, PAN,
 *     Aadhaar, API keys, bank account numbers);
 *   - actions are empty unless a raw status/config toggle IS the complete
 *     workflow with no money or service side effects;
 *   - dashboards, analytics, calculators and config forms are left to the
 *     native section hub (HUB) instead of being faked as data lists.
 */

return [
    // ───────────────────────────── MLM ─────────────────────────────
    'mlm-agent-agreements' => [
        'label' => 'Agent Agreements',
        'section' => 'mlm',
        'web_url' => '/admin/agent-agreements',
        'source' => ['table' => 'agent_agreements', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'agent_id', 'property_id', 'agreement_type', 'title', 'commission_pct', 'status', 'start_date', 'end_date'],
            'search' => ['title'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'pending' => 'Pending', 'signed' => 'Signed',
                    'expired' => 'Expired', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'agent_id', 'property_id', 'agreement_type', 'title', 'content',
                'commission_pct', 'commission_amount', 'start_date', 'end_date', 'status',
                'signed_at', 'signed_by_user_id', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Agreement signing/commission capture runs on the MLM agreements desk.',
    ],
    'mlm-commission-calculations' => [
        'label' => 'Commission Calculations',
        'section' => 'mlm',
        'web_url' => '/admin/commission/calculations',
        'source' => ['table' => 'mlm_commission_ledger', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'beneficiary_user_id', 'source_user_name', 'commission_type', 'amount', 'level', 'status', 'period', 'created_at'],
            'search' => ['source_user_name', 'commission_type', 'period'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid',
                    'cancelled' => 'Cancelled', 'clawed_back' => 'Clawed back',
                    'missed' => 'Missed', 'processing' => 'Processing',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'beneficiary_user_id', 'source_user_id', 'source_user_name',
                'commission_type', 'amount', 'payment_amount', 'level', 'property_id',
                'sale_amount', 'commission_percentage', 'rank_at_time', 'period', 'status',
                'approved_by', 'paid_at', 'payout_batch_id', 'booking_id', 'notes',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Commission approval and payout move money; they stay on the commission desk.',
    ],
    'mlm-commission-recalculations' => [
        'label' => 'Commission Recalculations',
        'section' => 'mlm',
        'web_url' => '/admin/commission/recalculations',
        'source' => ['table' => 'commission_recalculations', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'original_ledger_id', 'plan_version', 'original_amount', 'new_amount', 'amount_diff', 'status', 'created_at'],
            'search' => ['reason', 'admin_notes'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'approved' => 'Approved',
                    'rejected' => 'Rejected', 'applied' => 'Applied',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'original_ledger_id', 'new_ledger_id', 'plan_id', 'plan_version',
                'reason', 'original_amount', 'new_amount', 'amount_diff', 'requested_by',
                'approved_by', 'status', 'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Recalculation approval rewrites ledger amounts; it stays on the commission desk.',
    ],
    'mlm-telecaller-commissions' => [
        'label' => 'Telecaller Commissions',
        'section' => 'mlm',
        'web_url' => '/admin/commission/telecaller/commissions',
        'source' => ['table' => 'telecaller_commissions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'telecaller_id', 'lead_id', 'commission_rule_id', 'commission_amount', 'status', 'approved_at', 'created_at'],
            'search' => [],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'telecaller_id', 'lead_id', 'commission_rule_id', 'commission_amount',
                'status', 'approved_by', 'approved_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approve/pay actions release commission money; they stay on the commission desk.',
    ],
    'mlm-rank-criteria' => [
        'label' => 'MLM Rank Criteria',
        'section' => 'mlm',
        'web_url' => '/admin/mlm-rewards',
        'web_prefix' => '/admin/mlm-rewards',
        'source' => ['table' => 'mlm_rank_criteria', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'rank', 'min_monthly_sales', 'min_team_size', 'min_active_downlines', 'min_monthly_commission'],
            'search' => ['rank'],
            'filters' => [],
            'order' => ['id', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'rank', 'min_monthly_sales', 'min_team_size',
                'min_active_downlines', 'min_monthly_commission', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Rank thresholds feed commission calculation; edits stay on the MLM settings desk.',
    ],
    'mlm-rank-upgrades' => [
        'label' => 'Rank Upgrades',
        'section' => 'mlm',
        'web_url' => '/admin/mlm-rewards/upgrades',
        'source' => ['table' => 'mlm_rank_upgrades', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'associate_id', 'old_rank', 'new_rank', 'upgrade_date', 'remarks'],
            'search' => ['old_rank', 'new_rank', 'remarks'],
            'filters' => [],
            'order' => ['upgrade_date', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'associate_id', 'old_rank', 'new_rank', 'upgrade_date', 'remarks', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Rank changes drive commission structure; they stay on the MLM rewards desk.',
    ],
    'mlm-rank-benefits' => [
        'label' => 'Rank Benefits',
        'section' => 'mlm',
        'web_url' => '/admin/mlm/rank-benefits',
        'source' => ['table' => 'mlm_rank_benefits', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'rank_name', 'rank_order', 'min_leg_count', 'min_qualifying_volume', 'direct_sale_pct', 'is_active'],
            'search' => ['rank_name', 'reward_item', 'perks'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['rank_order', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'rank_name', 'rank_order', 'min_leg_count', 'team_requirement',
                'min_qualifying_volume', 'direct_sale_pct', 'reward_item', 'l1_pct', 'l2_pct',
                'l3_pct', 'perks', 'color_code', 'badge_icon', 'is_active', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive']],
        ],
    ],
    'mlm-clawbacks' => [
        'label' => 'Commission Clawbacks',
        'section' => 'mlm',
        'web_url' => '/admin/mlm/clawbacks',
        'source' => ['table' => 'mlm_clawback_log', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'beneficiary_user_id', 'source_user_id', 'original_amount', 'clawback_amount', 'status', 'default_date'],
            'search' => ['reason'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'debited' => 'Debited',
                    'recovered' => 'Recovered', 'written_off' => 'Written off',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'original_ledger_id', 'original_payout_id', 'beneficiary_user_id',
                'source_user_id', 'emi_plan_id', 'emi_installment_id', 'default_date',
                'original_amount', 'clawback_amount', 'reason', 'status', 'recovered_via',
                'recovered_date', 'recovered_amount', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Clawback recovery adjusts money; it stays on the commission desk.',
    ],
    'mlm-reward-history' => [
        'label' => 'Reward History',
        'section' => 'mlm',
        'web_url' => '/admin/mlm/rewards',
        'source' => ['table' => 'reward_history', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'associate_id', 'reward_type', 'points', 'description', 'reward_date'],
            'search' => ['reward_type', 'description'],
            'filters' => [],
            'order' => ['reward_date', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'associate_id', 'reward_type', 'points', 'description', 'source_id', 'source_type', 'reward_date', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Reward issuance credits points; it stays on the MLM rewards desk.',
    ],
    'mlm-payout-batches' => [
        'label' => 'Payout Batches',
        'section' => 'mlm',
        'web_url' => '/admin/payout-batches',
        'source' => ['table' => 'payout_batches', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'batch_name', 'batch_type', 'total_entries', 'total_amount', 'status', 'period_from', 'period_to'],
            'search' => ['batch_name', 'notes'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'pending_approval' => 'Pending approval',
                    'approved' => 'Approved', 'processing' => 'Processing',
                    'completed' => 'Completed', 'rejected' => 'Rejected',
                ],
                'batch_type' => [
                    'commission' => 'Commission', 'salary' => 'Salary',
                    'bonus' => 'Bonus', 'refund' => 'Refund',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'batch_name', 'batch_type', 'total_entries', 'total_amount', 'status',
                'period_from', 'period_to', 'notes', 'created_by', 'approved_by', 'approved_at',
                'processed_by', 'processed_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Batch approval and processing release money; they stay on the payout desk.',
    ],
    'mlm-associate-ranks' => [
        'label' => 'Associate Ranks',
        'section' => 'mlm',
        'web_url' => '/admin/mlm/associate-ranks',
        'source' => ['table' => 'associates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'email', 'phone', 'level', 'status', 'team_size', 'performance_score', 'joining_date'],
            'search' => ['name', 'email', 'phone', 'referral_code'],
            'filters' => [
                'status' => ['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended', 'pending' => 'Pending'],
                'level' => [
                    'associate' => 'Associate', 'senior_associate' => 'Senior associate', 'bdm' => 'BDM',
                    'sr_bdm' => 'Sr. BDM', 'vice_president' => 'Vice president',
                    'president' => 'President', 'site_manager' => 'Site manager',
                ],
                'agent_track' => ['mlm' => 'MLM', 'independent' => 'Independent'],
            ],
            'order' => ['id', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'name', 'email', 'phone', 'level', 'referral_code', 'sponsor_id',
                'status', 'agent_track', 'agent_type', 'brokerage_model', 'brokerage_rate',
                'total_sales', 'commission_earned', 'registration_count', 'team_size',
                'joining_date', 'address', 'performance_score', 'response_time_avg_hours',
                'max_leads_capacity', 'current_leads_count', 'specializations', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Rank promotion is computed by the MLM engine; identity and bank data stay on the web desk.',
    ],
    'mlm-genealogy' => [
        'label' => 'Genealogy Tree',
        'section' => 'mlm',
        'web_url' => '/admin/mlm/genealogy',
        'source' => ['table' => 'mlm_profiles', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_id', 'referral_code', 'sponsor_user_id', 'current_level', 'total_team_size', 'status', 'created_at'],
            'search' => ['referral_code', 'sponsor_code', 'current_level'],
            'filters' => [
                'status' => ['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'],
            ],
            'order' => ['id', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'referral_code', 'sponsor_user_id', 'sponsor_code', 'user_type',
                'current_level', 'rank_updated_at', 'plan_mode', 'total_team_size',
                'direct_referrals', 'total_commission', 'pending_commission', 'lifetime_sales',
                'verification_status', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Sponsor changes move commissions; they stay on the MLM desk.',
    ],
    'mlm-associate-offers' => [
        'label' => 'Associate Festival Offers',
        'section' => 'mlm',
        'web_url' => '/admin/associate-offers',
        'source' => ['table' => 'associate_offers', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'festival_name', 'reward_type', 'reward_value', 'criteria_type', 'status', 'starts_at', 'ends_at'],
            'search' => ['title', 'festival_name', 'description'],
            'filters' => [
                'status' => ['draft' => 'Draft', 'active' => 'Active', 'expired' => 'Expired', 'closed' => 'Closed'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'festival_name', 'description', 'reward_type', 'reward_item',
                'reward_value', 'reward_mode', 'criteria_type', 'criteria_value', 'min_site_visits',
                'colony_id', 'starts_at', 'ends_at', 'banner_image', 'status', 'created_by',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Offer claims disburse rewards; they stay on the offers desk.',
    ],
    'mlm-commission-rules' => [
        'label' => 'Commission Rules',
        'section' => 'mlm',
        'web_url' => '/admin/mlm-settings/rules',
        'source' => ['table' => 'commission_calculation_rules', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'rule_type', 'rule_name', 'rate_percentage', 'output_amount', 'priority', 'is_active'],
            'search' => ['rule_type', 'rule_name'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['priority', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'rule_type', 'rule_name', 'formula', 'conditions', 'output_amount',
                'rate_percentage', 'priority', 'is_active', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive'], 'confirm' => true],
        ],
    ],

    // ───────────────────────────── LEGAL ─────────────────────────────
    'legal-documents' => [
        'label' => 'Legal Documents',
        'section' => 'legal',
        'web_url' => '/admin/legal/dashboard',
        'source' => ['table' => 'legal_documents', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'document_number', 'title', 'category', 'document_type', 'status', 'effective_date', 'expiry_date', 'created_at'],
            'search' => ['title', 'document_number', 'category'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'slug', 'template_id', 'document_number', 'effective_date',
                'expiry_date', 'entity_type', 'customer_id', 'entity_id', 'summary', 'notes',
                'category', 'document_type', 'version', 'is_mandatory', 'applies_to_roles',
                'published_at', 'effective_from', 'expires_at', 'description', 'file_path',
                'status', 'published_date', 'created_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100],
                    'document_type' => ['label' => 'Document type', 'type' => 'text', 'max' => 50, 'default' => 'terms'],
                    'summary' => ['label' => 'Summary', 'type' => 'textarea', 'max' => 2000],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 60000],
                    'effective_date' => ['label' => 'Effective date', 'type' => 'date'],
                    'expiry_date' => ['label' => 'Expiry date', 'type' => 'date'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive'], 'default' => 'active'],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Document generation, KYC and eSign run on the legal desk.',
    ],
    'legal-document-categories' => [
        'label' => 'Document Categories',
        'section' => 'legal',
        'web_url' => '/admin/legal/categories',
        'source' => ['table' => 'legal_document_categories', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'slug', 'parent_id', 'sort_order', 'is_active', 'created_at'],
            'search' => ['name', 'slug'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['sort_order', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'name', 'slug', 'description', 'icon', 'parent_id', 'sort_order', 'is_active', 'created_by', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 100],
                    'slug' => ['label' => 'Slug', 'type' => 'text', 'required' => true, 'max' => 100, 'help' => 'URL-friendly unique key, e.g. sale-deed'],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'icon' => ['label' => 'Icon class', 'type' => 'text', 'max' => 50, 'default' => 'fas fa-file-contract'],
                    'parent_id' => ['label' => 'Parent category ID', 'type' => 'int', 'min' => 1, 'help' => 'Optional - leave empty for a top-level category'],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000, 'default' => 0],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // Edit: required flags omitted on purpose - an omitted field is
            // left unchanged, so a partial edit never fails on NOT NULL columns.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Name', 'type' => 'text', 'max' => 100],
                    'slug' => ['label' => 'Slug', 'type' => 'text', 'max' => 100],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'icon' => ['label' => 'Icon class', 'type' => 'text', 'max' => 50],
                    'parent_id' => ['label' => 'Parent category ID', 'type' => 'int', 'min' => 1],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Category taxonomy is owned by the legal desk.',
    ],
    'legal-clauses' => [
        'label' => 'Clause Library',
        'section' => 'legal',
        'web_url' => '/admin/legal/clauses',
        'source' => ['table' => 'legal_clause_library', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'category_id', 'title', 'tags', 'sort_order', 'is_active', 'created_at'],
            'search' => ['title', 'tags'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['sort_order', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'category_id', 'title', 'content', 'tags', 'sort_order', 'is_active', 'created_by', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'category_id' => ['label' => 'Category ID', 'type' => 'int', 'min' => 1, 'help' => 'Document Categories screen se category ID dekhein'],
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 200],
                    'content' => ['label' => 'Clause text', 'type' => 'textarea', 'required' => true, 'max' => 20000],
                    'tags' => ['label' => 'Tags', 'type' => 'text', 'max' => 500, 'help' => 'Comma-separated tags'],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000, 'default' => 0],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // Edit: required flags omitted on purpose - an omitted field is
            // left unchanged, so a partial edit never fails on NOT NULL columns.
            'edit' => [
                'fields' => [
                    'category_id' => ['label' => 'Category ID', 'type' => 'int', 'min' => 1],
                    'title' => ['label' => 'Title', 'type' => 'text', 'max' => 200],
                    'content' => ['label' => 'Clause text', 'type' => 'textarea', 'max' => 20000],
                    'tags' => ['label' => 'Tags', 'type' => 'text', 'max' => 500],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Clause text is legal-desk owned.',
    ],
    'legal-templates' => [
        'label' => 'Document Templates',
        'section' => 'legal',
        'web_url' => '/admin/legal/templates',
        'source' => ['table' => 'legal_document_templates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'category_id', 'version', 'status', 'is_customer_facing', 'language', 'created_at'],
            'search' => ['name', 'description'],
            'filters' => [
                'status' => ['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived'],
                'language' => ['en' => 'English', 'hi' => 'Hindi'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'category_id', 'name', 'description', 'merge_fields', 'version', 'status',
                'is_customer_facing', 'language', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'category_id' => ['label' => 'Category ID', 'type' => 'int', 'min' => 1, 'help' => 'Document Categories screen se category ID dekhein'],
                    'name' => ['label' => 'Template name', 'type' => 'text', 'required' => true, 'max' => 200],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'content' => ['label' => 'Template body', 'type' => 'textarea', 'required' => true, 'max' => 20000],
                    'merge_fields' => ['label' => 'Merge fields', 'type' => 'textarea', 'max' => 20000, 'help' => 'Placeholders the template expects, e.g. {{customer_name}}'],
                    'version' => ['label' => 'Version', 'type' => 'int', 'min' => 1, 'max' => 100000, 'default' => 1],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived'], 'default' => 'draft'],
                    'is_customer_facing' => ['label' => 'Customer facing', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '0'],
                    'language' => ['label' => 'Language', 'type' => 'select', 'options' => ['en' => 'English', 'hi' => 'Hindi'], 'default' => 'en'],
                ],
            ],
            'edit' => [
                'fields' => [
                    'category_id' => ['label' => 'Category ID', 'type' => 'int', 'min' => 1],
                    'name' => ['label' => 'Template name', 'type' => 'text', 'max' => 200],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'content' => ['label' => 'Template body', 'type' => 'textarea', 'max' => 20000],
                    'merge_fields' => ['label' => 'Merge fields', 'type' => 'textarea', 'max' => 20000],
                    'version' => ['label' => 'Version', 'type' => 'int', 'min' => 1, 'max' => 100000],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived']],
                    'is_customer_facing' => ['label' => 'Customer facing', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No']],
                    'language' => ['label' => 'Language', 'type' => 'select', 'options' => ['en' => 'English', 'hi' => 'Hindi']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Template authoring is a legal-desk workflow.',
    ],
    'legal-ai-prompts' => [
        'label' => 'AI Prompt Templates',
        'section' => 'legal',
        'web_url' => '/admin/legal/ai-prompts',
        'source' => ['table' => 'legal_ai_prompts', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'document_category', 'model', 'temperature', 'is_active', 'created_at'],
            'search' => ['name', 'document_category'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'name', 'description', 'prompt_template', 'document_category', 'model', 'temperature', 'created_by', 'is_active', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Prompt name', 'type' => 'text', 'required' => true, 'max' => 200],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'prompt_template' => ['label' => 'Prompt template', 'type' => 'textarea', 'required' => true, 'max' => 20000],
                    'document_category' => ['label' => 'Document category', 'type' => 'text', 'max' => 100],
                    'model' => ['label' => 'Model', 'type' => 'text', 'max' => 50, 'default' => 'gemini'],
                    'temperature' => ['label' => 'Temperature', 'type' => 'decimal', 'min' => 0, 'max' => 9.99, 'default' => 0.3],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // Edit: required flags omitted on purpose - an omitted field is
            // left unchanged, so a partial edit never fails on NOT NULL columns.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Prompt name', 'type' => 'text', 'max' => 200],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'prompt_template' => ['label' => 'Prompt template', 'type' => 'textarea', 'max' => 20000],
                    'document_category' => ['label' => 'Document category', 'type' => 'text', 'max' => 100],
                    'model' => ['label' => 'Model', 'type' => 'text', 'max' => 50],
                    'temperature' => ['label' => 'Temperature', 'type' => 'decimal', 'min' => 0, 'max' => 9.99],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Prompt templates drive AI document generation; edits stay on the legal desk.',
    ],
    'legal-deadlines' => [
        'label' => 'Legal Deadlines',
        'section' => 'legal',
        'web_url' => '/admin/legal/deadlines',
        'source' => ['table' => 'legal_deadlines', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'legal_type', 'deadline_date', 'assigned_to', 'status', 'created_at'],
            'search' => ['title', 'legal_type'],
            'filters' => [],
            'order' => ['deadline_date', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'title', 'description', 'legal_type', 'deadline_date', 'assigned_to', 'status', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Deadline ownership and filings stay on the legal desk.',
    ],
    'legal-esign-transactions' => [
        'label' => 'eSign Transactions',
        'section' => 'legal',
        'web_url' => '/admin/tools/esign',
        'source' => ['table' => 'esign_transactions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'transaction_id', 'document_type', 'signer_name', 'esign_provider', 'status', 'signed_at', 'created_at'],
            'search' => ['transaction_id', 'signer_name', 'document_type'],
            'filters' => [
                'status' => [
                    'initiated' => 'Initiated', 'pending_otp' => 'Pending OTP',
                    'otp_verified' => 'OTP verified', 'signed' => 'Signed',
                    'failed' => 'Failed', 'expired' => 'Expired', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'booking_id', 'document_id', 'document_type', 'transaction_id',
                'signer_name', 'signer_phone', 'signer_email', 'esign_provider',
                'document_hash', 'document_url', 'signed_document_url', 'status',
                'signed_at', 'expires_at',
                'error_message', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Signing, OTP and provider credentials stay on the eSign desk.',
    ],
    'legal-stamp-duty-rates' => [
        'label' => 'Stamp Duty Rates',
        'section' => 'legal',
        'web_url' => '/admin/tools/stamp-duty',
        'source' => ['table' => 'stamp_duty_rates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'state_name', 'state_code', 'male_rate', 'female_rate', 'registration_rate', 'effective_from', 'is_active'],
            'search' => ['state_name', 'state_code'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['effective_from', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'state_name', 'state_code', 'male_rate', 'female_rate', 'joint_rate',
                'registration_rate', 'circle_rate_multiplier', 'surcharge', 'cess',
                'effective_from', 'effective_to', 'is_active', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive'], 'confirm' => true],
        ],
    ],

    // ───────────────────────────── MARKETING ─────────────────────────────
    'marketing-ads' => [
        'label' => 'Ad Manager',
        'section' => 'marketing',
        'web_url' => '/admin/ads',
        'source' => ['table' => 'ad_placements', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'slot_key', 'title', 'slot_type', 'status', 'views', 'clicks', 'sort_order'],
            'search' => ['slot_key', 'title'],
            'filters' => [
                'status' => ['active' => 'Active', 'inactive' => 'Inactive'],
                'slot_type' => [
                    'banner' => 'Banner', 'sidebar' => 'Sidebar', 'inline' => 'Inline',
                    'popup' => 'Popup', 'footer' => 'Footer',
                ],
            ],
            'order' => ['sort_order', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'slot_key', 'title', 'content', 'image_url', 'link_url', 'slot_type',
                'status', 'sort_order', 'views', 'clicks', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'slot_key' => ['label' => 'Slot key', 'type' => 'text', 'required' => true, 'max' => 50, 'help' => 'Unique placement key, e.g. home_hero_banner'],
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 60000],
                    'image_url' => ['label' => 'Image URL', 'type' => 'text', 'max' => 500],
                    'link_url' => ['label' => 'Link URL', 'type' => 'text', 'max' => 500],
                    'slot_type' => ['label' => 'Slot type', 'type' => 'select', 'options' => [
                        'banner' => 'Banner', 'sidebar' => 'Sidebar', 'inline' => 'Inline', 'popup' => 'Popup', 'footer' => 'Footer',
                    ], 'default' => 'banner'],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000, 'default' => 0],
                ],
            ],
            'edit' => [
                'fields' => [
                    'slot_key' => ['label' => 'Slot key', 'type' => 'text', 'max' => 50],
                    'title' => ['label' => 'Title', 'type' => 'text', 'max' => 255],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 60000],
                    'image_url' => ['label' => 'Image URL', 'type' => 'text', 'max' => 500],
                    'link_url' => ['label' => 'Link URL', 'type' => 'text', 'max' => 500],
                    'slot_type' => ['label' => 'Slot type', 'type' => 'select', 'options' => [
                        'banner' => 'Banner', 'sidebar' => 'Sidebar', 'inline' => 'Inline', 'popup' => 'Popup', 'footer' => 'Footer',
                    ]],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'status', 'options' => ['active' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'status', 'options' => ['inactive' => 'Inactive']],
        ],
    ],
    'marketing-promotional-offers' => [
        'label' => 'Promotional Offers',
        'section' => 'marketing',
        'web_url' => '/admin/promotional-offers',
        'source' => ['table' => 'promotional_offers', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'promo_code', 'discount_type', 'discount_value', 'status', 'valid_from', 'valid_until', 'times_redeemed'],
            'search' => ['title', 'promo_code', 'festival_name'],
            'filters' => [
                'status' => ['active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired'],
                'discount_type' => [
                    'percentage' => 'Percentage', 'flat_amount' => 'Flat amount',
                    'per_sqft' => 'Per sqft', 'gift_item' => 'Gift item',
                    'cashback_wallet' => 'Cashback wallet',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'festival_name', 'description', 'discount_type', 'discount_value',
                'min_booking_amount', 'colony_id', 'promo_code', 'valid_from', 'valid_until',
                'discount_percentage', 'max_redemptions', 'times_redeemed', 'banner_image',
                'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Offer redemption touches booking pricing; it stays on the marketing desk.',
    ],
    'marketing-campaigns' => [
        'label' => 'Marketing Campaigns',
        'section' => 'marketing',
        'web_url' => '/admin/marketing-campaigns',
        'source' => ['table' => 'marketing_campaigns', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'type', 'status', 'total_recipients', 'sent_count', 'opened_count', 'clicked_count', 'created_at'],
            'search' => ['name'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'scheduled' => 'Scheduled', 'sending' => 'Sending',
                    'sent' => 'Sent', 'paused' => 'Paused', 'cancelled' => 'Cancelled',
                ],
                'type' => [
                    'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp',
                    'push' => 'Push', 'multi' => 'Multi-channel',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'type', 'status', 'target_audience',
                'target_filters', 'subject', 'template_id', 'scheduled_at', 'sent_at',
                'completed_at', 'total_recipients', 'sent_count', 'delivered_count',
                'opened_count', 'clicked_count', 'failed_count', 'unsubscribed_count',
                'budget', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Campaign name', 'type' => 'text', 'required' => true, 'max' => 150],
                    'type' => ['label' => 'Channel', 'type' => 'select', 'options' => ['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'push' => 'Push', 'multi' => 'Multi-channel'], 'default' => 'email'],
                    'subject' => ['label' => 'Subject', 'type' => 'text', 'max' => 255],
                    'content' => ['label' => 'Message content', 'type' => 'textarea', 'required' => true, 'max' => 20000],
                    'target_audience' => ['label' => 'Target audience', 'type' => 'text', 'max' => 100],
                ],
            ],
            // Sent campaigns are immutable; only the copy fields are editable.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Campaign name', 'type' => 'text', 'required' => true, 'max' => 150],
                    'subject' => ['label' => 'Subject', 'type' => 'text', 'max' => 255],
                    'target_audience' => ['label' => 'Target audience', 'type' => 'text', 'max' => 100],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Sending a campaign is a live external effect; it stays on the web desk.',
    ],
    'marketing-drip-campaigns' => [
        'label' => 'Drip Campaigns',
        'section' => 'marketing',
        'web_url' => '/admin/drip-campaigns',
        'source' => ['table' => 'drip_campaigns', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'trigger_event', 'status', 'total_enrolled', 'total_completed', 'emails_sent', 'created_at'],
            'search' => ['name'],
            'filters' => [
                'status' => ['draft' => 'Draft', 'active' => 'Active', 'paused' => 'Paused', 'archived' => 'Archived'],
                'trigger_event' => [
                    'new_lead' => 'New lead', 'property_inquiry' => 'Property inquiry',
                    'inactive_lead' => 'Inactive lead', 'post_visit' => 'Post visit',
                    'post_purchase' => 'Post purchase', 'manual' => 'Manual',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'trigger_event', 'status', 'target_filter',
                'total_enrolled', 'total_completed', 'emails_sent', 'is_ab_test',
                'created_by', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Campaign name', 'type' => 'text', 'required' => true, 'max' => 150],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'trigger_event' => ['label' => 'Trigger event', 'type' => 'select', 'options' => ['new_lead' => 'New lead', 'property_inquiry' => 'Property inquiry', 'inactive_lead' => 'Inactive lead', 'post_visit' => 'Post visit', 'post_purchase' => 'Post purchase', 'manual' => 'Manual'], 'default' => 'new_lead'],
                    'target_filter' => ['label' => 'Target filter (JSON)', 'type' => 'textarea', 'max' => 20000, 'help' => 'Audience filter as JSON; leave blank for everyone'],
                ],
            ],
            // Status and A/B flags stay off the form: activating a drip sends
            // real emails, so a created campaign is always a draft.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Campaign name', 'type' => 'text', 'max' => 150],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'trigger_event' => ['label' => 'Trigger event', 'type' => 'select', 'options' => ['new_lead' => 'New lead', 'property_inquiry' => 'Property inquiry', 'inactive_lead' => 'Inactive lead', 'post_visit' => 'Post visit', 'post_purchase' => 'Post purchase', 'manual' => 'Manual']],
                    'target_filter' => ['label' => 'Target filter (JSON)', 'type' => 'textarea', 'max' => 20000],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Toggling a drip sends real emails; it stays on the web desk.',
    ],
    'marketing-social-posts' => [
        'label' => 'Social Content Queue',
        'section' => 'marketing',
        'web_url' => '/admin/social-media/content',
        'source' => ['table' => 'social_media_posts', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'platform', 'post_content', 'status', 'scheduled_date', 'engagement_likes', 'engagement_comments', 'created_at'],
            'search' => ['platform', 'post_content'],
            'filters' => ['status' => ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'failed' => 'Failed']],
            'order' => ['scheduled_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'platform', 'post_content', 'image_url', 'post_url', 'posted_by',
                'scheduled_date', 'status', 'engagement_likes', 'engagement_shares',
                'engagement_comments', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'platform' => ['label' => 'Platform', 'type' => 'text', 'max' => 50, 'default' => 'facebook', 'help' => 'facebook, instagram, linkedin, ...'],
                    'post_content' => ['label' => 'Post content', 'type' => 'textarea', 'max' => 20000],
                    'image_url' => ['label' => 'Image URL', 'type' => 'text', 'max' => 1024],
                    'post_url' => ['label' => 'Post URL', 'type' => 'text', 'max' => 500],
                ],
            ],
            // Status/scheduling and engagement counters stay off the form:
            // publishing is a live external effect owned by the web desk.
            'edit' => [
                'fields' => [
                    'platform' => ['label' => 'Platform', 'type' => 'text', 'max' => 50],
                    'post_content' => ['label' => 'Post content', 'type' => 'textarea', 'max' => 20000],
                    'image_url' => ['label' => 'Image URL', 'type' => 'text', 'max' => 1024],
                    'post_url' => ['label' => 'Post URL', 'type' => 'text', 'max' => 500],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Publishing posts to social channels is a live external effect; it stays on the web desk.',
    ],
    'marketing-strategies' => [
        'label' => 'Marketing Strategies',
        'section' => 'marketing',
        'web_url' => '/admin/marketing/strategies',
        'source' => ['table' => 'marketing_strategies', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'active', 'created_at', 'updated_at'],
            'search' => ['title'],
            'filters' => ['active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'title', 'description', 'image_url', 'active', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'image_url' => ['label' => 'Image URL', 'type' => 'text', 'max' => 500],
                    'active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'active', 'options' => ['0' => 'Inactive']],
        ],
    ],

    // ───────────────────────────── AI / AI_TECH ─────────────────────────────
    'ai-calling-sessions' => [
        'label' => 'AI Call Sessions',
        'section' => 'ai_tech',
        'web_url' => '/admin/ai-calling/sessions',
        'source' => ['table' => 'ai_call_sessions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'session_id', 'agent_name', 'phone', 'call_type', 'status', 'duration_seconds', 'interest_level', 'created_at'],
            'search' => ['session_id', 'phone', 'agent_name'],
            'filters' => [
                'status' => [
                    'scheduled' => 'Scheduled', 'in_progress' => 'In progress',
                    'completed' => 'Completed', 'failed' => 'Failed', 'no_answer' => 'No answer',
                ],
                'call_type' => ['outbound' => 'Outbound', 'inbound' => 'Inbound'],
                'interest_level' => ['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold', 'none' => 'None'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'campaign_id', 'session_id', 'lead_id', 'agent_id', 'agent_type',
                'agent_name', 'phone', 'call_type', 'status', 'ai_agent_id', 'script_code',
                'scheduled_at', 'started_at', 'ended_at', 'duration_seconds', 'customer_response',
                'outcome', 'interest_level', 'follow_up_required', 'follow_up_date', 'ai_summary',
                'last_intent', 'sentiment', 'sentiment_score', 'recording_url', 'recording_duration',
                'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Placing calls is a live external effect; it stays on the AI calling desk.',
    ],
    'ai-calling-extracted-leads' => [
        'label' => 'AI Extracted Leads',
        'section' => 'ai_tech',
        'web_url' => '/admin/ai-calling/extracted-leads',
        'source' => ['table' => 'ai_call_extracted_leads', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'phone', 'city', 'property_interest', 'interest_level', 'quality_score', 'converted', 'extracted_at'],
            'search' => ['name', 'phone', 'email'],
            'filters' => [
                'interest_level' => ['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold'],
                'buying_timeline' => [
                    'immediate' => 'Immediate', '1_month' => '1 month', '3_months' => '3 months',
                    '6_months' => '6 months', 'not_sure' => 'Not sure',
                ],
            ],
            'order' => ['extracted_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'call_session_id', 'session_id', 'lead_id', 'name', 'phone', 'email',
                'property_interest', 'budget_range', 'city', 'state', 'source', 'summary',
                'converted', 'converted_lead_id', 'extracted_at', 'extracted_name',
                'extracted_phone', 'extracted_email', 'extracted_budget', 'extracted_location',
                'extracted_requirements', 'interest_level', 'buying_timeline',
                'property_type_interest', 'is_verified', 'verified_by', 'verified_at',
                'quality_score', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Verifying and converting extracted leads creates CRM records; it stays on the web desk.',
    ],
    'ai-calling-schedule' => [
        'label' => 'AI Calling Schedule',
        'section' => 'ai_tech',
        'web_url' => '/admin/ai-calling/schedule',
        'source' => ['table' => 'ai_calling_schedule', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'phone', 'priority', 'scheduled_date', 'scheduled_time', 'status', 'attempt_count', 'max_attempts'],
            'search' => ['phone', 'notes'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed',
                    'failed' => 'Failed', 'cancelled' => 'Cancelled',
                ],
                'priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'],
            ],
            'order' => ['scheduled_date', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'campaign_id', 'lead_id', 'user_id', 'phone', 'priority',
                'scheduled_date', 'scheduled_time', 'timezone', 'script_template',
                'max_attempts', 'attempt_count', 'last_attempt_at', 'status', 'ai_agent_id',
                'agent_type', 'notes', 'call_session_id', 'result_notes', 'created_by',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'The auto-dialer places real calls; scheduling changes stay on the web desk.',
    ],
    'ai-knowledge-base' => [
        'label' => 'Knowledge Base',
        'section' => 'ai_tech',
        'web_url' => '/admin/knowledge-base-new',
        'source' => ['table' => 'knowledge_base', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'category', 'status', 'views', 'created_at'],
            'search' => ['title', 'category'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'title', 'content', 'category', 'status', 'views', 'created_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 20000],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100, 'default' => 'Getting Started'],
                    // varchar(20), not an enum: free text capped at the column
                    // size; the web desk uses draft / published.
                    'status' => ['label' => 'Status', 'type' => 'text', 'max' => 20, 'default' => 'draft', 'help' => 'draft / published'],
                ],
            ],
            'edit' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'max' => 255],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 20000],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100],
                    'status' => ['label' => 'Status', 'type' => 'text', 'max' => 20, 'help' => 'draft / published'],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Article authoring is a rich-text workflow on the web desk.',
    ],
    'ai-chatbot-logs' => [
        'label' => 'AI Chatbot Logs',
        'section' => 'ai_tech',
        'web_url' => '/admin/ai-management/chatbot-logs',
        'source' => ['table' => 'ai_chatbot_interactions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_id', 'query', 'satisfaction_score', 'response_time', 'created_at'],
            'search' => ['query'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'user_id', 'query', 'response', 'satisfaction_score', 'response_time', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Chatbot transcripts are an audit trail; nothing is editable.',
    ],
    'ai-lead-scores' => [
        'label' => 'AI Lead Scores',
        'section' => 'ai_tech',
        'web_url' => '/admin/ai-management/lead-scores',
        'source' => ['table' => 'ai_lead_scores', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'lead_id', 'score', 'grade', 'intent_score', 'engagement_score', 'confidence', 'scored_at'],
            'search' => ['predicted_action'],
            'filters' => ['grade' => ['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', 'F' => 'F']],
            'order' => ['scored_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'lead_id', 'score', 'factors', 'intent_score', 'engagement_score',
                'budget_score', 'timing_score', 'grade', 'predicted_action', 'confidence', 'scored_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Scores are recomputed by the AI engine, never hand-edited.',
    ],
    'ivr-flows' => [
        'label' => 'IVR Flows',
        'section' => 'ai_tech',
        'web_url' => '/admin/ivr-flows',
        'web_prefix' => '/admin/ivr-flows',
        'source' => ['table' => 'ivr_flows', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'is_active', 'created_at', 'updated_at'],
            'search' => ['name', 'description'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'tenant_id', 'name', 'description', 'welcome_message', 'is_active', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Flow name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 60000],
                    'welcome_message' => ['label' => 'Welcome message', 'type' => 'textarea', 'max' => 60000, 'help' => 'First message the caller hears'],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Flow name', 'type' => 'text', 'max' => 255],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 60000],
                    'welcome_message' => ['label' => 'Welcome message', 'type' => 'textarea', 'max' => 60000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Flow and step editing (menus, routing, prompts) runs on the IVR flows desk.',
    ],
    'ai-employee' => [
        'label' => 'AI Employee Desk',
        'section' => 'system',
        'web_url' => '/admin/ai-employee',
        'source' => ['table' => 'ai_employees', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'role', 'status', 'workload', 'last_active', 'created_at'],
            'search' => ['name', 'role'],
            'filters' => ['status' => ['active' => 'Active', 'paused' => 'Paused', 'offline' => 'Offline']],
            'order' => ['id', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'tenant_id', 'name', 'role', 'status', 'workload', 'last_active', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Activating employees and approving their queued tasks runs on the AI Employee desk.',
    ],

    // ───────────────────────────── COMMUNICATION ─────────────────────────────
    'communication-email-templates' => [
        'label' => 'Email Templates',
        'section' => 'communication',
        'web_url' => '/admin/communication/email-templates',
        'source' => ['table' => 'email_templates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'template_name', 'template_code', 'template_type', 'subject', 'is_active', 'is_default', 'created_at'],
            'search' => ['template_name', 'template_code', 'subject'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'template_name', 'template_code', 'template_type', 'subject',
                'body_text', 'variables', 'is_active', 'is_default', 'created_by',
                'updated_by', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'template_name' => ['label' => 'Template name', 'type' => 'text', 'required' => true, 'max' => 100],
                    'template_code' => ['label' => 'Template code', 'type' => 'text', 'max' => 50, 'help' => 'Unique code the sending code looks up'],
                    'template_type' => ['label' => 'Template type', 'type' => 'select', 'required' => true, 'options' => ['registration' => 'Registration', 'login' => 'Login', 'password_reset' => 'Password reset', 'property_inquiry' => 'Property inquiry', 'payment_success' => 'Payment success', 'payment_failed' => 'Payment failed', 'payment_reminder' => 'Payment reminder', 'booking_confirmation' => 'Booking confirmation', 'property_alert' => 'Property alert', 'newsletter' => 'Newsletter', 'general' => 'General'], 'default' => 'general'],
                    'subject' => ['label' => 'Subject', 'type' => 'text', 'required' => true, 'max' => 200],
                    'html_content' => ['label' => 'HTML content', 'type' => 'textarea', 'required' => true, 'max' => 20000],
                    'body_html' => ['label' => 'HTML body (legacy)', 'type' => 'textarea', 'max' => 20000, 'help' => 'Sender prefers this field when set - keep it in sync with HTML content'],
                    'text_content' => ['label' => 'Text content', 'type' => 'textarea', 'max' => 20000],
                    'body_text' => ['label' => 'Text body (legacy)', 'type' => 'textarea', 'max' => 20000, 'help' => 'Sender prefers this field when set - keep it in sync with Text content'],
                    'variables' => ['label' => 'Variables', 'type' => 'textarea', 'max' => 20000, 'help' => 'Placeholders used by this template, e.g. {{customer_name}}'],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // is_default stays off the form: it decides which template a type
            // uses, a configuration the web desk owns.
            'edit' => [
                'fields' => [
                    'template_name' => ['label' => 'Template name', 'type' => 'text', 'max' => 100],
                    'template_code' => ['label' => 'Template code', 'type' => 'text', 'max' => 50],
                    'template_type' => ['label' => 'Template type', 'type' => 'select', 'options' => ['registration' => 'Registration', 'login' => 'Login', 'password_reset' => 'Password reset', 'property_inquiry' => 'Property inquiry', 'payment_success' => 'Payment success', 'payment_failed' => 'Payment failed', 'payment_reminder' => 'Payment reminder', 'booking_confirmation' => 'Booking confirmation', 'property_alert' => 'Property alert', 'newsletter' => 'Newsletter', 'general' => 'General']],
                    'subject' => ['label' => 'Subject', 'type' => 'text', 'max' => 200],
                    'html_content' => ['label' => 'HTML content', 'type' => 'textarea', 'max' => 20000],
                    'body_html' => ['label' => 'HTML body (legacy)', 'type' => 'textarea', 'max' => 20000],
                    'text_content' => ['label' => 'Text content', 'type' => 'textarea', 'max' => 20000],
                    'body_text' => ['label' => 'Text body (legacy)', 'type' => 'textarea', 'max' => 20000],
                    'variables' => ['label' => 'Variables', 'type' => 'textarea', 'max' => 20000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive']],
        ],
    ],
    'communication-logs' => [
        'label' => 'Communication Logs',
        'section' => 'communication',
        'web_url' => '/admin/communication/logs',
        'source' => ['table' => 'communication_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'channel', 'contact_identifier', 'direction', 'status', 'created_at'],
            'search' => ['contact_identifier', 'message_text'],
            'filters' => [
                'status' => [
                    'received' => 'Received', 'sent' => 'Sent', 'delivered' => 'Delivered',
                    'read' => 'Read', 'failed' => 'Failed',
                ],
                'direction' => ['inbound' => 'Inbound', 'outbound' => 'Outbound'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'channel', 'contact_identifier', 'message_text', 'message_id', 'direction', 'status', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Delivery logs are an audit trail; nothing is editable.',
    ],
    'communication-push-campaigns' => [
        'label' => 'Push Campaigns',
        'section' => 'communication',
        'web_url' => '/admin/push-notifications/campaigns',
        'source' => ['table' => 'push_notification_campaigns', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'channel', 'status', 'total_recipients', 'sent_count', 'failed_count', 'scheduled_at', 'created_at'],
            'search' => ['name'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'scheduled' => 'Scheduled', 'running' => 'Running',
                    'paused' => 'Paused', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
                ],
                'channel' => ['push' => 'Push', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'all' => 'All'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'channel', 'template_id', 'target_type',
                'target_value', 'title', 'body', 'status', 'scheduled_at', 'started_at',
                'completed_at', 'total_recipients', 'sent_count', 'failed_count',
                'opened_count', 'clicked_count', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Launching a campaign sends real notifications; it stays on the web desk.',
    ],
    'communication-push-templates' => [
        'label' => 'Push Templates',
        'section' => 'communication',
        'web_url' => '/admin/push-notifications/templates',
        'source' => ['table' => 'push_notification_templates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'channel', 'subject', 'is_active', 'usage_count', 'created_at'],
            'search' => ['name', 'subject'],
            'filters' => ['channel' => ['push' => 'Push', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'channel', 'subject', 'title', 'body', 'variables',
                'is_active', 'usage_count', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Template name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'channel' => ['label' => 'Channel', 'type' => 'select', 'options' => ['push' => 'Push', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'], 'default' => 'push'],
                    'subject' => ['label' => 'Subject', 'type' => 'text', 'max' => 255],
                    'title' => ['label' => 'Title', 'type' => 'text', 'max' => 255],
                    'body' => ['label' => 'Body', 'type' => 'textarea', 'required' => true, 'max' => 60000],
                    'variables' => ['label' => 'Variables (JSON)', 'type' => 'textarea', 'max' => 5000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive']],
        ],
    ],

    // ───────────────────────────── OPERATIONS ─────────────────────────────
    'operations-ocr-documents' => [
        'label' => 'OCR Documents',
        'section' => 'operations',
        'web_url' => '/admin/ocr',
        'source' => ['table' => 'ocr_documents', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'file_name', 'document_type', 'ocr_status', 'confidence_score', 'validation_status', 'is_verified', 'created_at'],
            'search' => ['file_name', 'original_name'],
            'filters' => [
                'ocr_status' => [
                    'pending' => 'Pending', 'processing' => 'Processing',
                    'completed' => 'Completed', 'failed' => 'Failed',
                ],
                'validation_status' => [
                    'pending' => 'Pending', 'valid' => 'Valid',
                    'invalid' => 'Invalid', 'requires_review' => 'Requires review',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'original_document_id', 'file_name', 'original_name', 'file_size',
                'mime_type', 'document_type', 'ocr_status', 'processing_time',
                'confidence_score', 'validation_status', 'rejection_reason', 'is_verified',
                'verified_by', 'uploaded_by', 'error_message', 'processed_by', 'processed_at',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Upload/approve steps are multipart and move documents; they stay on the web desk.',
    ],
    'operations-ocr-templates' => [
        'label' => 'OCR Templates',
        'section' => 'operations',
        'web_url' => '/admin/ocr/templates',
        'source' => ['table' => 'ocr_templates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'template_name', 'document_type', 'is_active'],
            'search' => ['template_name'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['id', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'template_name', 'document_type', 'field_definitions', 'is_active'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'template_name' => ['label' => 'Template name', 'type' => 'text', 'required' => true, 'max' => 100],
                    'document_type' => ['label' => 'Document type', 'type' => 'text', 'required' => true, 'max' => 50],
                    'field_definitions' => ['label' => 'Field definitions (JSON)', 'type' => 'textarea', 'max' => 60000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Field-definition editing is a structured form on the web desk.',
    ],

    // ───────────────────────────── REPORTS ─────────────────────────────
    'reports-saved-searches' => [
        'label' => 'Saved Searches',
        'section' => 'reports',
        'web_url' => '/admin/saved-searches',
        'source' => ['table' => 'saved_searches', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'entity_type', 'user_id', 'result_count', 'is_favorite', 'is_public', 'last_run_at', 'created_at'],
            'search' => ['name', 'entity_type'],
            'filters' => [
                'is_favorite' => ['1' => 'Favorite', '0' => 'Not favorite'],
                'is_public' => ['1' => 'Public', '0' => 'Private'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'user_role', 'name', 'description', 'entity_type',
                'filters', 'email_alerts', 'result_count', 'last_run_at', 'is_favorite',
                'is_public', 'use_count', 'last_used_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Saved query filters are edited in the reports workspace.',
    ],

    // ───────────────────────────── SERVICES ─────────────────────────────
    'services-enquiries' => [
        'label' => 'Service Enquiries',
        'section' => 'services',
        'web_url' => '/admin/services',
        'source' => ['table' => 'service_interests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'service_type', 'customer_name', 'customer_phone', 'status', 'created_at'],
            'search' => ['customer_name', 'customer_phone'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'contacted' => 'Contacted', 'in_progress' => 'In progress',
                    'completed' => 'Completed', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'lead_id', 'service_type', 'customer_name', 'customer_phone',
                'customer_email', 'status', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Status moves notify customers and vendors; they stay on the services desk.',
    ],
    'services-directory-listings' => [
        'label' => 'Directory Listings',
        'section' => 'services',
        'web_url' => '/admin/directory/listings',
        'source' => ['table' => 'directory_listings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'business_name', 'owner_name', 'category_id', 'city', 'status', 'is_verified', 'rating', 'views'],
            'search' => ['business_name', 'owner_name', 'city'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'category_id', 'user_id', 'business_name', 'owner_name', 'description',
                'phone', 'whatsapp', 'email', 'website', 'address', 'city', 'state', 'pincode',
                'experience_years', 'price_range', 'is_verified', 'is_featured', 'status',
                'views', 'rating', 'review_count', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'category_id' => ['label' => 'Category ID', 'type' => 'int', 'required' => true, 'min' => 1, 'help' => 'Directory Categories screen se category ID dekhein'],
                    'business_name' => ['label' => 'Business name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'owner_name' => ['label' => 'Owner name', 'type' => 'text', 'max' => 255],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'phone' => ['label' => 'Phone', 'type' => 'text', 'max' => 20],
                    'whatsapp' => ['label' => 'WhatsApp', 'type' => 'text', 'max' => 20],
                    'email' => ['label' => 'Email', 'type' => 'email', 'max' => 255],
                    'website' => ['label' => 'Website', 'type' => 'text', 'max' => 500],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 20000],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'state' => ['label' => 'State', 'type' => 'text', 'max' => 100],
                    'pincode' => ['label' => 'Pincode', 'type' => 'text', 'max' => 10],
                    'experience_years' => ['label' => 'Experience (years)', 'type' => 'int', 'min' => 0, 'max' => 100000],
                    'photo' => ['label' => 'Photo URL', 'type' => 'text', 'max' => 500],
                ],
            ],
            // Verification/featured/status and rating counters stay off the
            // form: approval changes what the public directory shows.
            'edit' => [
                'fields' => [
                    'category_id' => ['label' => 'Category ID', 'type' => 'int', 'min' => 1],
                    'business_name' => ['label' => 'Business name', 'type' => 'text', 'max' => 255],
                    'owner_name' => ['label' => 'Owner name', 'type' => 'text', 'max' => 255],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'phone' => ['label' => 'Phone', 'type' => 'text', 'max' => 20],
                    'whatsapp' => ['label' => 'WhatsApp', 'type' => 'text', 'max' => 20],
                    'email' => ['label' => 'Email', 'type' => 'email', 'max' => 255],
                    'website' => ['label' => 'Website', 'type' => 'text', 'max' => 500],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 20000],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'state' => ['label' => 'State', 'type' => 'text', 'max' => 100],
                    'pincode' => ['label' => 'Pincode', 'type' => 'text', 'max' => 10],
                    'experience_years' => ['label' => 'Experience (years)', 'type' => 'int', 'min' => 0, 'max' => 100000],
                    'photo' => ['label' => 'Photo URL', 'type' => 'text', 'max' => 500],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval changes what the public directory shows; it stays on the web desk.',
    ],
    'services-directory-categories' => [
        'label' => 'Directory Categories',
        'section' => 'services',
        'web_url' => '/admin/directory/categories',
        'source' => ['table' => 'directory_categories', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'slug', 'parent_id', 'sort_order', 'is_active', 'created_at'],
            'search' => ['name', 'slug'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['sort_order', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'name', 'slug', 'description', 'icon', 'parent_id', 'sort_order', 'is_active', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Category name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'slug' => ['label' => 'Slug', 'type' => 'text', 'required' => true, 'max' => 255, 'help' => 'URL ke liye unique slug (e.g. plumbers)'],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'icon' => ['label' => 'Icon class', 'type' => 'text', 'max' => 100, 'default' => 'fas fa-building'],
                    'parent_id' => ['label' => 'Parent category ID', 'type' => 'int', 'min' => 1, 'help' => 'Kisi doosri category ke andar rakhna ho to uski ID'],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000, 'default' => 0],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Category name', 'type' => 'text', 'max' => 255],
                    'slug' => ['label' => 'Slug', 'type' => 'text', 'max' => 255],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'icon' => ['label' => 'Icon class', 'type' => 'text', 'max' => 100],
                    'parent_id' => ['label' => 'Parent category ID', 'type' => 'int', 'min' => 1],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive']],
        ],
    ],
    'services-directory-jobs' => [
        'label' => 'Directory Jobs',
        'section' => 'services',
        'web_url' => '/admin/directory/jobs',
        'source' => ['table' => 'directory_jobs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'category', 'job_type', 'location', 'salary_range', 'status', 'created_at'],
            'search' => ['title', 'location'],
            'filters' => [
                'status' => ['active' => 'Active', 'filled' => 'Filled', 'expired' => 'Expired'],
                'job_type' => [
                    'full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract',
                    'gig' => 'Gig', 'internship' => 'Internship',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'listing_id', 'user_id', 'title', 'job_type', 'category', 'description',
                'location', 'salary_range', 'contact_phone', 'contact_person', 'is_seeking',
                'status', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'listing_id' => ['label' => 'Directory listing ID', 'type' => 'int', 'min' => 1, 'help' => 'Optional - links this job to a directory listing'],
                    'title' => ['label' => 'Job title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'job_type' => ['label' => 'Job type', 'type' => 'select', 'options' => ['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'gig' => 'Gig', 'internship' => 'Internship'], 'default' => 'gig'],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'location' => ['label' => 'Location', 'type' => 'text', 'max' => 255],
                    'contact_person' => ['label' => 'Contact person', 'type' => 'text', 'max' => 255],
                    'contact_phone' => ['label' => 'Contact phone', 'type' => 'text', 'max' => 20],
                    'is_seeking' => ['label' => 'Seeking workers', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '1'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'filled' => 'Filled', 'expired' => 'Expired'], 'default' => 'active'],
                ],
            ],
            // Edit: required flags omitted on purpose - an omitted field is
            // left unchanged, so a partial edit never fails on NOT NULL columns.
            'edit' => [
                'fields' => [
                    'listing_id' => ['label' => 'Directory listing ID', 'type' => 'int', 'min' => 1],
                    'title' => ['label' => 'Job title', 'type' => 'text', 'max' => 255],
                    'job_type' => ['label' => 'Job type', 'type' => 'select', 'options' => ['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'gig' => 'Gig', 'internship' => 'Internship']],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 20000],
                    'location' => ['label' => 'Location', 'type' => 'text', 'max' => 255],
                    'contact_person' => ['label' => 'Contact person', 'type' => 'text', 'max' => 255],
                    'contact_phone' => ['label' => 'Contact phone', 'type' => 'text', 'max' => 20],
                    'is_seeking' => ['label' => 'Seeking workers', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No']],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'filled' => 'Filled', 'expired' => 'Expired']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Job moderation and deletion stay on the web desk.',
    ],
    'services-directory-materials' => [
        'label' => 'Material Prices',
        'section' => 'services',
        'web_url' => '/admin/directory/materials',
        'source' => ['table' => 'directory_materials', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'material_name', 'category', 'brand', 'unit', 'price', 'price_date', 'status'],
            'search' => ['material_name', 'brand'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'order' => ['price_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'listing_id', 'material_name', 'category', 'brand', 'unit', 'price',
                'price_date', 'notes', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Price entries feed public estimates; edits stay on the web desk.',
    ],
    'services-directory-reviews' => [
        'label' => 'Directory Reviews',
        'section' => 'services',
        'web_url' => '/admin/directory/reviews',
        'source' => ['table' => 'directory_reviews', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'listing_id', 'reviewer_name', 'rating', 'status', 'created_at'],
            'search' => ['reviewer_name'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'listing_id', 'user_id', 'reviewer_name', 'rating', 'review', 'status', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Approving a review recalculates the listing rating; it stays on the web desk.',
    ],
    'services-channel-partners' => [
        'label' => 'Channel Partners',
        'section' => 'services',
        'web_url' => '/admin/cp-partners',
        'source' => ['table' => 'channel_partners', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'phone', 'commission_rate', 'status', 'total_leads', 'converted_leads', 'created_at'],
            'search' => ['name', 'phone', 'email', 'referral_code'],
            'filters' => ['status' => ['pending' => 'Pending', 'active' => 'Active', 'suspended' => 'Suspended', 'rejected' => 'Rejected']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'phone', 'email', 'commission_rate', 'status', 'referral_code',
                'total_leads', 'converted_leads', 'total_commission', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Partner approval grants referral access; it stays on the web desk.',
    ],
    'services-insurance-claims' => [
        'label' => 'Insurance Claims',
        'section' => 'services',
        'web_url' => '/admin/insurance-claims',
        'source' => ['table' => 'insurance_claims', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'policy_id', 'customer_id', 'claim_type', 'incident_date', 'estimated_loss', 'status', 'created_at'],
            'search' => [],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'under_review' => 'Under review', 'approved' => 'Approved',
                    'rejected' => 'Rejected', 'closed' => 'Closed',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'policy_id', 'customer_id', 'claim_type', 'incident_date',
                'estimated_loss', 'description', 'status', 'payout_amount', 'admin_notes',
                'reviewed_by', 'reviewed_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Claim approval releases payout money; it stays on the insurance desk.',
    ],
    'services-legal-enquiries' => [
        'label' => 'Legal Enquiries',
        'section' => 'services',
        'web_url' => '/admin/legal-enquiries',
        'source' => ['table' => 'legal_enquiries', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'subject', 'legal_service_id', 'user_id', 'status', 'preferred_date', 'created_at'],
            'search' => ['subject'],
            'filters' => ['status' => ['pending' => 'Pending', 'in_review' => 'In review', 'responded' => 'Responded', 'closed' => 'Closed']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'legal_service_id', 'subject', 'message', 'preferred_date',
                'status', 'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Responding to a legal enquiry is a lawyer-owned workflow.',
    ],
    'services-media-bookings' => [
        'label' => 'Media Bookings',
        'section' => 'services',
        'web_url' => '/admin/media-bookings',
        'source' => ['table' => 'media_service_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'customer_id', 'service_type', 'preferred_date', 'status', 'assigned_vendor_id', 'created_at'],
            'search' => ['location_text'],
            'filters' => [
                'status' => ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
                'service_type' => ['photography' => 'Photography', 'videography' => 'Videography', 'photo_video' => 'Photo + video'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_id', 'booking_id', 'service_type', 'preferred_date',
                'location_text', 'notes', 'status', 'assigned_vendor_id', 'admin_notes',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Vendor assignment notifies the customer and vendor; it stays on the web desk.',
    ],
    'services-moving-requests' => [
        'label' => 'Moving Requests',
        'section' => 'services',
        'web_url' => '/admin/moving-requests',
        'source' => ['table' => 'moving_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'from_city', 'to_city', 'move_date', 'budget', 'status', 'assigned_vendor_id', 'created_at'],
            'search' => ['from_city', 'to_city'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'confirmed' => 'Confirmed', 'assigned' => 'Assigned',
                    'completed' => 'Completed', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'booking_id', 'from_city', 'to_city', 'move_date',
                'items_summary', 'budget', 'notes', 'assigned_vendor_id', 'status',
                'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Vendor assignment notifies the customer and vendor; it stays on the web desk.',
    ],
    'services-renovation-requests' => [
        'label' => 'Renovation Requests',
        'section' => 'services',
        'web_url' => '/admin/renovation',
        'source' => ['table' => 'renovation_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'customer_id', 'scope', 'budget_range', 'preferred_start', 'status', 'assigned_vendor_id', 'created_at'],
            'search' => [],
            'filters' => ['status' => ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_id', 'booking_id', 'scope', 'budget_range', 'preferred_start',
                'notes', 'status', 'assigned_vendor_id', 'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Vendor assignment notifies the customer and vendor; it stays on the web desk.',
    ],
    'services-rental-enquiries' => [
        'label' => 'Rental Enquiries',
        'section' => 'services',
        'web_url' => '/admin/rental-enquiries',
        'source' => ['table' => 'rental_enquiries', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'customer_id', 'city', 'property_type', 'budget_monthly', 'status', 'created_at'],
            'search' => ['city'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'under_review' => 'Under review', 'matched' => 'Matched',
                    'closed' => 'Closed', 'cancelled' => 'Cancelled',
                ],
                'property_type' => ['plot' => 'Plot', 'house' => 'House', 'flat' => 'Flat', 'commercial' => 'Commercial', 'other' => 'Other'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_id', 'city', 'property_type', 'budget_monthly',
                'preferred_from', 'notes', 'status', 'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Matching notifies the customer; it stays on the web desk.',
    ],
    'services-rental-listings' => [
        'label' => 'Rental Listings',
        'section' => 'services',
        'web_url' => '/admin/rental-listings',
        'source' => ['table' => 'rental_listings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'property_type', 'city', 'area_sqft', 'expected_rent', 'status', 'created_at'],
            'search' => ['title', 'city'],
            'filters' => [
                'status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'],
                'property_type' => ['plot' => 'Plot', 'house' => 'House', 'flat' => 'Flat', 'commercial' => 'Commercial', 'other' => 'Other'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'owner_id', 'title', 'property_type', 'city', 'area_sqft',
                'expected_rent', 'description', 'status', 'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval publishes the listing; it stays on the web desk.',
    ],
    'services-smart-home-requests' => [
        'label' => 'Smart Home Requests',
        'section' => 'services',
        'web_url' => '/admin/smart-home-requests',
        'source' => ['table' => 'smart_home_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'customer_id', 'device_name', 'preferred_date', 'status', 'created_at'],
            'search' => ['device_name'],
            'filters' => ['status' => ['pending' => 'Pending', 'contacted' => 'Contacted', 'closed' => 'Closed']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_id', 'device_id', 'device_name', 'preferred_date',
                'notes', 'status', 'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Contacting the customer is an external effect; it stays on the web desk.',
    ],

    // ───────────────────────────── VALUATIONS ─────────────────────────────
    'valuations-reports' => [
        'label' => 'Valuation Reports',
        'section' => 'valuations',
        'web_url' => '/admin/property-valuations',
        'source' => ['table' => 'property_valuations', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'property_id', 'user_id', 'estimated_value', 'method', 'confidence_score', 'created_at'],
            'search' => ['method'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'property_id', 'user_id', 'estimated_value', 'method', 'confidence_score', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Valuations are generated by the AI engine; this screen shows the stored reports.',
    ],

    // ───────────────────────────── CMS ─────────────────────────────
    'cms-pages' => [
        'label' => 'Pages Content',
        'section' => 'cms',
        'web_url' => '/admin/pages',
        'source' => ['table' => 'pages', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'slug', 'status', 'created_at', 'updated_at'],
            'search' => ['title', 'slug'],
            'filters' => ['status' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'title', 'slug', 'content', 'meta_description', 'meta_keywords', 'status', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'slug' => ['label' => 'Slug', 'type' => 'text', 'required' => true, 'max' => 255, 'help' => 'URL slug - unique rakhein'],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 100000],
                    'meta_description' => ['label' => 'Meta description', 'type' => 'textarea', 'max' => 500],
                    'meta_keywords' => ['label' => 'Meta keywords', 'type' => 'text', 'max' => 500],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'], 'default' => 'draft'],
                ],
            ],
        ],
        'actions' => [
            'publish' => ['label' => 'Publish', 'type' => 'update', 'field' => 'status', 'options' => ['published' => 'Published']],
            'archive' => ['label' => 'Archive', 'type' => 'update', 'field' => 'status', 'options' => ['archived' => 'Archived'], 'confirm' => true],
            'unpublish' => ['label' => 'Move to draft', 'type' => 'update', 'field' => 'status', 'options' => ['draft' => 'Draft']],
        ],
    ],
    'cms-legal-pages' => [
        'label' => 'Legal Pages Content',
        'section' => 'cms',
        'web_url' => '/admin/legal-pages',
        'source' => ['table' => 'legal_pages', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'page_type', 'title', 'updated_by', 'updated_at'],
            'search' => ['title'],
            'filters' => ['page_type' => ['terms' => 'Terms', 'privacy' => 'Privacy']],
            'order' => ['page_type', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'page_type', 'title', 'content', 'updated_by', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Terms & Privacy text is a lawyer-reviewed workflow.',
    ],
    'cms-site-content' => [
        'label' => 'Site Content Editor',
        'section' => 'cms',
        'web_url' => '/admin/site-content',
        'source' => ['table' => 'site_content', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'section', 'content_key', 'content_type', 'content_group', 'is_active', 'sort_order'],
            'search' => ['section', 'content_key'],
            'filters' => [
                'content_type' => [
                    'text' => 'Text', 'textarea' => 'Textarea', 'image' => 'Image',
                    'number' => 'Number', 'json' => 'JSON',
                ],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['section', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'section', 'content_key', 'content_value', 'content_type',
                'content_group', 'sort_order', 'is_active', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'section' => ['label' => 'Section', 'type' => 'text', 'required' => true, 'max' => 50, 'help' => 'e.g. home, about, contact'],
                    'content_key' => ['label' => 'Content key', 'type' => 'text', 'required' => true, 'max' => 100, 'help' => 'Unique inside the section, e.g. hero_title'],
                    'content_value' => ['label' => 'Value', 'type' => 'textarea', 'max' => 60000],
                    'content_type' => ['label' => 'Type', 'type' => 'select', 'options' => [
                        'text' => 'Text', 'textarea' => 'Textarea', 'image' => 'Image', 'number' => 'Number', 'json' => 'JSON',
                    ], 'default' => 'text'],
                    'content_group' => ['label' => 'Group', 'type' => 'text', 'max' => 50],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000, 'default' => 0],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            'edit' => [
                'fields' => [
                    'section' => ['label' => 'Section', 'type' => 'text', 'max' => 50],
                    'content_key' => ['label' => 'Content key', 'type' => 'text', 'max' => 100],
                    'content_value' => ['label' => 'Value', 'type' => 'textarea', 'max' => 60000],
                    'content_type' => ['label' => 'Type', 'type' => 'select', 'options' => [
                        'text' => 'Text', 'textarea' => 'Textarea', 'image' => 'Image', 'number' => 'Number', 'json' => 'JSON',
                    ]],
                    'content_group' => ['label' => 'Group', 'type' => 'text', 'max' => 50],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive']],
        ],
    ],

    // ───────────────────────────── SETTINGS ─────────────────────────────
    'settings-api-developers' => [
        'label' => 'API Developers',
        'section' => 'settings',
        'web_url' => '/admin/api/developers',
        'source' => ['table' => 'api_developers', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'developer_name', 'email', 'user_id', 'status', 'created_at'],
            'search' => ['developer_name', 'email'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'user_id', 'developer_name', 'email', 'status', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'API keys and credentials stay on the web desk and are never exposed to this engine.',
    ],

    // ───────────────────────────── SYSTEM ─────────────────────────────
    'system-audit-log' => [
        'label' => 'Audit Logs',
        'section' => 'system',
        'web_url' => '/admin/audit-log',
        'source' => ['table' => 'audit_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_id', 'user_role', 'action', 'entity_type', 'entity_id', 'status', 'created_at'],
            'search' => ['action', 'entity_type', 'description'],
            'filters' => [
                'status' => ['success' => 'Success', 'failed' => 'Failed', 'pending' => 'Pending'],
                'action_type' => [
                    'create' => 'Create', 'read' => 'Read', 'update' => 'Update', 'delete' => 'Delete',
                    'login' => 'Login', 'logout' => 'Logout', 'export' => 'Export', 'import' => 'Import',
                    'print' => 'Print', 'approve' => 'Approve', 'reject' => 'Reject',
                    'payment' => 'Payment', 'commission' => 'Commission',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'user_role', 'action', 'action_type', 'entity_type', 'entity_id',
                'description', 'old_values', 'new_values', 'ip_address', 'user_agent',
                'request_url', 'request_method', 'status', 'error_message', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Audit trail is append-only by design.',
    ],

    // ───────────────────────────── SAAS ─────────────────────────────
    'saas-subscription-plans' => [
        'label' => 'Subscription Plans',
        'section' => 'saas',
        'web_url' => '/admin/billing/plans',
        'source' => ['table' => 'subscription_plans', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'slug', 'price_monthly', 'price_yearly', 'currency', 'max_users', 'is_active', 'sort_order'],
            'search' => ['name', 'slug'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['sort_order', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'slug', 'description', 'price_monthly', 'price_yearly', 'currency',
                'max_users', 'max_leads', 'max_properties', 'max_associates', 'storage_limit_mb',
                'api_access', 'api_calls_per_hour', 'requests_per_minute', 'white_label',
                'custom_domain', 'priority_support', 'advanced_analytics', 'mlm_engine',
                'accounting_module', 'ai_features', 'mobile_app', 'is_active', 'sort_order',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Plan pricing changes affect billing for every tenant; they stay on the web desk.',
    ],

    // ───────────────────────────── MAIN (back-office desk) ─────────────────────────────
    'visits' => [
        'label' => 'Property Visits',
        'section' => 'main',
        'web_url' => '/admin/visits',
        'source' => ['table' => 'property_visits', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'customer_name', 'customer_phone', 'property_id', 'visit_date', 'visit_time', 'visit_type', 'status', 'assigned_to'],
            'search' => ['customer_name', 'customer_phone', 'location_address'],
            'filters' => [
                'status' => [
                    'scheduled' => 'Scheduled', 'confirmed' => 'Confirmed', 'completed' => 'Completed',
                    'cancelled' => 'Cancelled', 'rescheduled' => 'Rescheduled', 'no_show' => 'No show',
                ],
                'visit_type' => [
                    'site_visit' => 'Site visit', 'virtual_tour' => 'Virtual tour',
                    'office_meeting' => 'Office meeting', 'follow_up' => 'Follow-up',
                ],
            ],
            'order' => ['visit_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_id', 'lead_id', 'property_id', 'associate_id', 'visit_date',
                'visit_time', 'location_address', 'visit_type', 'status', 'notes',
                'feedback_rating', 'feedback_comments', 'interest_level', 'follow_up_required',
                'follow_up_date', 'created_by', 'assigned_to', 'customer_name',
                'customer_email', 'customer_phone', 'cancellation_reason', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Confirming or completing a visit notifies the customer; it stays on the visits desk.',
    ],

    // ───────────────────────────── FINANCE (tenant_id rollout 2026-12-22) ─────────────────────────────
    // chart_of_accounts gained tenant_id on 2026-12-22 (migration
    // add_tenant_id_chart_of_accounts); the engine now lists it per tenant.
    'chart-of-accounts' => [
        'label' => 'Chart of Accounts',
        'section' => 'finance',
        'web_url' => '/admin/chart-of-accounts',
        'source' => ['table' => 'chart_of_accounts', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'account_code', 'account_name', 'account_type', 'account_category', 'is_active', 'opening_balance', 'current_balance', 'created_at'],
            'search' => ['account_code', 'account_name'],
            'filters' => [
                'account_type' => [
                    'asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity',
                    'income' => 'Income', 'expense' => 'Expense',
                ],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['account_code', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'parent_account_id', 'account_code', 'account_name',
                'account_type', 'account_category', 'is_active', 'opening_balance',
                'current_balance', 'description', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Account codes, activation and balances feed the ledger; create/edit/delete stay on the Chart of Accounts desk.',
    ],
];
