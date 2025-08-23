<?php
session_start();

echo "<h2>Assessment Access Test</h2>\n";
echo "<style>body { font-family: Arial, sans-serif; margin: 20px; }</style>\n";

echo "<h3>Current Session Data:</h3>\n";
echo "<pre>\n";
print_r($_SESSION);
echo "</pre>\n";

echo "<h3>Assessment Access Check:</h3>\n";

if (!isset($_SESSION['user_id'])) {
    echo "❌ <strong>Not logged in</strong> - Need to login first<br>\n";
    echo "<a href='index.php' style='background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Go to Login</a><br><br>\n";
} else {
    echo "✅ <strong>User logged in</strong> - User ID: " . $_SESSION['user_id'] . "<br>\n";
    
    $is_admin = isset($_SESSION['is_admin']) ? (int)$_SESSION['is_admin'] : 1;
    
    if ($is_admin === 1) {
        echo "❌ <strong>Admin user detected</strong> - Assessment is for students only<br>\n";
        echo "Current is_admin value: " . $is_admin . "<br>\n";
        echo "<a href='admin/dashboard.php' style='background: #dc3545; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Go to Admin Dashboard</a><br><br>\n";
    } else {
        echo "✅ <strong>Student user detected</strong> - Can access assessment<br>\n";
        echo "Current is_admin value: " . $is_admin . "<br>\n";
        echo "<a href='assessment.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Go to Assessment</a><br><br>\n";
    }
}

echo "<h3>Quick Links:</h3>\n";
echo "<a href='dashboard.php' style='background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>Student Dashboard</a><br><br>\n";
echo "<a href='logout.php' style='background: #6c757d; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>Logout</a><br><br>\n";
?>
