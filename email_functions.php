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

function send_password_reset($name, $email, $reset_token)
{
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;
        $mail->Username = "mirasol0522@gmail.com";
        $mail->Password = "hctu znoi cjou enrh";
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('feurooseveltcape@gmail.com', 'FEU ROOSEVELT CAPE');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Password Reset Request - FEU Roosevelt CAPE";

        $email_template = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa;'>
                <div style='background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <h1 style='color: #1a472a; margin: 0;'>FEU Roosevelt CAPE</h1>
                        <p style='color: #666; margin: 5px 0 0 0;'>Career Alignment & Placement Enhancement</p>
                    </div>
                    
                    <h2 style='color: #333; border-bottom: 2px solid #1a472a; padding-bottom: 10px;'>Password Reset Request</h2>
                    
                    <p style='color: #555; line-height: 1.6; font-size: 16px;'>Hello {$name},</p>
                    
                    <p style='color: #555; line-height: 1.6; font-size: 16px;'>
                        We received a request to reset your password for your FEU Roosevelt CAPE account. If you made this request, click the button below to reset your password.
                    </p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='http://localhost/feu-cape_career-alignment-system/reset-password.php?token={$reset_token}' 
                           style='background: #dc3545; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>
                            Reset Password
                        </a>
                    </div>
                    
                    <div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; padding: 15px; margin: 20px 0;'>
                        <p style='color: #856404; margin: 0; font-size: 14px;'>
                            <strong>Security Notice:</strong> This link will expire in 1 hour for your security. If you didn't request this password reset, please ignore this email and your password will remain unchanged.
                        </p>
                    </div>
                    
                    <p style='color: #777; font-size: 14px; line-height: 1.6;'>
                        If the button above doesn't work, copy and paste this link into your browser:<br>
                        <a href='http://localhost/feu-cape_career-alignment-system/reset-password.php?token={$reset_token}' style='color: #1a472a; word-break: break-all;'>
                            http://localhost/feu-cape_career-alignment-system/reset-password.php?token={$reset_token}
                        </a>
                    </p>
                    
                    <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
                    
                    <p style='color: #999; font-size: 12px; text-align: center; margin: 0;'>
                        This email was sent from FEU Roosevelt CAPE System. If you have any questions, please contact your system administrator.
                    </p>
                </div>
            </div>
        ";

        $mail->Body = $email_template;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Password reset email failed: " . $mail->ErrorInfo);
        return false;
    }
}

function generateResetToken() {
    return bin2hex(random_bytes(32));
}
?>
