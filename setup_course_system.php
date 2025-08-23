<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create skill_categories table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS skill_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            skill_id INT NOT NULL,
            category_name VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
        )
    ");
    echo "skill_categories table created!\n";
    
    // Check if courses are empty and add sample data
    $stmt = $pdo->query("SELECT COUNT(*) FROM courses");
    $course_count = $stmt->fetchColumn();
    
    if ($course_count == 0) {
        echo "Adding sample courses...\n";
        
        $courses = [
            ['BSIT', 'Bachelor of Science in Information Technology', 'Focus on information systems, database management, and IT solutions.'],
            ['BSCS', 'Bachelor of Science in Computer Science', 'Emphasis on programming, algorithms, software development, and computational theory.'],
            ['CPE', 'Computer Engineering', 'Combines computer science and electrical engineering to develop computer systems.'],
            ['BSIS', 'Bachelor of Science in Information Systems', 'Focus on business processes and information technology integration.']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, course_description) VALUES (?, ?, ?)");
        foreach ($courses as $course) {
            $stmt->execute($course);
            echo "Added course: " . $course[0] . "\n";
        }
    }
    
    // Check if skills are empty and add sample data
    $stmt = $pdo->query("SELECT COUNT(*) FROM skills");
    $skill_count = $stmt->fetchColumn();
    
    if ($skill_count == 0) {
        echo "Adding sample skills...\n";
        
        $skills = [
            ['Programming', 'Software development and coding skills'],
            ['Database Management', 'Design and maintain database systems'],
            ['Network Administration', 'Manage and secure computer networks'],
            ['System Analysis', 'Analyze and design information systems'],
            ['Software Engineering', 'Apply engineering principles to software development'],
            ['Web Development', 'Create and maintain websites and web applications'],
            ['Data Analysis', 'Extract insights from data'],
            ['Project Management', 'Plan and execute technology projects'],
            ['Cybersecurity', 'Protect systems from digital threats'],
            ['Mobile Development', 'Create applications for mobile devices'],
            ['Hardware Design', 'Design and develop computer hardware'],
            ['Algorithms', 'Design efficient problem-solving procedures']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO skills (skill_name, skill_description) VALUES (?, ?)");
        foreach ($skills as $skill) {
            $stmt->execute($skill);
            echo "Added skill: " . $skill[0] . "\n";
        }
        
        // Link skills to courses
        echo "Linking skills to courses...\n";
        
        $course_skills = [
            // BSIT skills
            ['BSIT', ['Database Management', 'Network Administration', 'System Analysis', 'Web Development', 'Project Management']],
            // BSCS skills  
            ['BSCS', ['Programming', 'Software Engineering', 'Algorithms', 'Data Analysis', 'Mobile Development']],
            // CPE skills
            ['CPE', ['Programming', 'Hardware Design', 'System Analysis', 'Software Engineering', 'Network Administration']],
            // BSIS skills
            ['BSIS', ['System Analysis', 'Database Management', 'Project Management', 'Data Analysis', 'Web Development']]
        ];
        
        foreach ($course_skills as $course_skill) {
            $course_code = $course_skill[0];
            $skills_list = $course_skill[1];
            
            // Get course ID
            $stmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ?");
            $stmt->execute([$course_code]);
            $course_id = $stmt->fetchColumn();
            
            foreach ($skills_list as $skill_name) {
                // Get skill ID
                $stmt = $pdo->prepare("SELECT id FROM skills WHERE skill_name = ?");
                $stmt->execute([$skill_name]);
                $skill_id = $stmt->fetchColumn();
                
                if ($course_id && $skill_id) {
                    // Insert course-skill relationship
                    $stmt = $pdo->prepare("INSERT IGNORE INTO course_skills (course_id, skill_id) VALUES (?, ?)");
                    $stmt->execute([$course_id, $skill_id]);
                    echo "Linked $skill_name to $course_code\n";
                }
            }
        }
    }
    
    echo "\nSetup completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
