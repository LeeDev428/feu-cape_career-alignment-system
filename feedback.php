<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Handle feedback submission and retake requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['submit_feedback'])) {
        $rating = (int)$_POST['rating'];
        $feedback_text = trim($_POST['feedback_text']);
        $suggestions = trim($_POST['suggestions']);
        $would_recommend = isset($_POST['would_recommend']) ? 1 : 0;
        $session_id = $_POST['session_id'];
        
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Check if feedback already exists for this session
            $stmt = $pdo->prepare("SELECT id FROM assessment_feedback WHERE user_id = ? AND assessment_session_id = ?");
            $stmt->execute([$_SESSION['user_id'], $session_id]);
            
            if ($stmt->rowCount() == 0) {
                // Insert feedback
                $stmt = $pdo->prepare("
                    INSERT INTO assessment_feedback (user_id, assessment_session_id, rating, feedback_text, suggestions, would_recommend, retake_assessment) 
                    VALUES (?, ?, ?, ?, ?, ?, 0)
                ");
                $stmt->execute([$_SESSION['user_id'], $session_id, $rating, $feedback_text, $suggestions, $would_recommend]);
                
                // Enable retake option for user
                $stmt = $pdo->prepare("UPDATE users SET can_retake_assessment = 1 WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                
                $_SESSION['success'] = "Thank you for your feedback! You can now request to retake the assessment if needed.";
            } else {
                $_SESSION['error'] = "You have already submitted feedback for this assessment session.";
            }
            
            header('Location: results.php?session=' . $session_id);
            exit();
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error submitting feedback: " . $e->getMessage();
            header('Location: results.php?session=' . $session_id);
            exit();
        }
    }
    
    // Handle retake request
    if (isset($_POST['request_retake'])) {
        $session_id = $_POST['session_id'];
        
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Update the feedback record to request retake
            $stmt = $pdo->prepare("
                UPDATE assessment_feedback 
                SET retake_request_date = NOW() 
                WHERE user_id = ? AND assessment_session_id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $session_id]);
            
            $_SESSION['success'] = "Retake request submitted! Please wait for admin approval.";
            header('Location: feedback.php?session=' . $session_id);
            exit();
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error submitting retake request: " . $e->getMessage();
            header('Location: feedback.php?session=' . $session_id);
            exit();
        }
    }
}

// Get session ID from URL
$session_id = $_GET['session'] ?? '';
if (empty($session_id)) {
    header('Location: results.php');
    exit();
}

