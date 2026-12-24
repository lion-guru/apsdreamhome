<?php
/**
 * Admin Module Engine registry expansion - CRM, colonies, properties,
 * projects, township operations, sales and locations family.
 *
 * Same rules as config/admin_modules.php: this is code-owned configuration.
 * Every table/column below was verified against the live schema; every entry
 * is read-only unless a raw field update is the complete workflow (config
 * toggles only - never money).
 */

return [
    // ─────────────────────────── CRM ───────────────────────────
    'crm-campaigns' => [
        'label' => 'Campaigns',
        'section' => 'crm',
        'web_url' => '/admin/campaigns',
        'source' => ['table' => 'marketing_campaigns', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'type', 'status', 'total_recipients', 'sent_count', 'opened_count', 'scheduled_at', 'created_at'],
            'search' => ['name', 'subject'],
            'filters' => [
                'type' => ['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'push' => 'Push', 'multi' => 'Multi-channel'],
                'status' => [
                    'draft' => 'Draft', 'scheduled' => 'Scheduled', 'sending' => 'Sending',
                    'sent' => 'Sent', 'paused' => 'Paused', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'type', 'status', 'target_audience', 'subject',
                'template_id', 'scheduled_at', 'sent_at', 'completed_at', 'total_recipients',
                'sent_count', 'delivered_count', 'opened_count', 'clicked_count', 'failed_count',
                'unsubscribed_count', 'budget', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Sending and pausing campaigns runs through the marketing service (email/SMS providers); this screen shows the record.',
    ],
    'crm-lead-segments' => [
        'label' => 'Lead Segments',
        'section' => 'crm',
        'web_url' => '/admin/crm/segments',
        'source' => ['table' => 'crm_segments', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'description', 'created_by', 'created_at', 'updated_at'],
            'search' => ['name'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'name', 'description', 'filter_criteria', 'created_by', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Segments are created and deleted on the CRM desk (and re-segment leads); this screen shows them.',
    ],
    'crm-lead-forms' => [
        'label' => 'Lead Forms',
        'section' => 'crm',
        'web_url' => '/admin/crm/forms',
        'source' => ['table' => 'crm_lead_forms', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'form_code', 'source_tag', 'is_active', 'submission_count', 'created_at'],
            'search' => ['name', 'form_code', 'source_tag'],
            'filters' => ['is_active' => ['1' => 'Active', '0' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'form_code', 'description', 'source_tag', 'default_assign_to',
                'auto_score', 'auto_enroll_drip', 'drip_campaign_id', 'thank_you_message',
                'redirect_url', 'is_active', 'submission_count', 'created_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Form name', 'type' => 'text', 'required' => true, 'max' => 100],
                    'form_code' => ['label' => 'Form code (unique)', 'type' => 'text', 'required' => true, 'max' => 50],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 2000],
                    'source_tag' => ['label' => 'Source tag', 'type' => 'text', 'max' => 50],
                    'thank_you_message' => ['label' => 'Thank you message', 'type' => 'textarea', 'max' => 500],
                    'redirect_url' => ['label' => 'Redirect URL', 'type' => 'text', 'max' => 500],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // Edit: required omitted so a partial edit never fails on unchanged NOT NULL columns.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Form name', 'type' => 'text', 'max' => 100],
                    'form_code' => ['label' => 'Form code (unique)', 'type' => 'text', 'max' => 50],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 2000],
                    'source_tag' => ['label' => 'Source tag', 'type' => 'text', 'max' => 50],
                    'thank_you_message' => ['label' => 'Thank you message', 'type' => 'textarea', 'max' => 500],
                    'redirect_url' => ['label' => 'Redirect URL', 'type' => 'text', 'max' => 500],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive'], 'confirm' => true],
        ],
    ],
    'crm-email-templates' => [
        'label' => 'Email Templates',
        'section' => 'crm',
        'web_url' => '/admin/crm/templates',
        'source' => ['table' => 'email_templates', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'template_name', 'template_code', 'template_type', 'subject', 'is_active', 'updated_at'],
            'search' => ['template_name', 'template_code', 'subject'],
            'filters' => [
                'template_type' => [
                    'registration' => 'Registration', 'login' => 'Login', 'password_reset' => 'Password reset',
                    'property_inquiry' => 'Property inquiry', 'payment_success' => 'Payment success',
                    'payment_failed' => 'Payment failed', 'payment_reminder' => 'Payment reminder',
                    'booking_confirmation' => 'Booking confirmation', 'property_alert' => 'Property alert',
                    'newsletter' => 'Newsletter', 'general' => 'General',
                ],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['updated_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'template_name', 'template_code', 'template_type', 'subject', 'body_text',
                'variables', 'is_active', 'is_default', 'created_by', 'updated_by', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'template_name' => ['label' => 'Template name', 'type' => 'text', 'required' => true, 'max' => 100],
                    'template_code' => ['label' => 'Template code', 'type' => 'text', 'max' => 50, 'help' => 'Optional unique code, e.g. booking_confirmation_v2'],
                    'template_type' => ['label' => 'Template type', 'type' => 'select', 'required' => true, 'options' => [
                        'registration' => 'Registration', 'login' => 'Login', 'password_reset' => 'Password reset',
                        'property_inquiry' => 'Property inquiry', 'payment_success' => 'Payment success',
                        'payment_failed' => 'Payment failed', 'payment_reminder' => 'Payment reminder',
                        'booking_confirmation' => 'Booking confirmation', 'property_alert' => 'Property alert',
                        'newsletter' => 'Newsletter', 'general' => 'General',
                    ]],
                    'subject' => ['label' => 'Subject', 'type' => 'text', 'required' => true, 'max' => 200],
                    'html_content' => ['label' => 'HTML body', 'type' => 'textarea', 'required' => true, 'max' => 60000],
                    'body_html' => ['label' => 'Body HTML (legacy)', 'type' => 'textarea', 'max' => 60000],
                    'body_text' => ['label' => 'Body text (legacy)', 'type' => 'textarea', 'max' => 60000],
                    'text_content' => ['label' => 'Plain-text body', 'type' => 'textarea', 'max' => 60000],
                    'variables' => ['label' => 'Variables', 'type' => 'textarea', 'max' => 60000, 'help' => 'Placeholders the template expects, e.g. {{customer_name}}'],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            // Edit: required flags omitted on purpose - an omitted field is
            // left unchanged, so a partial edit never fails on NOT NULL columns.
            'edit' => [
                'fields' => [
                    'template_name' => ['label' => 'Template name', 'type' => 'text', 'max' => 100],
                    'template_code' => ['label' => 'Template code', 'type' => 'text', 'max' => 50],
                    'template_type' => ['label' => 'Template type', 'type' => 'select', 'options' => [
                        'registration' => 'Registration', 'login' => 'Login', 'password_reset' => 'Password reset',
                        'property_inquiry' => 'Property inquiry', 'payment_success' => 'Payment success',
                        'payment_failed' => 'Payment failed', 'payment_reminder' => 'Payment reminder',
                        'booking_confirmation' => 'Booking confirmation', 'property_alert' => 'Property alert',
                        'newsletter' => 'Newsletter', 'general' => 'General',
                    ]],
                    'subject' => ['label' => 'Subject', 'type' => 'text', 'max' => 200],
                    'html_content' => ['label' => 'HTML body', 'type' => 'textarea', 'max' => 60000],
                    'body_html' => ['label' => 'Body HTML (legacy)', 'type' => 'textarea', 'max' => 60000],
                    'body_text' => ['label' => 'Body text (legacy)', 'type' => 'textarea', 'max' => 60000],
                    'text_content' => ['label' => 'Plain-text body', 'type' => 'textarea', 'max' => 60000],
                    'variables' => ['label' => 'Variables', 'type' => 'textarea', 'max' => 60000],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Template editing (HTML bodies) stays on the CRM desk; the SMS template library is a parallel table.',
    ],
    'crm-lead-scoring' => [
        'label' => 'Lead Scoring',
        'section' => 'crm',
        'web_url' => '/admin/leads/scoring',
        'source' => ['table' => 'lead_scoring', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'lead_id', 'score', 'criteria', 'created_at', 'updated_at'],
            'search' => ['criteria'],
            'filters' => [],
            'order' => ['score', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'lead_id', 'score', 'criteria', 'breakdown_json', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Scores are recomputed by the scoring service; manual edits would be overwritten.',
    ],
    'crm-lead-pipeline' => [
        'label' => 'Lead Kanban',
        'section' => 'crm',
        'web_url' => '/admin/lead-kanban',
        // Same row policy as the leads module: non-admins only see their own
        // leads (the web kanban is unscoped, but least privilege wins here).
        'source' => [
            'table' => 'leads', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at',
            'scope' => ['column' => 'assigned_to', 'mode' => 'self'],
        ],
        'list' => [
            'columns' => ['id', 'lead_number', 'name', 'phone', 'status', 'priority', 'assigned_to', 'next_activity_date', 'updated_at'],
            'search' => ['lead_number', 'name', 'phone'],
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
            'order' => ['updated_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'lead_number', 'name', 'phone', 'email', 'status', 'priority', 'assigned_to',
                'source', 'budget_range', 'location_preference', 'colony_id', 'lead_score',
                'next_activity_date', 'last_contacted_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Kanban stage moves trigger assignment and follow-up workflows; they stay on the CRM desk.',
    ],
    'crm-drip-campaigns' => [
        'label' => 'Drip Campaigns',
        'section' => 'crm',
        'web_url' => '/admin/crm/drip',
        'source' => ['table' => 'drip_campaigns', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'trigger_event', 'status', 'total_enrolled', 'emails_sent', 'created_at'],
            'search' => ['name'],
            'filters' => [
                'trigger_event' => [
                    'new_lead' => 'New lead', 'property_inquiry' => 'Property inquiry',
                    'inactive_lead' => 'Inactive lead', 'post_visit' => 'Post visit',
                    'post_purchase' => 'Post purchase', 'manual' => 'Manual',
                ],
                'status' => ['draft' => 'Draft', 'active' => 'Active', 'paused' => 'Paused', 'archived' => 'Archived'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'trigger_event', 'status', 'total_enrolled',
                'total_completed', 'emails_sent', 'is_ab_test', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Status changes start or stop email sequences; the engine never starts sends.',
    ],
    'crm-assignment-approvals' => [
        'label' => 'Assignment Approvals',
        'section' => 'crm',
        'web_url' => '/admin/crm/assignments',
        'source' => ['table' => 'lead_assignment_approvals', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'lead_id', 'request_type', 'status', 'priority', 'requested_by', 'requested_to', 'created_at'],
            'search' => ['notes'],
            'filters' => [
                'request_type' => ['assignment' => 'Assignment', 'reassignment' => 'Reassignment', 'escalation' => 'Escalation'],
                'status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'],
                'priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'assignment_id', 'lead_id', 'requested_by', 'requested_to', 'request_type',
                'status', 'priority', 'notes', 'admin_notes', 'approved_by', 'approved_at',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approving an assignment performs the reassignment itself; a raw status update would skip that workflow.',
    ],
    'crm-custom-fields' => [
        'label' => 'CRM Custom Fields',
        'section' => 'crm',
        'web_url' => '/admin/crm/custom-fields',
        'source' => ['table' => 'crm_custom_fields', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'field_name', 'field_label', 'field_type', 'section', 'order_index', 'is_active'],
            'search' => ['field_name', 'field_label', 'section'],
            'filters' => [
                'field_type' => ['text' => 'Text', 'select' => 'Select', 'textarea' => 'Textarea', 'checkbox' => 'Checkbox', 'date' => 'Date', 'number' => 'Number'],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['order_index', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'field_name', 'field_label', 'field_type', 'options_json', 'is_required',
                'is_searchable', 'section', 'order_index', 'is_active', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'field_name' => ['label' => 'Field name', 'type' => 'text', 'required' => true, 'max' => 100, 'help' => 'Machine name, e.g. budget_range'],
                    'field_label' => ['label' => 'Label', 'type' => 'text', 'required' => true, 'max' => 150],
                    'field_type' => ['label' => 'Type', 'type' => 'select', 'options' => ['text' => 'Text', 'select' => 'Select', 'textarea' => 'Textarea', 'checkbox' => 'Checkbox', 'date' => 'Date', 'number' => 'Number'], 'default' => 'text'],
                    'options_json' => ['label' => 'Options (JSON for select)', 'type' => 'textarea', 'max' => 5000, 'help' => 'Only for type=select, e.g. {"a":"Option A"}'],
                    'section' => ['label' => 'Section', 'type' => 'text', 'max' => 50],
                    'is_required' => ['label' => 'Required', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '0'],
                    'is_searchable' => ['label' => 'Searchable', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '0'],
                    'order_index' => ['label' => 'Order', 'type' => 'int', 'min' => 0, 'max' => 10000, 'default' => 0],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive'], 'confirm' => true],
        ],
    ],
    'crm-sla-rules' => [
        'label' => 'CRM SLA Rules',
        'section' => 'crm',
        'web_url' => '/admin/crm/sla',
        'source' => ['table' => 'crm_sla_rules', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'rule_type', 'target_minutes', 'applies_to_roles', 'is_active', 'created_at'],
            'search' => ['name'],
            'filters' => [
                'rule_type' => ['first_response' => 'First response', 'resolution' => 'Resolution', 'follow_up' => 'Follow-up'],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['target_minutes', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'name', 'rule_type', 'target_minutes', 'applies_to_roles', 'applies_to_stages', 'is_active', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Rule name', 'type' => 'text', 'required' => true, 'max' => 150],
                    'rule_type' => ['label' => 'Rule type', 'type' => 'select', 'options' => [
                        'first_response' => 'First response', 'resolution' => 'Resolution', 'follow_up' => 'Follow-up',
                    ], 'default' => 'first_response'],
                    'target_minutes' => ['label' => 'Target (minutes)', 'type' => 'int', 'min' => 1, 'max' => 100000, 'default' => 60],
                    'applies_to_roles' => ['label' => 'Applies to roles', 'type' => 'text', 'max' => 255, 'default' => 'all', 'help' => 'Comma-separated roles or "all"'],
                    'applies_to_stages' => ['label' => 'Applies to stages', 'type' => 'text', 'max' => 255, 'default' => 'all', 'help' => 'Comma-separated lead stages or "all"'],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                ],
            ],
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Rule name', 'type' => 'text', 'max' => 150],
                    'rule_type' => ['label' => 'Rule type', 'type' => 'select', 'options' => [
                        'first_response' => 'First response', 'resolution' => 'Resolution', 'follow_up' => 'Follow-up',
                    ]],
                    'target_minutes' => ['label' => 'Target (minutes)', 'type' => 'int', 'min' => 1, 'max' => 100000],
                    'applies_to_roles' => ['label' => 'Applies to roles', 'type' => 'text', 'max' => 255],
                    'applies_to_stages' => ['label' => 'Applies to stages', 'type' => 'text', 'max' => 255],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive']],
        ],
    ],
    'crm-call-recordings' => [
        'label' => 'Call Recordings',
        'section' => 'crm',
        'web_url' => '/admin/crm/call-recordings',
        'source' => ['table' => 'call_recordings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'associate_id', 'lead_id', 'call_type', 'direction', 'duration', 'caller_number', 'created_at'],
            'search' => ['caller_number'],
            'filters' => [
                'call_type' => ['voice' => 'Voice', 'video' => 'Video', 'conference' => 'Conference'],
                'direction' => ['inbound' => 'Inbound', 'outbound' => 'Outbound', 'internal' => 'Internal'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'associate_id', 'lead_id', 'file_name', 'duration', 'call_type', 'direction', 'caller_number', 'notes', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Recordings are attached by the telephony service; playback and deletion stay there.',
    ],
    'crm-meetings' => [
        'label' => 'Meetings',
        'section' => 'crm',
        'web_url' => '/admin/meetings',
        'source' => ['table' => 'crm_meetings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'meeting_type', 'status', 'start_time', 'user_id', 'lead_id'],
            'search' => ['title', 'location'],
            'filters' => [
                'meeting_type' => ['site_visit' => 'Site visit', 'office_call' => 'Office call', 'phone' => 'Phone', 'video' => 'Video'],
                'status' => ['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No show'],
            ],
            'order' => ['start_time', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'lead_id', 'user_id', 'meeting_type', 'title', 'description', 'location',
                'start_time', 'end_time', 'status', 'reminder_sent', 'notes', 'outcome',
                'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Reminder sends and outcome capture run through the meetings service.',
    ],
    'crm-nps-surveys' => [
        'label' => 'NPS Surveys',
        'section' => 'crm',
        'web_url' => '/admin/nps',
        'source' => ['table' => 'nps_surveys', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'trigger_event', 'is_active', 'delay_days', 'created_at'],
            'search' => ['title'],
            'filters' => [
                'trigger_event' => [
                    'property_viewed' => 'Property viewed', 'inquiry_made' => 'Inquiry made',
                    'visit_completed' => 'Visit completed', 'lead_converted' => 'Lead converted',
                    'property_sold' => 'Property sold', 'manual' => 'Manual',
                ],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'title', 'description', 'question_text', 'scale_min_label', 'scale_max_label',
                'follow_up_question', 'is_active', 'send_immediately', 'delay_days', 'delay_hours',
                'trigger_event', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Activation can start survey sends; the engine stays read-only.',
    ],
    'crm-live-chat' => [
        'label' => 'Live Chat Sessions',
        'section' => 'crm',
        'web_url' => '/admin/live-chat',
        'source' => ['table' => 'chat_sessions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'visitor_name', 'status', 'priority', 'assigned_agent_id', 'message_count', 'last_message_at'],
            'search' => ['visitor_name', 'visitor_email', 'visitor_phone', 'subject'],
            'filters' => [
                'status' => [
                    'open' => 'Open', 'assigned' => 'Assigned', 'active' => 'Active',
                    'on_hold' => 'On hold', 'closed' => 'Closed', 'missed' => 'Missed',
                ],
                'priority' => ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'],
            ],
            'order' => ['last_message_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'visitor_name', 'visitor_email', 'visitor_phone', 'assigned_agent_id',
                'agent_name', 'source', 'page_url', 'country', 'status', 'priority', 'category',
                'subject', 'message_count', 'unread_admin_count', 'last_message_at',
                'last_message_by', 'first_response_at', 'closed_at', 'close_reason', 'rating',
                'feedback_text', 'tags', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Replying and closing sessions is the live chat desk workflow.',
    ],
    'crm-referrals' => [
        'label' => 'Customer Referrals',
        'section' => 'crm',
        'web_url' => '/admin/referrals',
        'source' => ['table' => 'referrals', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'referrer_id', 'referred_name', 'referred_email', 'referral_code', 'status', 'created_at'],
            'search' => ['referred_name', 'referred_email', 'referral_code'],
            'filters' => ['status' => ['pending' => 'Pending', 'converted' => 'Converted', 'expired' => 'Expired']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'partner_id', 'referrer_id', 'referred_email', 'referred_name', 'referred_phone',
                'lead_interest', 'lead_budget', 'status', 'referral_code', 'created_at', 'converted_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Converting a referral credits commissions; it stays on the referral desk.',
    ],
    'crm-messages' => [
        'label' => 'Messages',
        'section' => 'crm',
        'web_url' => '/admin/messages',
        'source' => ['table' => 'messages', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'conversation_id', 'sender_type', 'message_type', 'receiver_id', 'sent_at', 'read_at'],
            'search' => ['content'],
            'filters' => [
                'sender_type' => ['customer' => 'Customer', 'employee' => 'Employee', 'associate' => 'Associate', 'admin' => 'Admin'],
                'message_type' => [
                    'text' => 'Text', 'image' => 'Image', 'file' => 'File', 'location' => 'Location',
                    'contact' => 'Contact', 'property' => 'Property', 'invoice' => 'Invoice', 'system' => 'System',
                ],
            ],
            'order' => ['sent_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'conversation_id', 'sender_id', 'receiver_id', 'sender_type', 'message_type',
                'content', 'reply_to_message_id', 'is_edited', 'edited_at', 'is_deleted', 'sent_at',
                'delivered_at', 'read_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Sending and replying happens in the inbox composer.',
    ],
    'crm-feedback-inbox' => [
        'label' => 'Feedback Pipeline',
        'section' => 'crm',
        'web_url' => '/admin/feedback-pipeline',
        'source' => ['table' => 'app_feedback', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'user_name', 'feedback_type', 'platform', 'rating', 'status', 'created_at'],
            'search' => ['user_name', 'user_email', 'title'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'user_name', 'user_email', 'feedback_type', 'source_type', 'source_id',
                'platform', 'app_version', 'rating', 'title', 'description', 'channel', 'sent_at',
                'status', 'admin_response', 'responded_by', 'responded_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Responding writes admin_response plus responder stamps; a raw update would be incomplete.',
    ],
    'crm-voice-calls' => [
        'label' => 'Voice CRM Calls',
        'section' => 'crm',
        'web_url' => '/admin/crm/voice',
        'source' => ['table' => 'ai_call_sessions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'phone', 'call_type', 'status', 'outcome', 'interest_level', 'duration_seconds', 'started_at'],
            'search' => ['phone', 'agent_name'],
            'filters' => [
                'call_type' => ['outbound' => 'Outbound', 'inbound' => 'Inbound'],
                'status' => ['scheduled' => 'Scheduled', 'in_progress' => 'In progress', 'completed' => 'Completed', 'failed' => 'Failed', 'no_answer' => 'No answer'],
                'customer_response' => ['interested' => 'Interested', 'not_interested' => 'Not interested', 'callback' => 'Callback', 'dnd' => 'DND', 'no_answer' => 'No answer'],
                'interest_level' => ['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold', 'none' => 'None'],
                'sentiment' => ['positive' => 'Positive', 'neutral' => 'Neutral', 'negative' => 'Negative'],
            ],
            'order' => ['started_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'campaign_id', 'lead_id', 'agent_id', 'agent_type', 'agent_name', 'phone',
                'call_type', 'status', 'script_code', 'scheduled_at', 'started_at', 'ended_at',
                'duration_seconds', 'customer_response', 'outcome', 'interest_level',
                'follow_up_required', 'follow_up_date', 'sentiment', 'sentiment_score',
                'recording_duration', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Placing calls spends money and runs the dialer; use the AI calling desk.',
    ],

    // ─────────────────────── COLONIES / PLOTS / LAND ───────────────────────
    'colonies-plot-categories' => [
        'label' => 'Plot Categories',
        'section' => 'colonies',
        'web_url' => '/admin/plots/categories',
        'source' => ['table' => 'plot_categories', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'category_name', 'status', 'sort_order', 'created_at'],
            'search' => ['category_name'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'order' => ['sort_order', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'category_name', 'description', 'icon', 'sort_order', 'status', 'created_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'category_name' => ['label' => 'Category name', 'type' => 'text', 'required' => true, 'max' => 100],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 2000],
                    'icon' => ['label' => 'Icon', 'type' => 'text', 'max' => 50],
                    'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'min' => 0, 'max' => 100000, 'default' => 0],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive'], 'default' => 'active'],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'status', 'options' => ['active' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'status', 'options' => ['inactive' => 'Inactive']],
        ],
    ],
    'colonies-plot-development' => [
        'label' => 'Plot Development',
        'section' => 'colonies',
        'web_url' => '/admin/plots/development',
        'source' => ['table' => 'plot_development', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'plot_number', 'plot_size', 'plot_type', 'status', 'selling_price', 'created_at'],
            'search' => ['plot_number'],
            'filters' => [
                'plot_type' => ['residential' => 'Residential', 'commercial' => 'Commercial', 'agricultural' => 'Agricultural'],
                'status' => ['planned' => 'Planned', 'under_development' => 'Under development', 'ready_to_sell' => 'Ready to sell', 'sold' => 'Sold', 'booked' => 'Booked'],
                'plot_facing' => ['north' => 'North', 'south' => 'South', 'east' => 'East', 'west' => 'West', 'northeast' => 'North-east', 'northwest' => 'North-west', 'southeast' => 'South-east', 'southwest' => 'South-west'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'land_purchase_id', 'plot_number', 'plot_size', 'plot_type', 'development_cost',
                'selling_price', 'status', 'customer_id', 'sold_date', 'sold_price', 'profit_loss',
                'amenities', 'plot_facing', 'road_width', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Selling price and sale dates move money; the development desk owns them.',
    ],
    'colonies-land-records' => [
        'label' => 'Land Records',
        'section' => 'colonies',
        'web_url' => '/admin/land/records',
        'source' => ['table' => 'land_records', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'survey_number', 'land_type', 'location', 'owner_name', 'acquisition_status', 'land_area', 'created_at'],
            'search' => ['survey_number', 'owner_name', 'location'],
            'filters' => ['acquisition_status' => ['identified' => 'Identified', 'negotiation' => 'Negotiation', 'acquired' => 'Acquired', 'disputed' => 'Disputed']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'survey_number', 'land_area', 'land_type', 'location', 'owner_name',
                'owner_contact', 'acquisition_status', 'acquisition_cost', 'colony_id',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Acquisition cost and status drive land payments; they stay on the land desk.',
    ],
    'colonies-farmer-acquisitions' => [
        'label' => 'Farmer Acquisitions',
        'section' => 'colonies',
        'web_url' => '/admin/farmer-acquisitions',
        'source' => ['table' => 'farmer_land_acquisitions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'farmer_name', 'mauza_village', 'area_sqft', 'status', 'agreement_date', 'created_at'],
            'search' => ['farmer_name', 'farmer_phone', 'gata_number', 'mauza_village'],
            'filters' => [
                'status' => [
                    'bayana_agreement' => 'Bayana agreement', 'mutation_in_progress' => 'Mutation in progress',
                    'possession_taken' => 'Possession taken', 'registry_completed' => 'Registry completed',
                    'disputed' => 'Disputed', 'cancelled' => 'Cancelled',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'target_colony_id', 'farmer_id', 'farmer_name', 'farmer_phone',
                'bank_name', 'mauza_village', 'tehsil', 'district', 'gata_number', 'fasli_year',
                'khatauni_verified', 'area_bigha', 'area_sqft', 'rate_per_bigha', 'total_deal_amount',
                'paid_amount', 'status', 'agreement_date', 'target_registry_date', 'remarks',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Payments and registry steps are legal-desk workflows (Aadhaar, PAN and bank account are hidden).',
    ],
    'colonies-land-deals' => [
        'label' => 'Land Acquisitions',
        'section' => 'colonies',
        'web_url' => '/admin/land-inventory/acquisitions',
        'source' => ['table' => 'land_deals', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'land_lead_id', 'colony_id', 'total_area_sqft', 'total_consideration', 'status', 'mutation_status', 'created_at'],
            'search' => ['sale_agreement_number', 'registration_number', 'mutation_number'],
            'filters' => [
                'status' => ['in_progress' => 'In progress', 'registered' => 'Registered', 'mutated' => 'Mutated', 'closed' => 'Closed', 'cancelled' => 'Cancelled'],
                'mutation_status' => ['not_started' => 'Not started', 'applied' => 'Applied', 'in_progress' => 'In progress', 'completed' => 'Completed', 'rejected' => 'Rejected'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'land_lead_id', 'colony_id', 'total_area_sqft', 'acquired_area_sqft',
                'total_consideration', 'advance_paid', 'balance_amount', 'sale_agreement_date',
                'sale_agreement_number', 'registration_date', 'registration_number',
                'sub_registrar_office', 'stamp_duty_amount', 'registration_fee', 'mutation_status',
                'mutation_number', 'mutation_date', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Deal payments and mutation registration are land-desk workflows.',
    ],
    'colonies-land-brokers' => [
        'label' => 'Land Brokers',
        'section' => 'colonies',
        'web_url' => '/admin/land-inventory/brokers',
        'source' => ['table' => 'land_brokers', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'broker_name', 'phone', 'specialization', 'brokerage_type', 'active', 'kyc_verified', 'created_at'],
            'search' => ['broker_name', 'phone', 'email'],
            'filters' => [
                'brokerage_type' => ['percentage' => 'Percentage', 'per_bigha' => 'Per bigha', 'per_kattha' => 'Per kattha', 'per_decimil' => 'Per decimil', 'per_sqft' => 'Per sqft', 'fixed' => 'Fixed'],
                'active' => ['1' => 'Active', '0' => 'Inactive'],
                'kyc_verified' => ['1' => 'KYC verified', '0' => 'KYC pending'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'broker_name', 'phone', 'email', 'rera_number', 'address', 'specialization',
                'notes', 'commission_percentage', 'brokerage_type', 'brokerage_rate',
                'active', 'kyc_verified', 'agreement_signed', 'agreement_signed_at',
                'agreement_ref_number', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'KYC and commission changes are finance-owned (PAN, Aadhaar and bank account are hidden).',
    ],
    'colonies-land-leads' => [
        'label' => 'Land Leads',
        'section' => 'colonies',
        'web_url' => '/admin/land-inventory/leads',
        'source' => ['table' => 'land_leads', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'land_owner_name', 'owner_phone', 'village', 'district', 'area_acres', 'expected_price', 'status', 'created_at'],
            'search' => ['land_owner_name', 'owner_phone', 'village', 'survey_number'],
            'filters' => [
                'lead_source' => ['broker' => 'Broker', 'scout' => 'Scout', 'direct' => 'Direct', 'referral' => 'Referral', 'web' => 'Web', 'phone' => 'Phone'],
                'status' => [
                    'new' => 'New', 'screening' => 'Screening', 'visit_done' => 'Visit done', 'dd' => 'Due diligence',
                    'negotiation' => 'Negotiation', 'legal' => 'Legal', 'sale_agreement' => 'Sale agreement',
                    'registered' => 'Registered', 'rejected' => 'Rejected', 'dropped' => 'Dropped',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'lead_source', 'broker_id', 'land_owner_name', 'owner_phone', 'owner_email',
                'village', 'tehsil', 'district', 'state', 'pincode', 'survey_number', 'area_acres',
                'area_sqft', 'expected_price', 'status', 'assigned_to', 'notes', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Conversion runs through the acquisitions workflow (deal and payment records).',
    ],
    'colonies-landmarks' => [
        'label' => 'Landmarks & Distances',
        'section' => 'colonies',
        'web_url' => '/admin/tools/landmarks',
        'source' => ['table' => 'landmarks', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'type', 'city', 'state', 'is_active', 'is_featured', 'created_at'],
            'search' => ['name', 'city', 'address'],
            'filters' => [
                'type' => [
                    'school' => 'School', 'hospital' => 'Hospital', 'mall' => 'Mall', 'metro_station' => 'Metro station',
                    'railway_station' => 'Railway station', 'bus_stand' => 'Bus stand', 'airport' => 'Airport',
                    'university' => 'University', 'market' => 'Market', 'park' => 'Park', 'temple' => 'Temple',
                    'bank' => 'Bank', 'police_station' => 'Police station', 'fire_station' => 'Fire station',
                    'post_office' => 'Post office', 'court' => 'Court', 'government_office' => 'Government office',
                ],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['name', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'type', 'sub_type', 'address', 'city', 'state', 'pincode',
                'latitude', 'longitude', 'rating', 'contact', 'website', 'is_active',
                'is_featured', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Landmark name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'type' => ['label' => 'Type', 'type' => 'select', 'required' => true, 'options' => [
                        'school' => 'School', 'hospital' => 'Hospital', 'mall' => 'Mall', 'metro_station' => 'Metro station',
                        'railway_station' => 'Railway station', 'bus_stand' => 'Bus stand', 'airport' => 'Airport',
                        'university' => 'University', 'market' => 'Market', 'park' => 'Park', 'temple' => 'Temple',
                        'bank' => 'Bank', 'police_station' => 'Police station', 'fire_station' => 'Fire station',
                        'post_office' => 'Post office', 'court' => 'Court', 'government_office' => 'Government office',
                    ]],
                    'sub_type' => ['label' => 'Sub type', 'type' => 'text', 'max' => 100],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 2000],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'state' => ['label' => 'State', 'type' => 'text', 'max' => 100],
                    'pincode' => ['label' => 'Pincode', 'type' => 'text', 'max' => 10],
                    'latitude' => ['label' => 'Latitude', 'type' => 'decimal', 'required' => true],
                    'longitude' => ['label' => 'Longitude', 'type' => 'decimal', 'required' => true],
                    'rating' => ['label' => 'Rating (0-5)', 'type' => 'decimal'],
                    'contact' => ['label' => 'Contact', 'type' => 'text', 'max' => 50],
                    'website' => ['label' => 'Website', 'type' => 'text', 'max' => 255],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive'], 'default' => '1'],
                    'is_featured' => ['label' => 'Featured', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '0'],
                ],
            ],
            // Edit: required omitted so a partial edit never fails on unchanged NOT NULL columns.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Landmark name', 'type' => 'text', 'max' => 255],
                    'type' => ['label' => 'Type', 'type' => 'select', 'options' => [
                        'school' => 'School', 'hospital' => 'Hospital', 'mall' => 'Mall', 'metro_station' => 'Metro station',
                        'railway_station' => 'Railway station', 'bus_stand' => 'Bus stand', 'airport' => 'Airport',
                        'university' => 'University', 'market' => 'Market', 'park' => 'Park', 'temple' => 'Temple',
                        'bank' => 'Bank', 'police_station' => 'Police station', 'fire_station' => 'Fire station',
                        'post_office' => 'Post office', 'court' => 'Court', 'government_office' => 'Government office',
                    ]],
                    'sub_type' => ['label' => 'Sub type', 'type' => 'text', 'max' => 100],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 2000],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'state' => ['label' => 'State', 'type' => 'text', 'max' => 100],
                    'pincode' => ['label' => 'Pincode', 'type' => 'text', 'max' => 10],
                    'latitude' => ['label' => 'Latitude', 'type' => 'decimal'],
                    'longitude' => ['label' => 'Longitude', 'type' => 'decimal'],
                    'rating' => ['label' => 'Rating (0-5)', 'type' => 'decimal'],
                    'contact' => ['label' => 'Contact', 'type' => 'text', 'max' => 50],
                    'website' => ['label' => 'Website', 'type' => 'text', 'max' => 255],
                    'is_active' => ['label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Active', '0' => 'Inactive']],
                    'is_featured' => ['label' => 'Featured', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No']],
                ],
            ],
        ],
        'actions' => [
            'activate' => ['label' => 'Activate', 'type' => 'update', 'field' => 'is_active', 'options' => ['1' => 'Active']],
            'deactivate' => ['label' => 'Deactivate', 'type' => 'update', 'field' => 'is_active', 'options' => ['0' => 'Inactive']],
        ],
    ],
    'colonies-rera-milestones' => [
        'label' => 'RERA Milestones',
        'section' => 'colonies',
        'web_url' => '/admin/legal-colony-pipeline/milestones-list',
        'source' => ['table' => 'rera_milestones', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'project_id', 'milestone_name', 'milestone_type', 'planned_date', 'actual_date', 'status'],
            'search' => ['milestone_name'],
            'filters' => [
                'milestone_type' => [
                    'registration' => 'Registration', 'layout_approval' => 'Layout approval',
                    'construction_start' => 'Construction start', 'plinth_completion' => 'Plinth completion',
                    'structure_completion' => 'Structure completion', 'finishing_start' => 'Finishing start',
                    'completion_certificate' => 'Completion certificate', 'occupancy_certificate' => 'Occupancy certificate',
                    'handover' => 'Handover',
                ],
                'status' => ['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed', 'delayed' => 'Delayed'],
            ],
            'order' => ['planned_date', 'ASC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'project_id', 'milestone_name', 'milestone_type', 'planned_date',
                'actual_date', 'status', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'RERA milestone dates are compliance filings owned by the legal desk.',
    ],
    'colonies-dynamic-pricing' => [
        'label' => 'Dynamic Pricing AI',
        'section' => 'colonies',
        'web_url' => '/admin/dynamic-pricing',
        'source' => ['table' => 'dynamic_pricing_suggestions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'plot_id', 'current_base_pps', 'suggested_base_pps', 'price_change_pct', 'confidence_score', 'status', 'created_at'],
            'search' => ['reasoning'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'applied' => 'Applied']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'colony_id', 'model_id', 'plot_id', 'current_base_pps', 'suggested_base_pps',
                'price_change_pct', 'confidence_score', 'reasoning', 'status', 'approved_by',
                'approved_at', 'applied_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approving a suggestion changes plot prices; it stays on the pricing desk.',
    ],

    // ─────────────────────────── PROJECTS ───────────────────────────
    'projects-manager' => [
        'label' => 'Projects Manager',
        'section' => 'projects',
        'web_url' => '/admin/projects',
        'source' => ['table' => 'projects', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'project_type', 'colony_id', 'status', 'total_plots', 'available_plots', 'launch_date', 'created_at'],
            'search' => ['name', 'developer_name'],
            'filters' => [
                'project_type' => ['residential' => 'Residential', 'commercial' => 'Commercial', 'industrial' => 'Industrial', 'mixed' => 'Mixed'],
                'status' => ['planning' => 'Planning', 'under_construction' => 'Under construction', 'completed' => 'Completed', 'delayed' => 'Delayed', 'cancelled' => 'Cancelled'],
                'is_featured' => ['1' => 'Featured', '0' => 'Not featured'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'name', 'description', 'project_type', 'developer_name', 'developer_phone',
                'address', 'colony_id', 'total_area', 'total_plots', 'available_plots', 'sold_plots',
                'booked_plots', 'price_range_min', 'price_range_max', 'launch_date', 'completion_date',
                'possession_date', 'status', 'progress_pct', 'project_manager', 'created_at', 'updated_at',
            ],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Project name', 'type' => 'text', 'required' => true, 'max' => 200],
                    'project_type' => ['label' => 'Type', 'type' => 'select', 'options' => ['residential' => 'Residential', 'commercial' => 'Commercial', 'industrial' => 'Industrial', 'mixed' => 'Mixed'], 'default' => 'residential'],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 5000],
                    'developer_name' => ['label' => 'Developer name', 'type' => 'text', 'max' => 150],
                    'developer_contact' => ['label' => 'Developer contact', 'type' => 'text', 'max' => 120],
                    'developer_email' => ['label' => 'Developer email', 'type' => 'email', 'max' => 150],
                    'developer_phone' => ['label' => 'Developer phone', 'type' => 'text', 'max' => 20],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 500],
                    'colony_id' => ['label' => 'Colony ID', 'type' => 'int', 'min' => 1, 'help' => 'Colonies screen se ID (optional)'],
                    'district_id' => ['label' => 'District ID', 'type' => 'int', 'min' => 1, 'help' => 'Districts Board se ID (optional)'],
                    'total_area' => ['label' => 'Total area', 'type' => 'decimal', 'min' => 0, 'max' => 1000000000],
                    'marketing_description' => ['label' => 'Marketing description', 'type' => 'textarea', 'max' => 5000],
                    'is_featured' => ['label' => 'Featured', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '0'],
                ],
            ],
            // Descriptive fields only: status, dates, pricing and legal docs
            // feed bookings and stay on the Projects desk.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Project name', 'type' => 'text', 'required' => true, 'max' => 200],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 5000],
                    'developer_name' => ['label' => 'Developer name', 'type' => 'text', 'max' => 150],
                    'developer_contact' => ['label' => 'Developer contact', 'type' => 'text', 'max' => 120],
                    'developer_email' => ['label' => 'Developer email', 'type' => 'email', 'max' => 150],
                    'developer_phone' => ['label' => 'Developer phone', 'type' => 'text', 'max' => 20],
                    'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 500],
                    'marketing_description' => ['label' => 'Marketing description', 'type' => 'textarea', 'max' => 5000],
                    'is_featured' => ['label' => 'Featured', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No']],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Project state feeds bookings and pricing; changes stay on the Projects desk.',
    ],
    'projects-developers' => [
        'label' => 'Developers',
        'section' => 'projects',
        'web_url' => '/admin/developers',
        'source' => ['table' => 'developers', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'contact_person', 'city', 'phone', 'kyc_status', 'status', 'created_at'],
            'search' => ['name', 'contact_person', 'email', 'phone'],
            'filters' => [
                'kyc_status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'],
                'status' => ['active' => 'Active', 'inactive' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'name', 'contact_person', 'email', 'phone', 'city', 'kyc_status', 'status', 'notes', 'created_at', 'updated_at'],
        ],
        'form' => [
            'create' => [
                'fields' => [
                    'name' => ['label' => 'Developer name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'contact_person' => ['label' => 'Contact person', 'type' => 'text', 'max' => 255],
                    'email' => ['label' => 'Email', 'type' => 'email', 'max' => 255],
                    'phone' => ['label' => 'Phone', 'type' => 'text', 'max' => 50],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'notes' => ['label' => 'Notes', 'type' => 'textarea', 'max' => 2000],
                ],
            ],
            // KYC status is desk-owned and deliberately absent.
            'edit' => [
                'fields' => [
                    'name' => ['label' => 'Developer name', 'type' => 'text', 'required' => true, 'max' => 255],
                    'contact_person' => ['label' => 'Contact person', 'type' => 'text', 'max' => 255],
                    'email' => ['label' => 'Email', 'type' => 'email', 'max' => 255],
                    'phone' => ['label' => 'Phone', 'type' => 'text', 'max' => 50],
                    'city' => ['label' => 'City', 'type' => 'text', 'max' => 100],
                    'notes' => ['label' => 'Notes', 'type' => 'textarea', 'max' => 2000],
                ],
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'KYC verification requires documents; it stays on the admin web desk.',
    ],
    'projects-builder-listings' => [
        'label' => 'Builder Listings',
        'section' => 'projects',
        'web_url' => '/admin/builder-listings',
        'source' => ['table' => 'builder_project_listings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'project_name', 'developer_id', 'city', 'project_type', 'total_plots', 'status', 'created_at'],
            'search' => ['project_name', 'city', 'rera_number'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'developer_id', 'account_id', 'project_name', 'city', 'project_type',
                'total_plots', 'description', 'rera_number', 'status', 'admin_notes', 'project_id',
                'reviewed_by', 'reviewed_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approving a listing creates and links a project; the raw status field is not the whole workflow.',
    ],
    'projects-builder-onboarding' => [
        'label' => 'Builder Onboarding',
        'section' => 'projects',
        'web_url' => '/admin/builder-onboarding',
        'source' => ['table' => 'builder_applications', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'firm_name', 'contact_person', 'city', 'phone', 'status', 'created_at'],
            'search' => ['firm_name', 'contact_person', 'email', 'phone'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'firm_name', 'contact_person', 'email', 'phone', 'city', 'gst_number',
                'rera_number', 'notes', 'status', 'developer_id', 'review_notes', 'reviewed_by',
                'reviewed_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval provisions a developer account; it is a service workflow (PAN is hidden).',
    ],
    'projects-franchises' => [
        'label' => 'Franchises',
        'section' => 'projects',
        'web_url' => '/admin/franchises',
        'source' => ['table' => 'franchises', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'city', 'territory', 'owner_user_id', 'status', 'created_at'],
            'search' => ['name', 'city', 'territory'],
            'filters' => ['status' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => ['id', 'name', 'city', 'territory', 'owner_user_id', 'commission_terms', 'status', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Commission terms are money configuration; franchise changes stay on the web desk.',
    ],
    'projects-franchise-applications' => [
        'label' => 'Franchise Applications',
        'section' => 'projects',
        'web_url' => '/admin/franchise-applications',
        'source' => ['table' => 'franchise_applications', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'firm_name', 'contact_person', 'city', 'phone', 'status', 'created_at'],
            'search' => ['firm_name', 'contact_person', 'email', 'phone'],
            'filters' => ['status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'firm_name', 'contact_person', 'email', 'phone', 'city', 'notes',
                'status', 'franchise_id', 'review_notes', 'reviewed_by', 'reviewed_at',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval creates the franchise record; it is a service workflow.',
    ],
    'projects-sites' => [
        'label' => 'Sites Management',
        'section' => 'projects',
        'web_url' => '/admin/sites',
        'source' => ['table' => 'sites', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'site_name', 'city', 'state', 'site_type', 'status', 'total_area', 'created_at'],
            'search' => ['site_name', 'city', 'location'],
            'filters' => [
                'site_type' => ['residential' => 'Residential', 'commercial' => 'Commercial', 'mixed' => 'Mixed', 'industrial' => 'Industrial'],
                'status' => ['planning' => 'Planning', 'under_development' => 'Under development', 'active' => 'Active', 'completed' => 'Completed', 'inactive' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'site_name', 'location', 'city', 'state', 'district', 'pincode',
                'total_area', 'developed_area', 'site_type', 'status', 'manager_id',
                'latitude', 'longitude', 'description', 'total_plots', 'available_plots',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Site changes affect plot inventory; they stay on the Sites desk.',
    ],

    // ─────────────────────────── PROPERTIES ───────────────────────────
    'properties-listing-settings' => [
        'label' => 'Listing Settings',
        'section' => 'properties',
        'web_url' => '/admin/listing-settings',
        'source' => ['table' => 'listing_settings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'setting_key', 'setting_value', 'description', 'updated_at'],
            'search' => ['setting_key'],
            'filters' => [],
            'order' => ['setting_key', 'ASC'],
        ],
        'detail' => [
            'columns' => ['id', 'setting_key', 'setting_value', 'description', 'created_at', 'updated_at'],
        ],
        'actions' => [],
        'read_only_reason' => 'Listing settings drive packages and moderation; edits stay on the web desk.',
    ],
    'properties-inquiries' => [
        'label' => 'Property Inquiries',
        'section' => 'properties',
        'web_url' => '/admin/listing-settings/inquiries',
        'source' => ['table' => 'property_inquiries', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'phone', 'listing_type', 'status', 'property_id', 'created_at'],
            'search' => ['name', 'email', 'phone', 'message'],
            'filters' => [],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'property_id', 'name', 'email', 'phone', 'user_id', 'listing_type',
                'listing_id', 'referral_code', 'message', 'status', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Reply and follow-up workflow lives on the inquiries desk.',
    ],
    'properties-alerts' => [
        'label' => 'Property Alerts',
        'section' => 'properties',
        'web_url' => '/admin/property-alerts',
        'source' => ['table' => 'property_alert_subscriptions', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'email', 'phone', 'city', 'property_type', 'frequency', 'is_active', 'created_at'],
            'search' => ['name', 'email', 'phone', 'city'],
            'filters' => [
                'frequency' => ['instant' => 'Instant', 'daily' => 'Daily', 'weekly' => 'Weekly'],
                'is_active' => ['1' => 'Active', '0' => 'Inactive'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'email', 'phone', 'name', 'property_type', 'listing_type',
                'city', 'state', 'min_price', 'max_price', 'min_area_sqft', 'max_area_sqft',
                'bedrooms', 'notify_email', 'notify_sms', 'notify_whatsapp', 'frequency',
                'is_active', 'last_notified_at', 'total_notifications', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Toggling an alert on can resume outbound notifications; the engine stays read-only (unsubscribe token hidden).',
    ],
    'properties-user-listings' => [
        'label' => 'User & Resale Properties',
        'section' => 'properties',
        'web_url' => '/admin/user-properties',
        'source' => ['table' => 'user_properties', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'name', 'property_type', 'listing_type', 'location', 'price', 'status', 'created_at'],
            'search' => ['name', 'phone', 'email', 'location', 'city_name'],
            'filters' => [
                'property_type' => ['plot' => 'Plot', 'house' => 'House', 'flat' => 'Flat', 'shop' => 'Shop', 'farmhouse' => 'Farmhouse', 'land' => 'Land', 'apartment' => 'Apartment', 'villa' => 'Villa'],
                'listing_type' => ['sell' => 'Sell', 'rent' => 'Rent', 'lease' => 'Lease'],
                'status' => ['pending' => 'Pending', 'verified' => 'Verified', 'approved' => 'Approved', 'rejected' => 'Rejected', 'sold' => 'Sold', 'expired' => 'Expired'],
                'is_featured' => ['1' => 'Featured', '0' => 'Not featured'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'user_id', 'associate_id', 'name', 'phone', 'email', 'address', 'location',
                'city_name', 'area_sqft', 'bedrooms', 'bathrooms', 'furnished', 'price',
                'description', 'admin_notes', 'status', 'is_featured', 'is_urgent', 'verified_by',
                'views', 'inquiries', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval changes listing visibility and paid boosts; it stays on the listings desk.',
    ],

    // ─────────────────────────── SALES ───────────────────────────
    'sales-agreements' => [
        'label' => 'Agreements',
        'section' => 'sales',
        'web_url' => '/admin/agreements',
        'source' => ['table' => 'agreements', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'agreement_number', 'agreement_type', 'party_a_name', 'party_b_name', 'total_value', 'status', 'agreement_date'],
            'search' => ['agreement_number', 'party_a_name', 'party_b_name'],
            'filters' => [
                'agreement_type' => ['sale_deed' => 'Sale deed', 'allotment' => 'Allotment', 'mortgage' => 'Mortgage', 'lease' => 'Lease', 'nda' => 'NDA', 'joint_venture' => 'Joint venture', 'other' => 'Other'],
                'status' => ['draft' => 'Draft', 'pending_signature' => 'Pending signature', 'signed' => 'Signed', 'registered' => 'Registered', 'cancelled' => 'Cancelled', 'expired' => 'Expired'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'agreement_number', 'agreement_type', 'booking_id', 'plot_id', 'party_a_name',
                'party_a_id', 'party_b_name', 'party_b_id', 'agreement_date', 'registration_date',
                'stamp_duty_amount', 'registration_fee', 'total_value', 'status', 'validity_date',
                'notes', 'signed_at', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Registration and stamp duty move money and legal state.',
    ],
    'sales-possession-handover' => [
        'label' => 'Possession Handover',
        'section' => 'sales',
        'web_url' => '/admin/possession',
        'source' => ['table' => 'bookings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'booking_number', 'customer_id', 'plot_id', 'possession_status', 'possession_date', 'registry_status'],
            'search' => ['booking_number'],
            'filters' => [
                'possession_status' => ['not_due' => 'Not due', 'ready' => 'Ready', 'scheduled' => 'Scheduled', 'handed_over' => 'Handed over', 'delayed' => 'Delayed'],
                'registry_status' => ['not_started' => 'Not started', 'documents_pending' => 'Documents pending', 'stamp_duty_pending' => 'Stamp duty pending', 'appointment_scheduled' => 'Appointment scheduled', 'registered' => 'Registered', 'mutation_pending' => 'Mutation pending', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
            ],
            'order' => ['possession_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'booking_number', 'customer_id', 'plot_id', 'colony_id', 'status',
                'payment_status', 'total_amount', 'registry_status', 'registry_date',
                'registry_number', 'possession_status', 'possession_date',
                'possession_letter_number', 'handover_notes', 'handover_by',
                'defect_liability_period', 'defect_liability_end_date', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Handover confirms dues and legal possession; it stays on the possession desk.',
    ],
    'sales-registry' => [
        'label' => 'Registry Management',
        'section' => 'sales',
        'web_url' => '/admin/registry',
        'source' => ['table' => 'bookings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'booking_number', 'customer_id', 'registry_status', 'registry_date', 'registry_number', 'stamp_duty_amount', 'sub_registrar_office'],
            'search' => ['booking_number', 'registry_number'],
            'filters' => [
                'registry_status' => ['not_started' => 'Not started', 'documents_pending' => 'Documents pending', 'stamp_duty_pending' => 'Stamp duty pending', 'appointment_scheduled' => 'Appointment scheduled', 'registered' => 'Registered', 'mutation_pending' => 'Mutation pending', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
                'mutation_status' => ['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed'],
            ],
            'order' => ['updated_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'booking_number', 'customer_id', 'plot_id', 'colony_id', 'status',
                'registry_status', 'registry_date', 'registry_number', 'stamp_duty_amount',
                'registration_fees', 'sub_registrar_office', 'appointment_date',
                'mutation_status', 'mutation_date', 'mutation_number', 'registry_notes',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Registry steps record stamp duty and legal filings.',
    ],
    'sales-booking-approvals' => [
        'label' => 'Booking Approvals',
        'section' => 'sales',
        'web_url' => '/admin/sales/approvals',
        'source' => ['table' => 'plot_bookings', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'booking_number', 'customer_name', 'plot_id', 'colony_id', 'total_plot_value', 'booking_amount', 'status', 'approval_status'],
            'search' => ['booking_number', 'customer_name', 'customer_phone', 'customer_email'],
            'filters' => [
                'status' => ['token_paid' => 'Token paid', 'agreement_signed' => 'Agreement signed', 'emi_active' => 'EMI active', 'partially_paid' => 'Partially paid', 'fully_paid' => 'Fully paid', 'cancelled' => 'Cancelled', 'defaulted' => 'Defaulted', 'transferred' => 'Transferred', 'registration_done' => 'Registration done', 'pending' => 'Pending'],
                'channel' => ['direct' => 'Direct', 'associate' => 'Associate', 'agent' => 'Agent', 'walk_in' => 'Walk-in', 'mobile_app' => 'Mobile app'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'booking_number', 'user_id', 'plot_id', 'colony_id', 'customer_id', 'lead_id',
                'customer_name', 'customer_email', 'customer_phone', 'booking_date',
                'total_plot_value', 'booking_amount', 'discount_amount', 'agreement_value',
                'status', 'approval_status', 'approval_notes', 'approved_by', 'sales_manager_id',
                'channel', 'associate_id', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Approval confirms money and commissions (nominee Aadhaar is hidden).',
    ],
    'sales-nri-desk' => [
        'label' => 'NRI FIRC Desk',
        'section' => 'sales',
        'web_url' => '/admin/sales/nri-desk',
        'source' => ['table' => 'nri_investments', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'booking_id', 'customer_id', 'country_of_residence', 'verification_status', 'created_at'],
            'search' => ['country_of_residence', 'firc_number'],
            'filters' => [
                'verification_status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'booking_id', 'customer_id', 'country_of_residence', 'visa_type',
                'firc_number', 'fema_declaration_signed',
                'verification_status', 'verified_by', 'verified_at', 'notes', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'FIRC/FEMA verification is a compliance workflow (passport data is hidden).',
    ],

    // ─────────────────────── TOWNSHIP OPERATIONS ───────────────────────
    'township-commercial-leases' => [
        'label' => 'Commercial Leases',
        'section' => 'township_ops',
        'web_url' => '/admin/commercial-leases',
        'source' => ['table' => 'commercial_leases', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'unit_number', 'unit_type', 'tenant_name', 'monthly_rent', 'status', 'lease_start_date', 'lease_end_date'],
            'search' => ['tenant_name', 'tenant_business_name', 'tenant_phone', 'unit_number'],
            'filters' => [
                'unit_type' => ['retail_shop' => 'Retail shop', 'office_space' => 'Office space', 'atm_kiosk' => 'ATM kiosk', 'commercial_plot' => 'Commercial plot'],
                'status' => ['active' => 'Active', 'notice_period' => 'Notice period', 'terminated' => 'Terminated', 'expired' => 'Expired'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'colony_id', 'unit_number', 'unit_type', 'carpet_area_sqft',
                'tenant_name', 'tenant_business_name', 'tenant_phone', 'tenant_email',
                'tenant_gstin', 'monthly_rent', 'security_deposit', 'annual_escalation_pct',
                'lock_in_months', 'lease_start_date', 'lease_end_date',
                'electricity_submeter_reading', 'status', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Rent, deposits and escalation are money terms; leases stay on the operations desk.',
    ],
    'township-grievances' => [
        'label' => 'Resident Grievances',
        'section' => 'township_ops',
        'web_url' => '/admin/township-grievances',
        'source' => ['table' => 'township_resident_grievances', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'title', 'category', 'priority', 'status', 'created_at'],
            'search' => ['title', 'description'],
            'filters' => [
                'category' => ['water_supply' => 'Water supply', 'drainage_sanitation' => 'Drainage & sanitation', 'street_lighting' => 'Street lighting', 'road_civil_work' => 'Road & civil work', 'park_horticulture' => 'Park & horticulture', 'security_gate' => 'Security gate', 'other' => 'Other'],
                'priority' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'emergency' => 'Emergency'],
                'status' => ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed', 'reopened' => 'Reopened'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'customer_id', 'colony_id', 'plot_id', 'category',
                'priority', 'title', 'description', 'assigned_contractor_name',
                'assigned_contact', 'estimated_cost', 'status', 'sla_deadline',
                'resolution_notes', 'resolved_at', 'resident_rating', 'resident_feedback',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Resolution records cost, notes and SLA closure; a raw status update would be incomplete.',
    ],
    'township-work-orders' => [
        'label' => 'Civil Work Orders',
        'section' => 'township_ops',
        'web_url' => '/admin/work-orders',
        'source' => ['table' => 'construction_work_orders', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'order_number', 'work_title', 'contractor_name', 'contract_amount', 'status', 'start_date', 'completion_deadline'],
            'search' => ['order_number', 'work_title', 'contractor_name'],
            'filters' => [
                'work_category' => ['boundary_wall' => 'Boundary wall', 'road_tarring' => 'Road tarring', 'drainage' => 'Drainage', 'electrification' => 'Electrification', 'leveling' => 'Leveling', 'gate_arch' => 'Gate arch', 'landscaping' => 'Landscaping', 'general' => 'General'],
                'status' => ['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'colony_id', 'order_number', 'contractor_name', 'contractor_phone',
                'contractor_gstin', 'work_title', 'work_category', 'contract_amount',
                'retention_pct', 'tds_pct', 'start_date', 'completion_deadline', 'status',
                'scope_description', 'created_by', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Work orders feed RA bills and payments (contractor PAN is hidden).',
    ],
    'township-plot-demarcation' => [
        'label' => 'Plot Demarcations',
        'section' => 'township_ops',
        'web_url' => '/admin/plots/demarcation',
        'source' => ['table' => 'plots', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => 'deleted_at'],
        'list' => [
            'columns' => ['id', 'plot_number', 'colony_id', 'block', 'area_sqft', 'status', 'created_at'],
            'search' => ['plot_number', 'plot_code'],
            'filters' => ['status' => ['available' => 'Available', 'booked' => 'Booked', 'sold' => 'Sold', 'hold' => 'Hold', 'reserved' => 'Reserved', 'under_construction' => 'Under construction']],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'plot_code', 'plot_number', 'colony_id', 'block', 'gata_number',
                'khasra_number', 'survey_number', 'area_sqft', 'dimension_label', 'facing',
                'latitude', 'longitude', 'polygon_coordinates', 'status', 'description',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Demarcation coordinates and plot status are tied to ownership records.',
    ],
];
