<?php
/**
 * Communication queue modules (hubs-closure pass).
 *
 * /admin/communication/queue is one web page showing two tables (email + SMS).
 * Both are registered here as read-only desks; the drawer URL resolves to the
 * email queue and the SMS queue is one tap away in the Module Directory.
 *
 * Message bodies are deliberately NOT exposed: queued mail/SMS can contain
 * OTPs, reset links and personal data.
 */
return [
    'communication-email-queue' => [
        'label' => 'Email Queue',
        'section' => 'communication',
        'web_url' => '/admin/communication/queue',
        'source' => ['table' => 'email_queue', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'to_email', 'subject', 'status', 'priority', 'attempts', 'created_at'],
            'search' => ['to_email', 'subject'],
            'filters' => [
                'status' => [
                    'pending' => 'Pending', 'processing' => 'Processing', 'sent' => 'Sent',
                    'failed' => 'Failed', 'cancelled' => 'Cancelled',
                ],
                'priority' => [
                    'low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent',
                ],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'to_email', 'to_name', 'from_email', 'from_name', 'subject',
                'priority', 'status', 'provider', 'attempts', 'max_attempts',
                'error_message', 'scheduled_at', 'sent_at', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Sending/retrying email is a live external effect; processing stays on the web queue. Bodies are not exposed (OTP/reset links).',
    ],
    'communication-sms-queue' => [
        'label' => 'SMS Queue',
        'section' => 'communication',
        // Same web page as the email queue - it lists both tables.
        'web_url' => '/admin/communication/queue',
        'source' => ['table' => 'sms_queue', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'recipient', 'status', 'provider', 'attempts', 'created_at'],
            'search' => ['recipient'],
            'filters' => [
                'status' => ['pending' => 'Pending', 'sent' => 'Sent', 'failed' => 'Failed'],
            ],
            'order' => ['created_at', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'recipient', 'status', 'provider', 'attempts',
                'scheduled_at', 'sent_at', 'next_retry_at', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Sending/retrying SMS is a live external effect; processing stays on the web queue. Message text is not exposed (can carry OTPs).',
    ],
];
