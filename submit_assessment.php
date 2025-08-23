<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Generate unique session ID for this assessment
        $assessment_session_id = uniqid('assessment_', true);
        $user_id = $_SESSION['user_id'];
        
        // Process each submitted answer
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'question_') === 0) {
                $question_id = str_replace('question_', '', $key);
                $choice_id = $value;
                
                // Get the choice value
                $stmt = $pdo->prepare("SELECT choice_value FROM question_choices WHERE id = ?");
                $stmt->execute([$choice_id]);
                $choice_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($choice_data) {
                    // Insert response
                    $stmt = $pdo->prepare("
                        INSERT INTO assessment_responses 
                        (user_id, question_id, choice_id, response_value, assessment_session_id, created_at) 
                        VALUES (?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $user_id,
                        $question_id,
                        $choice_id,
                        $choice_data['choice_value'],
                        $assessment_session_id
                    ]);
                }
            }
        }
        
        // If this was a retake, reset the retake permission
        if (isset($_SESSION['is_retaking']) && $_SESSION['is_retaking'] === true) {
            // Reset retake permission for the previous assessment
            $stmt = $pdo->prepare("
                UPDATE assessment_feedback 
                SET retake_assessment = 0 
                WHERE user_id = ? AND retake_assessment = 1
            ");
            $stmt->execute([$user_id]);
            
            // Clear retake flag
            unset($_SESSION['is_retaking']);
        }
        
        // Redirect to results page with session ID
        header('Location: results.php?session=' . urlencode($assessment_session_id));
        exit();
        
    } catch (PDOException $e) {
        $error_message = "Error saving assessment: " . $e->getMessage();
        // Redirect back to assessment with error
        header('Location: assessment.php?error=' . urlencode($error_message));
        exit();
    }
} else {
    // If not POST request, redirect to assessment
    header('Location: assessment.php');
    exit();
}
?>
