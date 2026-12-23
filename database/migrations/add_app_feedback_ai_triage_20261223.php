<?php
/**
 * AI triage columns for app_feedback (2026-12-23)
 *
 * The team wants a first AI pass on every user report (category, severity,
 * likely area, next step) so a report becomes actionable without reading it
 * cold. Stored separately from the human admin_response.
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$cols = [
    'ai_triage' => "ALTER TABLE app_feedback ADD COLUMN ai_triage TEXT DEFAULT NULL",
    'triaged_at' => "ALTER TABLE app_feedback ADD COLUMN triaged_at datetime DEFAULT NULL",
];

foreach ($cols as $name => $sql) {
    $exists = $pdo->query("SHOW COLUMNS FROM app_feedback LIKE " . $pdo->quote($name))->fetch(PDO::FETCH_ASSOC);
    if ($exists) {
        echo "{$name} already exists\n";
        continue;
    }
    $pdo->exec($sql);
    echo "added {$name}\n";
}
