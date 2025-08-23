<?php
require_once '../config.php';

// Check if user is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['is_admin'] != 1) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit();
}

$student_id = $_GET['id'] ?? null;

if (!$student_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Student ID required']);
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get student basic info
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND is_admin = 0");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        http_response_code(404);
        echo json_encode(['error' => 'Student not found']);
        exit();
    }
    
    // Get assessment sessions
    $stmt = $pdo->prepare("
        SELECT DISTINCT assessment_session_id, COUNT(*) as total_responses, 
               AVG(response_value) as avg_score, MIN(created_at) as started_at,
               MAX(created_at) as completed_at
        FROM assessment_responses 
        WHERE user_id = ? 
        GROUP BY assessment_session_id 
        ORDER BY completed_at DESC
    ");
    $stmt->execute([$student_id]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get category scores for latest session
    $category_scores = [];
    if (!empty($sessions)) {
        $latest_session = $sessions[0]['assessment_session_id'];
        $stmt = $pdo->prepare("
            SELECT q.category, AVG(ar.response_value) as avg_score, COUNT(*) as question_count
            FROM assessment_responses ar
            JOIN assessment_questions q ON ar.question_id = q.id
            WHERE ar.user_id = ? AND ar.assessment_session_id = ?
            GROUP BY q.category
            ORDER BY avg_score DESC
        ");
        $stmt->execute([$student_id, $latest_session]);
        $category_scores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Format response
    $response = [
        'id' => $student['id'],
        'first_name' => $student['first_name'],
        'last_name' => $student['last_name'],
        'email' => $student['email'],
        'student_id' => $student['student_id'],
        'created_at' => date('F j, Y', strtotime($student['created_at'])),
        'assessment_count' => count($sessions),
        'avg_score' => !empty($sessions) ? number_format($sessions[0]['avg_score'], 1) : 'N/A',
        'sessions' => $sessions,
        'category_scores' => $category_scores
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
