
<?php

require_once __DIR__ . '/../config/database.php';

// SQL query
$sql = "SELECT * FROM enquiries ORDER BY created_at DESC";

// Execute query
$stmt = $pdo->query($sql);

// Fetch all records
$enquiries = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Enquiries</title>
</head>

<body>

    <h1>All Enquiries</h1>

    <?php if (count($enquiries) > 0): ?>

        <?php foreach ($enquiries as $enquiry): ?>

            <div>

                <h3>
                    <?= htmlspecialchars($enquiry['name']) ?>
                </h3>

                <p>
                    Email:
                    <?= htmlspecialchars($enquiry['email']) ?>
                </p>

                <p>
                    Phone:
                    <?= htmlspecialchars($enquiry['phone']) ?>
                </p>

                <p>
                    Subject:
                    <?= htmlspecialchars($enquiry['subject'] ?? '') ?>
                </p>

                <p>
                    Message:
                    <?= htmlspecialchars($enquiry['message']) ?>
                </p>

                <p>
                    Status:
                    <?= htmlspecialchars($enquiry['status']) ?>
                </p>

                <hr>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>No enquiries found.</p>

    <?php endif; ?>

</body>

</html>
