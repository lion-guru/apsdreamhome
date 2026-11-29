<?php
// S819 idempotent: ai_generated_content has a Publish/Unpublish UI and
// Published/Draft stats, but the `is_published` column it reads/writes was
// never migrated. The table holds 0 rows, so adding it is zero-risk and
// restores the designed draft/publish workflow. Re-run = SKIP.
$pdo = new PDO('mysql:host=localhost;dbname=apsdreamhome;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$col = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = 'apsdreamhome' AND table_name = 'ai_generated_content'
      AND column_name = 'is_published'");
$col->execute();
if ((int) $col->fetchColumn() > 0) {
    echo "SKIP ai_generated_content.is_published (already exists)\n";
    exit(0);
}
$pdo->exec("ALTER TABLE ai_generated_content
    ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 0 AFTER tokens_used");
echo "ADDED ai_generated_content.is_published\n";
