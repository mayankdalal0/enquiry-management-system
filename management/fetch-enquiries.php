<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {

    // 1. Get search and filter values
    $search = trim($_GET['search'] ?? '');
    $status = $_GET['status'] ?? '';

    // 2. Allowed statuses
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

    // 4. Build search and filter conditions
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

    $whereClause = 'WHERE ' . implode(' AND ', $conditions);

    // 5. Get total matching records
    $countSql = "
        SELECT COUNT(*)
        FROM enquiries
        $whereClause
    ";

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);

    $totalRecords = (int) $countStmt->fetchColumn();

    // 6. Calculate pagination
    $totalPages = (int) ceil($totalRecords / $recordsPerPage);

    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $recordsPerPage;

    // 7. Fetch records for the requested page
    $sql = "
        SELECT *
        FROM enquiries
        $whereClause
        ORDER BY created_at DESC, id DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    $enquiries = $stmt->fetchAll();

    // 8. Return JSON
    echo json_encode([
        'success' => true,
        'enquiries' => $enquiries,
        'totalRecords' => $totalRecords,
        'currentPage' => $page,
        'totalPages' => $totalPages
    ]);

} catch (Throwable $e) {

    error_log('Dashboard refresh failed: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to fetch enquiries.'
    ]);
}