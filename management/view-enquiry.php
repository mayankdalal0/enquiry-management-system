
<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../config/database.php';

// 1. Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 2. Retrieve success message
$successMessage = $_SESSION['success_message'] ?? '';

unset($_SESSION['success_message']);

// 3. Get enquiry ID from URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// 4. Validate ID
if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Invalid enquiry ID.');
}

// 5. Fetch enquiry from database
$sql = "
    SELECT *
    FROM enquiries
    WHERE id = :id
    AND is_deleted = 0
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':id' => $id
]);

$enquiry = $stmt->fetch();

// 6. Check whether enquiry exists
if (!$enquiry) {
    http_response_code(404);
    exit('Enquiry not found.');
}
$attachmentSql = "
    SELECT *
    FROM enquiry_attachments
    WHERE enquiry_id = :enquiry_id
    ORDER BY uploaded_at DESC
";

$attachmentStmt = $pdo->prepare($attachmentSql);

$attachmentStmt->execute([
    ':enquiry_id' => $id
]);

$attachments = $attachmentStmt->fetchAll();
// Fetch activity history
$activitySql = "
    SELECT *
    FROM enquiry_activities
    WHERE enquiry_id = :enquiry_id
    ORDER BY created_at DESC
";

$activityStmt = $pdo->prepare($activitySql);

$activityStmt->execute([
    ':enquiry_id' => $id
]);

$activities = $activityStmt->fetchAll();

// Fetch follow-ups for this enquiry
$followupSql = "
    SELECT *
    FROM enquiry_followups
    WHERE enquiry_id = :enquiry_id
    ORDER BY followup_date ASC
";

$followupStmt = $pdo->prepare($followupSql);

$followupStmt->execute([
    ':enquiry_id' => $id
]);

$followups = $followupStmt->fetchAll();
// Fetch attachments belonging to this enquiry
$attachmentSql = "
    SELECT *
    FROM enquiry_attachments
    WHERE enquiry_id = :enquiry_id
    ORDER BY uploaded_at DESC
";

$attachmentStmt = $pdo->prepare($attachmentSql);

$attachmentStmt->execute([
    ':enquiry_id' => $id
]);

