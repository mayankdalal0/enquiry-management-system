
<?php
session_start();
require_once __DIR__ . '/../includes/send-enquiry-mail.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/recaptcha.php';
// 1. Check request method
// Allowed file extensions and MIME types

$allowedFileTypes = [

    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'webp' => ['image/webp'],

    'pdf' => ['application/pdf'],

    'doc' => [
        'application/msword',
        'application/x-ole-storage',
        'application/CDFV2'
    ],

    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/x-zip'
    ],

    'xls' => [
        'application/vnd.ms-excel',
        'application/x-ole-storage',
        'application/CDFV2'
    ],

    'xlsx' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-zip'
    ]

];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// 2. Receive and normalize form data
if(isset($_POST['submit'])){
echo 'submit press';
}else{
    echo 'not';

}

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
// Validate uploaded attachments

$uploadedFiles = [];

$maxFiles = 5;

$maxFileSize = 5 * 1024 * 1024; // 5 MB

if (isset($_FILES['attachments'])) {

    $files = $_FILES['attachments'];

    $fileCount = count(array_filter(
        $files['error'],
        fn($error) => $error !== UPLOAD_ERR_NO_FILE
    ));

    if ($fileCount > $maxFiles) {
        $errors[] = 'You can upload a maximum of 5 files.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($files['name'] as $index => $originalName) {

        $uploadError = $files['error'][$index];

        // No file selected in this position
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        // Check PHP upload error
        if ($uploadError !== UPLOAD_ERR_OK) {
            $errors[] = 'An error occurred while uploading a file.';
            continue;
        }

        $tmpName = $files['tmp_name'][$index];

        $fileSize = (int) $files['size'][$index];

        // Check file size
        if ($fileSize <= 0 || $fileSize > $maxFileSize) {
            $errors[] = 'Each file must be smaller than or equal to 5 MB.';
            continue;
        }

        // Get original filename safely
        $originalName = basename(
            str_replace('\\', '/', $originalName)
        );

        // Get extension
        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        // Check extension
        if (!isset($allowedFileTypes[$extension])) {
            $errors[] = 'Invalid file format: ' . $originalName;
            continue;
        }

        // Detect actual MIME type
        $mimeType = $finfo->file($tmpName);

        // Verify MIME type
        if (
            !in_array(
                $mimeType,
                $allowedFileTypes[$extension],
                true
            )
        ) {
            $errors[] = 'File type validation failed: ' . $originalName;
            continue;
        }

        // Store validated file information
        $uploadedFiles[] = [

            'tmp_name' => $tmpName,

            'original_name' => $originalName,

            'extension' => $extension,

            'mime_type' => $mimeType,

            'file_size' => $fileSize

        ];

    }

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
$movedFiles = [];

try {

    // Start database transaction
    $pdo->beginTransaction();

    // Insert enquiry
    $sql = "INSERT INTO enquiries
            (name, email, phone, subject, message)
            VALUES
            (:name, :email, :phone, :subject, :message)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':name'    => $name,
        ':email'   => $email,
        ':phone'   => $phone,
        ':subject' => $subject,
        ':message' => $message
    ]);

    // Get newly created enquiry ID
    $enquiryId = $pdo->lastInsertId();


    // Insert uploaded attachments
    $uploadDirectory = 'C:/xampp/private_uploads/enquiry-attachments';

    if (!empty($uploadedFiles)) {

        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            throw new RuntimeException('Upload directory is unavailable.');
        }

        $attachmentSql = "INSERT INTO enquiry_attachments
            (enquiry_id, original_name, stored_name, file_path, file_type, file_size)
            VALUES
            (:enquiry_id, :original_name, :stored_name, :file_path, :file_type, :file_size)";

        $attachmentStmt = $pdo->prepare($attachmentSql);

        foreach ($uploadedFiles as $file) {

            $storedName = bin2hex(random_bytes(16)) . '.' . $file['extension'];

            $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $storedName;

            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                throw new RuntimeException('Failed to save uploaded attachment.');
            }

            // Keep track of moved files for cleanup if something fails
            $movedFiles[] = $destination;

            $attachmentStmt->execute([
                ':enquiry_id'   => $enquiryId,
                ':original_name'=> $file['original_name'],
                ':stored_name'  => $storedName,
                ':file_path'    => 'enquiry-attachments/' . $storedName,
                ':file_type'    => $file['mime_type'],
                ':file_size'    => $file['file_size']
            ]);
        }
    }


    // Insert initial activity
    $activitySql = "INSERT INTO enquiry_activities
                    (enquiry_id, activity_type, new_status, remarks)
                    VALUES
                    (:enquiry_id, :activity_type, :new_status, :remarks)";

    $activityStmt = $pdo->prepare($activitySql);

    $activityStmt->execute([
        ':enquiry_id'   => $enquiryId,
        ':activity_type'=> 'Enquiry Submitted',
        ':new_status'   => 'New',
        ':remarks'      => 'Enquiry submitted through website.'
    ]);


    // Commit database transaction
    $pdo->commit();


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
        error_log('Enquiry #' . $enquiryId . ' was saved, but email notification failed.');
    }

    // Store success message
    $_SESSION['success_message'] =
        'Thank you for contacting us. Your enquiry has been submitted successfully. Our team will reach out to you shortly.';

    // Redirect
    header('Location: index.php');
    exit;

} catch (Throwable $e) {

    // Roll back database changes if transaction is active
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Delete files already moved to storage
    foreach ($movedFiles as $filePath) {
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo "Something went wrong. Please try again.";
}