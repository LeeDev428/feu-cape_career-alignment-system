<?php
require_once '../config.php';

echo "<h2>Assessment Questions Table Structure</h2>\n";

try {
    // Check if correct_choice_id column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment_questions");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1'>\n";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>\n";
    
    $correct_choice_id_exists = false;
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Extra']) . "</td>";
        echo "</tr>\n";
        
        if ($column['Field'] === 'correct_choice_id') {
            $correct_choice_id_exists = true;
        }
    }
    echo "</table>\n";
    
    echo "<br><strong>Correct Choice ID column exists: " . ($correct_choice_id_exists ? "YES" : "NO") . "</strong><br>\n";
    
    if (!$correct_choice_id_exists) {
        echo "<br><h3>Adding correct_choice_id column...</h3>\n";
        $pdo->exec("ALTER TABLE assessment_questions ADD COLUMN correct_choice_id INT NULL");
        echo "Column added successfully!<br>\n";
        
        // Add foreign key constraint
        try {
            $pdo->exec("ALTER TABLE assessment_questions ADD CONSTRAINT fk_correct_choice 
                       FOREIGN KEY (correct_choice_id) REFERENCES question_choices(choice_id) 
                       ON DELETE SET NULL");
            echo "Foreign key constraint added successfully!<br>\n";
        } catch (PDOException $e) {
            echo "Note: Could not add foreign key constraint (this is okay): " . $e->getMessage() . "<br>\n";
        }
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
