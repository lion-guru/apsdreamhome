<?php
/**
 * Feedback-to-knowledge review columns (2026-12-23)
 *
 * ai_feedback already stores rating / is_helpful / feedback_text. The RAG
 * curation loop needs a review state and the resulting chunk link.
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$cols = [
    'status' => "ALTER TABLE ai_feedback ADD COLUMN status ENUM('pending','approved','rejected','ingested') NOT NULL DEFAULT 'pending'",
    'reviewed_by' => "ALTER TABLE ai_feedback ADD COLUMN reviewed_by bigint(20) unsigned DEFAULT NULL",
    'reviewed_at' => "ALTER TABLE ai_feedback ADD COLUMN reviewed_at datetime DEFAULT NULL",
    'chunk_id' => "ALTER TABLE ai_feedback ADD COLUMN chunk_id int(11) DEFAULT NULL",
];

foreach ($cols as $name => $sql) {
    $exists = $pdo->query("SHOW COLUMNS FROM ai_feedback LIKE " . $pdo->quote($name))->fetch(PDO::FETCH_ASSOC);
    if ($exists) {
        echo "{$name} already exists\n";
        continue;
    }
    $pdo->exec($sql);
    echo "added {$name}\n";
}
