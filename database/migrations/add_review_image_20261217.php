<?php

/**
 * Migration: add_review_image_20261217.php
 * ============================================================
 * property_reviews had no media column, so the review workflow
 * (buyer-gated testimonials) could only take text. Owner asked for
 * photo (and later video) uploads from the app/website review form.
 * v1 stores ONE photo path; video is a separate, heavier item.
 *
 * Additive-only, idempotent: re-run is a safe SKIP.
 */

return [
    'up' => function (PDO $pdo) {
        $db = $pdo->query("SELECT DATABASE()")->fetchColumn();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'property_reviews' AND column_name = 'image_path'");
        $stmt->execute([$db]);
        if ((int)$stmt->fetchColumn() > 0) {
            echo "  SKIP: property_reviews.image_path already exists\n";
            return;
        }
        $pdo->exec("ALTER TABLE `property_reviews` ADD COLUMN `image_path` VARCHAR(500) NULL AFTER `review_text`");
        echo "  ADD: property_reviews.image_path\n";
    },
    'down' => function (PDO $pdo) {
        // Additive-only migration; rollback is a no-op.
    },
];
