<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../config/database.php';

// Only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Verify CSRF token
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    http_response_code(403);
    exit('Invalid security token.');
}

// Get enquiry ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(422);
    exit('Invalid enquiry ID.');
}

try {

    $sql = "
        UPDATE enquiries
        SET is_deleted = 1
        WHERE id = :id
        AND is_deleted = 0
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit('Enquiry not found or already deleted.');
    }

    $_SESSION['success_message'] =
        'Enquiry moved to deleted records.';

    header('Location: index.php');
    exit;

} catch (Throwable $e) {

    error_log('Enquiry deletion failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to delete enquiry.');

}