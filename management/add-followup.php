
<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../config/database.php';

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
$followupDate = $_POST['followup_date'] ?? '';
$notes = $_POST['notes'] ?? '';

if (
    !$id ||
    $id <= 0 ||
    !is_string($followupDate) ||
    !is_string($notes) ||
    trim($followupDate) === ''
) {
    http_response_code(422);
    exit('Please provide valid follow-up details.');
}

// Validate date format
$date = DateTime::createFromFormat('Y-m-d\TH:i', $followupDate);

if (
    !$date ||
    $date->format('Y-m-d\TH:i') !== $followupDate
) {
    http_response_code(422);
    exit('Invalid follow-up date.');
}

// Convert to MySQL datetime format
$mysqlDate = $date->format('Y-m-d H:i:s');

try {

    $pdo->beginTransaction();

    // Check whether enquiry exists
    $check = $pdo->prepare(
        "SELECT id FROM enquiries WHERE id = :id"
    );

    $check->execute([':id' => $id]);

    if (!$check->fetch()) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Enquiry not found.');
    }

    // Insert follow-up
    $sql = "INSERT INTO enquiry_followups
            (enquiry_id, followup_date, notes, status)
            VALUES
            (:enquiry_id, :followup_date, :notes, 'Pending')";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':enquiry_id' => $id,
        ':followup_date' => $mysqlDate,
        ':notes' => trim($notes)
    ]);

    // Record scheduling event in activity history
    $activity = $pdo->prepare(
        "INSERT INTO enquiry_activities
         (enquiry_id, activity_type, remarks)
         VALUES (:id, 'Follow-up Scheduled', :remarks)"
    );

    $activity->execute([
        ':id' => $id,
        ':remarks' => 'Follow-up scheduled for ' . $mysqlDate
    ]);

    $pdo->commit();

    $_SESSION['success_message'] =
        'Follow-up scheduled successfully.';

    header('Location: view-enquiry.php?id=' . $id);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Follow-up creation failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to schedule follow-up.');
}
