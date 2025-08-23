<?php
require_once 'vendor/autoload.php';
require_once 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function sendemail_verify($name, $email, $verify_token)
{
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;
        $mail->Username = "mirasol0522@gmail.com";
        $mail->Password = "hctu znoi cjou enrh"; // Consider using environment variables
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('feurooseveltcape@gmail.com', 'FEU ROOSEVELT CAPE');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Email Verification from FEU Roosevelt CAPE";

        $email_template = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa;'>
                <div style='background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <h1 style='color: #1a472a; margin: 0;'>FEU Roosevelt CAPE</h1>
                        <p style='color: #666; margin: 5px 0 0 0;'>Career Alignment & Placement Enhancement</p>
                    </div>
                    
                    <h2 style='color: #333; border-bottom: 2px solid #1a472a; padding-bottom: 10px;'>Welcome, {$name}!</h2>
                    
                    <p style='color: #555; line-height: 1.6; font-size: 16px;'>
                        Thank you for registering with FEU Roosevelt CAPE. To complete your registration and access your account, please verify your email address.
                    </p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='http://localhost/feu-cape_career-alignment-system/verify-email.php?token={$verify_token}' 
                           style='background: #1a472a; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>
                            Verify Email Address
                        </a>
                    </div>
                    
                    <p style='color: #777; font-size: 14px; line-height: 1.6;'>
                        If you didn't create an account with us, please ignore this email.
                    </p>
                    
                    <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                    
                    <p style='color: #999; font-size: 12px; text-align: center;'>
                        © 2025 FEU Roosevelt University - Career Alignment & Placement Enhancement System
                    </p>
                </div>
            </div>
        ";

        $mail->Body = $email_template;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email verification failed: " . $mail->ErrorInfo);
        return false;
    }
}

function generateVerifyToken() {
    return bin2hex(random_bytes(32));
}
?>
