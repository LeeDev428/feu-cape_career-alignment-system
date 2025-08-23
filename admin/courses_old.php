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
               GROUP_CONCAT(s.skill_name SEPARATOR ', ') as skills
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

<div class="page-header">
    <h1><i class="fas fa-graduation-cap"></i> Course Management</h1>
    <p>Manage academic courses and their associated skills for the recommendation system</p>
</div>

    <?php if (isset($success_message)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
    </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-plus"></i> Add New Course</h3>
        </div>
        <div class="card-body">
            <form method="POST" class="course-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="course_code">Course Code *</label>
                        <input type="text" id="course_code" name="course_code" required 
                               placeholder="e.g., BSIT, BSCS, CPE">
                    </div>
                    
                    <div class="form-group">
                        <label for="course_name">Course Name *</label>
                        <input type="text" id="course_name" name="course_name" required 
                               placeholder="e.g., Bachelor of Science in Information Technology">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" 
                              placeholder="Brief description of the course..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Associated Skills</label>
                    <div class="skills-grid">
                        <?php foreach ($all_skills as $skill): ?>
                        <label class="skill-checkbox">
                            <input type="checkbox" name="skills[]" value="<?php echo $skill['id']; ?>">
                            <span class="checkmark"></span>
                            <?php echo htmlspecialchars($skill['skill_name']); ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <button type="submit" name="add_course" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Course
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Existing Courses</h3>
        </div>
        <div class="card-body">
            <?php if (empty($courses)): ?>
            <div class="empty-state">
                <i class="fas fa-graduation-cap"></i>
                <h4>No Courses Added</h4>
                <p>Start by adding your first academic course above.</p>
            </div>
            <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($courses as $course): ?>
                <div class="course-card">
                    <div class="course-header">
                        <h4><?php echo htmlspecialchars($course['course_code']); ?></h4>
                        <form method="POST" class="delete-form" 
                              onsubmit="return confirm('Are you sure you want to delete this course? This will also remove all associated skill relationships.')">
                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                            <button type="submit" name="delete_course" class="btn btn-danger btn-sm">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                    
                    <h5><?php echo htmlspecialchars($course['course_name']); ?></h5>
                    
                    <?php if ($course['course_description']): ?>
                    <p class="course-description"><?php echo htmlspecialchars($course['course_description']); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($course['skills']): ?>
                    <div class="skills-list">
                        <strong>Associated Skills:</strong>
                        <div class="skills-tags">
                            <?php foreach (explode(', ', $course['skills']) as $skill): ?>
                            <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

<style>
.course-form .form-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.skills-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.skill-checkbox {
    display: flex;
    align-items: center;
    padding: 8px 12px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
}

.skill-checkbox:hover {
    background: #e9ecef;
    border-color: #4CAF50;
}

.skill-checkbox input[type="checkbox"] {
    display: none;
}

.checkmark {
    width: 18px;
    height: 18px;
    background: white;
    border: 2px solid #ddd;
    border-radius: 3px;
    margin-right: 8px;
    position: relative;
    transition: all 0.3s;
}

.skill-checkbox input[type="checkbox"]:checked + .checkmark {
    background: #4CAF50;
    border-color: #4CAF50;
}

.skill-checkbox input[type="checkbox"]:checked + .checkmark::after {
    content: '✓';
    position: absolute;
    top: -2px;
    left: 2px;
    color: white;
    font-weight: bold;
    font-size: 12px;
}

.courses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
}

.course-card {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 1.5rem;
    background: #f8f9fa;
    transition: all 0.3s;
}

.course-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.course-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.course-header h4 {
    color: #4CAF50;
    margin: 0;
    font-weight: bold;
}

.course-description {
    color: #6c757d;
    margin: 1rem 0;
    line-height: 1.5;
}

.skills-list {
    margin-top: 1rem;
}

.skills-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.skill-tag {
    background: #4CAF50;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
}

.delete-form {
    margin: 0;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: #dee2e6;
}

@media (max-width: 768px) {
    .course-form .form-grid {
        grid-template-columns: 1fr;
    }
    
    .skills-grid {
        grid-template-columns: 1fr;
    }
    
    .courses-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Auto-generate course name suggestions based on course code
document.getElementById('course_code').addEventListener('input', function() {
    const code = this.value.toUpperCase();
    const nameField = document.getElementById('course_name');
    
    if (!nameField.value) {
        const suggestions = {
            'BSIT': 'Bachelor of Science in Information Technology',
            'BSCS': 'Bachelor of Science in Computer Science',
            'CPE': 'Computer Engineering',
            'BSIS': 'Bachelor of Science in Information Systems',
            'BSE': 'Bachelor of Science in Engineering',
            'BSEE': 'Bachelor of Science in Electrical Engineering',
            'BSCE': 'Bachelor of Science in Civil Engineering',
            'BSME': 'Bachelor of Science in Mechanical Engineering'
        };
        
        if (suggestions[code]) {
            nameField.value = suggestions[code];
        }
    }
});
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
