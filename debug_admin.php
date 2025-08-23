<?php
require_once 'config.php';

echo "=== DATABASE REVIEW ===\n";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check courses
    $stmt = $pdo->query("SELECT COUNT(*) FROM courses");
    $course_count = $stmt->fetchColumn();
    echo "Courses in database: $course_count\n";
    
    if ($course_count > 0) {
        echo "Course data:\n";
        $stmt = $pdo->query("SELECT course_code, course_name, course_description FROM courses LIMIT 5");
        while ($row = $stmt->fetch()) {
            echo "- {$row[0]}: {$row[1]}\n";
        }
    } else {
        echo "No courses found - adding sample data...\n";
        
        $courses = [
            ['BSIT', 'Bachelor of Science in Information Technology', 'Focus on information systems and database management'],
            ['BSCS', 'Bachelor of Science in Computer Science', 'Focus on programming and software development'],
            ['CPE', 'Computer Engineering', 'Focus on hardware and software integration'],
            ['BSIS', 'Bachelor of Science in Information Systems', 'Focus on business and IT integration']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, course_description) VALUES (?, ?, ?)");
        foreach ($courses as $course) {
            $stmt->execute($course);
            echo "Added: {$course[0]}\n";
        }
    }
    
    echo "\n";
    
    // Check skills
    $stmt = $pdo->query("SELECT COUNT(*) FROM skills");
    $skill_count = $stmt->fetchColumn();
    echo "Skills in database: $skill_count\n";
    
    if ($skill_count > 0) {
        echo "Skill data:\n";
        $stmt = $pdo->query("SELECT skill_name, skill_description FROM skills LIMIT 5");
        while ($row = $stmt->fetch()) {
            echo "- {$row[0]}: {$row[1]}\n";
        }
    } else {
        echo "No skills found - adding sample data...\n";
        
        $skills = [
            ['Programming', 'Software development and coding'],
            ['Database Management', 'Database design and administration'],
            ['Network Administration', 'Network setup and security'],
            ['System Analysis', 'System design and analysis'],
            ['Web Development', 'Website and web application development']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO skills (skill_name, skill_description) VALUES (?, ?)");
        foreach ($skills as $skill) {
            $stmt->execute($skill);
            echo "Added: {$skill[0]}\n";
        }
    }
    
    echo "\n=== FILE REVIEW ===\n";
    
    // Check if admin files exist and are properly configured
    $admin_files = ['courses.php', 'skills.php', 'layout.php'];
    
    foreach ($admin_files as $file) {
        $path = "admin/$file";
        if (file_exists($path)) {
            echo "✓ $file exists\n";
            
            $content = file_get_contents($path);
            
            if ($file === 'courses.php') {
                if (strpos($content, '$current_page = \'courses\'') !== false) {
                    echo "  ✓ current_page set correctly\n";
                } else {
                    echo "  ✗ current_page not set\n";
                }
                
                if (strpos($content, 'ob_start()') !== false) {
                    echo "  ✓ output buffering enabled\n";
                } else {
                    echo "  ✗ output buffering missing\n";
                }
                
                if (strpos($content, 'include \'layout.php\'') !== false) {
                    echo "  ✓ layout included\n";
                } else {
                    echo "  ✗ layout not included\n";
                }
            }
            
            if ($file === 'skills.php') {
                if (strpos($content, '$current_page = \'skills\'') !== false) {
                    echo "  ✓ current_page set correctly\n";
                } else {
                    echo "  ✗ current_page not set\n";
                }
                
                if (strpos($content, 'ob_start()') !== false) {
                    echo "  ✓ output buffering enabled\n";
                } else {
                    echo "  ✗ output buffering missing\n";
                }
                
                if (strpos($content, 'include \'layout.php\'') !== false) {
                    echo "  ✓ layout included\n";
                } else {
                    echo "  ✗ layout not included\n";
                }
            }
            
            if ($file === 'layout.php') {
                if (strpos($content, 'href="courses.php"') !== false) {
                    echo "  ✓ courses.php link exists\n";
                } else {
                    echo "  ✗ courses.php link missing\n";
                }
                
                if (strpos($content, 'href="skills.php"') !== false) {
                    echo "  ✓ skills.php link exists\n";
                } else {
                    echo "  ✗ skills.php link missing\n";
                }
                
                if (strpos($content, 'Back to Student View') !== false) {
                    echo "  ⚠ 'Back to Student View' still present (should be removed)\n";
                } else {
                    echo "  ✓ 'Back to Student View' removed\n";
                }
            }
        } else {
            echo "✗ $file missing\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
