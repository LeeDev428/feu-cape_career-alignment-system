<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Get user's assessment history and detailed results
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all assessment sessions for the user
    $stmt = $pdo->prepare("
        SELECT DISTINCT assessment_session_id, COUNT(*) as total_responses, 
               AVG(response_value) as avg_score, MIN(created_at) as started_at,
               MAX(created_at) as completed_at
        FROM assessment_responses 
        WHERE user_id = ? 
        GROUP BY assessment_session_id 
        ORDER BY completed_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $assessment_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $detailed_results = [];
    $category_analysis = [];
    
    // Get specific session if requested
    $selected_session = $_GET['session'] ?? ($assessment_sessions[0]['assessment_session_id'] ?? null);
    
    if ($selected_session) {
        // Get detailed responses for selected session
        $stmt = $pdo->prepare("
            SELECT ar.*, q.question_text, q.category, qc.choice_text, qc.choice_value
            FROM assessment_responses ar
            JOIN assessment_questions q ON ar.question_id = q.id
            JOIN question_choices qc ON ar.choice_id = qc.id
            WHERE ar.user_id = ? AND ar.assessment_session_id = ?
            ORDER BY ar.question_id
        ");
        $stmt->execute([$_SESSION['user_id'], $selected_session]);
        $detailed_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate category scores
        $stmt = $pdo->prepare("
            SELECT q.category, 
                   AVG(ar.response_value) as avg_score,
                   COUNT(*) as question_count,
                   MIN(ar.response_value) as min_score,
                   MAX(ar.response_value) as max_score
            FROM assessment_responses ar
            JOIN assessment_questions q ON ar.question_id = q.id
            WHERE ar.user_id = ? AND ar.assessment_session_id = ?
            GROUP BY q.category
            ORDER BY avg_score DESC
        ");
        $stmt->execute([$_SESSION['user_id'], $selected_session]);
        $category_analysis = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    $error_message = "Could not load assessment results: " . $e->getMessage();
}

function getScoreInterpretation($score) {
    if ($score >= 4.5) return ['Excellent', 'success', 'You show exceptional strength in this area'];
    if ($score >= 3.5) return ['Good', 'info', 'You demonstrate solid capabilities in this area'];
    if ($score >= 2.5) return ['Average', 'warning', 'You have moderate interest/ability in this area'];
    return ['Needs Development', 'danger', 'This area may require more focus and development'];
}

function getPersonalityInsight($categories) {
    $insights = [];
    foreach ($categories as $category) {
        $score = $category['avg_score'];
        $name = $category['category'];
        
        if ($score >= 4.0) {
            $insights[] = "Strong in {$name} - You excel in this area and should consider careers that heavily utilize these skills.";
        } elseif ($score >= 3.0) {
            $insights[] = "Capable in {$name} - You have good potential in this area with room for growth.";
        }
    }
    return $insights;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Results - FEU Roosevelt CAPE</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .page-title {
            color: #4CAF50;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .session-selector {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }

        .session-selector select {
            padding: 10px 20px;
            border: 2px solid #e9ecef;
            border-radius: 5px;
            font-size: 1rem;
            background: white;
        }

        .results-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .results-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .card-title {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }

        .card-title i {
            margin-right: 10px;
            color: #4CAF50;
        }

        .overview-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #4CAF50;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
        }

        .category-item:last-child {
            border-bottom: none;
        }

        .category-name {
            font-weight: 500;
            color: #2c3e50;
        }

        .category-score {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .score-bar {
            width: 100px;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }

        .score-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.8s ease;
        }

        .score-text {
            font-weight: bold;
            min-width: 40px;
        }

        .score-excellent { color: #27ae60; }
        .score-good { color: #3498db; }
        .score-average { color: #f39c12; }
        .score-low { color: #e74c3c; }

        .fill-excellent { background: linear-gradient(90deg, #27ae60, #2ecc71); }
        .fill-good { background: linear-gradient(90deg, #3498db, #5dade2); }
        .fill-average { background: linear-gradient(90deg, #f39c12, #f8c471); }
        .fill-low { background: linear-gradient(90deg, #e74c3c, #ec7063); }

        .detailed-responses {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .response-item {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .question-text {
            color: #2c3e50;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .response-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chosen-answer {
            color: #7f8c8d;
        }

        .response-score {
            background: #4CAF50;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
        }

        .insights-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .insight-item {
            background: #e8f5e8;
            border-left: 4px solid #4CAF50;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 0 5px 5px 0;
        }

        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: #7f8c8d;
        }

        .no-results i {
            font-size: 4rem;
            margin-bottom: 2rem;
            color: #bdc3c7;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 1rem 0;
        }

        @media (max-width: 768px) {
            .results-grid {
                grid-template-columns: 1fr;
            }
            
            .overview-stats {
                grid-template-columns: 1fr;
            }
            
            .response-details {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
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
        <div class="page-header">
            <h1 class="page-title">Assessment Results</h1>
            <p class="page-description">
                Review your detailed assessment results, track your progress, and understand your strengths across different skill categories.
            </p>
        </div>

        <?php if (!empty($assessment_sessions)): ?>
        
        <?php if (count($assessment_sessions) > 1): ?>
        <div class="session-selector">
            <label for="session-select">Select Assessment Session: </label>
            <select id="session-select" onchange="location.href='results.php?session=' + this.value">
                <?php foreach ($assessment_sessions as $session): ?>
                <option value="<?php echo $session['assessment_session_id']; ?>" 
                        <?php echo ($session['assessment_session_id'] == $selected_session) ? 'selected' : ''; ?>>
                    <?php echo date('F j, Y - g:i A', strtotime($session['completed_at'])); ?>
                    (Score: <?php echo number_format($session['avg_score'], 1); ?>/5)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <?php if ($selected_session && !empty($detailed_results)): ?>
        
        <div class="results-grid">
            <!-- Overview Card -->
            <div class="results-card">
                <h2 class="card-title">
                    <i class="fas fa-chart-line"></i>
                    Assessment Overview
                </h2>
                
                <div class="overview-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo count($detailed_results); ?></div>
                        <div class="stat-label">Questions Answered</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo number_format(array_sum(array_column($detailed_results, 'response_value')) / count($detailed_results), 1); ?></div>
                        <div class="stat-label">Overall Score</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo count($category_analysis); ?></div>
                        <div class="stat-label">Skill Categories</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo date('M j', strtotime($detailed_results[0]['created_at'])); ?></div>
                        <div class="stat-label">Completed On</div>
                    </div>
                </div>

                <div class="chart-container">
                    <canvas id="scoreChart"></canvas>
                </div>
            </div>

            <!-- Category Breakdown -->
            <div class="results-card">
                <h2 class="card-title">
                    <i class="fas fa-tasks"></i>
                    Category Breakdown
                </h2>
                
                <?php foreach ($category_analysis as $category): ?>
                <?php 
                    $score = $category['avg_score'];
                    $interpretation = getScoreInterpretation($score);
                    $scoreClass = '';
                    $fillClass = '';
                    if ($score >= 4.5) { $scoreClass = 'score-excellent'; $fillClass = 'fill-excellent'; }
                    elseif ($score >= 3.5) { $scoreClass = 'score-good'; $fillClass = 'fill-good'; }
                    elseif ($score >= 2.5) { $scoreClass = 'score-average'; $fillClass = 'fill-average'; }
                    else { $scoreClass = 'score-low'; $fillClass = 'fill-low'; }
                ?>
                <div class="category-item">
                    <div>
                        <div class="category-name"><?php echo htmlspecialchars($category['category']); ?></div>
                        <small style="color: #7f8c8d;"><?php echo $category['question_count']; ?> questions</small>
                    </div>
                    <div class="category-score">
                        <div class="score-bar">
                            <div class="score-fill <?php echo $fillClass; ?>" style="width: <?php echo ($score / 5) * 100; ?>%"></div>
                        </div>
                        <span class="score-text <?php echo $scoreClass; ?>"><?php echo number_format($score, 1); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Insights Section -->
        <div class="insights-section">
            <h2 class="card-title">
                <i class="fas fa-lightbulb"></i>
                Personal Insights
            </h2>
            
            <?php $insights = getPersonalityInsight($category_analysis); ?>
            <?php if (!empty($insights)): ?>
                <?php foreach ($insights as $insight): ?>
                <div class="insight-item">
                    <i class="fas fa-check-circle" style="color: #4CAF50; margin-right: 10px;"></i>
                    <?php echo htmlspecialchars($insight); ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="insight-item">
                    <i class="fas fa-info-circle" style="color: #3498db; margin-right: 10px;"></i>
                    Complete more assessments to get detailed personal insights and recommendations.
                </div>
            <?php endif; ?>
        </div>

        <!-- Detailed Responses -->
        <div class="detailed-responses">
            <h2 class="card-title">
                <i class="fas fa-list-alt"></i>
                Detailed Responses
            </h2>
            
            <?php foreach ($detailed_results as $index => $result): ?>
            <div class="response-item">
                <div class="question-text">
                    <strong>Question <?php echo $index + 1; ?>:</strong> <?php echo htmlspecialchars($result['question_text']); ?>
                    <span style="background: #3498db; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 10px;">
                        <?php echo htmlspecialchars($result['category']); ?>
                    </span>
                </div>
                <div class="response-details">
                    <div class="chosen-answer">
                        <strong>Your Answer:</strong> <?php echo htmlspecialchars($result['choice_text']); ?>
                    </div>
                    <div class="response-score"><?php echo $result['response_value']; ?>/5</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>
        
        <?php else: ?>
        <div class="results-card">
            <div class="no-results">
                <i class="fas fa-clipboard-list"></i>
                <h3>No Assessment Results Found</h3>
                <p>You haven't completed any assessments yet. Take your first assessment to see detailed results here.</p>
                <a href="assessment.php" class="back-btn" style="margin-top: 1rem; display: inline-block;">
                    <i class="fas fa-play-circle"></i> Take Assessment Now
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Animate score bars
        window.addEventListener('load', function() {
            const scoreFills = document.querySelectorAll('.score-fill');
            scoreFills.forEach(fill => {
                const width = fill.style.width;
                fill.style.width = '0%';
                setTimeout(() => {
                    fill.style.width = width;
                }, 500);
            });
        });

        // Create chart if we have category data
        <?php if (!empty($category_analysis)): ?>
        const ctx = document.getElementById('scoreChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'radar',
            data: {
                labels: [<?php echo '"' . implode('", "', array_column($category_analysis, 'category')) . '"'; ?>],
                datasets: [{
                    label: 'Your Scores',
                    data: [<?php echo implode(', ', array_column($category_analysis, 'avg_score')); ?>],
                    backgroundColor: 'rgba(76, 175, 80, 0.2)',
                    borderColor: 'rgba(76, 175, 80, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(76, 175, 80, 1)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 5,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
