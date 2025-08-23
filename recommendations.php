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
    $category_scores = [];
    
    if (!empty($assessment_sessions)) {
        $latest_session = $assessment_sessions[0];
        
        // Get detailed category scores for latest assessment
        $stmt = $pdo->prepare("
            SELECT q.category, 
                   AVG(ar.response_value) as category_score, 
                   COUNT(*) as question_count,
                   MAX(ar.response_value) as max_score,
                   MIN(ar.response_value) as min_score
            FROM assessment_responses ar
            JOIN assessment_questions q ON ar.question_id = q.id
            WHERE ar.user_id = ? AND ar.assessment_session_id = ?
            GROUP BY q.category
            ORDER BY category_score DESC
        ");
        $stmt->execute([$_SESSION['user_id'], $latest_session['assessment_session_id']]);
        $category_scores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Generate course recommendations based on skills performance
        $recommendations = generateCourseRecommendations($pdo, $category_scores);
    }
    
} catch (PDOException $e) {
    $error_message = "Could not load recommendations: " . $e->getMessage();
}

function generateCourseRecommendations($pdo, $category_scores) {
    $course_recommendations = [];
    
    // Create a mapping between assessment categories and skills
    $category_skill_mapping = [
        'Math Skills' => ['Algorithms', 'Data Analysis', 'Programming'],
        'English Skills' => ['Project Management', 'System Analysis', 'Web Development'],
        'General Knowledge' => ['Software Engineering', 'Database Management'],
        'History' => ['Project Management'],
        // Add more mappings as needed
    ];
    
    try {
        // Get all courses with their associated skills
        $stmt = $pdo->query("
            SELECT c.*, 
                   GROUP_CONCAT(s.skill_name SEPARATOR '|') as skills
            FROM courses c
            LEFT JOIN course_skills cs ON c.id = cs.course_id
            LEFT JOIN skills s ON cs.skill_id = s.id
            GROUP BY c.id
            ORDER BY c.course_name
        ");
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate match percentage for each course
        foreach ($courses as $course) {
            $course_skills = $course['skills'] ? explode('|', $course['skills']) : [];
            $total_match = 0;
            $matched_skills = 0;
            $skill_matches = [];
            
            // Calculate match based on user's performance in related categories
            foreach ($course_skills as $skill) {
                $skill = trim($skill);
                $best_category_score = 0;
                $best_category = '';
                
                // Find the best matching category for this skill
                foreach ($category_scores as $category) {
                    $category_name = trim($category['category']);
                    if (isset($category_skill_mapping[$category_name]) && 
                        in_array($skill, $category_skill_mapping[$category_name])) {
                        if ($category['category_score'] > $best_category_score) {
                            $best_category_score = $category['category_score'];
                            $best_category = $category_name;
                        }
                    }
                }
                
                // If we found a matching category, calculate the score
                if ($best_category_score > 0) {
                    $score_percentage = ($best_category_score / 5) * 100;
                    $total_match += $score_percentage;
                    $matched_skills++;
                    $skill_matches[] = [
                        'skill' => $skill,
                        'score' => $score_percentage,
                        'performance' => $best_category_score,
                        'category' => $best_category
                    ];
                } else {
                    // If no direct mapping, use average of all categories with reduced weight
                    $avg_score = 0;
                    $category_count = count($category_scores);
                    if ($category_count > 0) {
                        foreach ($category_scores as $category) {
                            $avg_score += $category['category_score'];
                        }
                        $avg_score = $avg_score / $category_count;
                        $score_percentage = ($avg_score / 5) * 100 * 0.5; // 50% weight for unmapped skills
                        $total_match += $score_percentage;
                        $matched_skills++;
                        $skill_matches[] = [
                            'skill' => $skill,
                            'score' => $score_percentage,
                            'performance' => $avg_score,
                            'category' => 'General Assessment'
                        ];
                    }
                }
            }
            
            // Calculate average match percentage
            $match_percentage = $matched_skills > 0 ? $total_match / $matched_skills : 0;
            
            $course_recommendations[] = [
                'course_code' => $course['course_code'],
                'course_name' => $course['course_name'],
                'description' => !empty($course['course_description']) ? $course['course_description'] : 'No description available.',
                'skills' => $course_skills,
                'match_percentage' => round($match_percentage, 1),
                'skill_matches' => $skill_matches,
                'matched_skills_count' => $matched_skills,
                'total_skills_count' => count($course_skills)
            ];
        }
        
        // Sort by match percentage
        usort($course_recommendations, function($a, $b) {
            return $b['match_percentage'] <=> $a['match_percentage'];
        });
        
        return $course_recommendations;
        
    } catch (PDOException $e) {
        return [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Recommendations - FEU Roosevelt CAPE</title>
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

        .course-name {
            color: #34495e;
            font-size: 1.1rem;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .skills-breakdown {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border-left: 4px solid #4CAF50;
        }

        .skill-scores {
            margin: 0.5rem 0;
        }

        .skill-score {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.25rem 0;
            border-bottom: 1px solid #e9ecef;
        }

        .skill-score:last-child {
            border-bottom: none;
        }

        .skill-name {
            color: #495057;
            font-weight: 500;
        }

        .skill-performance {
            background: #4CAF50;
            color: white;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .coverage-info {
            text-align: center;
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 0.5rem;
            font-style: italic;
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
            <h1 class="page-title">Course Recommendations</h1>
            <p class="page-description">
                Based on your career assessment results, here are the academic courses that best match your skills and interests. 
                These recommendations are personalized based on your performance in different skill categories.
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
                Your Personalized Course Recommendations
            </h2>

            <div class="recommendations-grid">
                <?php foreach ($recommendations as $course): ?>
                <div class="recommendation-card">
                    <div class="match-badge <?php 
                        if ($course['match_percentage'] >= 80) echo 'match-excellent';
                        elseif ($course['match_percentage'] >= 60) echo 'match-good';
                        elseif ($course['match_percentage'] >= 40) echo 'match-fair';
                        else echo 'match-low';
                    ?>">
                        <?php echo $course['match_percentage']; ?>% Match
                    </div>

                    <h3 class="program-title">
                        <?php echo htmlspecialchars($course['course_code']); ?>
                    </h3>
                    <h4 class="course-name"><?php echo htmlspecialchars($course['course_name']); ?></h4>
                    <p class="program-description"><?php echo htmlspecialchars($course['course_description'] ?? 'No description available.'); ?></p>

                    <?php if (!empty($course['skill_matches'])): ?>
                    <div class="skills-breakdown">
                        <strong>Your Performance in Related Skills:</strong>
                        <div class="skill-scores">
                            <?php foreach ($course['skill_matches'] as $skill_match): ?>
                            <div class="skill-score">
                                <span class="skill-name"><?php echo htmlspecialchars($skill_match['skill']); ?></span>
                                <span class="skill-performance"><?php echo round($skill_match['performance'], 1); ?>/5</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="coverage-info">
                            <?php echo $course['matched_skills_count']; ?> of <?php echo $course['total_skills_count']; ?> skills assessed
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="match-bar">
                        <div class="match-fill" style="width: <?php echo $course['match_percentage']; ?>%; background: <?php 
                            if ($course['match_percentage'] >= 80) echo 'linear-gradient(90deg, #4CAF50, #66BB6A)';
                            elseif ($course['match_percentage'] >= 60) echo 'linear-gradient(90deg, #2196F3, #42A5F5)';
                            elseif ($course['match_percentage'] >= 40) echo 'linear-gradient(90deg, #FF9800, #FFB74D)';
                            else echo 'linear-gradient(90deg, #9E9E9E, #BDBDBD)';
                        ?>"></div>
                    </div>
                    <div class="match-text"><?php echo $course['match_percentage']; ?>% compatibility based on your skills assessment</div>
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
