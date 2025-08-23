<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}

$current_page = 'courses';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle course deletion
    if (isset($_POST['delete_course'])) {
        $course_id = $_POST['course_id'];
        
        // Delete course-skill relationships first
        $stmt = $pdo->prepare("DELETE FROM course_skills WHERE course_id = ?");
        $stmt->execute([$course_id]);
        
        // Delete the course
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        
        $success_message = "Course deleted successfully!";
    }
    
    // Handle course editing
    if (isset($_POST['edit_course'])) {
        $course_id = $_POST['course_id'];
        $course_code = trim($_POST['course_code']);
        $course_name = trim($_POST['course_name']);
        $description = trim($_POST['description']);
        $selected_skills = $_POST['skills'] ?? [];
        
        if (!empty($course_code) && !empty($course_name)) {
            // Update course
            $stmt = $pdo->prepare("UPDATE courses SET course_code = ?, course_name = ?, course_description = ? WHERE id = ?");
            $stmt->execute([$course_code, $course_name, $description, $course_id]);
            
            // Delete existing course-skill relationships
            $stmt = $pdo->prepare("DELETE FROM course_skills WHERE course_id = ?");
            $stmt->execute([$course_id]);
            
            // Add new course-skill relationships
            foreach ($selected_skills as $skill_id) {
                $stmt = $pdo->prepare("INSERT INTO course_skills (course_id, skill_id) VALUES (?, ?)");
                $stmt->execute([$course_id, $skill_id]);
            }
            
            $success_message = "Course updated successfully!";
        } else {
            $error_message = "Course code and name are required!";
        }
    }
    
    // Handle new course addition
    if (isset($_POST['add_course'])) {
        $course_code = trim($_POST['course_code']);
        $course_name = trim($_POST['course_name']);
        $description = trim($_POST['description']);
        $selected_skills = $_POST['skills'] ?? [];
        
        if (!empty($course_code) && !empty($course_name)) {
            // Check if course code already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE course_code = ?");
            $stmt->execute([$course_code]);
            
            if ($stmt->fetchColumn() == 0) {
                // Insert new course
                $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, course_description) VALUES (?, ?, ?)");
                $stmt->execute([$course_code, $course_name, $description]);
                $course_id = $pdo->lastInsertId();
                
                // Add course-skill relationships
                foreach ($selected_skills as $skill_id) {
                    $stmt = $pdo->prepare("INSERT INTO course_skills (course_id, skill_id) VALUES (?, ?)");
                    $stmt->execute([$course_id, $skill_id]);
                }
                
                $success_message = "Course added successfully!";
            } else {
                $error_message = "Course code already exists!";
            }
        } else {
            $error_message = "Course code and name are required!";
        }
    }
    
    // Get all courses with their skills
    $stmt = $pdo->query("
        SELECT c.*, 
               GROUP_CONCAT(s.skill_name SEPARATOR ', ') as skills,
               COUNT(cs.skill_id) as skill_count
        FROM courses c
        LEFT JOIN course_skills cs ON c.id = cs.course_id
        LEFT JOIN skills s ON cs.skill_id = s.id
        GROUP BY c.id
        ORDER BY c.course_code
    ");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all available skills
    $stmt = $pdo->query("SELECT * FROM skills ORDER BY skill_name");
    $all_skills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

ob_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - FEU Roosevelt CAPE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.9.0/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a472a;
            --secondary-color: #2d5a3d;
            --accent-color: #f8f9fa;
            --text-dark: #2c3e50;
            --border-color: #e9ecef;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .main-content {
            padding: 2rem;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(26, 71, 42, 0.2);
        }

        .page-header h1 {
            margin: 0;
            font-weight: 700;
            font-size: 2.2rem;
        }

        .page-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .stats-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stats-card.primary .icon {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .stats-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            color: var(--text-dark);
        }

        .stats-card p {
            margin: 0;
            color: #6c757d;
            font-weight: 500;
        }

        .card-modern {
            background: white;
            border-radius: 15px;
            border: 1px solid var(--border-color);
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .card-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .card-header-modern {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 1.5rem;
            border: none;
        }

        .card-header-modern h5 {
            margin: 0;
            font-weight: 600;
            font-size: 1.2rem;
        }

        .card-header-modern .subtitle {
            opacity: 0.9;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        .btn-modern {
            border-radius: 10px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border: none;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
        }

        .btn-modern:before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-modern:hover:before {
            left: 100%;
        }

        .btn-primary-modern {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-primary-modern:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 71, 42, 0.3);
            color: white;
        }

        .btn-success-modern {
            background: linear-gradient(135deg, var(--success-color), #20c997);
            color: white;
        }

        .btn-success-modern:hover {
            background: linear-gradient(135deg, #20c997, var(--success-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
            color: white;
        }

        .btn-danger-modern {
            background: linear-gradient(135deg, var(--danger-color), #e74c3c);
            color: white;
        }

        .btn-danger-modern:hover {
            background: linear-gradient(135deg, #e74c3c, var(--danger-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
            color: white;
        }

        .btn-warning-modern {
            background: linear-gradient(135deg, var(--warning-color), #f39c12);
            color: #212529;
        }

        .btn-warning-modern:hover {
            background: linear-gradient(135deg, #f39c12, var(--warning-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.3);
            color: #212529;
        }

        .form-control-modern {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control-modern:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 71, 42, 0.25);
        }

        .form-select-modern {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.75rem 1rem;
        }

        .form-select-modern:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 71, 42, 0.25);
        }

        .table-modern {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
        }

        .table-modern thead th {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            font-weight: 600;
            padding: 1rem;
            position: sticky;
            top: 0;
        }

        .table-modern tbody tr {
            transition: background-color 0.2s;
        }

        .table-modern tbody tr:hover {
            background-color: rgba(26, 71, 42, 0.05);
        }

        .table-modern tbody td {
            padding: 1rem;
            border-color: var(--border-color);
            vertical-align: middle;
        }

        .skills-container {
            max-height: 250px;
            overflow-y: auto;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 1rem;
            background: #f8f9fa;
        }

        .skill-checkbox {
            margin-bottom: 0.5rem;
        }

        .skill-checkbox label {
            font-weight: 500;
            margin-left: 0.5rem;
            cursor: pointer;
        }

        .badge-modern {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .badge-skills {
            background: linear-gradient(135deg, #17a2b8, #20c997);
            color: white;
        }

        .badge-course {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .alert-modern {
            border-radius: 15px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        .modal-modern .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .modal-modern .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0;
            border: none;
        }

        .modal-modern .modal-title {
            font-weight: 600;
        }

        .modal-modern .btn-close {
            filter: invert(1);
        }

        .course-card {
            background: white;
            border-radius: 15px;
            border: 1px solid var(--border-color);
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden;
            height: 100%;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .course-card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem;
        }

        .course-card-body {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .course-skills {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
            flex-grow: 1;
        }

        .loading-spinner {
            display: none;
        }

        .form-floating-modern {
            position: relative;
        }

        .form-floating-modern .form-control-modern {
            padding-top: 1.5rem;
            padding-bottom: 0.5rem;
        }

        .form-floating-modern label {
            position: absolute;
            top: 0;
            left: 1rem;
            height: 100%;
            padding: 1rem 0;
            pointer-events: none;
            color: #6c757d;
            transition: all 0.2s ease-in-out;
            transform-origin: 0 0;
        }

        .form-floating-modern .form-control-modern:focus ~ label,
        .form-floating-modern .form-control-modern:not(:placeholder-shown) ~ label {
            opacity: 0.65;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        .search-container {
            position: relative;
            margin-bottom: 2rem;
        }

        .search-container .form-control-modern {
            padding-left: 3rem;
        }

        .search-container .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            z-index: 5;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            
            .page-header {
                padding: 1.5rem;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .course-card-body {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header fade-in-up">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-graduation-cap me-3"></i>Course Management</h1>
                    <p>Manage academic courses and their associated skills</p>
                </div>
                <button class="btn btn-light btn-modern" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                    <i class="fas fa-plus me-2"></i>Add New Course
                </button>
            </div>
        </div>

        <!-- Alerts -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-modern fade-in-up" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-modern fade-in-up" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4 fade-in-up">
            <div class="col-md-4 mb-3">
                <div class="stats-card primary">
                    <div class="icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3><?php echo count($courses); ?></h3>
                    <p>Total Courses</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card primary">
                    <div class="icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <h3><?php echo count($all_skills); ?></h3>
                    <p>Available Skills</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card primary">
                    <div class="icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3><?php 
                        $total_mappings = 0;
                        foreach ($courses as $course) {
                            $total_mappings += $course['skill_count'];
                        }
                        echo $total_mappings;
                    ?></h3>
                    <p>Course-Skill Mappings</p>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="search-container fade-in-up">
            <div class="search-icon">
                <i class="fas fa-search"></i>
            </div>
            <input type="text" id="courseSearch" class="form-control form-control-modern" placeholder="Search courses by code, name, or skills...">
        </div>

        <!-- Courses Grid -->
        <div class="row" id="coursesContainer">
            <?php foreach ($courses as $course): ?>
                <div class="col-lg-6 col-xl-4 mb-4 course-item fade-in-up" 
                     data-course-code="<?php echo htmlspecialchars(strtolower($course['course_code'])); ?>"
                     data-course-name="<?php echo htmlspecialchars(strtolower($course['course_name'])); ?>"
                     data-course-skills="<?php echo htmlspecialchars(strtolower($course['skills'] ?? '')); ?>">
                    <div class="course-card">
                        <div class="course-card-header">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($course['course_code']); ?></h5>
                                    <span class="badge badge-course"><?php echo $course['skill_count']; ?> Skills</span>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-light btn-sm" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="#" onclick="editCourse(<?php echo $course['id']; ?>)">
                                                <i class="fas fa-edit me-2"></i>Edit
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="#" onclick="deleteCourse(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['course_code']); ?>')">
                                                <i class="fas fa-trash me-2"></i>Delete
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="course-card-body">
                            <h6 class="course-title mb-3"><?php echo htmlspecialchars($course['course_name']); ?></h6>
                            <?php if (!empty($course['course_description'])): ?>
                                <p class="course-description text-muted mb-3"><?php echo htmlspecialchars($course['course_description']); ?></p>
                            <?php endif; ?>
                            <div class="course-skills">
                                <h6><i class="fas fa-cogs me-2"></i>Associated Skills</h6>
                                <?php if (!empty($course['skills'])): ?>
                                    <div class="skills-list">
                                        <?php 
                                        $skills_array = explode(', ', $course['skills']);
                                        foreach ($skills_array as $skill): 
                                        ?>
                                            <span class="badge badge-skills me-1 mb-1"><?php echo htmlspecialchars($skill); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted mb-0"><em>No skills assigned</em></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($courses)): ?>
            <div class="text-center py-5 fade-in-up">
                <i class="fas fa-graduation-cap fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No courses found</h4>
                <p class="text-muted">Start by adding your first course to the system.</p>
                <button class="btn btn-primary-modern btn-modern" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                    <i class="fas fa-plus me-2"></i>Add First Course
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Course Modal -->
    <div class="modal fade modal-modern" id="addCourseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-floating-modern">
                                    <input type="text" class="form-control form-control-modern" name="course_code" id="course_code" placeholder=" " required>
                                    <label for="course_code">Course Code *</label>
                                </div>
                                <small class="text-muted">e.g., BSIT, BSCS, CPE</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-floating-modern">
                                    <input type="text" class="form-control form-control-modern" name="course_name" id="course_name" placeholder=" " required>
                                    <label for="course_name">Course Name *</label>
                                </div>
                                <small class="text-muted">e.g., Bachelor of Science in Information Technology</small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control form-control-modern" name="description" id="description" rows="3" placeholder="Brief description of the course..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Associated Skills</label>
                            <div class="skills-container">
                                <?php foreach ($all_skills as $skill): ?>
                                    <div class="skill-checkbox">
                                        <input type="checkbox" class="form-check-input" name="skills[]" value="<?php echo $skill['id']; ?>" id="skill_<?php echo $skill['id']; ?>">
                                        <label for="skill_<?php echo $skill['id']; ?>"><?php echo htmlspecialchars($skill['skill_name']); ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_course" class="btn btn-primary-modern btn-modern">
                            <i class="fas fa-plus me-2"></i>Add Course
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Course Modal -->
    <div class="modal fade modal-modern" id="editCourseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" action="">
                    <input type="hidden" name="course_id" id="edit_course_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-floating-modern">
                                    <input type="text" class="form-control form-control-modern" name="course_code" id="edit_course_code" placeholder=" " required>
                                    <label for="edit_course_code">Course Code *</label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-floating-modern">
                                    <input type="text" class="form-control form-control-modern" name="course_name" id="edit_course_name" placeholder=" " required>
                                    <label for="edit_course_name">Course Name *</label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control form-control-modern" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Associated Skills</label>
                            <div class="skills-container" id="edit_skills_container">
                                <!-- Skills will be loaded here dynamically -->
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_course" class="btn btn-success-modern btn-modern">
                            <i class="fas fa-save me-2"></i>Update Course
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.9.0/dist/sweetalert2.all.min.js"></script>
    <script>
        // Course data for JavaScript
        const coursesData = <?php echo json_encode($courses); ?>;
        const skillsData = <?php echo json_encode($all_skills); ?>;

        // Search functionality
        document.getElementById('courseSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const courseItems = document.querySelectorAll('.course-item');
            
            courseItems.forEach(item => {
                const courseCode = item.dataset.courseCode;
                const courseName = item.dataset.courseName;
                const courseSkills = item.dataset.courseSkills;
                
                if (courseCode.includes(searchTerm) || 
                    courseName.includes(searchTerm) || 
                    courseSkills.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Edit course function
        function editCourse(courseId) {
            const course = coursesData.find(c => c.id == courseId);
            if (!course) return;

            // Populate form fields
            document.getElementById('edit_course_id').value = course.id;
            document.getElementById('edit_course_code').value = course.course_code;
            document.getElementById('edit_course_name').value = course.course_name;
            document.getElementById('edit_description').value = course.course_description || '';

            // Get course skills
            fetch('get_course_skills.php?course_id=' + courseId)
                .then(response => response.json())
                .then(courseSkills => {
                    const skillsContainer = document.getElementById('edit_skills_container');
                    skillsContainer.innerHTML = '';

                    skillsData.forEach(skill => {
                        const isChecked = courseSkills.includes(parseInt(skill.id));
                        const skillDiv = document.createElement('div');
                        skillDiv.className = 'skill-checkbox';
                        skillDiv.innerHTML = `
                            <input type="checkbox" class="form-check-input" name="skills[]" value="${skill.id}" 
                                   id="edit_skill_${skill.id}" ${isChecked ? 'checked' : ''}>
                            <label for="edit_skill_${skill.id}">${skill.skill_name}</label>
                        `;
                        skillsContainer.appendChild(skillDiv);
                    });

                    // Show modal
                    new bootstrap.Modal(document.getElementById('editCourseModal')).show();
                })
                .catch(error => {
                    console.error('Error fetching course skills:', error);
                    Swal.fire('Error', 'Failed to load course skills', 'error');
                });
        }

        // Delete course function
        function deleteCourse(courseId, courseCode) {
            Swal.fire({
                title: 'Are you sure?',
                text: `This will permanently delete the course "${courseCode}" and all its skill associations.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create and submit form
                    const form = document.createElement('form');
                    form.method = 'post';
                    form.action = '';
                    
                    const courseIdInput = document.createElement('input');
                    courseIdInput.type = 'hidden';
                    courseIdInput.name = 'course_id';
                    courseIdInput.value = courseId;
                    
                    const deleteInput = document.createElement('input');
                    deleteInput.type = 'hidden';
                    deleteInput.name = 'delete_course';
                    deleteInput.value = '1';
                    
                    form.appendChild(courseIdInput);
                    form.appendChild(deleteInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Animation on scroll
        function animateOnScroll() {
            const elements = document.querySelectorAll('.fade-in-up');
            elements.forEach(el => {
                const elementTop = el.getBoundingClientRect().top;
                const elementVisible = 150;
                
                if (elementTop < window.innerHeight - elementVisible) {
                    el.classList.add('animate');
                }
            });
        }

        window.addEventListener('scroll', animateOnScroll);
        window.addEventListener('load', animateOnScroll);

        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    Swal.fire('Error', 'Please fill in all required fields', 'error');
                }
            });
        });

        // Show success message if course was added/updated
        <?php if (isset($success_message)): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: '<?php echo addslashes($success_message); ?>',
            timer: 3000,
            showConfirmButton: false
        });
        <?php endif; ?>

        // Show error message if there was an error
        <?php if (isset($error_message)): ?>
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: '<?php echo addslashes($error_message); ?>'
        });
        <?php endif; ?>
    </script>

    <?php include 'layout.php'; ?>
</body>
</html>

<?php
$content = ob_get_clean();
echo $content;
?>
