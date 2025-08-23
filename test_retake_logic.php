<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== TESTING RETAKE LOGIC ===\n\n";
    
    // Check if there are any approved retakes
    $stmt = $pdo->query("SELECT user_id, assessment_session_id, retake_assessment FROM assessment_feedback WHERE retake_assessment = 1");
    $approved_retakes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($approved_retakes)) {
        echo "No approved retakes found.\n";
    } else {
        echo "Approved retakes found:\n";
        foreach ($approved_retakes as $retake) {
            echo "  User {$retake['user_id']}: Session {$retake['assessment_session_id']}\n";
            
            // Test the join query from assessment.php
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
            $stmt->execute([$retake['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                echo "    Query result: retake_assessment = " . ($result['retake_assessment'] ?? 'NULL') . "\n";
                echo "    Should allow retake: " . (($result['retake_assessment'] == 1) ? 'YES' : 'NO') . "\n";
            } else {
                echo "    No query result found!\n";
            }
        }
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
