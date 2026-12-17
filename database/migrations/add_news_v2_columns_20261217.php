<?php

/**
 * Migration: add_news_v2_columns_20261217.php
 * ============================================================
 * News & Updates was read-only content with no engagement or
 * sourcing data:
 *   - no `views` counter (the app's "0 views" was always 0);
 *   - no attribution columns for externally fetched real-estate
 *     news (RSS ingestion writes summary + source link, never a
 *     full copy of third-party content);
 *   - no way to distinguish user-submitted items (author_id exists
 *     and is reused; submissions land as status='draft' for the
 *     existing admin News Feed Manager to review).
 *
 * Additive-only, idempotent: re-run is a safe SKIP per column.
 */

return [
    'up' => function (PDO $pdo) {
        $db = $pdo->query("SELECT DATABASE()")->fetchColumn();
        $has = function (string $col) use ($pdo, $db): bool {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'news' AND column_name = ?");
            $stmt->execute([$db, $col]);
            return (int)$stmt->fetchColumn() > 0;
        };
        if (!$has('views')) {
            $pdo->exec("ALTER TABLE `news` ADD COLUMN `views` INT NOT NULL DEFAULT 0 AFTER `featured`");
            echo "  ADD: news.views\n";
        } else {
            echo "  SKIP: news.views already exists\n";
        }
        if (!$has('source_name')) {
            $pdo->exec("ALTER TABLE `news` ADD COLUMN `source_name` VARCHAR(150) NULL AFTER `author_id`");
            echo "  ADD: news.source_name\n";
        } else {
            echo "  SKIP: news.source_name already exists\n";
        }
        if (!$has('source_url')) {
            $pdo->exec("ALTER TABLE `news` ADD COLUMN `source_url` VARCHAR(500) NULL AFTER `source_name`");
            echo "  ADD: news.source_url\n";
        } else {
            echo "  SKIP: news.source_url already exists\n";
        }
        $idx = $pdo->query("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'news' AND index_name = 'idx_news_source_url'")->fetchColumn();
        if ((int)$idx === 0) {
            $pdo->exec("ALTER TABLE `news` ADD INDEX `idx_news_source_url` (`source_url`(191))");
            echo "  ADD: index idx_news_source_url\n";
        } else {
            echo "  SKIP: index idx_news_source_url already exists\n";
        }
    },
    'down' => function (PDO $pdo) {
        // Additive-only migration; rollback is a no-op.
    },
];
