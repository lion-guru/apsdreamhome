<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_support_ticket_sla.php — SLA deadline layer for support_tickets (idempotent).
 *
 * Backlog #21: complaint categorization exists (category enum incl.
 * 'complaint'); the missing layer is a resolve/response deadline. Adds
 * sla_deadline + sla_breached. Deadline hours are computed in
 * SupportTicketService::slaDeadlineFor() (high 24h / medium 72h / low 120h
 * defaults pending owner ratification, mirroring helpdesk_tickets' 24h
 * default). Breach is derived at read time in the views; sla_breached is
 * reserved for a future nightly marker.
 *
 * Usage: php scripts/migrate_support_ticket_sla.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

foreach ([
    'sla_deadline' => "ADD COLUMN sla_deadline DATETIME NULL",
    'sla_breached' => "ADD COLUMN sla_breached TINYINT(1) NOT NULL DEFAULT 0",
] as $column => $definition) {
    $exists = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_tickets' AND COLUMN_NAME = '" . $column . "'"
    )->fetchColumn();
    if ($exists === 0) {
        $pdo->exec("ALTER TABLE support_tickets " . $definition);
        echo "added $column\n";
    } else {
        echo "$column already present\n";
    }
}
