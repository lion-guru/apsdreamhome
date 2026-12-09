<?php
/**
 * Migration: Seed developer + builder_accounts rows for the QA builder seat
 * so the builder portal login (/builder-portal/login, phone + password)
 * works end-to-end. Date: 2026-12-09. Idempotent.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$userStmt = $pdo->prepare("SELECT id,name,email,phone,tenant_id FROM users WHERE id = 129329 LIMIT 1");
$userStmt->execute();
$user = $userStmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    echo "QA builder user 129329 NOT FOUND - aborted.\n";
    exit(1);
}
$phone = preg_replace('/\D+/', '', (string)$user['phone']) ?? '';
if (strlen($phone) > 10) {
    $phone = substr($phone, -10);
}
$tenantId = (int)$user['tenant_id'];

// 1. developers row (builder_accounts.developer_id FK-by-convention)
$devStmt = $pdo->prepare("SELECT id FROM developers WHERE phone = ? AND tenant_id = ? LIMIT 1");
$devStmt->execute([$phone, $tenantId]);
$developer = $devStmt->fetch(PDO::FETCH_ASSOC);
if ($developer) {
    $developerId = (int)$developer['id'];
    echo "Developer row {$developerId} already exists for phone {$phone} - skipped insert\n";
} else {
    $stmt = $pdo->prepare("INSERT INTO developers (tenant_id, name, email, phone, status) VALUES (?, ?, ?, ?, 'active')");
    $stmt->execute([$tenantId, $user['name'], $user['email'], $phone]);
    $developerId = (int)$pdo->lastInsertId();
    echo "INSERTED developers id={$developerId} for QA builder phone {$phone}\n";
}

// 2. builder_accounts row (portal login identity: phone + Aps@2026)
$accStmt = $pdo->prepare("SELECT id FROM builder_accounts WHERE phone = ? AND tenant_id = ? LIMIT 1");
$accStmt->execute([$phone, $tenantId]);
if ($accStmt->fetch()) {
    echo "builder_accounts row for phone {$phone} already exists - skipped\n";
} else {
    $stmt = $pdo->prepare("INSERT INTO builder_accounts (tenant_id, developer_id, firm_name, phone, password_hash, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->execute([$tenantId, $developerId, $user['name'], $phone, password_hash('Aps@2026', PASSWORD_DEFAULT)]);
    echo "INSERTED builder_accounts id=" . (int)$pdo->lastInsertId() . " (login: phone {$phone} / Aps@2026)\n";
}
echo "Seed tester builder account completed.\n";
