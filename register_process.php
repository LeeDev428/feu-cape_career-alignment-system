<?php
require_once 'config.php';
require_once 'email_functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $student_id = trim($_POST['student_id']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $_SESSION['error'] = "Please fill in all required fields.";
        header('Location: register.php');
        exit();
    }
    
    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match.";
        header('Location: register.php');
        exit();
    }
    
    if (strlen($password) < 6) {
        $_SESSION['error'] = "Password must be at least 6 characters long.";
        header('Location: register.php');
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Please enter a valid email address.";
        header('Location: register.php');
        exit();
    }
    
    try {
        // Connect to database
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = "Email address is already registered.";
            header('Location: register.php');
            exit();
        }
        
        // Check if student ID already exists (if provided)
        if (!empty($student_id)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ?");
            $stmt->execute([$student_id]);
            if ($stmt->rowCount() > 0) {
                $_SESSION['error'] = "Student ID is already registered.";
                header('Location: register.php');
                exit();
            }
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate verification token
        $verify_token = generateVerifyToken();
        
        // Insert new user with verification token
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, student_id, password, verify_token) VALUES (?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$first_name, $last_name, $email, empty($student_id) ? null : $student_id, $hashed_password, $verify_token])) {
            // Send verification email
            $full_name = $first_name . ' ' . $last_name;
            if (sendemail_verify($full_name, $email, $verify_token)) {
                $_SESSION['success'] = "Registration successful! Please check your email to verify your account before logging in.";
                header('Location: index.php');
                exit();
            } else {
                $_SESSION['error'] = "Registration successful, but failed to send verification email. Please contact support.";
                header('Location: register.php');
                exit();
            }
        } else {
            $_SESSION['error'] = "Registration failed. Please try again.";
            header('Location: register.php');
            exit();
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header('Location: register.php');
        exit();
    }
} else {
    header('Location: register.php');
    exit();
}
?>
