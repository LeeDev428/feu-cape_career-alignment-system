<?php
require_once 'config.php';

echo "<h2>Setting Up Assessment Tables</h2>\n";

try {
    // Create user_answers table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_answers (
            answer_id INT AUTO_INCREMENT PRIMARY KEY,
            result_id INT NOT NULL,
            question_id INT NOT NULL,
            choice_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_result_id (result_id),
            INDEX idx_question_id (question_id)
        )
    ");
    echo "✅ user_answers table created/verified<br>\n";
    
    // Ensure assessment_results table has the right structure
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS assessment_results (
            result_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            total_score INT NOT NULL DEFAULT 0,
            recommended_career VARCHAR(100),
            assessment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id)
        )
    ");
    echo "✅ assessment_results table created/verified<br>\n";
    
    // Add correct_choice_id column if it doesn't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM assessment_questions LIKE 'correct_choice_id'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE assessment_questions ADD COLUMN correct_choice_id INT NULL");
        echo "✅ correct_choice_id column added to assessment_questions<br>\n";
    } else {
        echo "✅ correct_choice_id column already exists<br>\n";
    }
    
    // Check current data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM assessment_questions");
    $questionCount = $stmt->fetch()['count'];
    echo "<br>📊 <strong>Questions available: $questionCount</strong><br>\n";
    
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM assessment_questions aq 
        WHERE aq.question_id IN (
            SELECT DISTINCT question_id 
            FROM question_choices 
            WHERE choice_text IS NOT NULL AND choice_text != ''
        )
    ");
    $validQuestions = $stmt->fetch()['count'];
    echo "📊 <strong>Questions with valid choices: $validQuestions</strong><br>\n";
    
    if ($validQuestions === 0) {
        echo "<br>⚠️ <strong>Warning:</strong> No questions with valid choices found. Please add questions through the admin panel.<br>\n";
    } else {
        echo "<br>🎉 <strong>Assessment system is ready!</strong><br>\n";
        echo "<a href='assessment.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;'>Go to Assessment</a><br>\n";
    }
    
} catch (PDOException $e) {
    echo "<div style='color: red; background-color: #f8d7da; padding: 10px; border: 1px solid #f5c6cb;'>";
    echo "<strong>❌ Error:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}
?>
