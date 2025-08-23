<?php
require_once 'config.php';

// Create PDO connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$message = '';
$success = false;

if (isset($_GET['token'])) {
    $verify_token = $_GET['token'];
    
    try {
        // Check if token exists and user is not already verified
        $stmt = $pdo->prepare("SELECT id, first_name, email FROM users WHERE verify_token = ? AND email_verified_at IS NULL");
        $stmt->execute([$verify_token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Update user as verified
            $update_stmt = $pdo->prepare("UPDATE users SET email_verified_at = NOW(), verify_token = NULL WHERE id = ?");
            $update_stmt->execute([$user['id']]);
            
            $message = "Email verified successfully! You can now login to your account.";
            $success = true;
        } else {
            $message = "Invalid verification token or email already verified.";
        }
    } catch (PDOException $e) {
        $message = "Verification failed. Please try again.";
    }
} else {
    $message = "No verification token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - FEU Roosevelt CAPE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a472a 0%, #2d5a3d 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .verification-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        .verification-header {
            background: linear-gradient(135deg, #1a472a 0%, #2d5a3d 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .verification-body {
            padding: 40px;
            text-align: center;
        }
        .success-icon {
            color: #28a745;
            font-size: 4rem;
            margin-bottom: 20px;
        }
        .error-icon {
            color: #dc3545;
            font-size: 4rem;
            margin-bottom: 20px;
        }
        .btn-custom {
            background: linear-gradient(135deg, #1a472a 0%, #2d5a3d 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            color: white;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
            transition: transform 0.2s;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            color: white;
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <div class="verification-header">
            <h1><i class="fas fa-graduation-cap"></i> FEU Roosevelt CAPE</h1>
            <p class="mb-0">Career Alignment & Placement Enhancement</p>
        </div>
        
        <div class="verification-body">
            <?php if ($success): ?>
                <i class="fas fa-check-circle success-icon"></i>
                <h3 class="text-success mb-3">Email Verified Successfully!</h3>
                <p class="text-muted mb-4"><?php echo htmlspecialchars($message); ?></p>
                <a href="index.php" class="btn-custom">
                    <i class="fas fa-sign-in-alt me-2"></i>Login to Your Account
                </a>
            <?php else: ?>
                <i class="fas fa-times-circle error-icon"></i>
                <h3 class="text-danger mb-3">Verification Failed</h3>
                <p class="text-muted mb-4"><?php echo htmlspecialchars($message); ?></p>
                <a href="register.php" class="btn-custom">
                    <i class="fas fa-user-plus me-2"></i>Back to Registration
                </a>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
