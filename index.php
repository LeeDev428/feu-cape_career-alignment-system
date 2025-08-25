<?php
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FEU Roosevelt CAPE - Career Alignment and Pathway Evaluation</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Crimson+Text:wght@400;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Crimson+Text:wght@400;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap');
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Dellarobia BT', 'Playfair Display', serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* Header */
        .header {
            background: rgba(0, 0, 0, 0.9);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            color: #4CAF50;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo img {
            width: 40px;
            height: 40px;
            margin-right: 10px;
            border-radius: 50%;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            z-index: 1000;
            position: relative;
        }

        .nav-links a {
            color: #4CAF50;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
        }

        .nav-links a:hover {
            color: #66BB6A;
            background: rgba(76, 175, 80, 0.1);
        }

        /* Main Container */
        .container {
            display: flex;
            max-width: 1400px;
            margin: 2rem auto;
            gap: 2rem;
            padding: 0 2rem;
        }

        /* Left Content */
        .content-section {
            flex: 1;
            background: white;
            border-radius: 15px;
            padding: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .welcome-title {
            color: #4CAF50;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .cape-logo {
            text-align: center;
            margin: 2rem 0;
        }

        .cape-logo img {
            width: 60px;
            height: 60px;
            margin-right: 15px;
            border-radius: 50%;
        }

        .cape-logo span {
            color: #4CAF50;
            font-size: 1.2rem;
            font-weight: bold;
        }

        .subtitle {
            color: #4CAF50;
            font-size: 1.3rem;
            text-align: center;
            margin-bottom: 2rem;
        }

        .access-text {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }

        .features-list {
            list-style: none;
            margin-bottom: 3rem;
        }

        .features-list li {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            color: #555;
            font-size: 1.1rem;
        }

        .features-list i {
            color: #4CAF50;
            margin-right: 15px;
            font-size: 1.2rem;
            width: 25px;
        }

        /* Announcements */
        .announcements {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .announcements h3 {
            color: #4CAF50;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .announcements h3 i {
            margin-right: 10px;
        }

        .announcement-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #FFC107;
            margin-bottom: 1rem;
        }

        .announcement-item:last-child {
            margin-bottom: 0;
        }

        /* Login Form */
        .login-section {
            width: 400px;
            background: #FFC107;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            height: fit-content;
        }

        .login-notice {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .login-title {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 2rem;
            color: #333;
            font-weight: bold;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group input {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .form-group input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.3);
        }

        .password-group {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }

        .submit-btn {
            width: 100%;
            background: #333;
            color: #4CAF50;
            border: none;
            padding: 15px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: 1.5rem;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            background: #222;
            transform: translateY(-2px);
        }

        .form-links {
            text-align: center;
        }

        .form-links a {
            display: block;
            color: #333;
            text-decoration: none;
            margin-bottom: 0.5rem;
            font-weight: 500;
            transition: color 0.3s;
        }

        .form-links a:hover {
            color: #555;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .login-section {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <img src="assets/images/feu.png" alt="FEU Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block'">
            <i class="fas fa-graduation-cap" style="display:none; margin-right: 10px; background: #4CAF50; color: white; padding: 8px; border-radius: 50%; font-size: 1.2rem;"></i>
            FEU ROOSEVELT CAPE
        </div>
        <nav class="nav-links">
            <a href="./index.php" onclick="console.log('Home clicked')">HOME</a>
            <a href="./register.php" onclick="console.log('Register clicked')">REGISTER</a>
            <a href="./index.php" onclick="console.log('Login clicked')">LOGIN</a>
        </nav>
    </header>

    <div class="container">
        <div class="content-section">
            <h1 class="welcome-title">Welcome to FEU Roosevelt CAPE</h1>
            
            <div class="cape-logo">
                <img src="assets/images/feu.png" alt="FEU Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block'">
                <i class="fas fa-graduation-cap" style="display:none; background: #4CAF50; color: white; padding: 15px; border-radius: 50%; font-size: 2rem; margin-right: 10px;"></i>
                <span>FEU ROOSEVELT CAPE</span>
            </div>

            <h2 class="subtitle">Career Alignment and Pathway Evaluation (CAPE)</h2>

            <p class="access-text">Access your student portal to:</p>

            <ul class="features-list">
                <li><i class="fas fa-clipboard-check"></i> Take a personalized career assessment</li>
                <li><i class="fas fa-graduation-cap"></i> Get program recommendations based on your interests and strengths</li>
                <li><i class="fas fa-chart-line"></i> Track your assessment results and progress</li>
                <li><i class="fas fa-comments"></i> Submit feedback through your guidance counselor</li>
                <li><i class="fas fa-user-cog"></i> Manage your account and saved results</li>
            </ul>

            <div class="announcements">
                <h3><i class="fas fa-bullhorn"></i> Announcements</h3>
                <div class="announcement-item">
                    Enrollment for SY 2025-2026 is now open. Please check the academic calendar for important dates.
                </div>
            </div>
        </div>

        <div class="login-section">
            <div class="login-notice">
                Please Login to Access User Dashboard!
            </div>
            
            <h2 class="login-title">LOGIN FORM</h2>

            <?php
            if (isset($_SESSION['error'])) {
                echo '<div class="error-message">' . $_SESSION['error'] . '</div>';
                unset($_SESSION['error']);
            }
            if (isset($_SESSION['success'])) {
                echo '<div class="success-message">' . $_SESSION['success'] . '</div>';
                unset($_SESSION['success']);
            }
            ?>

            <form action="login_process.php" method="POST">
                <div class="form-group">
                    <input type="email" name="email" placeholder="EMAIL" required>
                </div>
                
                <div class="form-group">
                    <div class="password-group">
                        <input type="password" name="password" id="password" placeholder="PASSWORD" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword()"></i>
                    </div>
                </div>

                <button type="submit" class="submit-btn">SUBMIT</button>
            </form>

            <div class="form-links">
                <a href="./register.php" onclick="console.log('Create account clicked')">CREATE AN ACCOUNT? CLICK HERE</a>
                <a href="./forgot_password.php" onclick="console.log('Forgot password clicked')">FORGOT PASSWORD? CLICK HERE</a>
                
                <!-- Debug button -->
                <button onclick="testNavigation()" style="margin-top: 10px; padding: 5px 10px; background: #4CAF50; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Test Register Navigation
                </button>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Debug navigation clicks
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-links a, .form-links a');
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    console.log('Link clicked:', this.href);
                    console.log('Current URL:', window.location.href);
                    // Allow default navigation
                });
            });
        });

        // Test function for manual debugging
        function testNavigation() {
            console.log('Current location:', window.location.href);
            window.location.href = './register.php';
        }
    </script>
</body>
</html>
