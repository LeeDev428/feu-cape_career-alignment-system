<?php
require_once 'config.php';

echo "<h1>🚀 IMMEDIATE QUESTION FIX</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 5px; margin: 10px 0; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='info'>🔍 Checking current database state...</div>";
    
    // Step 1: Find questions without choices
    $stmt = $pdo->query("
        SELECT q.id, q.question_text, q.category
        FROM assessment_questions q 
        LEFT JOIN question_choices c ON q.id = c.question_id AND c.is_active = 1
        WHERE q.is_active = 1 AND c.id IS NULL
    ");
    $questions_without_choices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($questions_without_choices)) {
        echo "<div class='error'>❌ Found " . count($questions_without_choices) . " questions WITHOUT choices:</div>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Question Text</th><th>Category</th></tr>";
        foreach ($questions_without_choices as $q) {
            echo "<tr>";
            echo "<td>" . $q['id'] . "</td>";
            echo "<td>" . htmlspecialchars($q['question_text']) . "</td>";
            echo "<td>" . htmlspecialchars($q['category']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<div class='info'>🔧 Adding standard Likert scale choices to these questions...</div>";
        
        $default_choices = [
            ['text' => 'Strongly Agree', 'value' => 5],
            ['text' => 'Agree', 'value' => 4],
            ['text' => 'Neutral', 'value' => 3],
            ['text' => 'Disagree', 'value' => 2],
            ['text' => 'Strongly Disagree', 'value' => 1]
        ];
        
        foreach ($questions_without_choices as $q) {
            echo "<p>Adding choices to: " . htmlspecialchars($q['question_text']) . "</p>";
            $stmt = $pdo->prepare("INSERT INTO question_choices (question_id, choice_text, choice_value, is_active) VALUES (?, ?, ?, 1)");
            foreach ($default_choices as $choice) {
                $stmt->execute([$q['id'], $choice['text'], $choice['value']]);
            }
        }
        echo "<div class='success'>✅ Added choices to " . count($questions_without_choices) . " questions!</div>";
    } else {
        echo "<div class='success'>✅ All active questions already have choices!</div>";
    }
    
    // Step 2: Remove duplicates
    echo "<div class='info'>🔍 Checking for duplicate questions...</div>";
    
    $stmt = $pdo->query("
        SELECT question_text, GROUP_CONCAT(id ORDER BY id) as ids, COUNT(*) as count
        FROM assessment_questions 
        WHERE is_active = 1 
        GROUP BY question_text 
        HAVING count > 1
    ");
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($duplicates)) {
        echo "<div class='error'>❌ Found duplicate questions:</div>";
        foreach ($duplicates as $dup) {
            $ids = explode(',', $dup['ids']);
            $keep_id = array_shift($ids);
            
            echo "<p>\"" . htmlspecialchars($dup['question_text']) . "\" - Keeping ID $keep_id, removing: " . implode(', ', $ids) . "</p>";
            
            foreach ($ids as $id) {
                $stmt = $pdo->prepare("UPDATE assessment_questions SET is_active = 0 WHERE id = ?");
                $stmt->execute([$id]);
            }
        }
        echo "<div class='success'>✅ Removed " . count($duplicates) . " duplicate questions!</div>";
    } else {
        echo "<div class='success'>✅ No duplicate questions found!</div>";
    }
    
    // Step 3: Check final result
    echo "<div class='info'>📊 Final check - Questions that will appear in assessment:</div>";
    
    $stmt = $pdo->query("
        SELECT q.id, q.question_text, q.category, COUNT(c.id) as choice_count
        FROM assessment_questions q
        LEFT JOIN question_choices c ON q.id = c.question_id AND c.is_active = 1
        WHERE q.is_active = 1
        GROUP BY q.id
        HAVING choice_count > 0
        ORDER BY q.id ASC
    ");
    $final_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Question Text</th><th>Category</th><th>Choices</th></tr>";
    foreach ($final_questions as $q) {
        echo "<tr>";
        echo "<td>" . $q['id'] . "</td>";
        echo "<td>" . htmlspecialchars($q['question_text']) . "</td>";
        echo "<td>" . htmlspecialchars($q['category']) . "</td>";
        echo "<td>" . $q['choice_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div class='success'>🎉 SUCCESS! " . count($final_questions) . " questions will now appear in your assessment!</div>";
    
    // Check specifically for the "how much is your age?" question
    $stmt = $pdo->prepare("
        SELECT q.id, q.question_text, COUNT(c.id) as choice_count
        FROM assessment_questions q
        LEFT JOIN question_choices c ON q.id = c.question_id AND c.is_active = 1
        WHERE q.question_text LIKE '%age%' AND q.is_active = 1
        GROUP BY q.id
    ");
    $stmt->execute();
    $age_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($age_questions)) {
        echo "<div class='info'>🎯 Found your 'age' question(s):</div>";
        foreach ($age_questions as $q) {
            echo "<p>ID {$q['id']}: \"" . htmlspecialchars($q['question_text']) . "\" - Choices: {$q['choice_count']}</p>";
        }
    }
    
} catch (PDOException $e) {
    echo "<div class='error'>Database error: " . $e->getMessage() . "</div>";
}

echo "<br><br>";
echo "<a href='assessment.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-size: 18px;'>🚀 TEST ASSESSMENT NOW</a>";
echo " ";
echo "<a href='comprehensive_debug.php' style='background: #007bff; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-size: 18px;'>🔍 View Detailed Debug</a>";

?>