// Check if feedback already submitted and get retake status
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("
        SELECT id, retake_assessment, retake_request_date, retake_approved_date 
        FROM assessment_feedback 
        WHERE user_id = ? AND assessment_session_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $session_id]);
    $feedback_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $feedback_exists = $feedback_data !== false;
    
    // Get assessment details
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_questions, AVG(response_value) as avg_score,
               MIN(created_at) as started_at, MAX(created_at) as completed_at
        FROM assessment_responses 
        WHERE user_id = ? AND assessment_session_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $session_id]);
    $assessment_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header('Location: results.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Feedback - FEU Roosevelt CAPE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a472a;
            --secondary-color: #2d5a3d;
            --accent-color: #f8f9fa;
            --text-dark: #2c3e50;
            --border-color: #e9ecef;
        }

        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .container {
            padding: 2rem 0;
        }

        .feedback-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }

        .feedback-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .feedback-header h1 {
            margin: 0;
            font-weight: 700;
            font-size: 2rem;
        }

        .feedback-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .feedback-body {
            padding: 2rem;
        }

        .assessment-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .summary-item:last-child {
            margin-bottom: 0;
        }

        .summary-label {
            font-weight: 600;
            color: var(--text-dark);
        }

        .summary-value {
            color: var(--primary-color);
            font-weight: 700;
        }

        .star-rating {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin: 1rem 0;
        }

        .star {
            font-size: 2rem;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }

        .star:hover,
        .star.active {
            color: #ffc107;
        }

        .form-control-modern {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control-modern:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 71, 42, 0.25);
        }

        .btn-modern {
            border-radius: 10px;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border: none;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
        }

        .btn-modern:before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-modern:hover:before {
            left: 100%;
        }

        .btn-primary-modern {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-primary-modern:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 71, 42, 0.3);
            color: white;
        }

        .btn-secondary-modern {
            background: #6c757d;
            color: white;
        }

        .btn-secondary-modern:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
            color: white;
        }

        .already-submitted {
            text-align: center;
            padding: 3rem 2rem;
        }

        .already-submitted i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .checkbox-modern {
            position: relative;
            display: inline-block;
            width: 20px;
            height: 20px;
            margin-right: 0.5rem;
        }

        .checkbox-modern input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .checkmark {
            position: absolute;
            top: 0;
            left: 0;
            height: 20px;
            width: 20px;
            background-color: #eee;
            border-radius: 4px;
            border: 2px solid var(--border-color);
            transition: all 0.2s;
        }

        .checkbox-modern:hover input ~ .checkmark {
            background-color: #ccc;
        }

        .checkbox-modern input:checked ~ .checkmark {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
        }

        .checkbox-modern input:checked ~ .checkmark:after {
            display: block;
        }

        .checkbox-modern .checkmark:after {
            left: 6px;
            top: 2px;
            width: 6px;
            height: 10px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .feedback-header {
                padding: 1.5rem;
            }
            
            .feedback-header h1 {
                font-size: 1.5rem;
            }
            
            .feedback-body {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="feedback-container">
            <div class="feedback-header">
                <h1><i class="fas fa-comment-dots me-3"></i>Assessment Feedback</h1>
                <p>Help us improve your assessment experience</p>
            </div>
            
            <div class="feedback-body">
                <!-- Assessment Summary -->
                <div class="assessment-summary">
                    <h5><i class="fas fa-chart-line me-2"></i>Assessment Summary</h5>
                    <div class="summary-item">
                        <span class="summary-label">Questions Answered:</span>
                        <span class="summary-value"><?php echo $assessment_info['total_questions']; ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Average Score:</span>
                        <span class="summary-value"><?php echo number_format($assessment_info['avg_score'], 1); ?>%</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Completion Time:</span>
                        <span class="summary-value">
                            <?php 
                            $start = new DateTime($assessment_info['started_at']);
                            $end = new DateTime($assessment_info['completed_at']);
                            $duration = $start->diff($end);
                            echo $duration->format('%H:%I:%S');
                            ?>
                        </span>
                    </div>
                </div>

                <?php if ($feedback_exists): ?>
                    <!-- Already Submitted -->
                    <div class="already-submitted">
                        <i class="fas fa-check-circle"></i>
                        <h4>Feedback Already Submitted</h4>
                        <p class="text-muted mb-4">Thank you for your feedback!</p>
                        
                        <!-- Retake Request Section -->
                        <div class="retake-section mb-4">
                            <?php if (isset($feedback_data['retake_assessment']) && (int)$feedback_data['retake_assessment'] === 1): ?>
                                <!-- Retake Approved -->
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <strong>Retake Approved!</strong> You can now take the assessment again.
                                    <br><small>Approved on: <?php echo date('F j, Y g:i A', strtotime($feedback_data['retake_approved_date'])); ?></small>
                                </div>
                                <div class="d-flex gap-3 justify-content-center">
                                    <a href="results.php" class="btn btn-secondary-modern btn-modern">
                                        <i class="fas fa-chart-bar me-2"></i>View Results
                                    </a>
                                    <a href="assessment.php?retake=1" class="btn btn-success btn-modern">
                                        <i class="fas fa-redo me-2"></i>Retake Assessment
                                    </a>
                                </div>
                            <?php elseif (isset($feedback_data['retake_request_date']) && $feedback_data['retake_request_date']): ?>
                                <!-- Retake Request Pending -->
                                <div class="alert alert-warning">
                                    <i class="fas fa-clock me-2"></i>
                                    <strong>Retake Request Pending</strong> Your request is awaiting admin approval.
                                    <br><small>Requested on: <?php echo date('F j, Y g:i A', strtotime($feedback_data['retake_request_date'])); ?></small>
                                </div>
                                <div class="d-flex gap-3 justify-content-center">
                                    <a href="results.php" class="btn btn-secondary-modern btn-modern">
                                        <i class="fas fa-chart-bar me-2"></i>View Results
                                    </a>
                                </div>
                            <?php else: ?>
                                <!-- Can Request Retake -->
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Want to improve your score?</strong> You can request to retake the assessment.
                                </div>
                                <div class="d-flex gap-3 justify-content-center">
                                    <a href="results.php" class="btn btn-secondary-modern btn-modern">
                                        <i class="fas fa-chart-bar me-2"></i>View Results
                                    </a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="session_id" value="<?php echo htmlspecialchars($session_id); ?>">
                                        <button type="submit" name="request_retake" class="btn btn-primary-modern btn-modern" 
                                                onclick="return confirm('Are you sure you want to request a retake? This will require admin approval.')">
                                            <i class="fas fa-redo me-2"></i>Request Retake
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Feedback Form -->
                    <form method="post" action="">
                        <input type="hidden" name="session_id" value="<?php echo htmlspecialchars($session_id); ?>">
                        
                        <!-- Rating -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Overall Rating *</label>
                            <p class="text-muted">How would you rate your assessment experience?</p>
                            <div class="star-rating">
                                <i class="fas fa-star star" data-rating="1"></i>
                                <i class="fas fa-star star" data-rating="2"></i>
                                <i class="fas fa-star star" data-rating="3"></i>
                                <i class="fas fa-star star" data-rating="4"></i>
                                <i class="fas fa-star star" data-rating="5"></i>
                            </div>
                            <input type="hidden" name="rating" id="rating" required>
                            <div class="text-center mt-2">
                                <small class="text-muted" id="ratingText">Please select a rating</small>
                            </div>
                        </div>

                        <!-- Feedback Text -->
                        <div class="mb-4">
                            <label for="feedback_text" class="form-label fw-bold">Your Feedback</label>
                            <textarea class="form-control form-control-modern" name="feedback_text" id="feedback_text" 
                                      rows="4" placeholder="Tell us about your assessment experience..."></textarea>
                        </div>

                        <!-- Suggestions -->
                        <div class="mb-4">
                            <label for="suggestions" class="form-label fw-bold">Suggestions for Improvement</label>
                            <textarea class="form-control form-control-modern" name="suggestions" id="suggestions" 
                                      rows="3" placeholder="How can we improve the assessment?"></textarea>
                        </div>

                        <!-- Recommendation -->
                        <div class="mb-4">
                            <label class="checkbox-modern">
                                <input type="checkbox" name="would_recommend" value="1">
                                <span class="checkmark"></span>
                            </label>
                            <span class="fw-bold">I would recommend this assessment to other students</span>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex gap-3 justify-content-center">
                            <a href="results.php?session=<?php echo htmlspecialchars($session_id); ?>" 
                               class="btn btn-secondary-modern btn-modern">
                                <i class="fas fa-times me-2"></i>Skip Feedback
                            </a>
                            <button type="submit" name="submit_feedback" class="btn btn-primary-modern btn-modern">
                                <i class="fas fa-paper-plane me-2"></i>Submit Feedback
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Star rating functionality
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('rating');
        const ratingText = document.getElementById('ratingText');
        
        const ratingTexts = {
            1: 'Poor - Needs significant improvement',
            2: 'Fair - Some improvements needed',
            3: 'Good - Satisfactory experience',
            4: 'Very Good - Exceeded expectations',
            5: 'Excellent - Outstanding experience'
        };

        stars.forEach((star, index) => {
            star.addEventListener('click', () => {
                const rating = parseInt(star.dataset.rating);
                ratingInput.value = rating;
                
                // Update star display
                stars.forEach((s, i) => {
                    if (i < rating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
                
                // Update rating text
                ratingText.textContent = ratingTexts[rating];
            });
            
            star.addEventListener('mouseover', () => {
                const rating = parseInt(star.dataset.rating);
                stars.forEach((s, i) => {
                    if (i < rating) {
                        s.style.color = '#ffc107';
                    } else {
                        s.style.color = '#ddd';
                    }
                });
            });
        });

        // Reset stars on mouse leave
        document.querySelector('.star-rating').addEventListener('mouseleave', () => {
            const currentRating = parseInt(ratingInput.value) || 0;
            stars.forEach((s, i) => {
                if (i < currentRating) {
                    s.style.color = '#ffc107';
                } else {
                    s.style.color = '#ddd';
                }
            });
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            if (!ratingInput.value) {
                e.preventDefault();
                alert('Please select a rating before submitting your feedback.');
                return false;
            }
        });
    </script>
</body>
</html>
