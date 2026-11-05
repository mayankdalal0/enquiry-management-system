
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

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$followupId = filter_input(
    INPUT_POST,
    'followup_id',
    FILTER_VALIDATE_INT
);

$outcome = $_POST['outcome'] ?? '';
$notes = $_POST['notes'] ?? '';

$allowedOutcomes = [
    'Contacted',
    'No Answer',
    'Callback Requested',
    'Not Interested',
    'Converted'
];

if (
    !$id || $id <= 0 ||
    !$followupId || $followupId <= 0 ||
    !is_string($outcome) ||
    !in_array($outcome, $allowedOutcomes, true) ||
    !is_string($notes)
) {
    http_response_code(422);
    exit('Invalid follow-up details.');
}

try {

    $pdo->beginTransaction();

    // Find the follow-up belonging to this enquiry
    $sql = "SELECT id, status
            FROM enquiry_followups
            WHERE id = :followup_id
            AND enquiry_id = :enquiry_id
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':followup_id' => $followupId,
        ':enquiry_id' => $id
    ]);

    $followup = $stmt->fetch();

    if (!$followup) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Follow-up not found.');
    }

    if ($followup['status'] === 'Completed') {
        $pdo->rollBack();

        $_SESSION['success_message'] =
            'This follow-up is already completed.';

        header('Location: view-enquiry.php?id=' . $id);
        exit;
    }

    // Update follow-up
    $sql = "UPDATE enquiry_followups
            SET status = 'Completed',
                outcome = :outcome,
                notes = :notes
            WHERE id = :followup_id
            AND enquiry_id = :enquiry_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':outcome' => $outcome,
        ':notes' => trim($notes),
        ':followup_id' => $followupId,
        ':enquiry_id' => $id
    ]);

    // Record completion in activity history
    $sql = "INSERT INTO enquiry_activities
            (enquiry_id, activity_type, remarks)
            VALUES
            (:enquiry_id, 'Follow-up Completed', :remarks)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':enquiry_id' => $id,
        ':remarks' => 'Follow-up outcome: ' . $outcome .
                      '. Notes: ' . trim($notes)
    ]);

    $pdo->commit();

    $_SESSION['success_message'] =
        'Follow-up completed successfully.';

    header('Location: view-enquiry.php?id=' . $id);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Follow-up completion failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to complete follow-up.');
}
