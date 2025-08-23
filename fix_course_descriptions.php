<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check for courses with missing descriptions
    $result = $pdo->query("SELECT id, course_code, course_name, course_description FROM courses WHERE course_description IS NULL OR course_description = ''");
    $courses = $result->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Courses with missing descriptions: " . count($courses) . "\n";
    foreach ($courses as $course) {
        echo "- {$course['course_code']}: {$course['course_name']}\n";
    }
    
    if (count($courses) > 0) {
        echo "\nUpdating descriptions...\n";
        
        // Update descriptions for courses that don't have them
        $descriptions = [
            'BSIT' => 'Focus on information systems, database management, and IT solutions for business applications.',
            'BSCS' => 'Emphasizes computer programming, software development, algorithms, and computational theory.',
            'CPE' => 'Combines computer science and electrical engineering to design computer hardware and software systems.',
            'BSIS' => 'Focuses on information systems design, database management, and business process optimization.'
        ];
        
        foreach ($courses as $course) {
            if (isset($descriptions[$course['course_code']])) {
                $stmt = $pdo->prepare("UPDATE courses SET course_description = ? WHERE id = ?");
                $stmt->execute([$descriptions[$course['course_code']], $course['id']]);
                echo "✅ Updated {$course['course_code']} description\n";
            }
        }
    }
    
    echo "\n✅ All course descriptions are now set!\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
