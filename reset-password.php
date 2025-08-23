<?php
require_once 'config.php';

$success_message = '';
$error_message = '';
$valid_token = false;
$token = '';
$user = null;
$pdo = null;

// Initialize database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection error in reset-password.php: " . $e->getMessage());
    $error_message = "A database error occurred. Please try again later.";
}

// Check if token is provided
if (isset($_GET['token']) && $pdo) {
    $token = $_GET['token'];
    
    try {
        // Verify token exists and hasn't expired
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email FROM users WHERE reset_token = ? AND reset_token_expires > UTC_TIMESTAMP()");
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $valid_token = true;
        } else {
            $error_message = "Invalid or expired reset token. Please request a new password reset.";
        }
    } catch (PDOException $e) {
        error_log("Database error in reset-password.php: " . $e->getMessage());
        $error_message = "A database error occurred. Please try again later.";
    }
} else {
    if (!$pdo) {
        $error_message = "Database connection error. Please try again later.";
    } else {
        $error_message = "No reset token provided.";
    }
}

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $valid_token) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $error_message = "Please fill in all fields.";
    } elseif (strlen($new_password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        try {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password and clear reset token
            $update_stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE reset_token = ?");
            
            if ($update_stmt->execute([$hashed_password, $token])) {
                $success_message = "Your password has been successfully reset. You can now log in with your new password.";
                $valid_token = false; // Hide the form
            } else {
                $error_message = "Database error. Please try again later.";
            }
        } catch (PDOException $e) {
            error_log("Database error in reset-password.php password update: " . $e->getMessage());
            $error_message = "A database error occurred. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - FEU Roosevelt CAPE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --feu-green: #1a472a;
            --feu-gold: #d4af37;
            --feu-light-green: #2d5a3d;
        }

        body {
            background: linear-gradient(135deg, var(--feu-green) 0%, var(--feu-light-green) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .reset-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .reset-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-section img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .logo-section h2 {
            color: var(--feu-green);
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 1.8rem;
        }

        .logo-section p {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }

        .form-section h3 {
            color: var(--feu-green);
            font-weight: 600;
            margin-bottom: 10px;
            text-align: center;
        }

        .form-section p {
            color: #666;
            text-align: center;
            margin-bottom: 25px;
            font-size: 0.9rem;
        }

        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }

        .form-control:focus {
            border-color: var(--feu-green);
            box-shadow: 0 0 0 0.2rem rgba(26, 71, 42, 0.25);
            background: white;
        }

        .btn-reset {
            background: var(--feu-green);
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            color: white;
        }

        .btn-reset:hover {
            background: var(--feu-light-green);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 71, 42, 0.3);
            color: white;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: var(--feu-green);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .back-link a:hover {
            color: var(--feu-light-green);
        }

        .alert {
            border-radius: 12px;
            border: none;
            margin-bottom: 20px;
        }

        .alert-success {
            background: rgba(25, 135, 84, 0.1);
            color: #0f5132;
            border-left: 4px solid #25a865;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .input-group-text {
            background: rgba(26, 71, 42, 0.1);
            border: 2px solid #e9ecef;
            border-right: none;
            color: var(--feu-green);
        }

        .input-group .form-control {
            border-left: none;
        }

        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control {
            border-color: var(--feu-green);
        }

        .password-requirements {
            background: rgba(26, 71, 42, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 0.85rem;
        }

        .password-requirements h6 {
            color: var(--feu-green);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
        }

        .password-requirements li {
            color: #666;
            margin-bottom: 5px;
        }

        .success-section {
            text-align: center;
        }

        .success-icon {
            color: #28a745;
            font-size: 4rem;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <div class="logo-section">
                <img src="assets/images/feu.png" alt="FEU Roosevelt Logo">
                <h2>FEU Roosevelt</h2>
                <p>Career Alignment & Placement Enhancement</p>
            </div>

            <?php if (!empty($success_message)): ?>
                <div class="success-section">
                    <div class="success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                    </div>
                    <div class="back-link">
                        <a href="index.php">
                            <i class="fas fa-arrow-left me-1"></i>
                            Return to Login
                        </a>
                    </div>
                </div>

            <?php elseif ($valid_token): ?>
                <div class="form-section">
                    <h3><i class="fas fa-lock me-2"></i>Reset Password</h3>
                    <p>Enter your new password below.</p>

                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>

                    <div class="password-requirements">
                        <h6><i class="fas fa-info-circle me-2"></i>Password Requirements</h6>
                        <ul>
                            <li>At least 8 characters long</li>
                            <li>Must match confirmation password</li>
                        </ul>
                    </div>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" 
                                       class="form-control" 
                                       name="new_password" 
                                       placeholder="New Password"
                                       required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" 
                                       class="form-control" 
                                       name="confirm_password" 
                                       placeholder="Confirm New Password"
                                       required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-reset w-100">
                            <i class="fas fa-save me-2"></i>
                            Reset Password
                        </button>
                    </form>

                    <div class="back-link">
                        <a href="index.php">
                            <i class="fas fa-arrow-left me-1"></i>
                            Back to Login
                        </a>
                    </div>
                </div>

            <?php else: ?>
                <div class="form-section">
                    <h3><i class="fas fa-exclamation-triangle me-2"></i>Invalid Token</h3>
                    
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $error_message; ?>
                    </div>

                    <div class="back-link">
                        <a href="forgot_password.php">
                            <i class="fas fa-redo me-1"></i>
                            Request New Reset Link
                        </a>
                    </div>
                    
                    <div class="back-link">
                        <a href="index.php">
                            <i class="fas fa-arrow-left me-1"></i>
                            Back to Login
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
