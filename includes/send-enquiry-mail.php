
<?php

// Import PHPMailer classes

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../config/smtp.php';
// Load PHPMailer library manually

require_once __DIR__ . '/../PHPMailer/Exception.php';

require_once __DIR__ . '/../PHPMailer/PHPMailer.php';

require_once __DIR__ . '/../PHPMailer/SMTP.php';


// Load SMTP configuration

require_once __DIR__ . '/../config/smtp.php';


// Create reusable email function

function sendEnquiryEmail(array $enquiry): bool
{
    $mail = new PHPMailer(true);

    try {

        // ==================================
        // 1. SMTP CONFIGURATION
        // ==================================

        $mail->isSMTP();

        $mail->Host = SMTP_HOST;

        $mail->SMTPAuth = true;

        $mail->Username = SMTP_USERNAME;

        $mail->Password = SMTP_PASSWORD;

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        $mail->Port = SMTP_PORT;


        // ==================================
        // 2. SENDER DETAILS
        // ==================================

        $mail->setFrom(
    SMTP_USERNAME,
    'Website Enquiry'
);


        // ==================================
        // 3. RECIPIENT DETAILS
        // ==================================

        $mail->addAddress(
    RECEIVER_EMAIL,
    RECEIVER_NAME
);


        // Allow management to reply directly to customer

        $mail->addReplyTo(
            $enquiry['email'],
            $enquiry['name']
        );


        // ==================================
        // 4. EMAIL FORMAT
        // ==================================

        $mail->isHTML(true);

        $mail->Subject = 'New Website Enquiry - ' . $enquiry['name'];


        // ==================================
        // 5. ESCAPE USER INPUT
        // ==================================

        $name = htmlspecialchars(
            $enquiry['name'],
            ENT_QUOTES,
            'UTF-8'
        );

        $email = htmlspecialchars(
            $enquiry['email'],
            ENT_QUOTES,
            'UTF-8'
        );

        $phone = htmlspecialchars(
            $enquiry['phone'],
            ENT_QUOTES,
            'UTF-8'
        );

        $subject = htmlspecialchars(
            $enquiry['subject'],
            ENT_QUOTES,
            'UTF-8'
        );

        $message = nl2br(
            htmlspecialchars(
                $enquiry['message'],
                ENT_QUOTES,
                'UTF-8'
            )
        );


        // ==================================
        // 6. EMAIL BODY
        // ==================================

        $mail->Body = "
            <h2>New Website Enquiry</h2>

            <p><strong>Name:</strong> {$name}</p>

            <p><strong>Email:</strong> {$email}</p>

            <p><strong>Phone:</strong> {$phone}</p>

            <p><strong>Subject:</strong> {$subject}</p>

            <p><strong>Message:</strong></p>

            <p>{$message}</p>

            <hr>

            <p>
                This enquiry was submitted through your website.
            </p>
        ";


        // ==================================
        // 7. PLAIN TEXT EMAIL
        // ==================================

        $mail->AltBody =
            "New Website Enquiry\n\n" .
            "Name: {$enquiry['name']}\n" .
            "Email: {$enquiry['email']}\n" .
            "Phone: {$enquiry['phone']}\n" .
            "Subject: {$enquiry['subject']}\n" .
            "Message: {$enquiry['message']}";


        // ==================================
        // 8. SEND EMAIL
        // ==================================

        $mail->send();

        return true;


    } catch (Exception $e) {

        // Log error without exposing credentials

        error_log(
            'Email sending failed: ' . $mail->ErrorInfo
        );

        return false;

    }
}
