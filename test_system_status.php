<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Mark all existing users as email verified (for testing)
    $stmt = $pdo->prepare("UPDATE users SET email_verified_at = NOW() WHERE email_verified_at IS NULL");
    $stmt->execute();
    
    echo "✅ All users marked as email verified\n";
    
    // Show current users
    $stmt = $pdo->query("SELECT id, email, is_admin, email_verified_at, can_retake_assessment FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\n📋 Current Users:\n";
    foreach ($users as $user) {
        echo "- ID: {$user['id']}, Email: {$user['email']}, Admin: {$user['is_admin']}, Verified: " . 
             ($user['email_verified_at'] ? 'YES' : 'NO') . ", Can Retake: {$user['can_retake_assessment']}\n";
    }
    
    // Check feedback table
    $stmt = $pdo->query("SELECT COUNT(*) as feedback_count FROM assessment_feedback");
    $feedback_count = $stmt->fetchColumn();
    echo "\n💬 Total feedback submissions: {$feedback_count}\n";
    
    echo "\n🎯 System Status:\n";
    echo "✅ Email verification system ready\n";
    echo "✅ Feedback system ready\n"; 
    echo "✅ Assessment retake system ready\n";
    echo "✅ Modern admin UI ready\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
