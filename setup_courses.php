<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read and execute the SQL file
    $sql = file_get_contents('course_recommendation_tables.sql');
    
    // Split into individual statements and execute
    $statements = explode(';', $sql);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
            echo "Executed: " . substr($statement, 0, 50) . "...\n";
        }
    }
    
    echo "\nAll tables created successfully!\n";
    
    // Insert sample course data
    $courses = [
        ['BSIT', 'Bachelor of Science in Information Technology', 'Focus on information systems, database management, and IT solutions.'],
        ['BSCS', 'Bachelor of Science in Computer Science', 'Emphasis on programming, algorithms, software development, and computational theory.'],
        ['CPE', 'Computer Engineering', 'Combines computer science and electrical engineering to develop computer systems.'],
        ['BSIS', 'Bachelor of Science in Information Systems', 'Focus on business processes and information technology integration.']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, description) VALUES (?, ?, ?)");
    
    foreach ($courses as $course) {
        $stmt->execute($course);
        echo "Inserted course: " . $course[0] . "\n";
    }
    
    // Insert sample skills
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
    
    $stmt = $pdo->prepare("INSERT INTO skills (skill_name, description) VALUES (?, ?)");
    
    foreach ($skills as $skill) {
        $stmt->execute($skill);
        echo "Inserted skill: " . $skill[0] . "\n";
    }
    
    // Link skills to courses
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
                $stmt = $pdo->prepare("INSERT INTO course_skills (course_id, skill_id) VALUES (?, ?)");
                $stmt->execute([$course_id, $skill_id]);
                echo "Linked $skill_name to $course_code\n";
            }
        }
    }
    
    echo "\nCourse recommendation system setup completed successfully!\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
