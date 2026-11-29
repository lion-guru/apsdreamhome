<?php
/**
 * Add search_history.search_term (Session 852).
 * Idempotent: ADD runs ONLY when the column is absent. Safe to re-run after restore.
 *
 * Background: AdvancedSearchService reads/writes search_history.search_term in three
 * places — saveSearchHistory() INSERT, getSuggestions() recent-search SELECT, and
 * getPopularSearches() GROUP BY — but the column was never migrated. The live table
 * has filters/user_role/entity_type/results_count/ip_address but no search_term,
 * so every such statement died with 1054 inside a catch. This migration adds the
 * missing domain field; no backfill (table has 0 rows at time of writing).
 */
require_once 'config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$row = $pdo->query(
    "SELECT COUNT(*) AS n FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'search_history' AND COLUMN_NAME = 'search_term'"
)->fetch(PDO::FETCH_ASSOC);

if ((int)($row['n'] ?? 0) > 0) {
    echo "SKIP search_history.search_term (already present)\nDone.\n";
    return;
}

echo "Safety note: nullable VARCHAR(255), no backfill, no enum change. Table is empty.\n";
$pdo->exec("ALTER TABLE `search_history` ADD COLUMN `search_term` VARCHAR(255) NULL DEFAULT NULL AFTER `tenant_id`");
echo "FIXED search_history.search_term\nDone.\n";
