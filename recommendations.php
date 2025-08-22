<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Get user's assessment responses and calculate recommendations
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if user has completed any assessments
    $stmt = $pdo->prepare("
        SELECT DISTINCT assessment_session_id, COUNT(*) as total_responses, 
               AVG(response_value) as avg_score, MAX(created_at) as completed_at
        FROM assessment_responses 
        WHERE user_id = ? 
        GROUP BY assessment_session_id 
        ORDER BY completed_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $assessment_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $recommendations = [];
    $latest_session = null;
    
    if (!empty($assessment_sessions)) {
        $latest_session = $assessment_sessions[0];
        
        // Get detailed category scores for latest assessment
        $stmt = $pdo->prepare("
            SELECT q.category, AVG(ar.response_value) as category_score, COUNT(*) as question_count
            FROM assessment_responses ar
            JOIN assessment_questions q ON ar.question_id = q.id
            WHERE ar.user_id = ? AND ar.assessment_session_id = ?
            GROUP BY q.category
            ORDER BY category_score DESC
        ");
        $stmt->execute([$_SESSION['user_id'], $latest_session['assessment_session_id']]);
        $category_scores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Generate program recommendations based on scores
        $recommendations = generateProgramRecommendations($category_scores);
    }
    
} catch (PDOException $e) {
    $error_message = "Could not load recommendations: " . $e->getMessage();
}

function generateProgramRecommendations($category_scores) {
    $programs = [
        'Technical Skills' => [
            ['name' => 'Computer Science', 'description' => 'Focus on programming, algorithms, and software development', 'match' => 0],
            ['name' => 'Information Technology', 'description' => 'Systems management, networking, and IT solutions', 'match' => 0],
            ['name' => 'Engineering', 'description' => 'Apply technical knowledge to solve complex problems', 'match' => 0],
            ['name' => 'Data Science', 'description' => 'Analyze data to extract meaningful insights', 'match' => 0]
        ],
        'Creative Skills' => [
            ['name' => 'Multimedia Arts', 'description' => 'Digital design, animation, and visual communication', 'match' => 0],
            ['name' => 'Marketing', 'description' => 'Creative campaigns and brand development', 'match' => 0],
            ['name' => 'Architecture', 'description' => 'Design buildings and spatial environments', 'match' => 0],
            ['name' => 'Graphic Design', 'description' => 'Visual communication through design', 'match' => 0]
        ],
        'Social Skills' => [
            ['name' => 'Psychology', 'description' => 'Understanding human behavior and mental processes', 'match' => 0],
            ['name' => 'Education', 'description' => 'Teaching and developing learning experiences', 'match' => 0],
            ['name' => 'Human Resources', 'description' => 'Managing people and organizational development', 'match' => 0],
            ['name' => 'Social Work', 'description' => 'Helping individuals and communities', 'match' => 0]
        ],
        'Leadership Skills' => [
            ['name' => 'Business Administration', 'description' => 'Managing operations and strategic planning', 'match' => 0],
            ['name' => 'Management', 'description' => 'Leading teams and organizations', 'match' => 0],
            ['name' => 'Entrepreneurship', 'description' => 'Starting and running your own business', 'match' => 0],
            ['name' => 'Political Science', 'description' => 'Public service and governance', 'match' => 0]
        ],
        'Analytical Skills' => [
            ['name' => 'Accounting', 'description' => 'Financial analysis and business reporting', 'match' => 0],
            ['name' => 'Economics', 'description' => 'Economic analysis and financial markets', 'match' => 0],
            ['name' => 'Mathematics', 'description' => 'Advanced mathematical concepts and applications', 'match' => 0],
            ['name' => 'Statistics', 'description' => 'Data analysis and statistical modeling', 'match' => 0]
        ]
    ];
    
    $final_recommendations = [];
    
    foreach ($category_scores as $category) {
        $category_name = $category['category'];
        $score = $category['category_score'];
        
        if (isset($programs[$category_name])) {
            foreach ($programs[$category_name] as $program) {
                $program['match'] = round(($score / 5) * 100, 1);
                $program['category'] = $category_name;
                $final_recommendations[] = $program;
            }
        }
    }
    
    // Sort by match percentage and get top recommendations
    usort($final_recommendations, function($a, $b) {
        return $b['match'] <=> $a['match'];
    });
    
    return array_slice($final_recommendations, 0, 8);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Program Recommendations - FEU Roosevelt CAPE</title>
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

        .page-description {
            color: #666;
            font-size: 1.2rem;
            line-height: 1.6;
        }

        .assessment-status {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .status-card {
            text-align: center;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 10px;
            border: 2px solid #e9ecef;
        }

        .status-value {
            font-size: 2rem;
            font-weight: bold;
            color: #4CAF50;
            margin-bottom: 0.5rem;
        }

        .status-label {
            color: #666;
            font-size: 0.9rem;
        }

        .recommendations-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .section-title {
            color: #2c3e50;
            font-size: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .section-title i {
            margin-right: 15px;
            color: #4CAF50;
        }

        .recommendations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }

        .recommendation-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 2rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .recommendation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .match-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .match-excellent {
            background: linear-gradient(135deg, #4CAF50, #66BB6A);
            color: white;
        }

        .match-good {
            background: linear-gradient(135deg, #2196F3, #42A5F5);
            color: white;
        }

        .match-fair {
            background: linear-gradient(135deg, #FF9800, #FFB74D);
            color: white;
        }

        .match-low {
            background: linear-gradient(135deg, #9E9E9E, #BDBDBD);
            color: white;
        }

        .program-title {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            font-weight: bold;
        }

        .program-category {
            background: #3498db;
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-bottom: 1rem;
            display: inline-block;
        }

        .program-description {
            color: #7f8c8d;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .match-bar {
            background: #e9ecef;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 1rem;
        }

        .match-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.8s ease;
        }

        .match-text {
            text-align: center;
            font-weight: 500;
            color: #2c3e50;
        }

        .no-assessment {
            text-align: center;
            padding: 4rem 2rem;
            color: #7f8c8d;
        }

        .no-assessment i {
            font-size: 4rem;
            margin-bottom: 2rem;
            color: #bdc3c7;
        }

        .no-assessment h3 {
            margin-bottom: 1rem;
            color: #2c3e50;
        }

        .take-assessment-btn {
            background: linear-gradient(135deg, #4CAF50, #66BB6A);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: bold;
            transition: all 0.3s;
            display: inline-block;
            margin-top: 1rem;
        }

        .take-assessment-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .recommendations-grid {
                grid-template-columns: 1fr;
            }
            
            .status-grid {
                grid-template-columns: repeat(2, 1fr);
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
            <h1 class="page-title">Program Recommendations</h1>
            <p class="page-description">
                Based on your career assessment results, here are the academic programs that best match your interests, 
                skills, and career goals. These recommendations are personalized to help guide your educational journey.
            </p>
        </div>

        <?php if (!empty($latest_session)): ?>
        <div class="assessment-status">
            <div class="status-grid">
                <div class="status-card">
                    <div class="status-value"><?php echo $latest_session['total_responses']; ?></div>
                    <div class="status-label">Questions Answered</div>
                </div>
                <div class="status-card">
                    <div class="status-value"><?php echo number_format($latest_session['avg_score'], 1); ?>/5</div>
                    <div class="status-label">Average Score</div>
                </div>
                <div class="status-card">
                    <div class="status-value"><?php echo count($recommendations); ?></div>
                    <div class="status-label">Recommendations</div>
                </div>
                <div class="status-card">
                    <div class="status-value"><?php echo date('M j, Y', strtotime($latest_session['completed_at'])); ?></div>
                    <div class="status-label">Assessment Date</div>
                </div>
            </div>
        </div>

        <div class="recommendations-section">
            <h2 class="section-title">
                <i class="fas fa-star"></i>
                Your Personalized Program Recommendations
            </h2>

            <div class="recommendations-grid">
                <?php foreach ($recommendations as $program): ?>
                <div class="recommendation-card">
                    <div class="match-badge <?php 
                        if ($program['match'] >= 80) echo 'match-excellent';
                        elseif ($program['match'] >= 60) echo 'match-good';
                        elseif ($program['match'] >= 40) echo 'match-fair';
                        else echo 'match-low';
                    ?>">
                        <?php echo $program['match']; ?>% Match
                    </div>

                    <h3 class="program-title"><?php echo htmlspecialchars($program['name']); ?></h3>
                    <div class="program-category"><?php echo htmlspecialchars($program['category']); ?></div>
                    <p class="program-description"><?php echo htmlspecialchars($program['description']); ?></p>

                    <div class="match-bar">
                        <div class="match-fill" style="width: <?php echo $program['match']; ?>%; background: <?php 
                            if ($program['match'] >= 80) echo 'linear-gradient(90deg, #4CAF50, #66BB6A)';
                            elseif ($program['match'] >= 60) echo 'linear-gradient(90deg, #2196F3, #42A5F5)';
                            elseif ($program['match'] >= 40) echo 'linear-gradient(90deg, #FF9800, #FFB74D)';
                            else echo 'linear-gradient(90deg, #9E9E9E, #BDBDBD)';
                        ?>"></div>
                    </div>
                    <div class="match-text"><?php echo $program['match']; ?>% compatibility based on your assessment</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="recommendations-section">
            <div class="no-assessment">
                <i class="fas fa-clipboard-list"></i>
                <h3>No Assessment Completed Yet</h3>
                <p>To get personalized program recommendations, you need to complete your career assessment first.</p>
                <a href="assessment.php" class="take-assessment-btn">
                    <i class="fas fa-play-circle"></i> Take Assessment Now
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Animate match bars on load
        window.addEventListener('load', function() {
            const matchFills = document.querySelectorAll('.match-fill');
            matchFills.forEach(fill => {
                const width = fill.style.width;
                fill.style.width = '0%';
                setTimeout(() => {
                    fill.style.width = width;
                }, 500);
            });
        });
    </script>
</body>
</html>
