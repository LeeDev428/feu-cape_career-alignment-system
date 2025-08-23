<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validation
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please enter both email and password.";
        header('Location: index.php');
        exit();
    }
    
    try {
        // Connect to database
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Check user credentials and email verification
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, password, is_admin, email_verified_at FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Check if email is verified
            if (is_null($user['email_verified_at'])) {
                $_SESSION['error'] = "Please verify your email address before logging in. Check your inbox for verification link.";
                header('Location: index.php');
                exit();
            }
            
            if (password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['is_admin'] = $user['is_admin'];
                $_SESSION['logged_in'] = true;
                
                // Update last login
                $update_stmt = $pdo->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?");
                $update_stmt->execute([$user['id']]);
                
                // Redirect based on user type
                if ($user['is_admin'] == 1) {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit();
            } else {
                $_SESSION['error'] = "Invalid email or password.";
                header('Location: index.php');
                exit();
            }
        } else {
            $_SESSION['error'] = "Invalid email or password.";
            header('Location: index.php');
            exit();
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error. Please try again.";
        header('Location: index.php');
        exit();
    }
} else {
    header('Location: index.php');
    exit();
}
?>
