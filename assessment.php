<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Get assessment questions
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all active questions with their choices
    $stmt = $pdo->query("
        SELECT q.id, q.question_text, q.category,
               GROUP_CONCAT(
                   CONCAT(c.id, ':', c.choice_text, ':', c.choice_value) 
                   SEPARATOR '|'
               ) as choices
        FROM assessment_questions q
        LEFT JOIN question_choices c ON q.id = c.question_id AND c.is_active = 1
        WHERE q.is_active = 1
        GROUP BY q.id
        ORDER BY q.id ASC
    ");
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process choices for easier handling
    foreach ($questions as &$question) {
        $choices = [];
        if ($question['choices']) {
            $choice_parts = explode('|', $question['choices']);
            foreach ($choice_parts as $choice_part) {
                list($id, $text, $value) = explode(':', $choice_part);
                $choices[] = [
                    'id' => $id,
                    'text' => $text,
                    'value' => $value
                ];
            }
        }
        $question['choices_array'] = $choices;
    }
    
} catch (PDOException $e) {
    $questions = [];
    $error_message = "Could not load assessment questions: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_assessment'])) {
    try {
        $session_id = uniqid('assessment_' . $_SESSION['user_id'] . '_');
        
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO assessment_responses (user_id, question_id, choice_id, response_value, assessment_session_id) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($_POST['responses'] as $question_id => $choice_id) {
            if (!empty($choice_id)) {
                // Get choice value
                $choice_stmt = $pdo->prepare("SELECT choice_value FROM question_choices WHERE id = ?");
                $choice_stmt->execute([$choice_id]);
                $choice_value = $choice_stmt->fetch()['choice_value'];
                
                $stmt->execute([$_SESSION['user_id'], $question_id, $choice_id, $choice_value, $session_id]);
            }
        }
        
        $pdo->commit();
        
        $_SESSION['success'] = "Assessment completed successfully!";
        header('Location: assessment_results.php?session=' . $session_id);
        exit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error_message = "Error saving assessment: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Assessment - FEU Roosevelt CAPE</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .header {
            background: rgba(0, 0, 0, 0.9);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            color: #4CAF50;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo img {
            width: 40px;
            height: 40px;
            margin-right: 10px;
            border-radius: 50%;
        }

        .user-info {
            color: #4CAF50;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .back-btn {
            background: #3498db;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s;
        }

        .back-btn:hover {
            background: #2980b9;
        }

        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .assessment-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .assessment-title {
            color: #4CAF50;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .assessment-description {
            color: #666;
            font-size: 1.2rem;
            line-height: 1.6;
        }

        .assessment-form {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .question-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            transition: border-color 0.3s;
        }

        .question-card:hover {
            border-color: #4CAF50;
        }

        .question-number {
            background: #4CAF50;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: inline-block;
        }

        .question-category {
            background: #3498db;
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-left: 10px;
        }

        .question-text {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .choices-container {
            display: grid;
            gap: 10px;
        }

        .choice-option {
            position: relative;
        }

        .choice-option input[type="radio"] {
            display: none;
        }

        .choice-label {
            display: block;
            padding: 15px 20px;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .choice-label:hover {
            background: #e3f2fd;
            border-color: #3498db;
        }

        .choice-option input[type="radio"]:checked + .choice-label {
            background: #4CAF50;
            color: white;
            border-color: #4CAF50;
        }

        .choice-value {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0,0,0,0.1);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
        }

        .choice-option input[type="radio"]:checked + .choice-label .choice-value {
            background: rgba(255,255,255,0.2);
        }

        .progress-section {
            margin-bottom: 2rem;
            text-align: center;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 1rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50, #66BB6A);
            width: 0%;
            transition: width 0.3s;
        }

        .progress-text {
            color: #666;
            font-size: 1.1rem;
        }

        .submit-section {
            text-align: center;
            padding: 2rem 0;
            border-top: 2px solid #e9ecef;
            margin-top: 2rem;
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

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }

        .submit-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .error-message, .success-message {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .no-questions {
            text-align: center;
            padding: 3rem;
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
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <img src="assets/images/feu.png" alt="FEU Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block'">
            <i class="fas fa-graduation-cap" style="display:none; margin-right: 10px; background: #4CAF50; color: white; padding: 8px; border-radius: 50%; font-size: 1.2rem;"></i>
            FEU ROOSEVELT CAPE
        </div>
        <div class="user-info">
            <span>Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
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

        <?php if (isset($error_message)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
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
            <form method="POST" action="submit_assessment.php" class="assessment-form" id="assessment-form">
                <div class="progress-section">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                    <div class="progress-text">
                        <span id="answered-count">0</span> of <?php echo count($questions); ?> questions answered
                    </div>
                </div>

                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-card">
                        <div class="question-number">
                            Question <?php echo $index + 1; ?>
                            <?php if ($question['category']): ?>
                                <span class="question-category"><?php echo htmlspecialchars($question['category']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="question-text">
                            <?php echo htmlspecialchars($question['question_text']); ?>
                        </div>

                        <div class="choices-container">
                            <?php foreach ($question['choices_array'] as $choice): ?>
                                <div class="choice-option">
                                    <input type="radio" 
                                           id="q<?php echo $question['id']; ?>_c<?php echo $choice['id']; ?>" 
                                           name="responses[<?php echo $question['id']; ?>]" 
                                           value="<?php echo $choice['id']; ?>"
                                           onchange="updateProgress()">
                                    <label for="q<?php echo $question['id']; ?>_c<?php echo $choice['id']; ?>" class="choice-label">
                                        <?php echo htmlspecialchars($choice['text']); ?>
                                        <span class="choice-value"><?php echo $choice['value']; ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="submit-section">
                    <button type="submit" name="submit_assessment" class="submit-btn" id="submit-btn" disabled>
                        <i class="fas fa-check-circle"></i> Submit Assessment
                    </button>
                    <p style="margin-top: 1rem; color: #666;">
                        Please answer all questions before submitting your assessment.
                    </p>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        const totalQuestions = <?php echo count($questions); ?>;
        
        function updateProgress() {
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            const progressPercentage = (answeredQuestions / totalQuestions) * 100;
            
            document.getElementById('progress-fill').style.width = progressPercentage + '%';
            document.getElementById('answered-count').textContent = answeredQuestions;
            
            // Enable submit button only when all questions are answered
            const submitBtn = document.getElementById('submit-btn');
            if (answeredQuestions === totalQuestions) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Submit Assessment';
            } else {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-clock"></i> Complete All Questions';
            }
        }

        // Initialize progress
        updateProgress();

        // Confirm before leaving if assessment is partially completed
        window.addEventListener('beforeunload', function(e) {
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            if (answeredQuestions > 0 && answeredQuestions < totalQuestions) {
                e.preventDefault();
                e.returnValue = '';
            }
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
    </script>
</body>
</html>
