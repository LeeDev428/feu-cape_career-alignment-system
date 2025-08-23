<?php
require_once 'config.php';
require_once 'email_functions.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error_message = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        try {
            // Connect to database
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Check if email exists in database
            $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE email = ? AND email_verified_at IS NOT NULL");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $full_name = $user['first_name'] . ' ' . $user['last_name'];
                
                // Generate reset token
                $reset_token = generateResetToken();
                $expires = gmdate('Y-m-d H:i:s', time() + 3600); // UTC time + 1 hour
                
                // Save token to database
                $update_stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE email = ?");
                
                if ($update_stmt->execute([$reset_token, $expires, $email])) {
                    // Send reset email
                    if (send_password_reset($full_name, $email, $reset_token)) {
                        $success_message = "Password reset instructions have been sent to your email address. Please check your inbox.";
                    } else {
                        $error_message = "Failed to send reset email. Please try again later.";
                    }
                } else {
                    $error_message = "Database error. Please try again later.";
                }
            } else {
                // For security reasons, don't reveal if email doesn't exist
                $success_message = "If an account with that email exists, password reset instructions have been sent.";
            }
        } catch (PDOException $e) {
            error_log("Database error in forgot_password.php: " . $e->getMessage());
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
    <title>Forgot Password - FEU Roosevelt CAPE</title>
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

        .forgot-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .forgot-card {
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

        .form-floating label {
            color: #666;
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
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-card">
            <div class="logo-section">
                <img src="assets/images/feu.png" alt="FEU Roosevelt Logo">
                <h2>FEU Roosevelt</h2>
                <p>Career Alignment & Placement Enhancement</p>
            </div>

            <div class="form-section">
                <h3><i class="fas fa-key me-2"></i>Forgot Password</h3>
                <p>Enter your email address and we'll send you instructions to reset your password.</p>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" 
                                   class="form-control" 
                                   name="email" 
                                   placeholder="Enter your email address"
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                   required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-reset w-100">
                        <i class="fas fa-paper-plane me-2"></i>
                        Send Reset Instructions
                    </button>
                </form>

                <div class="back-link">
                    <a href="index.php">
                        <i class="fas fa-arrow-left me-1"></i>
                        Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
