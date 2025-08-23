<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Check if user is allowed to take/retake assessment
$is_retake = isset($_GET['retake']) && $_GET['retake'] == 1;

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if user has already taken the assessment and get retake status
    $stmt = $pdo->prepare("
        SELECT ar.assessment_session_id, u.can_retake_assessment, u.assessment_retakes,
               af.retake_assessment, af.retake_approved_date
        FROM assessment_responses ar
        JOIN users u ON u.id = ar.user_id
        LEFT JOIN assessment_feedback af ON af.user_id = ar.user_id AND af.assessment_session_id = ar.assessment_session_id
        WHERE ar.user_id = ? 
        ORDER BY ar.created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $previous_assessment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If user has taken assessment and is not trying to retake
    if ($previous_assessment && !$is_retake) {
        $_SESSION['info'] = "You have already completed the assessment. Submit feedback and request retake if you want to try again.";
        header('Location: results.php?session=' . $previous_assessment['assessment_session_id']);
        exit();
    }
    
    // If user is trying to retake, check permissions
    if ($is_retake && $previous_assessment) {
        // Check if retake is approved (retake_assessment = 1)
        if (!$previous_assessment['retake_assessment'] || $previous_assessment['retake_assessment'] != 1) {
            $_SESSION['error'] = "You need to submit feedback and get admin approval before you can retake the assessment.";
            header('Location: feedback.php?session=' . $previous_assessment['assessment_session_id']);
            exit();
        }
        
        // Don't reset here - reset after assessment completion in submit_assessment.php
        $_SESSION['is_retaking'] = true; // Flag to track retake in progress
    }
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Initialize variables
$questions = [];
$error_message = '';
$success_message = '';

// Get assessment questions
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all active questions with their choices using a cleaner approach
    $stmt = $pdo->prepare("
        SELECT 
            q.id as question_id,
            q.question_text,
            q.category
        FROM assessment_questions q
        WHERE q.is_active = 1
        ORDER BY q.id ASC
    ");
    $stmt->execute();
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get choices for each question separately to avoid duplication issues
    foreach ($questions as &$question) {
        $choice_stmt = $pdo->prepare("
            SELECT id, choice_text, choice_value
            FROM question_choices
            WHERE question_id = ? AND is_active = 1
            ORDER BY id ASC
        ");
        $choice_stmt->execute([$question['question_id']]);
        $question['choices'] = $choice_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($question); // Break reference
    
} catch (PDOException $e) {
    $error_message = "Could not load assessment questions: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_assessment'])) {
    try {
        // Generate unique session ID
        $session_id = 'assessment_' . $_SESSION['user_id'] . '_' . time() . '_' . uniqid();
        
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            INSERT INTO assessment_responses (user_id, question_id, choice_id, response_value, assessment_session_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $responses_saved = 0;
        foreach ($_POST['responses'] as $question_id => $choice_id) {
            if (!empty($choice_id) && is_numeric($choice_id)) {
                // Get choice details and check if it's correct
                $choice_stmt = $pdo->prepare("
                    SELECT qc.choice_value, qc.choice_text, aq.correct_choice_id
                    FROM question_choices qc
                    JOIN assessment_questions aq ON aq.id = qc.question_id
                    WHERE qc.id = ? AND qc.question_id = ?
                ");
                $choice_stmt->execute([$choice_id, $question_id]);
                $choice_result = $choice_stmt->fetch();
                
                if ($choice_result) {
                    // Calculate score based on correctness
                    $response_value = 0; // Default score for wrong answer
                    
                    // If this choice is the correct answer, give full points
                    if ($choice_result['correct_choice_id'] && $choice_result['correct_choice_id'] == $choice_id) {
                        $response_value = 5; // Full points for correct answer
                    } else {
                        // For wrong answers, give 0 points
                        $response_value = 0;
                    }
                    
                    // If no correct answer is set (subjective questions), use choice_value
                    if (!$choice_result['correct_choice_id']) {
                        $response_value = $choice_result['choice_value']; // Use original choice value for subjective questions
                    }
                    
                    $stmt->execute([$_SESSION['user_id'], $question_id, $choice_id, $response_value, $session_id]);
                    $responses_saved++;
                }
            }
        }
        
        if ($responses_saved > 0) {
            // Update user's assessment tracking
            $update_stmt = $pdo->prepare("
                UPDATE users SET 
                last_assessment_date = NOW(), 
                assessment_retakes = assessment_retakes + 1,
                can_retake_assessment = 0
                WHERE id = ?
            ");
            $update_stmt->execute([$_SESSION['user_id']]);
            
            $pdo->commit();
            $_SESSION['success'] = "Assessment completed successfully! You answered {$responses_saved} questions.";
            
            // Redirect to feedback page instead of results
            header('Location: feedback.php?session=' . $session_id);
            exit();
        } else {
            $pdo->rollBack();
            $error_message = "No responses were saved. Please answer at least one question.";
        }
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = "Error saving assessment: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Career Assessment - FEU Roosevelt CAPE</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(10px);
        }

        .logo {
            display: flex;
            align-items: center;
            font-weight: bold;
            font-size: 1.2rem;
            color: #2c3e50;
        }

        .logo img {
            height: 40px;
            margin-right: 15px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info span {
            color: #7f8c8d;
        }

        .back-btn {
            background: #3498db;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: #2980b9;
            color: white;
            transform: translateY(-2px);
        }

        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .assessment-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            text-align: center;
        }

        .assessment-title {
            color: #2c3e50;
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .assessment-description {
            color: #7f8c8d;
            font-size: 1.1rem;
            line-height: 1.6;
            max-width: 600px;
            margin: 0 auto;
        }

        .assessment-form {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .progress-section {
            background: linear-gradient(135deg, #667eea, #764ba2);
            padding: 1.5rem 2rem;
            color: white;
        }

        .progress-bar-container {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            height: 8px;
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .progress-bar-fill {
            background: white;
            height: 100%;
            border-radius: 25px;
            transition: width 0.3s ease;
            width: 0%;
        }

        .progress-text {
            text-align: center;
            font-weight: 500;
        }

        .question-card {
            padding: 2rem;
            border-bottom: 1px solid #ecf0f1;
            transition: all 0.3s;
        }

        .question-card:last-child {
            border-bottom: none;
        }

        .question-card:hover {
            background: #f8f9fa;
        }

        .question-number {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .question-number h4 {
            color: #2c3e50;
            margin: 0;
            font-weight: 600;
        }

        .question-category {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .question-text {
            font-size: 1.2rem;
            color: #34495e;
            margin-bottom: 1.5rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .choices-container {
            display: grid;
            gap: 1rem;
        }

        .choice-option {
            position: relative;
        }

        .choice-input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }

        .choice-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }

        .choice-label:hover {
            background: #e3f2fd;
            border-color: #2196f3;
        }

        .choice-input:checked + .choice-label {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .choice-value {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .choice-input:checked + .choice-label .choice-value {
            background: rgba(255, 255, 255, 0.3);
        }

        .submit-section {
            padding: 2rem;
            text-align: center;
            background: #f8f9fa;
        }

        .submit-btn {
            background: linear-gradient(135deg, #4CAF50, #66BB6A);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 25px;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }

        .submit-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .alert {
            margin-bottom: 2rem;
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .no-questions {
            text-align: center;
            padding: 4rem 2rem;
            color: #7f8c8d;
        }

        .no-questions i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #bdc3c7;
        }

        @media (max-width: 768px) {
            .container {
                margin: 1rem auto;
                padding: 0 1rem;
            }
            
            .assessment-header {
                padding: 1.5rem;
            }
            
            .assessment-title {
                font-size: 2rem;
            }
            
            .question-card {
                padding: 1.5rem;
            }

            .choice-label {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <img src="assets/images/feu.png" alt="FEU Logo" onerror="this.style.display='none'">
            <span>FEU ROOSEVELT CAPE</span>
        </div>
        <div class="user-info">
            <span>Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Student'); ?>!</span>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </header>

    <div class="container">
        <div class="assessment-header">
            <h1 class="assessment-title">Career Assessment</h1>
            <p class="assessment-description">
                Answer the following questions honestly to help us understand your interests, strengths, and career preferences. 
                This assessment will help us provide personalized program recommendations for your academic journey.
            </p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($questions)): ?>
            <div class="assessment-form">
                <div class="no-questions">
                    <i class="fas fa-question-circle"></i>
                    <h3>No Assessment Questions Available</h3>
                    <p>The assessment questions have not been set up yet. Please contact your administrator.</p>
                </div>
            </div>
        <?php else: ?>
            <form method="POST" class="assessment-form" id="assessment-form">
                <div class="progress-section">
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill" id="progress-fill"></div>
                    </div>
                    <div class="progress-text">
                        <span id="answered-count">0</span> of <?php echo count($questions); ?> questions answered
                    </div>
                </div>

                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-card" data-question-id="<?php echo $question['question_id']; ?>">
                        <div class="question-number">
                            <h4>Question <?php echo $index + 1; ?></h4>
                            <?php if (!empty($question['category'])): ?>
                                <span class="question-category"><?php echo htmlspecialchars($question['category']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="question-text">
                            <?php echo htmlspecialchars($question['question_text']); ?>
                        </div>

                        <div class="choices-container">
                            <?php if (!empty($question['choices'])): ?>
                                <?php foreach ($question['choices'] as $choice): ?>
                                    <div class="choice-option">
                                        <input type="radio" 
                                               class="choice-input"
                                               id="q<?php echo $question['question_id']; ?>_c<?php echo $choice['id']; ?>" 
                                               name="responses[<?php echo $question['question_id']; ?>]" 
                                               value="<?php echo $choice['id']; ?>"
                                               onchange="updateProgress()">
                                        <label for="q<?php echo $question['question_id']; ?>_c<?php echo $choice['id']; ?>" class="choice-label">
                                            <span><?php echo htmlspecialchars($choice['choice_text']); ?></span>
                                            <span class="choice-value"><?php echo $choice['choice_value']; ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i> No choices available for this question.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="submit-section">
                    <button type="submit" name="submit_assessment" class="submit-btn" id="submit-btn" disabled>
                        <i class="fas fa-clock"></i> Complete All Questions
                    </button>
                    <p style="margin-top: 1rem; color: #666;">
                        Please answer all questions before submitting your assessment.
                    </p>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const totalQuestions = <?php echo count($questions); ?>;
        
        function updateProgress() {
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            const progressPercentage = (answeredQuestions / totalQuestions) * 100;
            
            // Update progress bar
            document.getElementById('progress-fill').style.width = progressPercentage + '%';
            document.getElementById('answered-count').textContent = answeredQuestions;
            
            // Update submit button
            const submitBtn = document.getElementById('submit-btn');
            if (answeredQuestions === totalQuestions) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Submit Assessment';
                submitBtn.style.background = 'linear-gradient(135deg, #4CAF50, #66BB6A)';
            } else {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-clock"></i> Complete All Questions (' + answeredQuestions + '/' + totalQuestions + ')';
                submitBtn.style.background = '#95a5a6';
            }
        }

        // Initialize progress
        document.addEventListener('DOMContentLoaded', function() {
            updateProgress();
        });

        // Form submission confirmation
        document.getElementById('assessment-form').addEventListener('submit', function(e) {
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            
            if (answeredQuestions < totalQuestions) {
                e.preventDefault();
                alert('Please answer all questions before submitting your assessment.');
                return false;
            }
            
            if (!confirm('Are you sure you want to submit your assessment? You cannot change your answers after submission.')) {
                e.preventDefault();
                return false;
            }
        });

        // Warn before leaving if assessment is partially completed
        window.addEventListener('beforeunload', function(e) {
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            if (answeredQuestions > 0 && answeredQuestions < totalQuestions) {
                e.preventDefault();
                e.returnValue = 'You have an incomplete assessment. Are you sure you want to leave?';
            }
        });

        // Smooth scrolling when clicking choices
        document.querySelectorAll('.choice-input').forEach(input => {
            input.addEventListener('change', function() {
                const currentCard = this.closest('.question-card');
                const nextCard = currentCard.nextElementSibling;
                
                if (nextCard && nextCard.classList.contains('question-card')) {
                    // Small delay before scrolling to next question
                    setTimeout(() => {
                        nextCard.scrollIntoView({ 
                            behavior: 'smooth', 
                            block: 'start',
                            inline: 'nearest'
                        });
                    }, 300);
                }
            });
        });
    </script>
</body>
</html>
