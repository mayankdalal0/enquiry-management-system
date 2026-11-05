<?php

require_once __DIR__ . '/config/database.php';

$name = 'Admin';
$email = 'admin@enquirymanagement';

// Replace this with your own strong password.
$password = 'Password123!';

$hashedPassword = password_hash(
    $password,
    PASSWORD_DEFAULT
);

$sql = "
    INSERT INTO admin_users (name, email, password)
    VALUES (:name, :email, :password)
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':name' => $name,
    ':email' => $email,
    ':password' => $hashedPassword
]);

echo 'Admin account created successfully.';

?>