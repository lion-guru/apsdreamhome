<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_social_agent.php — seed the Promo AI social-content employee
 * (paused by default; owner activates at /admin/ai-employee). Idempotent:
 * inserts only when no employee with that name exists. The employee is
 * restricted to the social_draft task type via scope.enabled_task_types.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$existing = $db->fetchOne("SELECT id FROM ai_employees WHERE name = 'Promo AI' LIMIT 1");
if ($existing) {
    echo "SKIP Promo AI exists (id={$existing['id']})\n";
} else {
    $scope = json_encode(['enabled_task_types' => ['social_draft'], 'focus' => ['social_content_drafts']]);
    $db->execute(
        "INSERT INTO ai_employees (name, role, status, scope) VALUES ('Promo AI', 'social', 'paused', ?)",
        [$scope]
    );
    echo "SEEDED Promo AI (paused, social_draft only)\n";
}
echo "social agent ready\n";
