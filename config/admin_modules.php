<?php
/**
 * Admin Module Engine registry.
 *
 * This file is CODE-OWNED configuration, never user input. The mobile admin
 * engine (app/Http/Controllers/Api/AdminModuleApiController.php) builds every
 * query from these descriptors, so:
 *   - table/column/order names only ever come from here (never from a request);
 *   - every request value is bound with a PDO placeholder;
 *   - tenant_column is mandatory unless the table is genuinely global, and is
 *     then scoped with the authenticated tenant id;
 *   - list/detail columns are explicit allow-lists, so secrets (passwords,
 *     tokens, 2FA secrets) can never leak by accident;
 *   - actions are optional and deliberately conservative. A raw UPDATE is only
 *     registered where it IS the complete workflow (editorial/config toggles).
 *     Anything with money or service side effects stays on its bespoke mobile
 *     desk or the web desk until a `service` action with tests is registered.
 *
 * Descriptor shape:
 *   label, section, web_url (exact sidebar URL), web_prefix (optional sub-page
 *   prefix), read_only_reason (optional string shown in the app),
 *   source: [table, pk, tenant_column|null, soft_delete|null],
 *   list:   [columns[], search[], filters{col: options|null}, order [col, dir]],
 *   detail: [columns[]],
 *   actions: {
 *      key: [label, type: 'update'|'service', field, options{value: label},
 *            service, method, args['id'], requires_edit?, confirm?]
 *      (requires_edit defaults to true for updates, false for services)
 *   }
 */

