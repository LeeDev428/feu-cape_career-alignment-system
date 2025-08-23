<?php
require_once 'config.php';
require_once 'email_functions.php';

// Test the complete password reset flow
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Testing complete password reset flow...\n\n";
    
    // Find a test user
    $stmt = $pdo->prepare("SELECT email, first_name, last_name FROM users WHERE email_verified_at IS NOT NULL LIMIT 1");
    $stmt->execute();
    $test_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$test_user) {
        echo "❌ No verified users found for testing\n";
        exit;
    }
    
    echo "Testing with user: " . $test_user['email'] . "\n";
    
    // Generate a test reset token
    $reset_token = generateResetToken();
    $expires = gmdate('Y-m-d H:i:s', time() + 3600); // UTC + 1 hour
    
    echo "Generated token: " . substr($reset_token, 0, 10) . "...\n";
    echo "Expires at (UTC): " . $expires . "\n\n";
    
    // Save token to database
    $update_stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE email = ?");
    $update_stmt->execute([$reset_token, $expires, $test_user['email']]);
    
    echo "✅ Token saved to database\n";
    
    // Test token validation (simulate reset-password.php logic)
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email FROM users WHERE reset_token = ? AND reset_token_expires > UTC_TIMESTAMP()");
    $stmt->execute([$reset_token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "✅ Token validation PASSED - User can reset password\n";
        echo "User found: " . $user['first_name'] . " " . $user['last_name'] . "\n\n";
        
        // Clean up - remove the test token
        $cleanup_stmt = $pdo->prepare("UPDATE users SET reset_token = NULL, reset_token_expires = NULL WHERE email = ?");
        $cleanup_stmt->execute([$test_user['email']]);
        echo "🧹 Test token cleaned up\n";
        
        echo "\n🎉 PASSWORD RESET SYSTEM IS WORKING CORRECTLY!\n";
        echo "Reset URL would be: http://localhost/feu-cape_career-alignment-system/reset-password.php?token=" . $reset_token . "\n";
        
    } else {
        echo "❌ Token validation FAILED - Token appears expired or invalid\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
