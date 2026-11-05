<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$sql = "
    SELECT
        f.id AS followup_id,
        f.enquiry_id,
        f.followup_date,
        f.notes,
        f.outcome,
        f.status AS followup_status,
        e.name,
        e.email,
        e.phone
    FROM enquiry_followups f
    INNER JOIN enquiries e
        ON f.enquiry_id = e.id
    ORDER BY
        CASE
            WHEN f.status = 'Pending'
                 AND f.followup_date < NOW() THEN 0
            WHEN f.status = 'Pending' THEN 1
            ELSE 2
        END,
        f.followup_date ASC
";

$stmt = $pdo->query($sql);
$followups = $stmt->fetchAll();

$totalPending = 0;
$totalOverdue = 0;
$totalCompleted = 0;

foreach ($followups as $followup) {

    if ($followup['followup_status'] === 'Completed') {
        $totalCompleted++;
    } elseif (strtotime($followup['followup_date']) < time()) {
        $totalOverdue++;
    } else {
        $totalPending++;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Follow-up Dashboard</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Follow-up Dashboard</h2>
            <p class="text-muted mb-0">
                Manage your scheduled customer follow-ups.
            </p>
        </div>

        <a href="index.php" class="btn btn-outline-secondary">
            Back to Enquiries
        </a>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Pending Follow-ups</h6>
                    <h2><?= $totalPending ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Overdue Follow-ups</h6>
                    <h2 class="text-danger"><?= $totalOverdue ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Completed Follow-ups</h6>
                    <h2 class="text-success"><?= $totalCompleted ?></h2>
                </div>
            </div>
        </div>

    </div>

    <!-- Follow-up Table -->
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">All Follow-ups</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Scheduled Date</th>
                            <th>Notes</th>
                            <th>Outcome</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($followups)): ?>

                        <tr>
                            <td colspan="7" class="text-center py-4">
                                No follow-ups found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($followups as $followup): ?>

                            <?php

                            $isOverdue =
                                $followup['followup_status'] === 'Pending' &&
                                strtotime($followup['followup_date']) < time();

                            $displayStatus = $isOverdue
                                ? 'Overdue'
                                : $followup['followup_status'];

                            $badgeClass = match ($displayStatus) {
                                'Completed' => 'bg-success',
                                'Overdue' => 'bg-danger',
                                default => 'bg-warning text-dark'
                            };

                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($followup['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($followup['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($followup['phone'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($followup['followup_date'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($followup['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($followup['outcome'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="view-enquiry.php?id=<?= (int) $followup['enquiry_id'] ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        View
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>