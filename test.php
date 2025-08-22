<!DOCTYPE html>
<html>
<head>
    <title>Navigation Test</title>
</head>
<body>
    <h1>Navigation Test Page</h1>
    <p>If you can see this page, navigation is working!</p>
    
    <h2>Test Links:</h2>
    <ul>
        <li><a href="index.php">Go to Index</a></li>
        <li><a href="register.php">Go to Register</a></li>
        <li><a href="dashboard.php">Go to Dashboard</a></li>
    </ul>
    
    <h2>Current Session Info:</h2>
    <?php
    session_start();
    echo "<pre>";
    echo "Session data: ";
    print_r($_SESSION);
    echo "</pre>";
    ?>
</body>
</html>
