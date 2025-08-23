<?php
require_once 'config.php';

echo "<h1>Complete Database Structure Analysis</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { border-collapse: collapse; width: 100%; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    .error { color: red; background-color: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; }
    .success { color: green; background-color: #d4edda; padding: 10px; border: 1px solid #c3e6cb; }
    .warning { color: orange; background-color: #fff3cd; padding: 10px; border: 1px solid #ffeaa7; }
    .table-section { margin: 30px 0; border: 2px solid #007bff; padding: 15px; }
</style>\n";

try {
    // Create database connection
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='success'>✅ Successfully connected to database: " . DB_NAME . "</div>\n";
    
    // Get all tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h2>📋 Tables in database '" . DB_NAME . "':</h2>\n";
    echo "<ul>\n";
    foreach ($tables as $table) {
        echo "<li><strong>$table</strong></li>\n";
    }
    echo "</ul>\n";
    
    // Check each table structure
    foreach ($tables as $table) {
        echo "<div class='table-section'>\n";
        echo "<h3>🔍 Table: $table</h3>\n";
        
        // Get table structure
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table>\n";
        echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>\n";
        
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($column['Field']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($column['Extra']) . "</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
        
        // Get row count
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $count = $stmt->fetch()['count'];
            echo "<p><strong>Row count:</strong> $count</p>\n";
        } catch (Exception $e) {
            echo "<p class='error'>Error getting row count: " . $e->getMessage() . "</p>\n";
        }
        
        echo "</div>\n";
    }
    
    // Specific checks for assessment system
    echo "<h2>🎯 Assessment System Table Analysis</h2>\n";
    
    // Check for assessment_questions table
    if (in_array('assessment_questions', $tables)) {
        echo "<div class='success'>✅ assessment_questions table exists</div>\n";
        
        // Check specific columns
        $stmt = $pdo->query("DESCRIBE assessment_questions");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $column_names = array_column($columns, 'Field');
        
        $required_columns = ['question_id', 'question_text'];
        foreach ($required_columns as $req_col) {
            if (in_array($req_col, $column_names)) {
                echo "<div class='success'>✅ Column '$req_col' exists</div>\n";
            } else {
                echo "<div class='error'>❌ Column '$req_col' MISSING</div>\n";
            }
        }
    } else {
        echo "<div class='error'>❌ assessment_questions table MISSING</div>\n";
    }
    
    // Check for question_choices table
    if (in_array('question_choices', $tables)) {
        echo "<div class='success'>✅ question_choices table exists</div>\n";
        
        $stmt = $pdo->query("DESCRIBE question_choices");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $column_names = array_column($columns, 'Field');
        
        $required_columns = ['choice_id', 'question_id', 'choice_text', 'choice_letter'];
        foreach ($required_columns as $req_col) {
            if (in_array($req_col, $column_names)) {
                echo "<div class='success'>✅ Column '$req_col' exists</div>\n";
            } else {
                echo "<div class='error'>❌ Column '$req_col' MISSING</div>\n";
            }
        }
    } else {
        echo "<div class='error'>❌ question_choices table MISSING</div>\n";
    }
    
    // Test the problematic query
    echo "<h2>🧪 Testing Assessment Query</h2>\n";
    try {
        $stmt = $pdo->query("
            SELECT DISTINCT
                aq.question_id,
                aq.question_text,
                aq.correct_choice_id
            FROM assessment_questions aq
            WHERE aq.question_id IN (
                SELECT DISTINCT question_id 
                FROM question_choices 
                WHERE choice_text IS NOT NULL 
                AND choice_text != ''
            )
            ORDER BY aq.question_id
            LIMIT 1
        ");
        $result = $stmt->fetch();
        echo "<div class='success'>✅ Assessment query works!</div>\n";
        if ($result) {
            echo "<p>Sample question found: " . htmlspecialchars($result['question_text']) . "</p>\n";
        } else {
            echo "<div class='warning'>⚠️ Query works but no questions found</div>\n";
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Assessment query failed: " . $e->getMessage() . "</div>\n";
        
        // Try simpler queries to debug
        echo "<h3>🔧 Debug Queries</h3>\n";
        
        try {
            $stmt = $pdo->query("SELECT * FROM assessment_questions LIMIT 1");
            echo "<div class='success'>✅ Basic assessment_questions query works</div>\n";
        } catch (Exception $e) {
            echo "<div class='error'>❌ Basic assessment_questions query failed: " . $e->getMessage() . "</div>\n";
        }
        
        try {
            $stmt = $pdo->query("SELECT * FROM question_choices LIMIT 1");
            echo "<div class='success'>✅ Basic question_choices query works</div>\n";
        } catch (Exception $e) {
            echo "<div class='error'>❌ Basic question_choices query failed: " . $e->getMessage() . "</div>\n";
        }
    }
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ Database connection failed: " . $e->getMessage() . "</div>\n";
}
?>