$attachments = $attachmentStmt->fetchAll();
// 7. Helper function to safely display text
function escape($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
 if (!empty($successMessage)): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif;
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Enquiry Details</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Page Header -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold">Enquiry Details</h2>

            <p class="text-muted mb-0">
                Complete information submitted by the customer.
            </p>
<a
    href="edit-enquiry.php?id=<?= (int) $enquiry['id'] ?>"
    class="btn btn-outline-primary"
>
    <i class="bi bi-pencil-square me-1"></i>
    Edit Enquiry
</a>
<form
    action="delete-enquiry.php"
    method="POST"
    onsubmit="return confirm('Are you sure you want to delete this enquiry?');"
    class="d-inline"
>

    <input
        type="hidden"
        name="id"
        value="<?= (int) $enquiry['id'] ?>"
    >

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
    >

    <button type="submit" class="btn btn-outline-danger">
        <i class="bi bi-trash me-1"></i>
        Delete Enquiry
    </button>

</form>
        </div>

        <a href="index.php" class="btn btn-outline-secondary">
            &larr; Back to Dashboard
        </a>

    </div>


    <!-- Customer Information -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0">Customer Information</h5>

        </div>

        <div class="card-body">

            <div class="row g-4">

                <div class="col-md-6">

                    <label class="text-muted small">Customer Name</label>

                    <h6>
                        <?= escape($enquiry['name']) ?>
                    </h6>

                </div>


                <div class="col-md-6">

                    <label class="text-muted small">Email Address</label>

                    <h6>
                        <?= escape($enquiry['email']) ?>
                    </h6>

                </div>


                <div class="col-md-6">

                    <label class="text-muted small">Phone Number</label>

                    <h6>
                        <?= escape($enquiry['phone']) ?>
                    </h6>

                </div>


                <div class="col-md-6">

                    <label class="text-muted small">Subject</label>

                    <h6>
                        <?= escape($enquiry['subject']) ?>
                    </h6>

                </div>

            </div>

        </div>

    </div>


    <!-- Enquiry Message -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h5 class="mb-0">Enquiry Message</h5>

        </div>

        <div class="card-body">

            <p class="mb-0" style="white-space: pre-wrap;">
                <?= escape($enquiry['message']) ?>
            </p>

        </div>

    </div>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <h5 class="mb-0">Uploaded Attachments</h5>
    </div>

    <div class="card-body">

        <?php if (empty($attachments)): ?>

            <p class="text-muted mb-0">
                No attachments uploaded with this enquiry.
            </p>

        <?php else: ?>

            <div class="row g-3">

                <?php foreach ($attachments as $attachment): ?>

                    <?php
                    $attachmentUrl = 'view-attachment.php?id=' .
                        (int) $attachment['id'];

                    $mimeType = $attachment['file_type'];

                    $isImage = in_array($mimeType, [
                        'image/jpeg',
                        'image/png',
                        'image/webp'
                    ], true);

                    $isPdf = $mimeType === 'application/pdf';
                    ?>

                    <div class="col-12">

                        <div class="border rounded p-3">

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                                <div>
                                    <strong>
                                        <?= escape($attachment['original_name']) ?>
                                    </strong>

                                    <div class="text-muted small">
                                        <?= number_format($attachment['file_size'] / 1024, 1) ?> KB
                                    </div>
                                </div>

                                <a
                                    href="<?= escape($attachmentUrl) ?>&download=1"
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    <i class="bi bi-download"></i>
                                    Download
                                </a>

                            </div>

                            <?php if ($isImage): ?>

                                <img
                                    src="<?= escape($attachmentUrl) ?>"
                                    alt="<?= escape($attachment['original_name']) ?>"
                                    class="img-fluid rounded border"
                                    style="max-height: 300px;"
                                >

                            <?php elseif ($isPdf): ?>

                                <iframe
                                    src="<?= escape($attachmentUrl) ?>"
                                    width="100%"
                                    height="500"
                                    class="border rounded"
                                    title="PDF attachment preview"
                                ></iframe>

                            <?php else: ?>

                                <div class="text-muted">
                                    <i class="bi bi-file-earmark-text"></i>
                                    Preview is not available for this file format.
                                    Please download the file to view it.
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>
    <div class="card shadow-sm mb-4">

    <!-- <div class="card-header">
        <h5 class="mb-0">Uploaded Attachments</h5>
    </div> -->

    <!-- <div class="card-body">

        <?php if (empty($attachments)): ?>

            <p class="text-muted mb-0">
                No attachments uploaded.
            </p>

        <?php else: ?>

            <div class="row g-3">

                <?php foreach ($attachments as $attachment): ?>

                    <?php
                    $url = 'view-attachment.php?id=' .
                           (int) $attachment['id'];

                    $mime = $attachment['file_type'];

                    $isImage = in_array($mime, [
                        'image/jpeg',
                        'image/png',
                        'image/webp'
                    ], true);

                    $isPdf = $mime === 'application/pdf';
                    ?>

                    <div class="col-12">

                        <div class="border rounded p-3">

                            <div class="d-flex justify-content-between align-items-center mb-3">

                                <strong>
                                    <?= escape($attachment['original_name']) ?>
                                </strong>

                                <a href="<?= escape($url) ?>&download=1"
                                   class="btn btn-sm btn-primary">
                                    <i class="bi bi-download"></i>
                                    Download
                                </a>

                            </div>

                            <?php if ($isImage): ?>

                                <img
                                    src="<?= escape($url) ?>"
                                    alt="<?= escape($attachment['original_name']) ?>"
                                    class="img-fluid rounded border"
                                    style="max-height:350px;"
                                >

                            <?php elseif ($isPdf): ?>

                                <iframe
                                    src="<?= escape($url) ?>"
                                    width="100%"
                                    height="500"
                                    class="border rounded">
                                </iframe>

                            <?php else: ?>

                                <p class="text-muted mb-0">
                                    Preview unavailable. Download to view this document.
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div> -->

</div>
</div>
    <!-- Enquiry Status -->

  <div class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Enquiry Information</h5>
    </div>

    <div class="card-body">

        <div class="row g-4">

            <div class="col-md-6">

                <label class="text-muted small">
                    Current Status
                </label>

                <h6 class="mt-2">
                    <?= escape($enquiry['status']) ?>
                </h6>

                <hr class="my-4">

                <h6 class="mb-3">Update Enquiry Status</h6>

                <form action="update-status.php" method="POST">

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $enquiry['id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="mb-3">

                        <label for="status" class="form-label">
                            Select New Status
                        </label>

                        <?php
                        $statuses = [
                            'New',
                            'Contacted',
                            'In Progress',
                            'Converted',
                            'Closed'
                        ];
                        ?>

                        <select
                            name="status"
                            id="status"
                            class="form-select"
                            required
                        >

                            <?php foreach ($statuses as $status): ?>

                                <option
                                    value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $enquiry['status'] === $status ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Update Status
                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

<!-- Schedule Customer Follow-up -->
<div class="card border-0 shadow-sm mt-4">

    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Schedule Customer Follow-up</h5>
    </div>

    <div class="card-body">

        <form action="add-followup.php" method="POST">

            <input
                type="hidden"
                name="id"
                value="<?= (int) $enquiry['id'] ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="mb-3">

                <label for="followup_date" class="form-label">
                    Follow-up Date and Time
                </label>

                <input
                    type="datetime-local"
                    name="followup_date"
                    id="followup_date"
                    class="form-control"
                    required
                >

            </div>

            <div class="mb-3">

                <label for="notes" class="form-label">
                    Follow-up Notes
                </label>

                <textarea
                    name="notes"
                    id="notes"
                    class="form-control"
                    rows="3"
                    placeholder="Example: Customer requested a callback regarding pricing."
                ></textarea>

            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-calendar-plus me-1"></i>
                Schedule Follow-up
            </button>

        </form>

    </div>

</div>

<!-- Scheduled Follow-ups -->
<div class="card border-0 shadow-sm mt-4">

    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Scheduled Follow-ups</h5>
    </div>

    <div class="card-body">

        <?php if (empty($followups)): ?>

            <p class="text-muted mb-0">
                No follow-ups scheduled yet.
            </p>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-bordered align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Scheduled Date</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($followups as $followup): ?>

                            <?php

                            $isOverdue =
                                $followup['status'] === 'Pending' &&
                                strtotime($followup['followup_date']) < time();

                            $displayStatus = $isOverdue
                                ? 'Overdue'
                                : $followup['status'];

                            $badgeClass = match ($displayStatus) {
                                'Completed' => 'bg-success',
                                'Overdue' => 'bg-danger',
                                default => 'bg-warning text-dark'
                            };

                            ?>

                            <tr>

                                <td>
                                    <?= escape($followup['followup_date']) ?>
                                </td>

                                <td>
                                    <?= escape($followup['notes']) ?>
                                </td>

                                <td>

                                    <span class="badge <?= $badgeClass ?>">
                                        <?= escape($displayStatus) ?>
                                    </span>

                                </td>

<td>

    <?php if ($followup['status'] === 'Pending'): ?>

        <button
            type="button"
            class="btn btn-sm btn-success"
            data-bs-toggle="collapse"
            data-bs-target="#complete<?= (int) $followup['id'] ?>"
        >
            Complete
        </button>

        <div
            class="collapse mt-2"
            id="complete<?= (int) $followup['id'] ?>"
        >

            <form action="complete-followup.php" method="POST">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $enquiry['id'] ?>"
                >

                <input
                    type="hidden"
                    name="followup_id"
                    value="<?= (int) $followup['id'] ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="mb-2">

                    <select
                        name="outcome"
                        class="form-select form-select-sm"
                        required
                    >
                        <option value="">Select outcome</option>
                        <option value="Contacted">Contacted</option>
                        <option value="No Answer">No Answer</option>
                        <option value="Callback Requested">Callback Requested</option>
                        <option value="Not Interested">Not Interested</option>
                        <option value="Converted">Converted</option>
                    </select>

                </div>

                <textarea
                    name="notes"
                    class="form-control form-control-sm mb-2"
                    rows="2"
                    placeholder="What happened during the call?"
                ></textarea>

                <button
                    type="submit"
                    class="btn btn-sm btn-primary"
                >
                    Save Outcome
                </button>

            </form>

        </div>

    <?php else: ?>

        <span class="text-muted small">
            Completed
        </span>

    <?php endif; ?>

</td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

<!-- Record Customer Interaction -->
<div class="card border-0 shadow-sm mt-4">

    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Record Customer Interaction</h5>
    </div>

    <div class="card-body">

        <form action="add-activity.php" method="POST">

            <!-- Enquiry ID -->
            <input
                type="hidden"
                name="id"
                value="<?= (int) $enquiry['id'] ?>"
            >

            <!-- CSRF Token -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <!-- Activity Type -->
            <div class="mb-3">

                <label for="activity_type" class="form-label">
                    Activity Type
                </label>

                <select
                    name="activity_type"
                    id="activity_type"
                    class="form-select"
                    required
                >
                    <option value="Call">Phone Call</option>
                    <option value="Email">Email</option>
                    <option value="Meeting">Meeting</option>
                    <option value="Other">Other</option>
                </select>

            </div>

            <!-- Remarks -->
            <div class="mb-3">

                <label for="remarks" class="form-label">
                    Remarks / Conversation Notes
                </label>

                <textarea
                    name="remarks"
                    id="remarks"
                    class="form-control"
                    rows="4"
                    placeholder="Example: Customer requested pricing details. Follow up tomorrow."
                    required
                ></textarea>

            </div>

            <button type="submit" class="btn btn-primary">
                Save Activity
            </button>

        </form>

    </div>

</div>

<!-- Enquiry Activity History -->
<div class="card border-0 shadow-sm mt-4">

    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Enquiry Activity History</h5>
    </div>

    <div class="card-body">

        <?php if (empty($activities)): ?>

            <div class="text-center py-4">

                <i class="bi bi-clock-history fs-1 text-muted"></i>

                <p class="text-muted mt-2 mb-0">
                    No activities recorded yet.
                </p>

            </div>

        <?php else: ?>

            <?php foreach ($activities as $activity): ?>

                <div class="border-bottom pb-3 mb-3">

                    <!-- Activity Header -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                        <strong>
                            <?= escape($activity['activity_type']) ?>
                        </strong>

                        <small class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i>
                            <?= escape($activity['created_at']) ?>
                        </small>

                    </div>

                    <!-- Status Change -->
                    <?php if (
                        !empty($activity['old_status']) ||
                        !empty($activity['new_status'])
                    ): ?>

                        <div class="mt-2">

                            <span class="badge bg-secondary">
                                <?= escape($activity['old_status'] ?? 'None') ?>
                            </span>

                            <i class="bi bi-arrow-right mx-1"></i>

                            <span class="badge bg-primary">
                                <?= escape($activity['new_status'] ?? 'None') ?>
                            </span>

                        </div>

                    <?php endif; ?>

                    <!-- Remarks -->
                    <?php if (!empty($activity['remarks'])): ?>

                        <p class="mt-2 mb-0 text-secondary">
                            <?= nl2br(escape($activity['remarks'])) ?>
                        </p>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>


                <div class="col-md-6">

                    <label class="text-muted small">
                        Submitted On
                    </label>

                    <h6>
                        <?= escape($enquiry['created_at']) ?>
                    </h6>

                </div>

            </div>

        </div>

    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
