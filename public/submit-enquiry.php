
<?php
session_start();
require_once __DIR__ . '/../includes/send-enquiry-mail.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/recaptcha.php';
// 1. Check request method

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// 2. Receive and normalize form data

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// 3. Validate form data

$errors = [];

if ($name === '') {
    $errors[] = 'Name is required.';
}

if (strlen($name) > 100) {
    $errors[] = 'Name cannot exceed 100 characters.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

if (strlen($email) > 150) {
    $errors[] = 'Email cannot exceed 150 characters.';
}

if ($phone === '') {
    $errors[] = 'Phone number is required.';
}

if (strlen($phone) > 20) {
    $errors[] = 'Phone number cannot exceed 20 characters.';
}

if (strlen($subject) > 200) {
    $errors[] = 'Subject cannot exceed 200 characters.';
}

if ($message === '') {
    $errors[] = 'Message is required.';
}

if ($errors) {

    http_response_code(422);

    foreach ($errors as $error) {
        echo htmlspecialchars(
            $error,
            ENT_QUOTES,
            'UTF-8'
        ) . '<br>';
    }

    exit;
}

// 4. Insert into database

// 1. Get reCAPTCHA response token

$recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

// 2. Check whether token exists

if (empty($recaptchaResponse)) {

    http_response_code(422);

    exit('Please complete the reCAPTCHA verification.');

}

// 3. Check whether cURL is available

if (!extension_loaded('curl')) {

    error_log('PHP cURL extension is not enabled.');

    http_response_code(500);

    exit('Security verification is temporarily unavailable.');

}

// 4. Prepare Google's verification request

$verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';

$postData = [
    'secret' => RECAPTCHA_SECRET_KEY,
    'response' => $recaptchaResponse
];

// 5. Initialize cURL

$ch = curl_init($verifyUrl);

// 6. Configure cURL

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($postData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 10
]);

// 7. Send request to Google

$googleResponse = curl_exec($ch);

$curlError = curl_error($ch);

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

// 8. Handle communication failure

if ($googleResponse === false || $httpCode !== 200) {

    error_log('reCAPTCHA verification request failed: ' . $curlError);

    http_response_code(503);

    exit('Unable to verify reCAPTCHA. Please try again.');

}

// 9. Convert Google's JSON response into a PHP array

$verificationResult = json_decode($googleResponse, true);

// 10. Check verification result

if (
    !is_array($verificationResult) ||
    ($verificationResult['success'] ?? false) !== true
) {

    http_response_code(422);

    exit('reCAPTCHA verification failed. Please try again.');

}

// Verification successful.
// Continue with your normal PHP validation and database insertion.

try {

    $sql = "INSERT INTO enquiries
            (name, email, phone, subject, message)
            VALUES
            (:name, :email, :phone, :subject, :message)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone,
        ':subject' => $subject,
        ':message' => $message
    ]);

   
// Prepare enquiry details for email notification

$enquiry = [
    'name'    => $name,
    'email'   => $email,
    'phone'   => $phone,
    'subject' => $subject,
    'message' => $message
];

// Send notification email

$emailSent = sendEnquiryEmail($enquiry);

if (!$emailSent) {
    error_log('Enquiry was saved in database, but email notification failed.');
}

// echo "Thankyou for contacting us, your enquiry submitted successfully. Our team will reachout to you shortly";
// Store success message in session


$_SESSION['success_message'] =
    'Thankyou for contacting us, your enquiry submitted successfully. Our team will reachout to you shortly.';

// Generate a fresh CSRF token if your form uses CSRF protection
// $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Redirect to the enquiry form
header('Location: index.php');
exit;
} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo "Something went wrong. Please try again.";

}
?>