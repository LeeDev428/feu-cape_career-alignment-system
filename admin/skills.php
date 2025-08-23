<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}

$current_page = 'skills';
$page_title = 'Manage Skills';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle skill deletion
    if (isset($_POST['delete_skill'])) {
        $skill_id = $_POST['skill_id'];
        
        // Delete course-skill relationships first
        $stmt = $pdo->prepare("DELETE FROM course_skills WHERE skill_id = ?");
        $stmt->execute([$skill_id]);
        
        // Delete skill categories
        $stmt = $pdo->prepare("DELETE FROM skill_categories WHERE skill_id = ?");
        $stmt->execute([$skill_id]);
        
        // Delete the skill
        $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ?");
        $stmt->execute([$skill_id]);
        
        $success_message = "Skill deleted successfully!";
    }
    
    // Handle skill editing
    if (isset($_POST['edit_skill'])) {
        $skill_id = $_POST['skill_id'];
        $skill_name = trim($_POST['skill_name']);
        $description = trim($_POST['description']);
        
        if (!empty($skill_name)) {
            // Check if skill name already exists (excluding current skill)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM skills WHERE skill_name = ? AND id != ?");
            $stmt->execute([$skill_name, $skill_id]);
            
            if ($stmt->fetchColumn() == 0) {
                // Update skill
                $stmt = $pdo->prepare("UPDATE skills SET skill_name = ?, skill_description = ? WHERE id = ?");
                $stmt->execute([$skill_name, $description, $skill_id]);
                
                $success_message = "Skill updated successfully!";
            } else {
                $error_message = "Skill name already exists!";
            }
        } else {
            $error_message = "Skill name is required!";
        }
    }
    
    // Handle new skill addition
    if (isset($_POST['add_skill'])) {
        $skill_name = trim($_POST['skill_name']);
        $description = trim($_POST['description']);
        
        if (!empty($skill_name)) {
            // Check if skill already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM skills WHERE skill_name = ?");
            $stmt->execute([$skill_name]);
            
            if ($stmt->fetchColumn() == 0) {
                // Insert new skill
                $stmt = $pdo->prepare("INSERT INTO skills (skill_name, skill_description) VALUES (?, ?)");
                $stmt->execute([$skill_name, $description]);
                
                $success_message = "Skill added successfully!";
            } else {
                $error_message = "Skill already exists!";
            }
        } else {
            $error_message = "Skill name is required!";
        }
    }
    
    // Handle quick add for popular skills
    if (isset($_POST['quick_add_skills'])) {
        $popular_skills = [
            'Programming', 'Database Management', 'Web Development', 'Mobile Development',
            'Network Administration', 'Cybersecurity', 'Data Analysis', 'Project Management',
            'Software Engineering', 'System Analysis', 'Machine Learning', 'Algorithms',
            'Hardware Design', 'Cloud Computing', 'DevOps', 'UI/UX Design',
            'Technical Writing', 'Quality Assurance', 'API Development', 'Version Control'
        ];
        
        $added_count = 0;
        foreach ($popular_skills as $skill_name) {
            // Check if skill already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM skills WHERE skill_name = ?");
            $stmt->execute([$skill_name]);
            
            if ($stmt->fetchColumn() == 0) {
                // Insert new skill
                $stmt = $pdo->prepare("INSERT INTO skills (skill_name, skill_description) VALUES (?, ?)");
                $stmt->execute([$skill_name, "Essential skill for technology professionals"]);
                $added_count++;
            }
        }
        
        if ($added_count > 0) {
            $success_message = "Added {$added_count} popular skills successfully!";
        } else {
            $info_message = "All popular skills are already in the system.";
        }
    }
    
    // Get all skills with their associated courses
    $stmt = $pdo->query("
        SELECT s.*, 
               GROUP_CONCAT(c.course_code SEPARATOR ', ') as courses,
               COUNT(cs.course_id) as course_count
        FROM skills s
        LEFT JOIN course_skills cs ON s.id = cs.skill_id
        LEFT JOIN courses c ON cs.course_id = c.id
        GROUP BY s.id
        ORDER BY s.skill_name
    ");
    $skills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all courses for association
    $stmt = $pdo->query("SELECT * FROM courses ORDER BY course_code");
    $all_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

ob_start();
?>

<!-- Page Content for Layout -->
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
            --info-color: #17a2b8;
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

        .stats-card.info .icon {
            background: linear-gradient(135deg, var(--info-color), #20c997);
            color: white;
        }

        .stats-card.success .icon {
            background: linear-gradient(135deg, var(--success-color), #20c997);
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

        .btn-info-modern {
            background: linear-gradient(135deg, var(--info-color), #20c997);
            color: white;
        }

        .btn-info-modern:hover {
            background: linear-gradient(135deg, #20c997, var(--info-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.3);
            color: white;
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

        .skill-card {
            background: white;
            border-radius: 15px;
            border: 1px solid var(--border-color);
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden;
            height: 100%;
        }

        .skill-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .skill-card-header {
            background: linear-gradient(135deg, var(--info-color), #20c997);
            color: white;
            padding: 1.5rem;
        }

        .skill-card-body {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .skill-courses {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
            flex-grow: 1;
        }

        .badge-modern {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .badge-courses {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .badge-skill {
            background: linear-gradient(135deg, var(--info-color), #20c997);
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

        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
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
            
            .skill-card-body {
                padding: 1rem;
            }
        }
    </style>

    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header fade-in-up">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-cogs me-3"></i>Skills Management</h1>
                    <p>Manage technical skills and their course associations</p>
                </div>
                <button class="btn btn-light btn-modern" data-bs-toggle="modal" data-bs-target="#addSkillModal">
                    <i class="fas fa-plus me-2"></i>Add New Skill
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

        <?php if (isset($info_message)): ?>
            <div class="alert alert-info alert-modern fade-in-up" role="alert">
                <i class="fas fa-info-circle me-2"></i><?php echo htmlspecialchars($info_message); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4 fade-in-up">
            <div class="col-md-4 mb-3">
                <div class="stats-card primary">
                    <div class="icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <h3><?php echo count($skills); ?></h3>
                    <p>Total Skills</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card info">
                    <div class="icon">
                        <i class="fas fa-link"></i>
                    </div>
                    <h3><?php 
                        $total_mappings = 0;
                        foreach ($skills as $skill) {
                            $total_mappings += $skill['course_count'];
                        }
                        echo $total_mappings;
                    ?></h3>
                    <p>Course Mappings</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card success">
                    <div class="icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3><?php echo count($all_courses); ?></h3>
                    <p>Available Courses</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions fade-in-up">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    <p class="text-muted mb-0">Add popular skills or perform bulk operations</p>
                </div>
                <div>
                    <form method="post" action="" class="d-inline">
                        <button type="submit" name="quick_add_skills" class="btn btn-info-modern btn-modern" 
                                onclick="return confirm('This will add 20 popular technology skills. Continue?')">
                            <i class="fas fa-magic me-2"></i>Add Popular Skills
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="search-container fade-in-up">
            <div class="search-icon">
                <i class="fas fa-search"></i>
            </div>
            <input type="text" id="skillSearch" class="form-control form-control-modern" placeholder="Search skills by name, description, or associated courses...">
        </div>

        <!-- Skills Grid -->
        <div class="row" id="skillsContainer">
            <?php foreach ($skills as $skill): ?>
                <div class="col-lg-6 col-xl-4 mb-4 skill-item fade-in-up" 
                     data-skill-name="<?php echo htmlspecialchars(strtolower($skill['skill_name'])); ?>"
                     data-skill-description="<?php echo htmlspecialchars(strtolower($skill['skill_description'] ?? '')); ?>"
                     data-skill-courses="<?php echo htmlspecialchars(strtolower($skill['courses'] ?? '')); ?>">
                    <div class="skill-card">
                        <div class="skill-card-header">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($skill['skill_name']); ?></h5>
                                    <span class="badge badge-courses"><?php echo $skill['course_count']; ?> Courses</span>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-light btn-sm" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="#" onclick="editSkill(<?php echo $skill['id']; ?>)">
                                                <i class="fas fa-edit me-2"></i>Edit
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="#" onclick="deleteSkill(<?php echo $skill['id']; ?>, '<?php echo htmlspecialchars($skill['skill_name']); ?>')">
                                                <i class="fas fa-trash me-2"></i>Delete
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="skill-card-body">
                            <?php if (!empty($skill['skill_description'])): ?>
                                <p class="skill-description text-muted mb-3"><?php echo htmlspecialchars($skill['skill_description']); ?></p>
                            <?php endif; ?>
                            <div class="skill-courses">
                                <h6><i class="fas fa-graduation-cap me-2"></i>Associated Courses</h6>
                                <?php if (!empty($skill['courses'])): ?>
                                    <div class="courses-list">
                                        <?php 
                                        $courses_array = explode(', ', $skill['courses']);
                                        foreach ($courses_array as $course): 
                                        ?>
                                            <span class="badge badge-skill me-1 mb-1"><?php echo htmlspecialchars($course); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted mb-0"><em>No courses assigned</em></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($skills)): ?>
            <div class="text-center py-5 fade-in-up">
                <i class="fas fa-cogs fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No skills found</h4>
                <p class="text-muted">Start by adding your first skill to the system.</p>
                <button class="btn btn-primary-modern btn-modern" data-bs-toggle="modal" data-bs-target="#addSkillModal">
                    <i class="fas fa-plus me-2"></i>Add First Skill
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Skill Modal -->
    <div class="modal fade modal-modern" id="addSkillModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Skill</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <div class="form-floating-modern">
                                <input type="text" class="form-control form-control-modern" name="skill_name" id="skill_name" placeholder=" " required>
                                <label for="skill_name">Skill Name *</label>
                            </div>
                            <small class="text-muted">e.g., Programming, Database Management, Web Development</small>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control form-control-modern" name="description" id="description" rows="3" placeholder="Brief description of the skill..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_skill" class="btn btn-primary-modern btn-modern">
                            <i class="fas fa-plus me-2"></i>Add Skill
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Skill Modal -->
    <div class="modal fade modal-modern" id="editSkillModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Skill</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" action="">
                    <input type="hidden" name="skill_id" id="edit_skill_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <div class="form-floating-modern">
                                <input type="text" class="form-control form-control-modern" name="skill_name" id="edit_skill_name" placeholder=" " required>
                                <label for="edit_skill_name">Skill Name *</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control form-control-modern" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_skill" class="btn btn-success-modern btn-modern">
                            <i class="fas fa-save me-2"></i>Update Skill
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php
$content = ob_get_clean();

// Custom JavaScript for this page
$custom_js = '<script>
        // Skills data for JavaScript
        const skillsData = ' . json_encode($skills) . ';

        // Search functionality
        document.getElementById("skillSearch").addEventListener("input", function() {
            const searchTerm = this.value.toLowerCase();
            const skillItems = document.querySelectorAll(".skill-item");
            
            skillItems.forEach(item => {
                const skillName = item.dataset.skillName;
                const skillDescription = item.dataset.skillDescription;
                const skillCourses = item.dataset.skillCourses;
                
                if (skillName.includes(searchTerm) || 
                    skillDescription.includes(searchTerm) || 
                    skillCourses.includes(searchTerm)) {
                    item.style.display = "block";
                } else {
                    item.style.display = "none";
                }
            });
        });

        // Edit skill function
        function editSkill(skillId) {
            const skill = skillsData.find(s => s.id == skillId);
            if (!skill) return;

            // Populate form fields
            document.getElementById("edit_skill_id").value = skill.id;
            document.getElementById("edit_skill_name").value = skill.skill_name;
            document.getElementById("edit_description").value = skill.skill_description || "";

            // Show modal
            new bootstrap.Modal(document.getElementById("editSkillModal")).show();
        }

        // Delete skill function
        function deleteSkill(skillId, skillName) {
            Swal.fire({
                title: "Are you sure?",
                text: `This will permanently delete the skill "${skillName}" and all its course associations.`,
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#dc3545",
                cancelButtonColor: "#6c757d",
                confirmButtonText: "Yes, delete it!",
                cancelButtonText: "Cancel"
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create and submit form
                    const form = document.createElement("form");
                    form.method = "post";
                    form.action = "";
                    
                    const skillIdInput = document.createElement("input");
                    skillIdInput.type = "hidden";
                    skillIdInput.name = "skill_id";
                    skillIdInput.value = skillId;
                    
                    const deleteInput = document.createElement("input");
                    deleteInput.type = "hidden";
                    deleteInput.name = "delete_skill";
                    deleteInput.value = "1";
                    
                    form.appendChild(skillIdInput);
                    form.appendChild(deleteInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Animation on scroll
        function animateOnScroll() {
            const elements = document.querySelectorAll(".fade-in-up");
            elements.forEach(el => {
                const elementTop = el.getBoundingClientRect().top;
                const elementVisible = 150;
                
                if (elementTop < window.innerHeight - elementVisible) {
                    el.classList.add("animate");
                }
            });
        }

        window.addEventListener("scroll", animateOnScroll);
        window.addEventListener("load", animateOnScroll);

        // Form validation
        document.querySelectorAll("form").forEach(form => {
            form.addEventListener("submit", function(e) {
                const requiredFields = form.querySelectorAll("[required]");
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add("is-invalid");
                    } else {
                        field.classList.remove("is-invalid");
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    Swal.fire("Error", "Please fill in all required fields", "error");
                }
            });
        });';

// Add success/error/info messages if they exist
if (isset($success_message)) {
    $custom_js .= '
        // Show success message
        Swal.fire({
            icon: "success",
            title: "Success!",
            text: "' . addslashes($success_message) . '",
            timer: 3000,
            showConfirmButton: false
        });';
}

if (isset($error_message)) {
    $custom_js .= '
        // Show error message
        Swal.fire({
            icon: "error",
            title: "Error!",
            text: "' . addslashes($error_message) . '"
        });';
}

if (isset($info_message)) {
    $custom_js .= '
        // Show info message
        Swal.fire({
            icon: "info",
            title: "Information",
            text: "' . addslashes($info_message) . '",
            timer: 3000,
            showConfirmButton: false
        });';
}

$custom_js .= '</script>';

include 'layout.php';
?>
