<?php
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // 1. SERVER SETTINGS
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    // ⚠️ REPLACE THESE NEXT TWO LINES WITH YOUR INFO ⚠️
    $mail->Username = 'fmutunga533@gmail.com'; // Your Gmail
    $mail->Password = 'yetlaceapxindbul'; // Your 16-char app password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    
    // 2. WHO THE EMAIL IS FROM/TO
    $mail->setFrom('noreply@freelancehub.com', 'FreelanceHub');
    $mail->addAddress('fmutunga533@example.com'); // Send to yourself
    
    // 3. EMAIL CONTENT
    $mail->isHTML(true);
    $mail->Subject = '✅ Test Email from FreelanceHub';
    $mail->Body = '<h1>Success!</h1><p>If you see this, your email system is fully operational.</p>';
    
    // 4. SEND IT!
    $mail->send();
    
    // 5. SUCCESS MESSAGE
    echo '<h2>Test Email Sent!</h2>';
    echo '<p>Check the inbox of <strong>your-personal-email@example.com</strong> (and spam folder).</p>';
    
} catch (Exception $e) {
    // 6. ERROR MESSAGE (if it fails)
    echo '<h2>Email Failed</h2>';
    echo '<p><strong>Error:</strong> ' . $e->getMessage() . '</p>';
    echo '<p>Please double-check your Gmail and app password in the code above.</p>';
}
?>