$modules = [
    // ─────────────────────────── CRM ───────────────────────────
    'leads' => [
        'label' => 'Leads Manager',
        'section' => 'crm',
        'web_url' => '/admin/leads',
        'web_prefix' => '/admin/leads',
        'source' => [
            'table' => 'leads', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at',
            // Web Lead desk row visibility: non-admin roles only see their own
            // leads. The web's manager branch uses users.reports_to, which does
            // not exist in the schema (verified 2026-12-18) - self scope is the
            // safe subset; switch mode to self_team if that column is added.
            'scope' => ['column' => 'assigned_to', 'mode' => 'self'],
        ],
        'list' => [
            'columns' => ['id', 'lead_number', 'name', 'phone', 'status', 'priority', 'assigned_to', 'created_at'],
            'search' => ['lead_number', 'name', 'phone', 'email'],
            'filters' => [
                'status' => [
                    'new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified',
                    'proposal' => 'Proposal', 'negotiation' => 'Negotiation', 'closed_won' => 'Won',
                    'closed_lost' => 'Lost', 'nurture' => 'Nurture', 'pending' => 'Pending',
                    'follow_up' => 'Follow-up', 'converted' => 'Converted',
                    'not_interested' => 'Not interested', 'site_visit' => 'Site visit',
                ],
                'priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'lead_number', 'name', 'email', 'phone', 'company', 'city', 'state',
                'source', 'status', 'priority', 'assigned_to', 'budget_range',
                'location_preference', 'colony_id', 'lead_score', 'notes',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [
            // First service-backed action: recomputable churn cache (safe to
            // re-run; upsert by lead). No money, no external effect.
            'rescore-churn' => [
                'label' => 'Re-score churn risk',
                'type' => 'service',
                'service' => 'App\\Services\\AI\\LeadChurnPredictionService',
                'method' => 'predict',
                'args' => ['id'],
                'confirm' => false,
            ],
            // Read-only advisory: ranks the best-fit team for this lead.
            // Never assigns anything - the admin decides.
            'suggest-assignees' => [
                'label' => 'Suggest best team',
                'type' => 'service',
                'service' => 'App\\Services\\AI\\SmartLeadAssignmentService',
                'method' => 'recommendForLead',
                'args' => ['id'],
                'requires_edit' => false, // read-only advisory
                'confirm' => false,
            ],
        ],
    ],
    'inquiries' => [
        'label' => 'Enquiries',
        'section' => 'crm',
        'web_url' => '/admin/inquiries',
        'source' => ['table' => 'inquiries', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'phone', 'subject', 'type', 'status', 'priority', 'created_at'],
            'search' => ['name', 'phone', 'email', 'subject'],
            'filters' => [
                'status' => [
                    'new' => 'New', 'pending' => 'Pending', 'contacted' => 'Contacted',
                    'in_progress' => 'In progress', 'completed' => 'Completed', 'closed' => 'Closed',
                ],
                'priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'email', 'phone', 'subject', 'message', 'type', 'status',
                'priority', 'assigned_to', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Reply/follow-up workflow lives on the Enquiries desk.',
    ],
    'support-tickets' => [
        'label' => 'Support Tickets',
        'section' => 'crm',
        'web_url' => '/admin/support-tickets',
        'source' => ['table' => 'support_tickets', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'ticket_number', 'subject', 'category', 'status', 'priority', 'assigned_to', 'created_at'],
            'search' => ['ticket_number', 'subject'],
            'filters' => [
                'status' => [
                    'open' => 'Open', 'in_progress' => 'In progress',
                    'waiting_customer' => 'Waiting customer', 'resolved' => 'Resolved', 'closed' => 'Closed',
                ],
                'priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'ticket_number', 'user_id', 'booking_id', 'subject', 'category',
                'message', 'internal_notes', 'status', 'priority', 'assigned_to',
                'sla_deadline', 'sla_breached', 'created_at', 'updated_at', 'resolved_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Replies, assignment and status transitions run on the Support desk.',
    ],
    'site-visits' => [
        'label' => 'Site Visits',
        'section' => 'crm',
        'web_url' => '/admin/site-visits',
        'source' => ['table' => 'site_visits', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'visitor_name', 'visitor_phone', 'colony_id', 'visit_date', 'status', 'assigned_to', 'created_at'],
            'search' => ['visitor_name', 'visitor_phone'],
            'filters' => [],
            'order' => ['visit_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'visitor_name', 'visitor_phone', 'visitor_email', 'colony_id', 'plot_id',
                'visit_date', 'visit_time', 'status', 'assigned_to', 'outcome', 'outcome_notes',
                'notes', 'created_at', 'completed_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Dispatch and outcome capture live on the Site Visits desk.',
    ],
    'kyc-requests' => [
        'label' => 'KYC Verification',
        'section' => 'crm',
        'web_url' => '/admin/kyc',
        'source' => ['table' => 'kyc_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_id', 'legal_name', 'status', 'verified_at', 'created_at'],
            'search' => ['legal_name'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'legal_name', 'status', 'reason',
                'verified_by', 'verified_at', 'rejection_reason', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Identity documents stay on the KYC desk (PAN/Aadhaar are not exposed to this engine).',
    ],
    'deals' => [
        'label' => 'Deals Board',
        'section' => 'crm',
        'web_url' => '/admin/deals',
        'source' => ['table' => 'deals', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'deal_name', 'deal_value', 'status', 'assigned_to', 'expected_close_date', 'created_at'],
            'search' => ['deal_name'],
            'filters' => ['status' => ['active' => 'Active', 'won' => 'Won', 'lost' => 'Lost', 'cancelled' => 'Cancelled']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'lead_id', 'deal_name', 'deal_value', 'stage_id', 'assigned_to', 'agent_id',
                'probability', 'expected_close_date', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Stage changes drive commissions; they stay on the Deals desk.',
    ],

    // ─────────────────────── COLONIES / PLOTS ───────────────────────
    'colonies' => [
        'label' => 'Colony Management',
        'section' => 'colonies',
        'web_url' => '/admin/colonies',
        'web_prefix' => '/admin/colonies',
        'source' => ['table' => 'colonies', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'name', 'city', 'state', 'status', 'total_plots', 'available_plots', 'is_active', 'created_at'],
            'search' => ['name', 'city'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'address', 'city', 'state', 'pincode',
                'total_plots', 'available_plots', 'total_area_acres', 'status', 'is_active',
                'starting_price', 'contact_phone', 'contact_email', 'phase', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Colony name', 'type' => 'text', 'required' => true, 'max' => 150],
                    'district_id' => ['label' => 'District ID', 'type' => 'int', 'required' => true, 'min' => 1, 'help' => 'Districts Board screen se district ID dekhein'],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'state' => ['label' => 'State', 'type' => 'text', 'max' => 100],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 500],
                    'pincode' => ['label' => 'Pincode', 'type' => 'text', 'max' => 10],
                    'contact_phone' => ['label' => 'Contact phone', 'type' => 'text', 'max' => 20],
                    'contact_email' => ['label' => 'Contact email', 'type' => 'email', 'max' => 150],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 5000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // Descriptive fields only. Pricing, RERA and legal columns are
            // legal-desk owned and deliberately absent from this form.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Colony name', 'type' => 'text', 'required' => true, 'max' => 150],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'state' => ['label' => 'State', 'type' => 'text', 'max' => 100],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 500],
                    'pincode' => ['label' => 'Pincode', 'type' => 'text', 'max' => 10],
                    'contact_phone' => ['label' => 'Contact phone', 'type' => 'text', 'max' => 20],
                    'contact_email' => ['label' => 'Contact email', 'type' => 'email', 'max' => 150],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 5000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [
            // Read-only AI projection (pure compute, no writes).
            'forecast-demand' => [
                'label' => 'Forecast demand',
                'type' => 'service',
                'service' => 'App\\Services\\AI\\DemandForecastService',
                'method' => 'forecastColony',
                'args' => ['id'],
                'requires_edit' => false, // read-only projection
                'confirm' => false,
            ],
        ],
        'read_only_reason' => 'Colony pricing and RERA data are legal-desk owned.',
    ],
    'plots' => [
        'label' => 'Plots Inventory',
        'section' => 'colonies',
        'web_url' => '/admin/plots',
        'web_prefix' => '/admin/plots',
        'source' => ['table' => 'plots', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'plot_number', 'colony_id', 'plot_type', 'area_sqft', 'total_price', 'status', 'created_at'],
            'search' => ['plot_number', 'plot_code'],
            'filters' => [
                'status' => [
                    'available' => 'Available', 'booked' => 'Booked', 'sold' => 'Sold',
                    'hold' => 'Hold', 'reserved' => 'Reserved', 'under_construction' => 'Under construction',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'plot_code', 'plot_number', 'block', 'colony_id', 'plot_type', 'area_sqft',
                'price_per_sqft', 'total_price', 'status', 'facing', 'corner_plot', 'park_facing',
                'customer_id', 'booking_date', 'description', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'colony_id' => ['label' => 'Colony ID', 'type' => 'int', 'required' => true, 'min' => 1, 'help' => 'Colonies screen se colony ID dekhein'],
                    'plot_number' => ['label' => 'Plot number', 'type' => 'text', 'required' => true, 'max' => 50],
                    'plot_type' => ['label' => 'Plot type', 'type' => 'select', 'options' => ['residential' => 'Residential', 'commercial' => 'Commercial', 'industrial' => 'Industrial', 'mixed' => 'Mixed'], 'default' => 'residential'],
                    'block' => ['label' => 'Block', 'type' => 'text', 'max' => 20],
                    'area_sqft' => ['label' => 'Area (sqft)', 'type' => 'decimal', 'min' => 0, 'max' => 10000000],
                    'facing' => ['label' => 'Facing', 'type' => 'text', 'max' => 20],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['available' => 'Available', 'hold' => 'Hold', 'reserved' => 'Reserved', 'under_construction' => 'Under construction'], 'default' => 'available'],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 2000],
                ],
            ],
            // Descriptive fields only: pricing and booking-linked status changes
            // stay on the Plots desk.
            'edit' => [
                'fields' => [
                    'block' => ['label' => 'Block', 'type' => 'text', 'max' => 20],
                    'facing' => ['label' => 'Facing', 'type' => 'text', 'max' => 20],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 2000],
                    'is_featured' => ['label' => 'Featured', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Plot status is tied to bookings and payments; changes stay on the Plots desk.',
    ],

    // ─────────────────────────── MAIN / SALES ───────────────────────────
    'bookings' => [
        'label' => 'Bookings',
        'section' => 'main',
        'web_url' => '/admin/bookings',
        'web_prefix' => '/admin/bookings',
        // The web Booking desk lists plot_bookings, not the legacy bookings
        // table (reviewer finding #1, verified 2026-12-18).
        'source' => ['table' => 'plot_bookings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'booking_number', 'customer_name', 'status', 'approval_status', 'total_plot_value', 'created_at'],
            'search' => ['booking_number', 'customer_name', 'customer_phone'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'token_paid' => 'Token paid',
                    'agreement_signed' => 'Agreement signed', 'emi_active' => 'EMI active',
                    'partially_paid' => 'Partially paid', 'fully_paid' => 'Fully paid',
                    'registration_done' => 'Registration done', 'cancelled' => 'Cancelled',
                    'defaulted' => 'Defaulted', 'transferred' => 'Transferred',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'booking_number', 'customer_name', 'customer_email', 'customer_phone',
                'plot_id', 'colony_id', 'booking_date', 'total_plot_value', 'booking_amount',
                'discount_amount', 'agreement_value', 'status', 'approval_status',
                'commission_pct', 'commission_amount', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approvals move money and commissions; use the Bookings approvals desk.',
    ],
    'users' => [
        'label' => 'Users & Employees',
        'section' => 'hrm',
        'web_url' => '/admin/users',
        'web_prefix' => '/admin/users',
        // The app's own create screen (service-backed), not a generic form.
        'create_route' => '/admin/users/create',
        'source' => ['table' => 'users', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'name', 'email', 'phone', 'role', 'status', 'is_active', 'created_at'],
            'search' => ['name', 'email', 'phone'],
            'filters' => [
                'status' => [
                    'active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended',
                    'pending' => 'Pending', 'deleted' => 'Deleted',
                ],
                'is_active' => ['1' => 'Enabled', '0' => 'Disabled'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'email', 'phone', 'role', 'user_type', 'status', 'is_active',
                'city', 'state', 'department', 'mlm_rank', 'referral_code', 'referred_by',
                'sponsor_id', 'last_login_at', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Account, role and KYC changes are security-sensitive; they stay on the admin web desk.',
    ],
    'properties' => [
        'label' => 'Properties',
        'section' => 'main',
        'web_url' => '/admin/properties',
        'web_prefix' => '/admin/properties',
        'source' => ['table' => 'properties', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'title', 'price', 'location', 'city', 'type', 'status', 'created_at'],
            'search' => ['title', 'location', 'city'],
            'filters' => [
                'status' => [
                    'active' => 'Active', 'inactive' => 'Inactive', 'sold' => 'Sold',
                    'rented' => 'Rented', 'pending' => 'Pending', 'draft' => 'Draft',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'description', 'price', 'location', 'city', 'state', 'type',
                'status', 'bedrooms', 'bathrooms', 'area', 'area_sqft', 'featured',
                'agent_id', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Listing moderation runs on the Properties desk.',
    ],

    // ─────────────────────────── FINANCE ───────────────────────────
    'invoices' => [
        'label' => 'Invoices & Billing',
        'section' => 'finance',
        'web_url' => '/admin/invoices',
        'web_prefix' => '/admin/invoices',
        'source' => ['table' => 'invoices', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'invoice_number', 'client_name', 'total_amount', 'status', 'invoice_date', 'due_date'],
            'search' => ['invoice_number', 'client_name'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'sent' => 'Sent', 'viewed' => 'Viewed',
                    'paid' => 'Paid', 'overdue' => 'Overdue', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['invoice_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'invoice_number', 'invoice_date', 'due_date', 'client_name', 'client_email',
                'client_phone', 'booking_id', 'subtotal', 'tax_amount', 'total_amount', 'status',
                'notes', 'sent_at', 'paid_at', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Invoice state changes touch GST and receivables; they stay on the billing desk.',
    ],
    'expenses' => [
        'label' => 'Expenses',
        'section' => 'finance',
        'web_url' => '/admin/expense',
        'source' => ['table' => 'expenses', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'category', 'amount', 'payment_mode', 'expense_date', 'status', 'created_at'],
            'search' => ['category', 'description'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['expense_date', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'associate_id', 'category', 'amount', 'description', 'payment_mode', 'expense_date', 'status', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval posts to accounts; use the Expenses desk.',
    ],
    'journal-entries' => [
        'label' => 'Journal Entries',
        'section' => 'finance',
        'web_url' => '/admin/journal-entries',
        'source' => ['table' => 'journal_entries', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'journal_number', 'entry_date', 'description', 'total_debit', 'total_credit', 'status'],
            'search' => ['journal_number', 'description'],
            'filters' => ['status' => ['draft' => 'Draft', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['entry_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'journal_number', 'entry_date', 'reference_number', 'description',
                'total_debit', 'total_credit', 'entry_type', 'source_document', 'status',
                'approved_by', 'approval_date', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval affects the ledger; it stays on the accounting desk.',
    ],
    'fixed-assets' => [
        'label' => 'Fixed Assets',
        'section' => 'finance',
        'web_url' => '/admin/fixed-assets',
        'source' => ['table' => 'fixed_assets', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'asset_code', 'asset_name', 'category', 'purchase_cost', 'current_book_value', 'status'],
            'search' => ['asset_code', 'asset_name', 'serial_number'],
            'filters' => [
                'status' => [
                    'active' => 'Active', 'disposed' => 'Disposed', 'sold' => 'Sold',
                    'stolen' => 'Stolen', 'damaged' => 'Damaged', 'retired' => 'Retired',
                ],
            ],
            'order' => ['purchase_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'asset_code', 'asset_name', 'category', 'description', 'serial_number',
                'purchase_date', 'purchase_cost', 'salvage_value', 'useful_life_years',
                'depreciation_method', 'current_book_value', 'location', 'department_id',
                'assigned_to', 'status', 'warranty_expiry', 'vendor_name', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Disposal changes book value; it stays on the assets desk.',
    ],
    'purchase-orders' => [
        'label' => 'Purchase Orders',
        'section' => 'finance',
        'web_url' => '/admin/purchase-orders',
        'source' => ['table' => 'purchase_orders', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'order_number', 'vendor_name', 'total_amount', 'status', 'order_date', 'expected_delivery'],
            'search' => ['order_number', 'vendor_name'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'pending' => 'Pending', 'approved' => 'Approved',
                    'ordered' => 'Ordered', 'received' => 'Received', 'closed' => 'Closed', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['order_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'order_number', 'vendor_name', 'vendor_contact', 'vendor_email', 'order_date',
                'expected_delivery', 'subtotal', 'tax_amount', 'total_amount', 'status',
                'delivery_location', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'PO approval commits spend; it stays on the procurement desk.',
    ],

    // ─────────────────────────── LEGAL ───────────────────────────
    'legal-disputes' => [
        'label' => 'Disputes Board',
        'section' => 'legal',
        'web_url' => '/admin/legal/disputes',
        'source' => ['table' => 'legal_disputes', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'priority', 'status', 'assigned_to', 'next_action_date', 'created_at'],
            'search' => ['title', 'description'],
            'filters' => ['priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'description', 'client_id', 'property_id', 'assigned_lawyer',
                'assigned_to', 'action_taken', 'next_action_date', 'priority', 'status',
                'resolved_at', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Legal actions are lawyer-owned and never self-service.',
    ],

    // ─────────────────────────── CONTENT / CMS ───────────────────────────
    'blog-posts' => [
        'label' => 'Blogs Manager',
        'section' => 'cms',
        'web_url' => '/admin/blog',
        'source' => ['table' => 'blog_posts', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'category', 'status', 'views', 'created_at'],
            'search' => ['title', 'slug'],
            'filters' => ['status' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'title', 'slug', 'excerpt', 'content', 'category', 'tags', 'author_id', 'status', 'views', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'slug' => ['label' => 'Slug', 'type' => 'text', 'required' => true, 'max' => 255, 'help' => 'URL ke liye unique slug (e.g. my-first-post)'],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100],
                    'excerpt' => ['label' => 'Excerpt', 'type' => 'textarea', 'max' => 500],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 50000],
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
    'news' => [
        'label' => 'News Feed Manager',
        'section' => 'cms',
        'web_url' => '/admin/news',
        'source' => ['table' => 'news', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'category', 'date', 'status', 'featured', 'views'],
            'search' => ['title'],
            'filters' => ['status' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']],
            'order' => ['date', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'title', 'category', 'date', 'summary', 'content', 'source_name', 'source_url', 'status', 'featured', 'views', 'published_at', 'created_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'date' => ['label' => 'Date', 'type' => 'date', 'required' => true],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100],
                    'summary' => ['label' => 'Summary', 'type' => 'textarea', 'max' => 2000],
                    'content' => ['label' => 'Content', 'type' => 'textarea', 'max' => 20000],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'], 'default' => 'draft'],
                ],
            ],
        ],
        'actions' => [
            'publish' => ['label' => 'Publish', 'type' => 'update', 'field' => 'status', 'options' => ['published' => 'Published']],
            'archive' => ['label' => 'Archive', 'type' => 'update', 'field' => 'status', 'options' => ['archived' => 'Archived'], 'confirm' => true],
        ],
    ],
    'testimonials' => [
        'label' => 'Testimonials Manager',
        'section' => 'cms',
        'web_url' => '/admin/testimonials',
        'source' => ['table' => 'testimonials', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'client_name', 'rating', 'status', 'is_featured', 'created_at'],
            'search' => ['client_name', 'customer_name'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected',
                    'active' => 'Active', 'inactive' => 'Inactive',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_name', 'client_name', 'customer_email', 'customer_phone', 'rating',
                'content', 'testimonial', 'status', 'is_featured', 'property_id', 'project_name',
                'location', 'created_at', 'approved_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'client_name' => ['label' => 'Client name', 'type' => 'text', 'required' => true, 'max' => 100],
                    'testimonial' => ['label' => 'Testimonial', 'type' => 'textarea', 'required' => true, 'max' => 5000],
                    'content' => ['label' => 'Content (optional)', 'type' => 'textarea', 'max' => 5000],
                    'rating' => ['label' => 'Rating (1-5)', 'type' => 'int', 'min' => 1, 'max' => 5, 'default' => 5],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'active' => 'Active', 'inactive' => 'Inactive'], 'default' => 'pending'],
                ],
            ],
        ],
        'actions' => [
            'approve' => ['label' => 'Approve', 'type' => 'update', 'field' => 'status', 'options' => ['approved' => 'Approved']],
            'reject' => ['label' => 'Reject', 'type' => 'update', 'field' => 'status', 'options' => ['rejected' => 'Rejected'], 'confirm' => true],
            'feature' => ['label' => 'Toggle featured', 'type' => 'update', 'field' => 'is_featured', 'options' => ['1' => 'Featured', '0' => 'Not featured']],
        ],
    ],
    'faqs' => [
        'label' => 'FAQs Manager',
        'section' => 'cms',
        'web_url' => '/admin/faqs',
        'source' => ['table' => 'faqs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'question', 'category', 'status', 'display_order'],
            'search' => ['question', 'category'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'order' => ['display_order', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'question', 'answer', 'category', 'display_order', 'status', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'question' => ['label' => 'Question', 'type' => 'text', 'required' => true, 'max' => 1000],
                    'answer' => ['label' => 'Answer', 'type' => 'textarea', 'required' => true, 'max' => 5000],
                    'category' => ['label' => 'Category', 'type' => 'text', 'max' => 100, 'default' => 'General'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive'], 'default' => 'active'],
                    'display_order' => ['label' => 'Display order', 'type' => 'int', 'min' => 0, 'max' => 100000, 'default' => 0],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'status', 'options' => ['active' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'status', 'options' => ['inactive' => 'Inactive']],
        ],
    ],
    'gallery-images' => [
        'label' => 'Gallery Images',
        'section' => 'cms',
        'web_url' => '/admin/gallery',
        'source' => ['table' => 'gallery_images', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'category', 'status', 'sort_order', 'created_at'],
            'search' => ['title', 'caption'],
            'filters' => [],
            'order' => ['sort_order', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'title', 'caption', 'category', 'image_path', 'thumbnail_path', 'project_id', 'sort_order', 'status', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Image upload/replacement needs multipart handling on the Gallery desk.',
    ],

    // ─────────────────────────── MLM ───────────────────────────
    'payout-requests' => [
        'label' => 'Withdrawal Requests',
        'section' => 'mlm',
        'web_url' => '/admin/mlm/withdrawals',
        // The web withdrawals desk lists withdrawal_requests (reviewer
        // finding #1, verified 2026-12-18). The mobile payout queue over
        // mlm_payout_requests is the bespoke Payout Requests page.
        'source' => ['table' => 'withdrawal_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_id', 'amount', 'status', 'created_at', 'processed_at'],
            'search' => ['remarks'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'amount', 'status', 'rejection_reason', 'remarks',
                'processed_at', 'approved_at', 'approved_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Payout approval moves money; it stays on the payout desk.',
    ],
];

// Section expansion files (one per section family) are merged in; each
// returns a partial module map keyed by slug. Split so parallel teams can
// own one section file without touching the core registry.
foreach (glob(__DIR__ . '/admin_modules.d/*.php') ?: [] as $expansionFile) {
    $extraModules = require $expansionFile;
    if (is_array($extraModules)) {
        $modules = array_merge($modules, $extraModules);
    }
}

return $modules;
