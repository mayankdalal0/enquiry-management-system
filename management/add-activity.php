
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

// Get form values
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$rawRemarks = $_POST['remarks'] ?? '';
$activityType = $_POST['activity_type'] ?? 'Call';

// Validate remarks
if (!is_string($rawRemarks)) {
    http_response_code(422);
    exit('Invalid remarks.');
}

$remarks = trim($rawRemarks);

// Allowed activity types
$allowedActivityTypes = [
    'Call',
    'Email',
    'Meeting',
    'Other'
];

// Validate inputs
if (
    !$id ||
    $id <= 0 ||
    $remarks === '' ||
    !is_string($activityType) ||
    !in_array($activityType, $allowedActivityTypes, true)
) {
    http_response_code(422);
    exit('Invalid activity details.');
}

try {

    // Check whether enquiry exists
    $checkSql = "SELECT id FROM enquiries WHERE id = :id";

    $checkStmt = $pdo->prepare($checkSql);

    $checkStmt->execute([
        ':id' => $id
    ]);

    if (!$checkStmt->fetch()) {
        http_response_code(404);
        exit('Enquiry not found.');
    }

    // Insert activity
    $sql = "INSERT INTO enquiry_activities
            (enquiry_id, activity_type, remarks)
            VALUES
            (:enquiry_id, :activity_type, :remarks)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':enquiry_id' => $id,
        ':activity_type' => $activityType,
        ':remarks' => $remarks
    ]);

    // Success message
    $_SESSION['success_message'] =
        'Activity recorded successfully.';

    header('Location: view-enquiry.php?id=' . $id);
    exit;

} catch (Throwable $e) {

    error_log('Activity recording failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to record activity. Please try again.');
}
