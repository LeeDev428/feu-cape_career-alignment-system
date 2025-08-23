<?php
require_once 'config.php';

echo "<h2>Simple Fix - Add Column Without Foreign Key</h2>\n";

try {
    // Check if correct_choice_id column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment_questions LIKE 'correct_choice_id'");
    $column_exists = $stmt->fetch();
    
    if (!$column_exists) {
        echo "Adding correct_choice_id column...<br>\n";
        
        // Add the column without foreign key constraint
        $pdo->exec("ALTER TABLE assessment_questions ADD COLUMN correct_choice_id INT NULL");
        
        echo "✅ <strong>SUCCESS!</strong> Column 'correct_choice_id' added successfully!<br>\n";
        echo "✅ No foreign key constraint was added to avoid conflicts.<br>\n";
        echo "✅ Your questions.php page should now work properly.<br>\n";
    } else {
        echo "✅ Column 'correct_choice_id' already exists!<br>\n";
    }
    
    // Show final table structure
    echo "<br><h3>Current Assessment Questions Table Structure:</h3>\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment_questions");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
    echo "<tr style='background-color: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>\n";
    
    foreach ($columns as $column) {
        $highlight = ($column['Field'] === 'correct_choice_id') ? " style='background-color: #d4edda;'" : "";
        echo "<tr$highlight>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    echo "<br><h3>🎉 Ready to Test!</h3>\n";
    echo "You can now go back to <a href='admin/questions.php' target='_blank'>questions.php</a> and it should work without errors.<br>\n";
    
} catch (PDOException $e) {
    echo "<div style='color: red; background-color: #f8d7da; padding: 10px; border: 1px solid #f5c6cb;'>";
    echo "<strong>❌ Error:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}
?>
