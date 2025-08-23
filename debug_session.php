<?php
session_start();

echo "<h2>Session Debug Information</h2>\n";
echo "<style>body { font-family: Arial, sans-serif; margin: 20px; }</style>\n";

echo "<h3>Current Session Data:</h3>\n";
echo "<pre>\n";
print_r($_SESSION);
echo "</pre>\n";

echo "<h3>Session Status:</h3>\n";
echo "Session ID: " . session_id() . "<br>\n";
echo "Session Status: " . session_status() . "<br>\n";

echo "<h3>Checks:</h3>\n";
echo "isset(\$_SESSION['user_id']): " . (isset($_SESSION['user_id']) ? "✅ YES" : "❌ NO") . "<br>\n";
echo "isset(\$_SESSION['role']): " . (isset($_SESSION['role']) ? "✅ YES" : "❌ NO") . "<br>\n";

if (isset($_SESSION['role'])) {
    echo "\$_SESSION['role'] value: '" . $_SESSION['role'] . "'<br>\n";
    echo "Role is 'student': " . ($_SESSION['role'] === 'student' ? "✅ YES" : "❌ NO") . "<br>\n";
}

echo "<br><h3>Quick Fix Links:</h3>\n";
echo "<a href='login.php' style='background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>Go to Login</a><br><br>\n";
echo "<a href='assessment.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin: 5px;'>Try Assessment Again</a><br><br>\n";

// Check if login.php exists
if (file_exists('login.php')) {
    echo "✅ login.php file exists<br>\n";
} else {
    echo "❌ login.php file missing<br>\n";
}

// Check if we're in the right directory
echo "<br><h3>File System Check:</h3>\n";
echo "Current directory: " . __DIR__ . "<br>\n";
echo "Files in current directory:<br>\n";
$files = scandir('.');
foreach ($files as $file) {
    if ($file !== '.' && $file !== '..' && !is_dir($file)) {
        echo "- $file<br>\n";
    }
}
?>
