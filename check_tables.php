<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Checking existing tables:\n";
    $result = $pdo->query("SHOW TABLES");
    while ($row = $result->fetch()) {
        echo "- " . $row[0] . "\n";
    }

    echo "\nChecking if course recommendation tables exist:\n";
    
    $tables_to_check = ['courses', 'skills', 'course_skills', 'skill_categories'];
    
    foreach ($tables_to_check as $table) {
        try {
            $result = $pdo->query("DESCRIBE $table");
            echo "✓ Table '$table' exists\n";
        } catch (PDOException $e) {
            echo "✗ Table '$table' missing\n";
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
