<?php
require_once 'config.php';

echo "=== SESSION DEBUG ===\n";
echo "Current session values:\n";

foreach ($_SESSION as $key => $value) {
    echo "$key: " . var_export($value, true) . " (type: " . gettype($value) . ")\n";
}

echo "\n=== ADMIN CHECK TEST ===\n";

// Test the exact condition from courses.php
$condition1 = !isset($_SESSION['logged_in']);
$condition2 = $_SESSION['logged_in'] !== true;
$condition3 = !isset($_SESSION['is_admin']);
$condition4 = $_SESSION['is_admin'] !== true;

echo "!isset(\$_SESSION['logged_in']): " . ($condition1 ? 'TRUE' : 'FALSE') . "\n";
echo "\$_SESSION['logged_in'] !== true: " . ($condition2 ? 'TRUE' : 'FALSE') . "\n";
echo "!isset(\$_SESSION['is_admin']): " . ($condition3 ? 'TRUE' : 'FALSE') . "\n";
echo "\$_SESSION['is_admin'] !== true: " . ($condition4 ? 'TRUE' : 'FALSE') . "\n";

$overall_condition = $condition1 || $condition2 || $condition3 || $condition4;
echo "\nOverall condition (should redirect): " . ($overall_condition ? 'TRUE (REDIRECT)' : 'FALSE (ALLOW ACCESS)') . "\n";

if (isset($_SESSION['is_admin'])) {
    echo "\nActual is_admin value: " . var_export($_SESSION['is_admin'], true) . "\n";
    echo "is_admin == 1: " . ($_SESSION['is_admin'] == 1 ? 'TRUE' : 'FALSE') . "\n";
    echo "is_admin === 1: " . ($_SESSION['is_admin'] === 1 ? 'TRUE' : 'FALSE') . "\n";
    echo "is_admin == true: " . ($_SESSION['is_admin'] == true ? 'TRUE' : 'FALSE') . "\n";
    echo "is_admin === true: " . ($_SESSION['is_admin'] === true ? 'TRUE' : 'FALSE') . "\n";
}
?>
