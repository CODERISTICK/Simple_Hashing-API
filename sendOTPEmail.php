<?php
// C:\wamp64\www\flutter_api\sendOTPEmail.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/phpmailer/PHPMailer.php';
require __DIR__ . '/phpmailer/SMTP.php';
require __DIR__ . '/phpmailer/Exception.php';

function sendOTPEmail(string $email, string $name, string $otp): bool
{
    $mail = new PHPMailer(true);
    try {
        // SMTP config (Gmail app password recommended)
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'azuelorhoderickjr@gmail.com';          // TODO: replace
        $mail->Password = 'udks okxx gstw obfx';       // TODO: 16-char app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('azuelorhoderickjr@gmail.com', 'Simple Hashing');
        $mail->addAddress($email, $name);

        $mail->isHTML(false);
        $mail->Subject = 'Your Email Verification Code';
        $mail->Body  = "Hello $name,\n\nYour OTP verification code is: $otp\n"
                     . "This code expires in 10 minutes.\n\nIf you didn't create this account, ignore this email.\n\nThanks!";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mail error: ' . $mail->ErrorInfo);
        return false;
    }
}