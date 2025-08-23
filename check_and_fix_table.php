<?php
require_once 'config.php';

echo "<h2>Current Assessment Questions Table Structure</h2>\n";

try {
    // Check current table structure
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment_questions");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
    echo "<tr style='background-color: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>\n";
    
    $correct_choice_id_exists = false;
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($column['Extra']) . "</td>";
        echo "</tr>\n";
        
        if ($column['Field'] === 'correct_choice_id') {
            $correct_choice_id_exists = true;
        }
    }
    echo "</table>\n";
    
    echo "<br><strong>Correct Choice ID column exists: " . ($correct_choice_id_exists ? "✅ YES" : "❌ NO") . "</strong><br><br>\n";
    
    if (!$correct_choice_id_exists) {
        echo "<h3>🔧 Adding Missing Column...</h3>\n";
        
        // Add the missing column
        $alterSQL = "ALTER TABLE assessment_questions ADD COLUMN correct_choice_id INT NULL";
        $pdo->exec($alterSQL);
        echo "✅ <strong>Column 'correct_choice_id' added successfully!</strong><br>\n";
        
        // Try to add foreign key constraint (optional, might fail if referential integrity issues)
        try {
            $fkSQL = "ALTER TABLE assessment_questions 
                     ADD CONSTRAINT fk_assessment_correct_choice 
                     FOREIGN KEY (correct_choice_id) REFERENCES question_choices(choice_id) 
                     ON DELETE SET NULL ON UPDATE CASCADE";
            $pdo->exec($fkSQL);
            echo "✅ <strong>Foreign key constraint added successfully!</strong><br>\n";
        } catch (PDOException $e) {
            echo "⚠️ <strong>Note:</strong> Could not add foreign key constraint (this is okay for now): " . htmlspecialchars($e->getMessage()) . "<br>\n";
        }
        
        echo "<br><h3>📋 Manual SQL Commands (if needed):</h3>\n";
        echo "<div style='background-color: #f8f9fa; padding: 10px; border: 1px solid #ddd; font-family: monospace;'>";
        echo "-- Add the missing column:<br>";
        echo "ALTER TABLE assessment_questions ADD COLUMN correct_choice_id INT NULL;<br><br>";
        echo "-- Add foreign key constraint (optional):<br>";
        echo "ALTER TABLE assessment_questions<br>";
        echo "&nbsp;&nbsp;ADD CONSTRAINT fk_assessment_correct_choice<br>";
        echo "&nbsp;&nbsp;FOREIGN KEY (correct_choice_id) REFERENCES question_choices(choice_id)<br>";
        echo "&nbsp;&nbsp;ON DELETE SET NULL ON UPDATE CASCADE;";
        echo "</div>";
        
        echo "<br><h3>🔄 Updated Table Structure:</h3>\n";
        
        // Show updated structure
        $stmt = $pdo->query("SHOW COLUMNS FROM assessment_questions");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
        echo "<tr style='background-color: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>\n";
        
        foreach ($columns as $column) {
            $highlight = ($column['Field'] === 'correct_choice_id') ? " style='background-color: #d4edda;'" : "";
            echo "<tr$highlight>";
            echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($column['Extra']) . "</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
        
    } else {
        echo "<h3>✅ Column already exists - no action needed!</h3>\n";
    }
    
} catch (PDOException $e) {
    echo "<div style='color: red; background-color: #f8d7da; padding: 10px; border: 1px solid #f5c6cb;'>";
    echo "<strong>❌ Error:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}
?>
