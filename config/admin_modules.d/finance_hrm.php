<?php
/**
 * Admin Module Engine registry - finance + HRM section family.
 *
 * One descriptor per real data desk reachable from the web admin sidebar's
 * finance / hrm sections (admin URLs only; /employee/* self-service URLs
 * belong to the employee portal and are deliberately not duplicated here).
 *
 * Every entry is read-only: these desks move money, payroll, leave balances
 * or filing state through bespoke web workflows with side effects, so no raw
 * UPDATE action is registered. Each table/column below was verified against
 * the live schema; descriptors only expose non-sensitive columns (no PAN,
 * Aadhaar, bank account numbers, gateway payloads or file hashes).
 */

return [
    // ───────────────────────── FINANCE ─────────────────────────

    'finance-bank-import' => [
        'label' => 'Bank Statement Import',
        'section' => 'finance',
        'web_url' => '/admin/bank-import',
        'source' => ['table' => 'bank_statement_imports', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'filename', 'import_date', 'total_rows', 'matched_rows', 'unmatched_rows', 'status', 'created_at'],
            'search' => ['filename', 'original_filename'],
            'filters' => ['status' => ['processing' => 'Processing', 'completed' => 'Completed', 'failed' => 'Failed']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'filename', 'original_filename', 'import_date',
                'total_rows', 'matched_rows', 'unmatched_rows', 'status', 'error_message',
                'imported_by', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Import processing and matching run on the Bank Import desk.',
    ],
    'finance-banking' => [
        'label' => 'Banking Transactions',
        'section' => 'finance',
        'web_url' => '/admin/banking',
        'web_prefix' => '/admin/banking',
        'source' => ['table' => 'transactions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'date', 'type', 'amount', 'bank_name', 'cheque_number', 'reconciliation_status'],
            'search' => ['description', 'bank_name', 'cheque_number'],
            'filters' => [],
            'order' => ['date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'date', 'type', 'amount', 'description', 'user_id', 'customer_id',
                'property_id', 'bank_name', 'bank_branch', 'cheque_number',
                'reconciliation_status', 'reconciled_at', 'reconciled_by',
                'financial_year', 'financial_period', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Reconciliation marks transactions against bank statements; it stays on the Banking desk.',
    ],
    'finance-budgets' => [
        'label' => 'Budget Management',
        'section' => 'finance',
        'web_url' => '/admin/budgets',
        'web_prefix' => '/admin/budgets',
        'source' => ['table' => 'budgets', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'budget_name', 'department_id', 'category', 'fiscal_year', 'allocated_amount', 'spent_amount', 'remaining_amount', 'status'],
            'search' => ['budget_name', 'category'],
            'filters' => ['status' => ['draft' => 'Draft', 'approved' => 'Approved', 'active' => 'Active', 'closed' => 'Closed']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'budget_name', 'department_id', 'category', 'fiscal_year', 'period_start',
                'period_end', 'allocated_amount', 'spent_amount', 'committed_amount',
                'remaining_amount', 'status', 'approved_by', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Budget approval allocates spend; it stays on the Budgets desk.',
    ],
    'finance-company-loans' => [
        'label' => 'Company Loans',
        'section' => 'finance',
        'web_url' => '/admin/company-loans',
        'source' => ['table' => 'company_loans', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'loan_number', 'customer_id', 'loan_amount', 'interest_rate', 'tenure_months', 'emi_amount', 'status', 'created_at'],
            'search' => ['loan_number', 'purpose'],
            'filters' => ['status' => [
                'pending' => 'Pending', 'active' => 'Active', 'completed' => 'Completed',
                'defaulted' => 'Defaulted', 'foreclosed' => 'Foreclosed', 'cancelled' => 'Cancelled',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'loan_number', 'customer_id', 'plot_booking_id', 'property_id', 'loan_amount',
                'interest_rate', 'interest_type', 'tenure_months', 'emi_amount', 'total_payable',
                'total_interest', 'amount_paid', 'balance_amount', 'interest_free_months',
                'interest_start_date', 'missed_consecutive_emis', 'start_date', 'end_date',
                'status', 'disbursed_at', 'purpose', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Disbursement and EMI money movements stay on the Loans desk.',
    ],
    'finance-contracts-amc' => [
        'label' => 'Contracts & AMC',
        'section' => 'finance',
        'web_url' => '/admin/contracts-amc',
        'source' => ['table' => 'contracts_amc', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'contract_number', 'type', 'party_name', 'start_date', 'end_date', 'amount', 'status'],
            'search' => ['contract_number', 'party_name', 'description'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'active' => 'Active', 'expiring_soon' => 'Expiring soon',
                    'expired' => 'Expired', 'renewed' => 'Renewed', 'cancelled' => 'Cancelled',
                ],
                'type' => [
                    'amc' => 'AMC', 'rental' => 'Rental', 'service' => 'Service',
                    'maintenance' => 'Maintenance', 'warranty' => 'Warranty', 'other' => 'Other',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'contract_number', 'type', 'party_name', 'party_type', 'description',
                'start_date', 'end_date', 'renewal_date', 'amount', 'currency', 'billing_cycle',
                'status', 'auto_renew', 'renewal_notice_days', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Renewal and billing changes stay on the Contracts desk.',
    ],
    'finance-disbursement-register' => [
        'label' => 'Disbursement Register',
        'section' => 'finance',
        'web_url' => '/admin/disbursement',
        'web_prefix' => '/admin/disbursement',
        'source' => ['table' => 'contractor_bills', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'bill_number', 'work_order_id', 'gross_amount', 'net_payable_amount', 'paid_amount', 'status', 'bill_date'],
            'search' => ['bill_number', 'measurement_ref'],
            'filters' => ['status' => [
                'submitted' => 'Submitted', 'approved' => 'Approved', 'paid' => 'Paid', 'rejected' => 'Rejected',
            ]],
            'order' => ['bill_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'work_order_id', 'bill_number', 'measurement_ref', 'measurement_notes',
                'gross_amount', 'retention_amount', 'tds_amount', 'net_payable_amount',
                'paid_amount', 'status', 'payment_ref', 'paid_at', 'bill_date', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Bill approval and payment release move money; they stay on the Disbursement desk.',
    ],
    'finance-disbursement-queue' => [
        'label' => 'Disbursement Queue',
        'section' => 'finance',
        'web_url' => '/admin/disbursement/queue',
        'web_prefix' => '/admin/disbursement/queue',
        'source' => ['table' => 'disbursement_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'disbursement_ref', 'stage', 'net_payable_amount', 'currency', 'payee_name', 'status', 'requested_at'],
            'search' => ['disbursement_ref', 'payee_name'],
            'filters' => ['status' => [
                'submitted' => 'Submitted', 'verified' => 'Verified', 'pending_checker1' => 'Pending checker 1',
                'pending_checker2' => 'Pending checker 2', 'approved_for_payment' => 'Approved for payment',
                'returned' => 'Returned', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled',
                'released' => 'Released',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'disbursement_ref', 'request_cycle', 'work_order_id', 'contractor_bill_id',
                'vendor_id', 'colony_id', 'plot_id', 'stage', 'progress_pct_snapshot',
                'gross_amount', 'retention_amount', 'tds_amount', 'net_payable_amount', 'currency',
                'payee_name', 'threshold_band', 'status', 'requested_by', 'requested_at',
                'verified_at', 'final_at', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Maker-checker release of funds is a money workflow; it stays on the web queue.',
    ],
    'finance-efiling' => [
        'label' => 'Tax E-Filing',
        'section' => 'finance',
        'web_url' => '/admin/efiling',
        'web_prefix' => '/admin/efiling',
        'source' => ['table' => 'efiling_submissions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'submission_type', 'financial_year', 'period_month', 'period_year', 'status', 'filing_date', 'total_records'],
            'search' => ['portal_reference'],
            'filters' => [
                'submission_type' => [
                    'tds_return' => 'TDS return', 'tds_challan' => 'TDS challan', 'gstr1' => 'GSTR-1',
                    'gstr3b' => 'GSTR-3B', 'gstr9' => 'GSTR-9', 'form16a' => 'Form 16A', 'form16' => 'Form 16',
                ],
                'status' => [
                    'draft' => 'Draft', 'prepared' => 'Prepared', 'submitted' => 'Submitted',
                    'accepted' => 'Accepted', 'rejected' => 'Rejected', 'revised' => 'Revised', 'expired' => 'Expired',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'submission_type', 'reference_table', 'reference_id', 'financial_year', 'quarter',
                'period_month', 'period_year', 'gstin', 'filing_date', 'due_date', 'status',
                'portal_reference', 'total_records', 'total_amount', 'filing_mode', 'prepared_by',
                'submitted_by', 'error_message', 'retry_count', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Portal submissions and retries stay on the E-Filing desk; PAN/TAN and portal payloads are not exposed to this engine.',
    ],
    'finance-efiling-calendar' => [
        'label' => 'Filing Calendar',
        'section' => 'finance',
        'web_url' => '/admin/efiling/calendar',
        'web_prefix' => '/admin/efiling/calendar',
        'source' => ['table' => 'efiling_deadlines', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'filing_type', 'financial_year', 'quarter', 'period_month', 'period_year', 'due_date', 'status'],
            'search' => ['description'],
            'filters' => [
                'filing_type' => [
                    'tds_return' => 'TDS return', 'tds_challan' => 'TDS challan', 'gstr1' => 'GSTR-1',
                    'gstr3b' => 'GSTR-3B', 'gstr9' => 'GSTR-9', 'form16a' => 'Form 16A',
                ],
                'status' => ['upcoming' => 'Upcoming', 'completed' => 'Completed', 'overdue' => 'Overdue', 'extended' => 'Extended'],
            ],
            'order' => ['due_date', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'filing_type', 'financial_year', 'quarter', 'period_month', 'period_year',
                'due_date', 'description', 'penalty_per_day', 'max_penalty', 'is_extended',
                'extended_date', 'status', 'submission_id', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Deadline generation and extensions are managed by the E-Filing desk.',
    ],
    'finance-efiling-gst' => [
        'label' => 'GST Filing Ledger',
        'section' => 'finance',
        'web_url' => '/admin/efiling/gst',
        'web_prefix' => '/admin/efiling/gst',
        'source' => ['table' => 'gst_transactions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'transaction_date', 'transaction_type', 'party_name', 'invoice_number', 'taxable_value', 'total_tax', 'return_period'],
            'search' => ['party_name', 'invoice_number', 'party_gstin'],
            'filters' => ['transaction_type' => ['output' => 'Output', 'input' => 'Input']],
            'order' => ['transaction_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'transaction_date', 'transaction_type', 'party_name', 'party_gstin',
                'supplier_gstin', 'invoice_number', 'invoice_date', 'document_type', 'taxable_value',
                'cgst_amount', 'sgst_amount', 'igst_amount', 'cess_amount', 'total_tax',
                'place_of_supply', 'reverse_charge', 'hsn_sac_code', 'gst_rate', 'return_period',
                'financial_year', 'gstr1_status', 'gstr2b_status', 'itc_eligible', 'itc_claimed', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Filing and ITC claims stay on the GST desk.',
    ],
    'finance-efiling-tds' => [
        'label' => 'TDS Register (E-Filing)',
        'section' => 'finance',
        'web_url' => '/admin/efiling/tds',
        'web_prefix' => '/admin/efiling/tds',
        'source' => ['table' => 'tds_register', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'tds_section', 'deductee_name', 'transaction_date', 'gross_amount', 'tds_rate', 'tds_amount', 'status'],
            'search' => ['deductee_name', 'transaction_ref', 'certificate_number'],
            'filters' => ['status' => [
                'pending' => 'Pending', 'deposited' => 'Deposited', 'filed' => 'Filed', 'verified' => 'Verified',
            ]],
            'order' => ['transaction_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tds_section', 'deductee_name', 'deductee_user_id', 'transaction_date',
                'transaction_ref', 'gross_amount', 'tds_rate', 'tds_amount', 'surcharge', 'cess',
                'total_tds', 'deposit_challan', 'bsr_code', 'challan_serial',
                'acknowledgment_number', 'deposit_date', 'return_period', 'financial_year',
                'quarter', 'status', 'certificate_number', 'certificate_issued_at', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Challan deposit and return filing stay on the E-Filing desk; PAN/TAN are not exposed.',
    ],
    'finance-email-ab-testing' => [
        'label' => 'Email A/B Testing',
        'section' => 'finance',
        'web_url' => '/admin/email-ab-testing',
        'source' => ['table' => 'drip_campaigns', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'trigger_event', 'status', 'total_enrolled', 'total_completed', 'emails_sent', 'is_ab_test'],
            'search' => ['name', 'description'],
            'filters' => ['status' => ['draft' => 'Draft', 'active' => 'Active', 'paused' => 'Paused', 'archived' => 'Archived']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'trigger_event', 'status', 'total_enrolled',
                'total_completed', 'emails_sent', 'created_by', 'is_ab_test', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'A/B variants and sends are managed by the campaign desk.',
    ],
    'finance-cash-book' => [
        'label' => 'Cash Book',
        'section' => 'finance',
        'web_url' => '/admin/finance/cash-book',
        'source' => ['table' => 'cash_book_entries', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'entry_date', 'type', 'amount', 'payment_mode', 'description', 'status'],
            'search' => ['description', 'cheque_number', 'bank_name'],
            'filters' => [
                'type' => ['credit' => 'Credit', 'debit' => 'Debit'],
                'payment_mode' => ['cash' => 'Cash', 'cheque' => 'Cheque', 'online' => 'Online', 'upi' => 'UPI', 'bank_transfer' => 'Bank transfer'],
                'status' => ['pending' => 'Pending', 'cleared' => 'Cleared', 'bounced' => 'Bounced', 'cancelled' => 'Cancelled'],
            ],
            'order' => ['entry_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'entry_date', 'type', 'amount', 'description', 'reference_type', 'reference_id',
                'payment_mode', 'cheque_number', 'bank_name', 'status', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Cash entries post to the ledger; they stay on the Cash Book desk.',
    ],
    'finance-collections' => [
        'label' => 'Cash Collections',
        'section' => 'finance',
        'web_url' => '/admin/finance/collections',
        'source' => ['table' => 'cash_collections', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'collection_number', 'customer_name', 'amount', 'collection_date', 'payment_method', 'status'],
            'search' => ['collection_number', 'customer_name', 'reference_number'],
            'filters' => [
                'status' => ['submitted' => 'Submitted', 'verified' => 'Verified', 'rejected' => 'Rejected', 'reconciled' => 'Reconciled'],
                'payment_method' => ['cash' => 'Cash', 'cheque' => 'Cheque', 'upi' => 'UPI', 'bank_transfer' => 'Bank transfer'],
            ],
            'order' => ['collection_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'collection_number', 'booking_id', 'installment_id', 'collector_id',
                'customer_name', 'amount', 'collection_date', 'payment_method', 'reference_number',
                'notes', 'status', 'verified_by', 'verified_at', 'rejection_reason', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Verification credits customer accounts; it stays on the Collections desk.',
    ],
    'finance-reconciliation' => [
        'label' => 'Bank Reconciliation',
        'section' => 'finance',
        'web_url' => '/admin/finance/reconciliation',
        'source' => ['table' => 'reconciliation_collections', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'reconciliation_id', 'collection_date', 'amount', 'payment_mode', 'reference_number', 'created_at'],
            'search' => ['reference_number', 'notes'],
            'filters' => [],
            'order' => ['collection_date', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'reconciliation_id', 'collection_date', 'amount', 'payment_mode', 'reference_number', 'notes', 'tenant_id', 'created_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Matching and closing reconciliation sessions stays on the Reconciliation desk.',
    ],
    'finance-tds-register' => [
        'label' => 'TDS Register',
        'section' => 'finance',
        'web_url' => '/admin/finance/tds',
        'source' => ['table' => 'tds_register', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'tds_section', 'deductee_name', 'transaction_date', 'gross_amount', 'total_tds', 'deposit_date', 'status'],
            'search' => ['deductee_name', 'transaction_ref', 'deposit_challan'],
            'filters' => ['status' => [
                'pending' => 'Pending', 'deposited' => 'Deposited', 'filed' => 'Filed', 'verified' => 'Verified',
            ]],
            'order' => ['transaction_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tds_section', 'deductee_name', 'transaction_date', 'transaction_ref',
                'gross_amount', 'tds_rate', 'tds_amount', 'surcharge', 'cess', 'total_tds',
                'deposit_challan', 'bsr_code', 'challan_serial', 'deposit_date', 'return_period',
                'financial_year', 'quarter', 'status', 'certificate_number', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'TDS deposits are money movements; they stay on the finance desk.',
    ],
    'finance-vendors' => [
        'label' => 'Vendor Payments',
        'section' => 'finance',
        'web_url' => '/admin/finance/vendors',
        'source' => ['table' => 'vendors', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'vendor_name', 'vendor_type', 'contact_person', 'phone', 'city', 'kyc_status', 'status'],
            'search' => ['vendor_name', 'contact_person', 'email', 'phone'],
            'filters' => [
                'kyc_status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'],
                'status' => ['active' => 'Active', 'inactive' => 'Inactive', 'blacklisted' => 'Blacklisted'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'vendor_name', 'vendor_type', 'contact_person', 'email', 'phone', 'address',
                'city', 'state', 'gstin', 'entity_type', 'tds_section', 'is_tds_applicable',
                'kyc_status', 'kyc_verified_at', 'bank_name', 'payment_terms',
                'contract_start', 'contract_end', 'status', 'rating', 'notes', 'created_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'vendor_name' => ['label' => 'Vendor name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'vendor_type' => ['label' => 'Type', 'type' => 'select', 'options' => ['contractor' => 'Contractor', 'supplier' => 'Supplier', 'service_provider' => 'Service provider', 'consultant' => 'Consultant', 'transport' => 'Transport', 'other' => 'Other']],
                    'contact_person' => ['label' => 'Contact person', 'type' => 'text', 'max' => 255],
                    'email' => ['label' => 'Email', 'type' => 'email', 'max' => 255],
                    'phone' => ['label' => 'Phone', 'type' => 'text', 'max' => 50],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'state' => ['label' => 'State', 'type' => 'text', 'max' => 100],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 2000],
                    'entity_type' => ['label' => 'Entity type', 'type' => 'select', 'options' => ['individual' => 'Individual', 'company' => 'Company', 'partnership' => 'Partnership', 'proprietorship' => 'Proprietorship']],
                    'payment_terms' => ['label' => 'Payment terms', 'type' => 'text', 'max' => 255],
                    'notes' => ['label' => 'Notes', 'type' => 'textarea', 'max' => 2000],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'KYC verification and vendor payouts stay on the Vendors desk; PAN and bank account are not exposed.',
    ],
    'finance-grn' => [
        'label' => 'Goods Receipt Notes',
        'section' => 'finance',
        'web_url' => '/admin/grn',
        'source' => ['table' => 'grn_records', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'grn_number', 'vendor_name', 'invoice_number', 'received_at', 'total_items', 'total_amount', 'status'],
            'search' => ['grn_number', 'vendor_name', 'invoice_number', 'challan_number'],
            'filters' => ['status' => [
                'draft' => 'Draft', 'verified' => 'Verified', 'accepted' => 'Accepted',
                'partial' => 'Partial', 'rejected' => 'Rejected',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'grn_number', 'purchase_order_id', 'received_by', 'received_at', 'vendor_id',
                'vendor_name', 'invoice_number', 'invoice_date', 'transport_name', 'vehicle_number',
                'driver_name', 'challan_number', 'challan_date', 'total_items', 'total_quantity',
                'total_amount', 'remarks', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'GRN acceptance updates stock and payables; it stays on the GRN desk.',
    ],
    'finance-gst-invoices' => [
        'label' => 'GST Invoices',
        'section' => 'finance',
        'web_url' => '/admin/gst',
        'source' => ['table' => 'gst_invoices', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'invoice_number', 'invoice_date', 'invoice_type', 'customer_name', 'taxable_value', 'total_tax', 'total_amount', 'status'],
            'search' => ['invoice_number', 'customer_name'],
            'filters' => [
                'invoice_type' => ['B2B' => 'B2B', 'B2C' => 'B2C', 'B2CL' => 'B2CL', 'EXP' => 'Export', 'SEZ' => 'SEZ', 'DE' => 'Deemed export'],
                'status' => ['draft' => 'Draft', 'validated' => 'Validated', 'cancelled' => 'Cancelled'],
            ],
            'order' => ['invoice_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'invoice_number', 'invoice_date', 'invoice_type', 'supply_type',
                'place_of_supply', 'reverse_charge', 'customer_gstin', 'customer_name',
                'customer_state_code', 'booking_id', 'plot_id', 'taxable_value', 'cgst_amount',
                'sgst_amount', 'igst_amount', 'cess_amount', 'total_tax', 'total_amount',
                'irn_date', 'ack_no', 'einvoice_status', 'gstr1_status', 'gstr3b_status', 'status', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'E-invoice generation and GST return actions stay on the GST desk; QR/signed payloads are not exposed.',
    ],
    'finance-inter-company' => [
        'label' => 'Inter-Company Transactions',
        'section' => 'finance',
        'web_url' => '/admin/inter-company',
        'source' => ['table' => 'inter_company_transactions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'transaction_number', 'transaction_date', 'transaction_type', 'amount', 'currency', 'status'],
            'search' => ['transaction_number', 'description', 'reference_document'],
            'filters' => [
                'transaction_type' => [
                    'sale' => 'Sale', 'purchase' => 'Purchase', 'service' => 'Service', 'loan' => 'Loan',
                    'expense_allocation' => 'Expense allocation', 'fixed_asset_transfer' => 'Fixed asset transfer', 'other' => 'Other',
                ],
                'status' => ['draft' => 'Draft', 'posted' => 'Posted', 'reconciled' => 'Reconciled', 'cancelled' => 'Cancelled'],
            ],
            'order' => ['transaction_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'transaction_number', 'transaction_date', 'from_entity_id', 'to_entity_id',
                'transaction_type', 'description', 'amount', 'currency', 'exchange_rate',
                'amount_inr', 'reference_document', 'status', 'posted_by', 'posted_at',
                'reconciled_by', 'reconciled_at', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Posting between entities affects both ledgers; it stays on the Inter-Company desk.',
    ],
    'finance-loan-applications' => [
        'label' => 'Loan Applications',
        'section' => 'finance',
        'web_url' => '/admin/loan-applications',
        'source' => ['table' => 'loan_applications', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'customer_id', 'loan_amount', 'tenure_years', 'monthly_income', 'bank_preference', 'status', 'created_at'],
            'search' => ['bank_preference'],
            'filters' => ['status' => [
                'pending' => 'Pending', 'under_review' => 'Under review', 'approved' => 'Approved',
                'rejected' => 'Rejected', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_id', 'booking_id', 'loan_amount', 'tenure_years', 'monthly_income',
                'bank_preference', 'notes', 'status', 'admin_notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval and bank coordination stay on the Loans desk.',
    ],
    'finance-multi-currency' => [
        'label' => 'Multi-Currency Rates',
        'section' => 'finance',
        'web_url' => '/admin/multi-currency',
        'source' => ['table' => 'exchange_rates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'base_currency', 'target_currency', 'rate', 'source', 'fetched_at', 'is_active'],
            'search' => ['base_currency', 'target_currency', 'source'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['fetched_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'base_currency', 'target_currency', 'rate', 'source', 'fetched_at', 'is_active', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Rate refreshes and activation stay on the Currency desk.',
    ],
    'finance-payments' => [
        'label' => 'Payments Ledger',
        'section' => 'finance',
        'web_url' => '/admin/payments',
        'web_prefix' => '/admin/payments',
        // The web Payments desk lists booking_payments (reviewer finding #1,
        // verified 2026-12-18), not the legacy payments table.
        'source' => ['table' => 'booking_payments', 'pk' => 'payment_id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['payment_id', 'booking_id', 'payment_amount', 'payment_method', 'payment_date'],
            'search' => ['payment_notes'],
            'filters' => [],
            'order' => ['payment_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'payment_id', 'booking_id', 'payment_amount', 'payment_method',
                'payment_date', 'payment_notes',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Refunds and gateway actions move money; they stay on the Payments desk. Gateway payloads are not exposed.',
    ],
    'finance-pf-esi' => [
        'label' => 'PF/ESI Compliance',
        'section' => 'finance',
        'web_url' => '/admin/pf-esi',
        'source' => ['table' => 'pf_esi_deductions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'employee_name', 'month_year', 'pf_employee', 'esi_employee', 'total_deduction', 'status'],
            'search' => ['employee_name', 'department', 'designation'],
            'filters' => ['status' => ['draft' => 'Draft', 'processed' => 'Processed', 'paid' => 'Paid']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'employee_name', 'department', 'designation', 'month_year',
                'basic_salary', 'gross_salary', 'pf_wage', 'esi_wage', 'pf_employee', 'pf_employer',
                'pf_admin_charges', 'esi_employee', 'esi_employer', 'total_deduction', 'total_employer',
                'status', 'processed_by', 'processed_at', 'paid_at', 'payment_ref', 'remarks', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'PF/ESI challans are statutory money payments; they stay on the compliance desk.',
    ],
    'finance-recurring' => [
        'label' => 'Recurring Transactions',
        'section' => 'finance',
        'web_url' => '/admin/recurring',
        'source' => ['table' => 'recurring_transactions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'transaction_type', 'amount', 'frequency', 'start_date', 'next_execution_date', 'is_active'],
            'search' => ['description', 'reference_id'],
            'filters' => [
                'transaction_type' => [
                    'emi' => 'EMI', 'rent' => 'Rent', 'subscription' => 'Subscription', 'salary' => 'Salary',
                    'vendor' => 'Vendor', 'utility' => 'Utility', 'other' => 'Other',
                ],
                'frequency' => ['weekly' => 'Weekly', 'biweekly' => 'Biweekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly'],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'transaction_type', 'user_id', 'vendor_id', 'amount',
                'frequency', 'start_date', 'end_date', 'next_execution_date', 'last_execution_date',
                'payment_method', 'reference_id', 'description', 'is_active', 'execution_count',
                'max_executions', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Recurring runs move money; they stay on the Recurring desk.',
    ],
    'finance-recurring-journal' => [
        'label' => 'Recurring Journal Entries',
        'section' => 'finance',
        'web_url' => '/admin/recurring-journal-entries',
        'source' => ['table' => 'recurring_journal_entries', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'template_name', 'entry_type', 'frequency', 'start_date', 'next_execution_date', 'is_active'],
            'search' => ['template_name', 'description'],
            'filters' => [
                'entry_type' => ['manual' => 'Manual', 'system' => 'System', 'adjustment' => 'Adjustment', 'closing' => 'Closing'],
                'frequency' => ['weekly' => 'Weekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly'],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'template_name', 'description', 'entry_type', 'frequency', 'start_date',
                'end_date', 'next_execution_date', 'last_execution_date', 'is_active',
                'execution_count', 'max_executions', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Executing a recurring JE posts to the ledger; it stays on the accounting desk.',
    ],
    'finance-scheduled-reports' => [
        'label' => 'Scheduled Reports',
        'section' => 'finance',
        'web_url' => '/admin/scheduled-reports',
        'source' => ['table' => 'scheduled_reports', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'report_type', 'frequency', 'format', 'next_run', 'last_run', 'status'],
            'search' => ['title'],
            'filters' => [],
            'order' => ['next_run', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'report_type', 'frequency', 'format', 'parameters', 'recipients',
                'day_of_week', 'day_of_month', 'next_run', 'last_run', 'status', 'notes',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Report runs and deliveries are managed by the scheduling desk.',
    ],
    'finance-storage-lifecycle' => [
        'label' => 'Storage Lifecycle',
        'section' => 'finance',
        'web_url' => '/admin/storage-lifecycle',
        'source' => ['table' => 'storage_lifecycle_rules', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'provider', 'prefix', 'action', 'days', 'is_active', 'last_run'],
            'search' => ['provider', 'prefix'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'provider', 'prefix', 'action', 'days', 'is_active', 'last_run', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Lifecycle rules move files to colder storage; changes stay on the Storage desk.',
    ],
    'finance-tax-planning' => [
        'label' => 'Tax Planning',
        'section' => 'finance',
        'web_url' => '/admin/tax-planning',
        'source' => ['table' => 'advance_tax_schedule', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'financial_year', 'quarter', 'due_date', 'projected_tax', 'due_amount', 'paid_amount', 'status'],
            'search' => ['challan_ref', 'notes'],
            'filters' => ['status' => ['pending' => 'Pending', 'paid' => 'Paid', 'overdue' => 'Overdue']],
            'order' => ['due_date', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'financial_year', 'quarter', 'due_date', 'cumulative_pct', 'projected_profit',
                'projected_tax', 'due_amount', 'paid_amount', 'challan_ref', 'status',
                'paid_date', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Advance-tax payment is a money movement; it stays on the Tax desk.',
    ],

    // ───────────────────────── HRM ─────────────────────────

    'hrm-asset-assignments' => [
        'label' => 'Asset Assignments',
        'section' => 'hrm',
        'web_url' => '/admin/asset-assignments',
        'source' => ['table' => 'employee_asset_assignments', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'asset_type', 'asset_name', 'asset_tag', 'assigned_date', 'status'],
            'search' => ['asset_name', 'asset_serial', 'asset_tag'],
            'filters' => [
                'status' => ['active' => 'Active', 'returned' => 'Returned', 'lost' => 'Lost', 'damaged' => 'Damaged', 'transferred' => 'Transferred'],
                'asset_type' => ['laptop' => 'Laptop', 'phone' => 'Phone', 'vehicle' => 'Vehicle', 'access_card' => 'Access card', 'other' => 'Other'],
            ],
            'order' => ['assigned_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'asset_type', 'asset_name', 'asset_serial', 'asset_tag',
                'assigned_date', 'returned_date', 'condition_issued', 'condition_returned',
                'value', 'condition_notes', 'issued_by', 'received_by', 'returned_to',
                'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Issuing and returning company assets is an HR custody workflow; it stays on the web desk.',
    ],
    'hrm-backoffice-attendance' => [
        'label' => 'Attendance Register',
        'section' => 'hrm',
        'web_url' => '/admin/backoffice/attendance',
        'web_prefix' => '/admin/backoffice/attendance',
        'source' => ['table' => 'employee_attendance', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'attendance_date', 'status', 'check_in_time', 'check_out_time', 'hours_worked', 'late_minutes'],
            'search' => ['remarks'],
            'filters' => ['status' => [
                'present' => 'Present', 'absent' => 'Absent', 'half_day' => 'Half day',
                'on_leave' => 'On leave', 'work_from_home' => 'Work from home',
            ]],
            'order' => ['attendance_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'user_id', 'attendance_date', 'status', 'check_in_time',
                'check_out_time', 'punch_in', 'hours_worked', 'overtime_hours', 'late_minutes',
                'remarks', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Attendance corrections feed payroll; they stay on the Backoffice desk.',
    ],
    'hrm-backoffice-payslips' => [
        'label' => 'Payslips',
        'section' => 'hrm',
        'web_url' => '/admin/backoffice/payslips',
        'web_prefix' => '/admin/backoffice/payslips',
        'source' => ['table' => 'employee_payslips', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'period_month', 'period_year', 'basic_salary', 'net_salary', 'status', 'paid_date'],
            'search' => ['transaction_ref'],
            'filters' => [
                'status' => ['draft' => 'Draft', 'approved' => 'Approved', 'paid' => 'Paid'],
                'payment_mode' => ['bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'cash' => 'Cash'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'period_month', 'period_year', 'payroll_period_id',
                'basic_salary', 'hra', 'allowances', 'deductions', 'tds', 'pf', 'esi',
                'professional_tax', 'net_salary', 'days_present', 'lop_days', 'status',
                'paid_date', 'payment_mode', 'transaction_ref', 'generated_by', 'paid_by', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Payslip generation and payment stay on the Payroll desk.',
    ],
    'hrm-careers' => [
        'label' => 'Career Management',
        'section' => 'hrm',
        'web_url' => '/admin/careers',
        'web_prefix' => '/admin/careers',
        'source' => ['table' => 'careers', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'department', 'type', 'location', 'experience', 'salary_range', 'status'],
            'search' => ['title', 'department', 'location'],
            'filters' => ['status' => ['open' => 'Open', 'closed' => 'Closed']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'description', 'type', 'department', 'experience', 'location',
                'salary_range', 'salary_min', 'salary_max', 'status', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Publishing and closing job posts stays on the Careers desk.',
    ],
    'hrm-career-applications' => [
        'label' => 'Job Applications',
        'section' => 'hrm',
        'web_url' => '/admin/careers/manage',
        'web_prefix' => '/admin/careers/manage',
        'source' => ['table' => 'career_applications', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'career_id', 'full_name', 'email', 'phone', 'experience_years', 'status', 'created_at'],
            'search' => ['full_name', 'email', 'phone'],
            'filters' => ['status' => [
                'pending' => 'Pending', 'reviewing' => 'Reviewing', 'shortlisted' => 'Shortlisted',
                'rejected' => 'Rejected', 'hired' => 'Hired',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'career_id', 'full_name', 'email', 'phone', 'resume_path', 'cover_letter',
                'experience_years', 'current_company', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Shortlisting and hiring decisions stay on the Careers desk.',
    ],
    'hrm-department-requests' => [
        'label' => 'Department Requests',
        'section' => 'hrm',
        'web_url' => '/admin/department-requests',
        'web_prefix' => '/admin/department-requests',
        'source' => ['table' => 'department_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'request_type', 'title', 'department_id', 'priority', 'status', 'due_date', 'requester_name'],
            'search' => ['title', 'description', 'requester_name'],
            'filters' => [
                'status' => ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'rejected' => 'Rejected', 'closed' => 'Closed'],
                'priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'department_id', 'request_type', 'title', 'description', 'related_entity_type',
                'related_entity_id', 'status', 'priority', 'due_date', 'requested_by',
                'requester_role', 'requester_name', 'assigned_to', 'resolved_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Assigning and resolving requests stays on the Department Requests desk.',
    ],
    'hrm-document-vault' => [
        'label' => 'Document Vault',
        'section' => 'hrm',
        'web_url' => '/admin/document-vault',
        'source' => ['table' => 'documents', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_id', 'entity_type', 'document_type', 'document_number', 'verification_status', 'expiry_date'],
            'search' => ['document_number', 'issued_by'],
            'filters' => ['verification_status' => [
                'pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected', 'expired' => 'Expired',
            ]],
            'order' => ['uploaded_on', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'entity_type', 'entity_id', 'property_id', 'type', 'document_type',
                'document_number', 'issued_by', 'issue_date', 'expiry_date', 'verification_status',
                'verified_by', 'verified_at', 'is_kyc', 'signed_at', 'url', 'uploaded_on', 'drive_file_id',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Uploading, verifying and signing documents stays on the Document desk; signature hashes are not exposed.',
    ],
    'hrm-expense-reimbursement' => [
        'label' => 'Expense Reimbursement',
        'section' => 'hrm',
        'web_url' => '/admin/expense-reimbursement',
        'source' => ['table' => 'expense_claims', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'claim_number', 'employee_id', 'category_id', 'total_amount', 'claim_date', 'status'],
            'search' => ['claim_number', 'description'],
            'filters' => [
                'status' => [
                    'draft' => 'Draft', 'submitted' => 'Submitted', 'under_review' => 'Under review',
                    'approved' => 'Approved', 'rejected' => 'Rejected', 'paid' => 'Paid', 'cancelled' => 'Cancelled',
                ],
                'payment_mode' => ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'upi' => 'UPI', 'wallet' => 'Wallet', 'other' => 'Other'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'claim_number', 'employee_id', 'category_id', 'total_amount', 'gst_amount',
                'currency', 'exchange_rate', 'claim_date', 'description', 'status', 'submitted_at',
                'reviewed_at', 'reviewed_by', 'rejection_reason', 'approved_at', 'approved_by',
                'paid_at', 'payment_ref', 'payment_mode', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval releases reimbursement money; it stays on the Expenses desk.',
    ],
    'hrm-fnf-assets' => [
        'label' => 'Employee Assets (F&F)',
        'section' => 'hrm',
        'web_url' => '/admin/fnf/assets',
        'web_prefix' => '/admin/fnf/assets',
        'source' => ['table' => 'employee_assets', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'asset_name', 'asset_category', 'serial_number', 'current_value', 'assigned_date'],
            'search' => ['asset_name', 'serial_number'],
            'filters' => ['asset_category' => [
                'laptop' => 'Laptop', 'mobile' => 'Mobile', 'sim' => 'SIM', 'vehicle' => 'Vehicle',
                'id_card' => 'ID card', 'access_card' => 'Access card', 'other' => 'Other',
            ]],
            'order' => ['assigned_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'asset_name', 'asset_category', 'serial_number',
                'purchase_value', 'current_value', 'assigned_date', 'returned_at',
                'condition_on_return', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Asset recovery is part of F&F settlement; it stays on the HR desk.',
    ],
    'hrm-fnf-history' => [
        'label' => 'F&F Settlements',
        'section' => 'hrm',
        'web_url' => '/admin/fnf/history',
        'web_prefix' => '/admin/fnf/history',
        'source' => ['table' => 'employee_fnf_settlements', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'settlement_no', 'employee_id', 'resignation_date', 'last_working_day', 'net_payable', 'status', 'created_at'],
            'search' => ['settlement_no'],
            'filters' => ['status' => ['calculated' => 'Calculated', 'approved' => 'Approved', 'paid' => 'Paid', 'cancelled' => 'Cancelled']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'settlement_no', 'employee_id', 'resignation_date', 'last_working_day',
                'exit_type', 'notice_period_days', 'notice_served_days', 'earnings_total',
                'deductions_total', 'net_payable', 'status', 'approved_by', 'approved_at',
                'paid_at', 'payment_reference', 'settlement_amount', 'settlement_date',
                'processed_by', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'F&F approval and payment move money; they stay on the HR desk.',
    ],
    'hrm-grievances' => [
        'label' => 'Employee Grievances',
        'section' => 'hrm',
        'web_url' => '/admin/grievances',
        'source' => ['table' => 'employee_grievances', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'grievance_number', 'employee_id', 'category', 'priority', 'subject', 'status', 'created_at'],
            'search' => ['grievance_number', 'subject', 'description'],
            'filters' => [
                'status' => [
                    'open' => 'Open', 'under_review' => 'Under review', 'investigation' => 'Investigation',
                    'mediation' => 'Mediation', 'resolved' => 'Resolved', 'closed' => 'Closed', 'reopened' => 'Reopened',
                ],
                'priority' => [
                    'low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent', 'critical' => 'Critical',
                ],
                'category' => [
                    'harassment' => 'Harassment', 'discrimination' => 'Discrimination', 'workplace_safety' => 'Workplace safety',
                    'payroll' => 'Payroll', 'leave' => 'Leave', 'manager' => 'Manager', 'colleague' => 'Colleague',
                    'policy' => 'Policy', 'facilities' => 'Facilities', 'other' => 'Other',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'grievance_number', 'employee_id', 'category', 'sub_category', 'priority',
                'subject', 'description', 'status', 'is_read', 'assigned_to', 'assigned_at',
                'resolved_at', 'resolved_by', 'resolution', 'employee_rating', 'closed_at',
                'escalated', 'sla_hours', 'first_response_at', 'sla_breached', 'is_anonymous', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Grievance investigation and resolution stay on the HR desk.',
    ],
    'hrm-checkin-monitor' => [
        'label' => 'GPS Check-In Monitor',
        'section' => 'hrm',
        'web_url' => '/admin/hrm/check_in_monitor',
        'source' => ['table' => 'employee_checkins', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'work_date', 'check_in_at', 'check_out_at', 'inside_zone', 'zone_name', 'status'],
            'search' => ['zone_name', 'work_log'],
            'filters' => ['status' => [
                'valid' => 'Valid', 'out_of_zone' => 'Out of zone', 'mock_gps' => 'Mock GPS',
                'review_required' => 'Review required', 'approved' => 'Approved', 'rejected' => 'Rejected',
            ]],
            'order' => ['work_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'work_date', 'check_in_at', 'check_out_at',
                'check_in_accuracy_m', 'is_mock_gps', 'inside_zone', 'zone_name',
                'distance_from_zone_m', 'status', 'work_log', 'reviewed_by', 'reviewed_at',
                'review_note', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Check-in review and approval stay on the HR desk.',
    ],
    'hrm-departments' => [
        'label' => 'Departments',
        'section' => 'hrm',
        'web_url' => '/admin/hrm/departments',
        'source' => ['table' => 'departments', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'code', 'head_user_id', 'dept_budget', 'status', 'created_at'],
            'search' => ['name', 'code'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'order' => ['name', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'code', 'description', 'head_user_id', 'parent_dept_id',
                'dept_budget', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Department structure changes affect org-wide permissions; they stay on the HR desk.',
    ],
    'hrm-designations' => [
        'label' => 'Designations',
        'section' => 'hrm',
        'web_url' => '/admin/hrm/designations',
        'source' => ['table' => 'designations', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'department_id', 'level', 'min_salary', 'max_salary', 'status'],
            'search' => ['name', 'sub_role'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'order' => ['name', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'department_id', 'level', 'min_salary', 'max_salary',
                'sub_role', 'dashboard_view', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Designation changes affect salary bands; they stay on the HR desk.',
    ],
    'hrm-leave' => [
        'label' => 'Leave Management',
        'section' => 'hrm',
        'web_url' => '/admin/hrm/leave',
        'source' => ['table' => 'employee_leaves', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'leave_type', 'start_date', 'end_date', 'total_days', 'status', 'created_at'],
            'search' => ['reason'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'leave_type_id', 'leave_type', 'start_date', 'end_date',
                'total_days', 'reason', 'work_coverage', 'status', 'approved_by', 'approved_at',
                'approved_notes', 'rejection_reason', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Leave approval updates balances; it stays on the HR desk.',
    ],
    'hrm-work-zones' => [
        'label' => 'GPS Work Zones',
        'section' => 'hrm',
        'web_url' => '/admin/hrm/work-zones',
        'source' => ['table' => 'employee_work_zones', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'name', 'zone_type', 'radius_m', 'is_active', 'created_at'],
            'search' => ['name'],
            'filters' => [
                'zone_type' => ['office' => 'Office', 'site' => 'Site', 'client_site' => 'Client site'],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'name', 'zone_type', 'latitude', 'longitude',
                'radius_m', 'selfie_required', 'is_active', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Zone geometry drives attendance validation; it stays on the HR desk.',
    ],
    'hrm-labour-law' => [
        'label' => 'Labour Law Compliance',
        'section' => 'hrm',
        'web_url' => '/admin/labour-law-compliance',
        'source' => ['table' => 'labour_law_compliances', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'law_name', 'compliance_type', 'registration_no', 'frequency', 'next_due_date', 'status'],
            'search' => ['law_name', 'authority', 'registration_no'],
            'filters' => ['status' => [
                'pending' => 'Pending', 'filed' => 'Filed', 'overdue' => 'Overdue', 'not_applicable' => 'Not applicable',
            ]],
            'order' => ['next_due_date', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'law_name', 'compliance_type', 'registration_no', 'authority',
                'applicable_unit', 'frequency', 'due_date', 'last_filed_date', 'next_due_date',
                'status', 'document_path', 'penalty_amount', 'assigned_to', 'remarks',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Statutory filing is a legal-desk workflow; this engine shows the register.',
    ],
    'hrm-payroll' => [
        'label' => 'Payroll Runs',
        'section' => 'hrm',
        'web_url' => '/admin/payroll',
        'source' => ['table' => 'payroll_runs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'run_name', 'pay_period_start', 'pay_period_end', 'pay_date', 'total_employees', 'total_net', 'status'],
            'search' => ['run_name'],
            'filters' => ['status' => [
                'draft' => 'Draft', 'processing' => 'Processing', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'run_name', 'pay_period_start', 'pay_period_end', 'pay_date', 'status',
                'total_employees', 'total_gross', 'total_net', 'total_deductions', 'processed_by',
                'approved_by', 'approved_at', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Payroll processing pays salaries; it stays on the Payroll desk.',
    ],
    'hrm-performance' => [
        'label' => 'Performance & Goals',
        'section' => 'hrm',
        'web_url' => '/admin/performance',
        'source' => ['table' => 'employee_goals', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'goal_type', 'title', 'target_value', 'current_value', 'progress_percentage', 'status', 'end_date'],
            'search' => ['title', 'description'],
            'filters' => ['status' => [
                'draft' => 'Draft', 'active' => 'Active', 'on_track' => 'On track', 'at_risk' => 'At risk',
                'off_track' => 'Off track', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'goal_type', 'title', 'description', 'target_value',
                'target_unit', 'current_value', 'weightage', 'start_date', 'end_date', 'status',
                'progress_percentage', 'parent_goal_id', 'assigned_by', 'reviewed_by',
                'review_frequency', 'last_reviewed_at', 'next_review_date', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Goal reviews feed appraisals; they stay on the Performance desk.',
    ],
    'hrm-recruitment' => [
        'label' => 'Recruitment / ATS',
        'section' => 'hrm',
        'web_url' => '/admin/recruitment',
        'web_prefix' => '/admin/recruitment',
        'source' => ['table' => 'job_postings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'job_code', 'title', 'department', 'employment_type', 'location', 'openings', 'status', 'published_at'],
            'search' => ['job_code', 'title', 'department', 'location'],
            'filters' => [
                'employment_type' => [
                    'full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract',
                    'intern' => 'Intern', 'freelance' => 'Freelance',
                ],
                'status' => [
                    'draft' => 'Draft', 'published' => 'Published', 'on_hold' => 'On hold',
                    'closed' => 'Closed', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'job_code', 'title', 'department', 'designation', 'employment_type',
                'experience_min', 'experience_max', 'salary_min', 'salary_max', 'salary_currency',
                'location', 'is_remote', 'description', 'requirements', 'responsibilities',
                'skills_required', 'education_requirement', 'openings', 'hired_count', 'status',
                'published_at', 'closes_at', 'hiring_manager_id', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Interview scheduling and offers stay on the Recruitment desk.',
    ],
    'hrm-salary-advances' => [
        'label' => 'Salary Advances',
        'section' => 'hrm',
        'web_url' => '/admin/salary/advances',
        'source' => ['table' => 'employee_advances', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'advance_no', 'amount', 'repay_months', 'emi_amount', 'status', 'requested_at'],
            'search' => ['advance_no', 'reason'],
            'filters' => ['status' => [
                'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected',
                'active' => 'Active', 'closed' => 'Closed',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'advance_no', 'amount', 'reason', 'repay_months',
                'emi_amount', 'interest_rate', 'start_month', 'start_year', 'status',
                'approved_by', 'requested_at', 'approved_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Advance approval and recovery move money; they stay on the Salary desk.',
    ],
    'hrm-salary-arrears' => [
        'label' => 'Salary Arrears',
        'section' => 'hrm',
        'web_url' => '/admin/salary/arrears/history',
        'source' => ['table' => 'salary_payments', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'payment_month', 'payment_year', 'payment_type', 'gross_amount', 'net_amount', 'payment_status'],
            'search' => ['bank_reference', 'remarks'],
            'filters' => [
                'payment_status' => [
                    'pending' => 'Pending', 'processed' => 'Processed', 'paid' => 'Paid',
                    'failed' => 'Failed', 'cancelled' => 'Cancelled',
                ],
                'payment_type' => [
                    'regular' => 'Regular', 'bonus' => 'Bonus', 'arrears' => 'Arrears',
                    'fnf_settlement' => 'F&F settlement', 'advance_recovery' => 'Advance recovery',
                ],
                'payment_method' => ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'cheque' => 'Cheque'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'associate_id', 'user_id', 'salary_structure_id',
                'payment_month', 'payment_year', 'payroll_period_id', 'payment_date',
                'basic_amount', 'allowance_amount', 'gross_amount', 'deduction_amount',
                'net_amount', 'payment_method', 'payment_type', 'transaction_id',
                'bank_reference', 'payment_status', 'payment_processed_by',
                'payment_processed_at', 'remarks', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Salary payments are money movements; they stay on the Salary desk.',
    ],
    'hrm-salary-reimbursements' => [
        'label' => 'Salary Reimbursements',
        'section' => 'hrm',
        'web_url' => '/admin/salary/reimbursements',
        'source' => ['table' => 'employee_reimbursements', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'claim_type', 'amount', 'expense_date', 'status', 'paid_at'],
            'search' => ['description', 'payment_reference'],
            'filters' => [
                'claim_type' => [
                    'medical' => 'Medical', 'lta' => 'LTA', 'fuel' => 'Fuel', 'phone' => 'Phone',
                    'internet' => 'Internet', 'books' => 'Books', 'training' => 'Training', 'other' => 'Other',
                ],
                'status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'paid' => 'Paid'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'claim_type', 'amount', 'description', 'expense_date',
                'status', 'approved_by', 'approved_at', 'rejection_reason', 'paid_at',
                'payment_reference', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Reimbursement approval and payment move money; they stay on the Salary desk.',
    ],
    'hrm-shift-roster' => [
        'label' => 'Shift Roster',
        'section' => 'hrm',
        'web_url' => '/admin/shift-roster/roster',
        'web_prefix' => '/admin/shift-roster/roster',
        'source' => ['table' => 'employee_shifts', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'shift_type_id', 'shift_date', 'start_time', 'end_time', 'duration_hours', 'status'],
            'search' => ['notes'],
            'filters' => ['status' => [
                'scheduled' => 'Scheduled', 'confirmed' => 'Confirmed', 'in_progress' => 'In progress',
                'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No show',
            ]],
            'order' => ['shift_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'shift_type_id', 'shift_date', 'start_time', 'end_time',
                'actual_start_time', 'actual_end_time', 'duration_hours', 'status', 'notes',
                'assigned_by', 'confirmed_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Roster changes affect attendance and payroll; they stay on the Shift desk.',
    ],
    'hrm-overtime-requests' => [
        'label' => 'Overtime Requests',
        'section' => 'hrm',
        'web_url' => '/admin/shift-roster/overtime-requests',
        'web_prefix' => '/admin/shift-roster/overtime-requests',
        'source' => ['table' => 'overtime_requests', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'employee_id', 'overtime_date', 'hours', 'rate_multiplier', 'amount', 'status', 'requested_at'],
            'search' => ['reason', 'remarks'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['overtime_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'employee_id', 'overtime_date', 'start_time', 'end_time', 'hours',
                'rate_multiplier', 'hourly_rate', 'amount', 'reason', 'status', 'approved_by',
                'approved_at', 'remarks', 'requested_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval posts overtime pay; it stays on the Shift desk.',
    ],
    'hrm-telecaller' => [
        'label' => 'Telecaller Overrides',
        'section' => 'hrm',
        'web_url' => '/admin/telecaller',
        'source' => ['table' => 'telecaller_daily_tasks', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'telecaller_id', 'task_type', 'task_date', 'target_count', 'completed_count', 'calls_made', 'calls_connected', 'pending_calls'],
            'search' => ['notes'],
            'filters' => [],
            'order' => ['task_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'telecaller_id', 'task_type', 'target_count', 'completed_count', 'task_date',
                'total_leads_assigned', 'calls_made', 'calls_connected', 'leads_converted',
                'leads_callback', 'leads_not_interested', 'pending_calls', 'target_calls',
                'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Target overrides are an HR/sales-admin workflow; this engine shows the desk.',
    ],
    'hrm-training-certificates' => [
        'label' => 'Training Certificates',
        'section' => 'hrm',
        'web_url' => '/admin/training/certificates',
        'source' => ['table' => 'training_certificates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'certificate_number', 'associate_name', 'course_title', 'score_percentage', 'issued_date', 'status'],
            'search' => ['certificate_number', 'associate_name', 'course_title'],
            'filters' => ['status' => ['active' => 'Active', 'revoked' => 'Revoked', 'expired' => 'Expired']],
            'order' => ['issued_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'certificate_number', 'associate_id', 'course_id', 'enrollment_id',
                'certificate_type', 'certificate_title', 'associate_name', 'course_title',
                'score_percentage', 'issued_date', 'expiry_date', 'certificate_url', 'status',
                'issued_by', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Issuing and revoking certificates stays on the Training desk.',
    ],
    'hrm-training-courses' => [
        'label' => 'Training Courses',
        'section' => 'hrm',
        'web_url' => '/admin/training/courses',
        'source' => ['table' => 'training_courses', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'course_title', 'course_category', 'difficulty_level', 'course_duration_hours', 'is_mandatory', 'current_enrollments'],
            'search' => ['course_title', 'course_category'],
            'filters' => ['difficulty_level' => [
                'beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'expert' => 'Expert',
            ]],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'course_title', 'course_description', 'course_category', 'difficulty_level',
                'course_duration_hours', 'course_objectives', 'prerequisites', 'target_audience',
                'is_mandatory', 'is_active', 'max_enrollments', 'current_enrollments',
                'passing_score_percentage', 'points_reward', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'course_title' => ['label' => 'Course title', 'type' => 'text', 'required' => true, 'max' => 255],
                    'course_description' => ['label' => 'Description', 'type' => 'textarea', 'required' => true, 'max' => 60000],
                    'course_category' => ['label' => 'Category', 'type' => 'select', 'options' => [
                        'sales' => 'Sales', 'product' => 'Product', 'compliance' => 'Compliance',
                        'leadership' => 'Leadership', 'technical' => 'Technical', 'business' => 'Business',
                    ], 'default' => 'sales'],
                    'difficulty_level' => ['label' => 'Difficulty', 'type' => 'select', 'options' => [
                        'beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'expert' => 'Expert',
                    ], 'default' => 'beginner'],
                    'course_duration_hours' => ['label' => 'Duration (hours)', 'type' => 'decimal', 'min' => 0, 'max' => 999.99],
                    'course_objectives' => ['label' => 'Objectives', 'type' => 'textarea', 'max' => 60000],
                    'prerequisites' => ['label' => 'Prerequisites', 'type' => 'textarea', 'max' => 60000],
                    'target_audience' => ['label' => 'Target audience', 'type' => 'textarea', 'max' => 60000],
                    'course_image' => ['label' => 'Course image URL', 'type' => 'text', 'max' => 500],
                    'course_video_url' => ['label' => 'Course video URL', 'type' => 'text', 'max' => 500],
                    'max_enrollments' => ['label' => 'Max enrollments', 'type' => 'int', 'min' => 0, 'max' => 1000000],
                    'passing_score_percentage' => ['label' => 'Passing score (%)', 'type' => 'decimal', 'min' => 0, 'max' => 100],
                    'is_mandatory' => ['label' => 'Mandatory', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '0'],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // Edit: required flags omitted on purpose - an omitted field is
            // left unchanged, so a partial edit never fails on NOT NULL columns.
            'edit' => [
                'fields' => [
                    'course_title' => ['label' => 'Course title', 'type' => 'text', 'max' => 255],
                    'course_description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 60000],
                    'course_category' => ['label' => 'Category', 'type' => 'select', 'options' => [
                        'sales' => 'Sales', 'product' => 'Product', 'compliance' => 'Compliance',
                        'leadership' => 'Leadership', 'technical' => 'Technical', 'business' => 'Business',
                    ]],
                    'difficulty_level' => ['label' => 'Difficulty', 'type' => 'select', 'options' => [
                        'beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'expert' => 'Expert',
                    ]],
                    'course_duration_hours' => ['label' => 'Duration (hours)', 'type' => 'decimal', 'min' => 0, 'max' => 999.99],
                    'course_objectives' => ['label' => 'Objectives', 'type' => 'textarea', 'max' => 60000],
                    'prerequisites' => ['label' => 'Prerequisites', 'type' => 'textarea', 'max' => 60000],
                    'target_audience' => ['label' => 'Target audience', 'type' => 'textarea', 'max' => 60000],
                    'course_image' => ['label' => 'Course image URL', 'type' => 'text', 'max' => 500],
                    'course_video_url' => ['label' => 'Course video URL', 'type' => 'text', 'max' => 500],
                    'max_enrollments' => ['label' => 'Max enrollments', 'type' => 'int', 'min' => 0, 'max' => 1000000],
                    'passing_score_percentage' => ['label' => 'Passing score (%)', 'type' => 'decimal', 'min' => 0, 'max' => 100],
                    'is_mandatory' => ['label' => 'Mandatory', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No']],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Course authoring and publication stay on the Training desk.',
    ],
    'hrm-training-enrollments' => [
        'label' => 'Course Enrollments',
        'section' => 'hrm',
        'web_url' => '/admin/training/enrollments',
        'source' => ['table' => 'training_enrollments', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_id', 'course_id', 'enrolled_at', 'progress_percentage', 'status', 'certificate_issued', 'final_score'],
            'search' => ['notes'],
            'filters' => ['status' => [
                'active' => 'Active', 'completed' => 'Completed', 'dropped' => 'Dropped',
                'expired' => 'Expired', 'suspended' => 'Suspended',
            ]],
            'order' => ['enrolled_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'course_id', 'enrolled_at', 'completed_at',
                'progress_percentage', 'status', 'current_lesson_id', 'last_accessed_at',
                'certificate_issued', 'final_score', 'attempts_count', 'deadline_at', 'notes',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Enrollment and certification are managed by the Training desk.',
    ],
    'hrm-training-modules' => [
        'label' => 'Training Modules',
        'section' => 'hrm',
        'web_url' => '/admin/training/modules',
        'source' => ['table' => 'training_modules', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'course_id', 'title', 'content_type', 'duration_minutes', 'order_index', 'is_required'],
            'search' => ['title', 'description'],
            'filters' => [],
            'order' => ['order_index', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'course_id', 'title', 'description', 'sort_order', 'order_index',
                'content_type', 'content_url', 'duration_minutes', 'is_required', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Module content authoring stays on the Training desk.',
    ],
    'hrm-work-distribution' => [
        'label' => 'Work Distribution',
        'section' => 'hrm',
        'web_url' => '/admin/work-distribution',
        'source' => ['table' => 'work_distribution_config', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'department', 'auto_assign_enabled', 'assignment_algorithm', 'max_tasks_per_employee', 'rebalance_threshold', 'ai_assignment_enabled'],
            'search' => ['department', 'assignment_algorithm', 'ai_model'],
            'filters' => [],
            'order' => ['department', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'department', 'auto_assign_enabled', 'assignment_algorithm', 'skill_weight',
                'workload_weight', 'performance_weight', 'max_tasks_per_employee',
                'rebalance_threshold', 'rebalance_interval_hours', 'notify_on_assignment',
                'notify_on_rebalance', 'ai_assignment_enabled', 'ai_model', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Distribution weights change how work is routed; they stay on the HR desk.',
    ],
];
