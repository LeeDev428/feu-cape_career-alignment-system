<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../index.php');
    exit();
}

echo "Admin courses page test - If you see this, the page is working!<br>";
echo "Session data:<br>";
echo "User ID: " . $_SESSION['user_id'] . "<br>";
echo "User Name: " . $_SESSION['user_name'] . "<br>";
echo "Is Admin: " . ($_SESSION['is_admin'] ? 'Yes' : 'No') . "<br>";

echo "<br>Database connection test:<br>";
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM courses");
    $course_count = $stmt->fetchColumn();
    echo "Courses in database: " . $course_count . "<br>";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM skills");
    $skill_count = $stmt->fetchColumn();
    echo "Skills in database: " . $skill_count . "<br>";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "<br>";
}

echo "<br><a href='courses.php'>Go to Courses Management</a><br>";
echo "<a href='skills.php'>Go to Skills Management</a><br>";
echo "<a href='dashboard.php'>Go to Admin Dashboard</a><br>";
?>
