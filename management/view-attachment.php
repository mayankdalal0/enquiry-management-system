<?php

ob_start();

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$attachmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$attachmentId || $attachmentId < 1) {
    http_response_code(400);
    exit('Invalid attachment ID.');
}

// Fetch attachment belonging to an active enquiry
$sql = "
    SELECT a.*
    FROM enquiry_attachments a
    INNER JOIN enquiries e ON e.id = a.enquiry_id
    WHERE a.id = :id
      AND e.is_deleted = 0
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $attachmentId]);

$attachment = $stmt->fetch();

if (!$attachment) {
    http_response_code(404);
    exit('Attachment not found.');
}

// Use fixed private storage directory
$uploadDirectory = 'C:/xampp/private_uploads/enquiry-attachments';

$storedName = basename($attachment['stored_name']);

$filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $storedName;

if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('Physical file not found or cannot be read.');
}

// Allow only known MIME types
$allowedMimeTypes = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
];

$mimeType = $attachment['file_type'];

if (!in_array($mimeType, $allowedMimeTypes, true)) {
    http_response_code(415);
    exit('Unsupported file type.');
}

// Download or display inline
$download = isset($_GET['download']) && $_GET['download'] === '1';

$inlineTypes = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'application/pdf'
];

if (!in_array($mimeType, $inlineTypes, true)) {
    $download = true;
}

$originalName = str_replace(
    ["\r", "\n", '"'],
    '',
    $attachment['original_name']
);

// Remove any buffered output before sending file
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mimeType);

$disposition = $download ? 'attachment' : 'inline';

header(
    "Content-Disposition: $disposition; filename*=UTF-8''" .
    rawurlencode($originalName)
);

header('Content-Length: ' . filesize($filePath));

readfile($filePath);
exit;