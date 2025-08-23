<?php
require_once __DIR__ . '/../config.php';

echo "=== ADMIN ACCESS TEST ===\n";
echo "Session data:\n";

if (isset($_SESSION['logged_in'])) {
    echo "logged_in: " . ($_SESSION['logged_in'] ? 'true' : 'false') . "\n";
} else {
    echo "logged_in: not set\n";
}

if (isset($_SESSION['is_admin'])) {
    echo "is_admin: " . ($_SESSION['is_admin'] ? 'true' : 'false') . " (type: " . gettype($_SESSION['is_admin']) . ")\n";
} else {
    echo "is_admin: not set\n";
}

if (isset($_SESSION['user_id'])) {
    echo "user_id: " . $_SESSION['user_id'] . "\n";
} else {
    echo "user_id: not set\n";
}

if (isset($_SESSION['user_name'])) {
    echo "user_name: " . $_SESSION['user_name'] . "\n";
} else {
    echo "user_name: not set\n";
}

echo "\nAdmin access check:\n";

// Simulate the admin check from courses.php
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    echo "❌ Admin access DENIED - would redirect to ../index.php\n";
    echo "Reason:\n";
    if (!isset($_SESSION['logged_in'])) {
        echo "- logged_in not set\n";
    } elseif ($_SESSION['logged_in'] !== true) {
        echo "- logged_in is not true\n";
    }
    
    if (!isset($_SESSION['is_admin'])) {
        echo "- is_admin not set\n";
    } elseif ($_SESSION['is_admin'] !== true) {
        echo "- is_admin is not true (value: " . var_export($_SESSION['is_admin'], true) . ")\n";
    }
} else {
    echo "✅ Admin access GRANTED\n";
}

echo "\n=== ADMIN LOGIN SIMULATION ===\n";
echo "You need to login as admin first. Let me check available admin users:\n";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SELECT id, email, first_name, last_name, is_admin FROM users WHERE is_admin = 1");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($admins)) {
        echo "No admin users found! Creating admin user...\n";
        
        $stmt = $pdo->prepare("INSERT INTO users (email, password, first_name, last_name, is_admin) VALUES (?, ?, ?, ?, ?)");
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt->execute(['admin@feu.edu.ph', $hashed_password, 'Admin', 'User', 1]);
        
        echo "Created admin user: admin@feu.edu.ph / admin123\n";
    } else {
        echo "Available admin users:\n";
        foreach ($admins as $admin) {
            echo "- ID: {$admin['id']}, Email: {$admin['email']}, Name: {$admin['first_name']} {$admin['last_name']}\n";
        }
    }
    
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>
