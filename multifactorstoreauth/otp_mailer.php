<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer-master/src/SMTP.php';

function sendOtpEmail(string $recipientEmail, string $username, string $otpCode): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($recipientEmail)) {
        if (defined('OTP_DEBUG') && OTP_DEBUG) {
            $_SESSION['otp_debug_code'] = $otpCode;
            return [true, 'OTP debug enabled; check the OTP page for the code.'];
        }

        return [false, 'No email is set for this user account.'];
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom(MAIL_USERNAME, 'Sari Sari Store IMS');
        $mail->addAddress($recipientEmail, $username);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP Code';
        $mail->Body = '<p>Hello <strong>' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Your OTP code is: <strong style="font-size:20px;">' . $otpCode . '</strong></p>'
            . '<p>This code expires in 5 minutes.</p>';
        $mail->AltBody = "Hello {$username}, your OTP code is {$otpCode}. It expires in 5 minutes.";

        $mail->send();
        return [true, 'OTP sent successfully.'];
    } catch (Exception $e) {
        if (defined('OTP_DEBUG') && OTP_DEBUG) {
            $_SESSION['otp_debug_code'] = $otpCode;
            return [true, 'OTP email failed but debug mode is enabled; use the code shown on the OTP page.'];
        }

        return [false, 'Failed to send OTP email. ' . $e->getMessage()];
    }
}

