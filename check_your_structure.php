<?php
require_once 'config.php';

echo "<h2>Your Existing Database Structure</h2>\n";
echo "<style>body { font-family: Arial, sans-serif; margin: 20px; }</style>\n";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Your Tables:</h3>\n";
    foreach ($tables as $table) {
        echo "<h4>Table: $table</h4>\n";
        
        // Show columns
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<ul>\n";
        foreach ($columns as $col) {
            echo "<li><strong>" . $col['Field'] . "</strong> (" . $col['Type'] . ")</li>\n";
        }
        echo "</ul>\n";
        
        // Show sample data
        $stmt = $pdo->query("SELECT * FROM $table LIMIT 3");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($data)) {
            echo "<p><strong>Sample data:</strong></p>\n";
            echo "<pre>" . print_r($data[0], true) . "</pre>\n";
        }
        echo "<hr>\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
