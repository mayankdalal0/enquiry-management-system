
<?php

require_once __DIR__ . '/../config/database.php';

// 1. Search input
$search = trim($_GET['search'] ?? '');

// 2. Status filter
$status = $_GET['status'] ?? '';

$allowedStatuses = [
    'New',
    'Contacted',
    'In Progress',
    'Converted',
    'Closed'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

// 3. Pagination settings
$recordsPerPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

// 4. Build WHERE conditions
$conditions = ['is_deleted = 0'];
$params = [];

if ($search !== '') {

    $conditions[] = "
        (
            name LIKE :name
            OR email LIKE :email
            OR phone LIKE :phone
        )
    ";

    $searchTerm = '%' . $search . '%';

    $params[':name'] = $searchTerm;
    $params[':email'] = $searchTerm;
    $params[':phone'] = $searchTerm;
}

if ($status !== '') {

    $conditions[] = "status = :status";

    $params[':status'] = $status;
}

// 5. Create WHERE clause
$whereClause = '';

if (!empty($conditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $conditions);
}

// 6. Count matching enquiries
$countSql = "
    SELECT COUNT(*)
    FROM enquiries
    $whereClause
";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);

$totalRecords = (int) $countStmt->fetchColumn();

// 7. Calculate pagination
$totalPages = (int) ceil($totalRecords / $recordsPerPage);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $recordsPerPage;

// 8. Fetch enquiries
$sql = "
    SELECT *
    FROM enquiries
    $whereClause
    ORDER BY created_at DESC, id DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

// Bind search and filter parameters
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

// LIMIT and OFFSET must be integers
$stmt->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$enquiries = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Enquiry Management Dashboard</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Dashboard Heading -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="fw-bold">Enquiry Management</h2>
            <p class="text-muted mb-0">
                Manage all website enquiries from one place.
            </p>
        </div>

        <span class="badge bg-primary fs-6">
            Total: <?= count($enquiries) ?>
        </span>

    </div>

<form method="GET" action="index.php" class="card card-body mb-4">

    <div class="row g-3">

        <div class="col-md-6">

            <label for="search" class="form-label">
                Search Enquiries
            </label>

            <input
                type="text"
                name="search"
                id="search"
                class="form-control"
                placeholder="Search name, email or phone..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            >

        </div>

        <div class="col-md-4">

            <label for="status" class="form-label">
                Filter by Status
            </label>

            <select name="status" id="status" class="form-select">

                <option value="">All Statuses</option>

                <?php foreach ($allowedStatuses as $allowedStatus): ?>

                    <option
                        value="<?= htmlspecialchars($allowedStatus, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $status === $allowedStatus ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($allowedStatus, ENT_QUOTES, 'UTF-8') ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-md-2 d-flex align-items-end">

            <button type="submit" class="btn btn-primary w-100">
                Search
            </button>

        </div>

    </div>

    <div class="mt-3">
        <a href="index.php" class="btn btn-sm btn-outline-secondary">
            Clear Filters
        </a>
    </div>

</form>
<p class="text-muted">
    Showing
    <?= $totalRecords === 0 ? 0 : $offset + 1 ?>
    to
    <?= min($offset + $recordsPerPage, $totalRecords) ?>
    of
    <?= $totalRecords ?>
    enquiries
</p>
    <!-- Enquiry Table -->

    <div class="card shadow-sm border-0">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

    <thead class="table-dark">
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Subject</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
    </thead>

    <tbody>

        <?php if (empty($enquiries)): ?>

            <tr>
                <td colspan="7" class="text-center py-4">
                    No enquiries found.
                </td>
            </tr>

        <?php else: ?>

            <?php foreach ($enquiries as $enquiry): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($enquiry['name'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($enquiry['email'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($enquiry['phone'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($enquiry['subject'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?php
                        $badgeClass = match ($enquiry['status']) {
                            'New' => 'bg-primary',
                            'Contacted' => 'bg-info',
                            'In Progress' => 'bg-warning text-dark',
                            'Converted' => 'bg-success',
                            'Closed' => 'bg-secondary',
                            default => 'bg-dark'
                        };
                        ?>

                        <span class="badge <?= $badgeClass ?>">
                            <?= htmlspecialchars($enquiry['status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </td>

                    <td>
                        <?= htmlspecialchars($enquiry['created_at'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <a
                            href="view-enquiry.php?id=<?= (int) $enquiry['id'] ?>"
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
<?php if ($totalPages > 1): ?>

    <nav aria-label="Enquiry pagination" class="mt-4">

        <ul class="pagination justify-content-center">

            <!-- Previous -->
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                <a
                    class="page-link"
                    href="?<?= http_build_query([
                        'search' => $search,
                        'status' => $status,
                        'page' => $page - 1
                    ]) ?>"
                >
                    Previous
                </a>

            </li>

            <!-- Page numbers -->
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                    <a
                        class="page-link"
                        href="?<?= http_build_query([
                            'search' => $search,
                            'status' => $status,
                            'page' => $i
                        ]) ?>"
                    >
                        <?= $i ?>
                    </a>

                </li>

            <?php endfor; ?>

            <!-- Next -->
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                <a
                    class="page-link"
                    href="?<?= http_build_query([
                        'search' => $search,
                        'status' => $status,
                        'page' => $page + 1
                    ]) ?>"
                >
                    Next
                </a>

            </li>

        </ul>

    </nav>

<?php endif; ?>
            </div>

        </div>

    </div>

</div>

</body>
</html>
