<?php
require_once 'config.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Creating assessment tables...\n\n";
    
    // Disable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Drop existing tables if they exist
    $pdo->exec("DROP TABLE IF EXISTS assessment_responses");
    $pdo->exec("DROP TABLE IF EXISTS question_choices");
    $pdo->exec("DROP TABLE IF EXISTS assessment_questions");
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Create assessment_questions table
    $pdo->exec("
        CREATE TABLE assessment_questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            question_text TEXT NOT NULL,
            question_type ENUM('multiple_choice', 'rating', 'text') DEFAULT 'multiple_choice',
            category VARCHAR(100) NULL,
            is_active BOOLEAN DEFAULT TRUE,
            correct_choice_id INT NULL,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    echo "✅ Created assessment_questions table\n";
    
    // Create question_choices table
    $pdo->exec("
        CREATE TABLE question_choices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            question_id INT NOT NULL,
            choice_text TEXT NOT NULL,
            choice_value INT DEFAULT 1,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE
        )
    ");
    echo "✅ Created question_choices table\n";
    
    // Create assessment_responses table
    $pdo->exec("
        CREATE TABLE assessment_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            question_id INT NOT NULL,
            choice_id INT NULL,
            response_text TEXT NULL,
            response_value INT NULL,
            assessment_session_id VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE,
            FOREIGN KEY (choice_id) REFERENCES question_choices(id) ON DELETE SET NULL
        )
    ");
    echo "✅ Created assessment_responses table\n";
    
    // Add foreign key constraint for correct_choice_id
    $pdo->exec("
        ALTER TABLE assessment_questions 
        ADD CONSTRAINT fk_correct_choice 
        FOREIGN KEY (correct_choice_id) REFERENCES question_choices(id) ON DELETE SET NULL
    ");
    echo "✅ Added foreign key constraint\n";
    
    // Create indexes
    $indexes = [
        "CREATE INDEX idx_questions_active ON assessment_questions(is_active)",
        "CREATE INDEX idx_questions_category ON assessment_questions(category)",
        "CREATE INDEX idx_choices_question ON question_choices(question_id)",
        "CREATE INDEX idx_choices_active ON question_choices(is_active)",
        "CREATE INDEX idx_responses_user ON assessment_responses(user_id)",
        "CREATE INDEX idx_responses_session ON assessment_responses(assessment_session_id)",
        "CREATE INDEX idx_responses_question ON assessment_responses(question_id)"
    ];
    
    foreach ($indexes as $index) {
        $pdo->exec($index);
    }
    echo "✅ Created indexes\n";
    
    echo "\n🎉 All assessment tables created successfully!\n";
    echo "You can now use the admin panel to create questions.\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
