<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../config/database.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get enquiry ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Invalid enquiry ID.');
}

// Fetch enquiry
$sql = "SELECT * FROM enquiries WHERE id = :id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);

$enquiry = $stmt->fetch();

if (!$enquiry) {
    http_response_code(404);
    exit('Enquiry not found.');
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Enquiry</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h4 class="mb-0">Edit Enquiry</h4>
        </div>

        <div class="card-body">

            <form action="update-enquiry.php" method="POST">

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

                    <label for="name" class="form-label">
                        Customer Name
                    </label>

                    <input
                        type="text"
                        name="name"
                        id="name"
                        class="form-control"
                        value="<?= htmlspecialchars($enquiry['name'], ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label for="email" class="form-label">
                        Email Address
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="form-control"
                        value="<?= htmlspecialchars($enquiry['email'], ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="150"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label for="phone" class="form-label">
                        Phone Number
                    </label>

                    <input
                        type="text"
                        name="phone"
                        id="phone"
                        class="form-control"
                        value="<?= htmlspecialchars($enquiry['phone'], ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="20"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label for="subject" class="form-label">
                        Subject
                    </label>

                    <input
                        type="text"
                        name="subject"
                        id="subject"
                        class="form-control"
                        value="<?= htmlspecialchars($enquiry['subject'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="200"
                    >

                </div>

                <div class="mb-3">

                    <label for="message" class="form-label">
                        Enquiry Message
                    </label>

                    <textarea
                        name="message"
                        id="message"
                        class="form-control"
                        rows="5"
                        required
                    ><?= htmlspecialchars($enquiry['message'], ENT_QUOTES, 'UTF-8') ?></textarea>

                </div>

                <button type="submit" class="btn btn-primary">
                    Save Changes
                </button>

                <a
                    href="view-enquiry.php?id=<?= (int) $enquiry['id'] ?>"
                    class="btn btn-outline-secondary"
                >
                    Cancel
                </a>

            </form>

        </div>

    </div>

</div>

</body>
</html>