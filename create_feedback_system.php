<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create feedback table
    $createFeedbackTable = "
        CREATE TABLE IF NOT EXISTS assessment_feedback (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            assessment_session_id VARCHAR(50) NOT NULL,
            rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            feedback_text TEXT,
            suggestions TEXT,
            would_recommend TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_session (user_id, assessment_session_id)
        )
    ";
    
    $pdo->exec($createFeedbackTable);
    echo "Successfully created assessment_feedback table!\n";
    
    // Add retake tracking to users table
    $alterUsers = "
        ALTER TABLE users 
        ADD COLUMN can_retake_assessment TINYINT(1) DEFAULT 0,
        ADD COLUMN last_assessment_date TIMESTAMP NULL DEFAULT NULL,
        ADD COLUMN assessment_retakes INT DEFAULT 0
    ";
    
    try {
        $pdo->exec($alterUsers);
        echo "Successfully added retake tracking columns to users table!\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "Retake tracking columns already exist in users table.\n";
        } else {
            throw $e;
        }
    }
    
    // Show current table structure
    $result = $pdo->query("DESCRIBE assessment_feedback");
    echo "\nFeedback table structure:\n";
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
