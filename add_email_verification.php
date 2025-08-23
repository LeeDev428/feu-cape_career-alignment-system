<?php
require_once 'config.php';

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Add email verification columns to users table
    $alterTable = "
        ALTER TABLE users 
        ADD COLUMN email_verified_at TIMESTAMP NULL DEFAULT NULL,
        ADD COLUMN verify_token VARCHAR(191) NULL DEFAULT NULL
    ";
    
    $pdo->exec($alterTable);
    echo "Successfully added email verification columns to users table!\n";
    
    // Show current table structure
    $result = $pdo->query("DESCRIBE users");
    echo "\nUpdated users table structure:\n";
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
