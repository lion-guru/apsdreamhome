<?php
require_once __DIR__ . '/../config/bootstrap.php';
use App\Core\Database\Database;

$db = Database::getInstance();

echo "=== 1. EMI-related tables ===\n";
$tables = $pdo = $db->getConnection();
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach($tables as $t) {
    if (str_contains(strtolower($t), 'booking') || str_contains(strtolower($t), 'emi') || str_contains(strtolower($t), 'payment')) {
        echo "  - $t\n";
    }
}

echo "\n=== plot_bookings (first 20 rows) ===\n";
try {
    $rows = $pdo->query("SELECT id, tenant_id, colony_id, plot_id, total_plot_value, status, created_at FROM plot_bookings ORDER BY id LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $r) {
        echo "  #{$r['id']} | tenant={$r['tenant_id']} | colony={$r['colony_id']} | plot={$r['plot_id']} | status={$r['status']} | total={$r['total_plot_value']} | created={$r['created_at']}\n";
    }
} catch (\Throwable $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== booking_payment_schedules sample (first 10) ===\n";
try {
    $rows2 = $pdo->query("SELECT * FROM booking_payment_schedules ORDER BY id LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows2 as $r) {
        echo "  #{$r['id']} | booking_id={$r['booking_id']} | installment={$r['installment_no']} | amount={$r['amount']} | status={$r['status']} | paid_amount={$r['paid_amount']} | due_date={$r['due_date']} | paid_date={$r['paid_date']}\n";
    }
} catch (\Throwable $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== leads table sample ===\n";
try {
    $rows3 = $pdo->query("SELECT id, tenant_id, name, phone, status, created_at FROM leads ORDER BY id LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows3 as $r) {
        echo "  #{$r['id']} | tenant={$r['tenant_id']} | name={$r['name']} | phone={$r['phone']} | status={$r['status']}\n";
    }
} catch (\Throwable $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== colonies sample ===\n";
try {
    $rows4 = $pdo->query("SELECT id, name, rera_number FROM colonies WHERE is_active = 1 LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows4 as $r) {
        echo "  #{$r['id']} | {$r['name']} | RERA={$r['rera_number']}\n";
    }
} catch (\Throwable $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}