<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../config/database.php';

// Only allow POST requests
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

// Get submitted values
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validate values
if (
    !$id || $id <= 0 ||
    $name === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $phone === '' ||
    $message === '' ||
    strlen($name) > 100 ||
    strlen($email) > 150 ||
    strlen($phone) > 20 ||
    strlen($subject) > 200 ||
    !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)
) {
    http_response_code(422);
    exit('Please provide valid enquiry details.');
}

try {

    // Check whether enquiry exists
    $check = $pdo->prepare(
        "SELECT id FROM enquiries WHERE id = :id"
    );

    $check->execute([':id' => $id]);

    if (!$check->fetch()) {
        http_response_code(404);
        exit('Enquiry not found.');
    }

    // Update enquiry
    $sql = "
        UPDATE enquiries
        SET
            name = :name,
            email = :email,
            phone = :phone,
            subject = :subject,
            message = :message
        WHERE id = :id
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone,
        ':subject' => $subject,
        ':message' => $message,
        ':id' => $id
    ]);

    $_SESSION['success_message'] =
        'Enquiry details updated successfully.';

    header('Location: view-enquiry.php?id=' . $id);
    exit;

} catch (Throwable $e) {

    error_log('Enquiry update failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to update enquiry. Please try again.');

}