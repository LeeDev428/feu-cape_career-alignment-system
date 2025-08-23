<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['question_id']) || !is_numeric($_GET['question_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid question ID']);
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("
        SELECT c.*, q.question_text 
        FROM question_choices c
        JOIN assessment_questions q ON c.question_id = q.id
        WHERE c.question_id = ? AND c.is_active = 1 AND q.is_active = 1
        ORDER BY c.id ASC
    ");
    $stmt->execute([$_GET['question_id']]);
    $choices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($choices) {
        echo json_encode([
            'success' => true,
            'choices' => $choices,
            'question_text' => $choices[0]['question_text']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'No choices found for this question'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
