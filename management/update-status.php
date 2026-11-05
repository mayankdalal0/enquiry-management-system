
<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../config/database.php';

// 1. Allow only POST requests

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// 2. Validate CSRF token

$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    http_response_code(403);
    exit('Invalid security token. Please go back and try again.');
}

// 3. Receive form data

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$status = $_POST['status'] ?? '';

$allowedStatuses = [
    'New',
    'Contacted',
    'In Progress',
    'Converted',
    'Closed'
];

// 4. Validate input

if (!$id || $id <= 0 || !is_string($status) ||
    !in_array($status, $allowedStatuses, true)) {

    http_response_code(422);
    exit('Invalid enquiry ID or status.');
}

try {

    // 5. Start database transaction

    $pdo->beginTransaction();

    // 6. Get current status

    $sql = "SELECT status FROM enquiries WHERE id = :id FOR UPDATE";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => $id
    ]);

    $enquiry = $stmt->fetch();

    if (!$enquiry) {

        $pdo->rollBack();

        http_response_code(404);
        exit('Enquiry not found.');

    }

    $oldStatus = $enquiry['status'];

    // 7. Update only if status has changed

    if ($oldStatus !== $status) {

        $sql = "UPDATE enquiries
                SET status = :status
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':status' => $status,
            ':id' => $id
        ]);

        // 8. Record status change in activity table

        $sql = "INSERT INTO enquiry_activities
                (enquiry_id, activity_type, old_status, new_status, remarks)
                VALUES
                (:enquiry_id, :activity_type, :old_status, :new_status, :remarks)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':enquiry_id' => $id,
            ':activity_type' => 'Status Change',
            ':old_status' => $oldStatus,
            ':new_status' => $status,
            ':remarks' => "Status changed from {$oldStatus} to {$status}."
        ]);

    }

    // 9. Commit transaction

    $pdo->commit();

    // 10. Set success message

    $_SESSION['success_message'] =
        $oldStatus === $status
        ? 'The enquiry already has this status.'
        : 'Enquiry status updated successfully.';

    // 11. Redirect to enquiry details page

    header('Location: view-enquiry.php?id=' . $id);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Status update failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to update enquiry status. Please try again.');

}
