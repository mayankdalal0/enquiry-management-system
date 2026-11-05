<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $sql = "
        SELECT *
        FROM enquiries
        WHERE is_deleted = 0
        ORDER BY created_at DESC, id DESC
        LIMIT 10
    ";

    $stmt = $pdo->query($sql);
    $enquiries = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'enquiries' => $enquiries
    ]);

} catch (Throwable $e) {

    error_log('Dashboard refresh failed: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to fetch enquiries.'
    ]);
}