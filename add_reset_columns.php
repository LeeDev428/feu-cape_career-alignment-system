<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Add password reset columns if they don't exist
    $columns_to_add = [
        'reset_token' => "ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL",
        'reset_token_expires' => "ALTER TABLE users ADD COLUMN reset_token_expires DATETIME NULL"
    ];
    
    foreach ($columns_to_add as $column => $sql) {
        $result = $pdo->query("SHOW COLUMNS FROM users LIKE '$column'");
        if ($result->rowCount() == 0) {
            $pdo->exec($sql);
            echo "Added column: $column\n";
        } else {
            echo "Column already exists: $column\n";
        }
    }
    
    echo "Password reset columns setup completed!\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
