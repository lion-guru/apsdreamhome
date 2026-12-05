<?php

/**
 * Global Search - AJAX Endpoint
 * Searches across all admin modules and returns relevant results
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Include admin configuration
require_once __DIR__ . '/../../core/init.php';

// Verify admin authentication
if (!isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => h($mlSupport->translate('Unauthorized'))]);
    exit();
}

// CSRF validation
$csrf_token = Security::sanitize($_GET['csrf_token']) ?? '';
if (!verifyCSRFToken($csrf_token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => h($mlSupport->translate('Security validation failed'))]);
    exit();
}

try {
    $db = $db ?? \App\Core\App::database();
    $query = trim(Security::sanitize($_GET['q']) ?? '');

    if (strlen($query) < 2) {
        echo json_encode(['success' => false, 'message' => h($mlSupport->translate('Search query too short'))]);
        exit();
    }

    $results = [];
    $searchTerm = "%$query%";

    // Search in users
    $userRows = $db->fetchAll("SELECT u.id, u.name, u.email, u.role, COALESCE(a.status, 'active') as status FROM users u LEFT JOIN users a ON u.id = a.user_id WHERE u.name LIKE :search OR u.email LIKE :search OR u.role LIKE :search LIMIT 5", ['search' => $searchTerm]);

    foreach ($userRows as $row) {
        $results[] = [
            'title' => h($row['name']) . ' (' . h($row['role']) . ')',
            'description' => h($row['email']) . ' - ' . h($mlSupport->translate(ucfirst($row['status']))),
            'url' => BASE_URL . 'admin/manage_users.php?user_id=' . intval($row['id']),
            'type' => h($mlSupport->translate('User'))
        ];
    }

    // Search in properties
    $propertyRows = $db->fetchAll("SELECT id, title, location, price, status FROM properties WHERE title LIKE :search OR location LIKE :search OR description LIKE :search LIMIT 5", ['search' => $searchTerm]);

    foreach ($propertyRows as $row) {
        $results[] = [
            'title' => h($row['title']),
            'description' => h($row['location']) . ' - ₹' . number_format(floatval($row['price'] ?? 0)) . ' - ' . h($mlSupport->translate(ucfirst($row['status']))),
            'url' => BASE_URL . 'admin/properties.php?property_id=' . intval($row['id']),
            'type' => h($mlSupport->translate('Property'))
        ];
    }

    // Search in projects
    $projectRows = $db->fetchAll("SELECT id, name AS project_name, address AS location, status FROM projects WHERE name LIKE :search OR address LIKE :search LIMIT 5", ['search' => $searchTerm]);

    foreach ($projectRows as $row) {
        $results[] = [
            'title' => h($row['project_name']),
            'description' => h($row['location']) . ' - ' . h($mlSupport->translate(ucfirst($row['status']))),
            'url' => BASE_URL . 'admin/projects.php?project_id=' . intval($row['id']),
            'type' => h($mlSupport->translate('Project'))
        ];
    }

    // Search in bookings
    $bookingRows = $db->fetchAll("SELECT b.id, u.name AS customer_name, p.title AS property_title, b.total_amount, b.status FROM bookings b LEFT JOIN users u ON b.customer_id = u.id LEFT JOIN properties p ON b.property_id = p.id WHERE u.name LIKE :search OR p.title LIKE :search LIMIT 5", ['search' => $searchTerm]);

    foreach ($bookingRows as $row) {
        $results[] = [
            'title' => h($row['customer_name']) . ' - ' . h($row['property_title']),
            'description' => '₹' . number_format(floatval($row['total_amount'] ?? 0)) . ' - ' . h($mlSupport->translate(ucfirst($row['status']))),
            'url' => BASE_URL . 'admin/bookings.php?booking_id=' . intval($row['id']),
            'type' => h($mlSupport->translate('Booking'))
        ];
    }

    echo json_encode([
        'success' => true,
        'results' => $results,
        'query' => h($query),
        'total_results' => count($results)
    ]);
} catch (\Throwable $e) {
    error_log('Global search error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => h($mlSupport->translate('Error performing search'))
    ]);
}


