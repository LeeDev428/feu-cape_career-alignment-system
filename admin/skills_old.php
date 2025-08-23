<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}

$current_page = 'skills';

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
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

ob_start();
?>

<div class="page-header">
    <h1><i class="fas fa-cogs"></i> Skills Management</h1>
    <p>Manage skills that are associated with courses and used for career recommendations</p>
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
            <h3><i class="fas fa-plus"></i> Add New Skill</h3>
        </div>
        <div class="card-body">
            <form method="POST" class="skill-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="skill_name">Skill Name *</label>
                        <input type="text" id="skill_name" name="skill_name" required 
                               placeholder="e.g., Programming, Database Management">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" 
                                  placeholder="Brief description of the skill..."></textarea>
                    </div>
                </div>
                
                <button type="submit" name="add_skill" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Skill
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Existing Skills</h3>
        </div>
        <div class="card-body">
            <?php if (empty($skills)): ?>
            <div class="empty-state">
                <i class="fas fa-cogs"></i>
                <h4>No Skills Added</h4>
                <p>Start by adding your first skill above.</p>
            </div>
            <?php else: ?>
            <div class="skills-table-container">
                <table class="skills-table">
                    <thead>
                        <tr>
                            <th>Skill Name</th>
                            <th>Description</th>
                            <th>Associated Courses</th>
                            <th>Course Count</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($skills as $skill): ?>
                        <tr>
                            <td>
                                <strong class="skill-name"><?php echo htmlspecialchars($skill['skill_name']); ?></strong>
                            </td>
                            <td class="description-cell">
                                <?php echo htmlspecialchars($skill['skill_description'] ?: 'No description'); ?>
                            </td>
                            <td>
                                <?php if ($skill['courses']): ?>
                                <div class="course-tags">
                                    <?php foreach (explode(', ', $skill['courses']) as $course): ?>
                                    <span class="course-tag"><?php echo htmlspecialchars($course); ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <span class="no-courses">Not assigned to any course</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="course-count"><?php echo $skill['course_count']; ?></span>
                            </td>
                            <td>
                                <form method="POST" class="delete-form" 
                                      onsubmit="return confirm('Are you sure you want to delete this skill? This will also remove it from all associated courses.')">
                                    <input type="hidden" name="skill_id" value="<?php echo $skill['id']; ?>">
                                    <button type="submit" name="delete_skill" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Add Popular Skills -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-magic"></i> Quick Add Popular Skills</h3>
        </div>
        <div class="card-body">
            <p>Click to quickly add common skills for technology programs:</p>
            <div class="quick-skills">
                <?php
                $popular_skills = [
                    'Programming' => 'Software development and coding skills',
                    'Database Management' => 'Design and maintain database systems',
                    'Network Administration' => 'Manage and secure computer networks',
                    'System Analysis' => 'Analyze and design information systems',
                    'Software Engineering' => 'Apply engineering principles to software development',
                    'Web Development' => 'Create and maintain websites and web applications',
                    'Data Analysis' => 'Extract insights from data',
                    'Project Management' => 'Plan and execute technology projects',
                    'Cybersecurity' => 'Protect systems from digital threats',
                    'Mobile Development' => 'Create applications for mobile devices',
                    'Hardware Design' => 'Design and develop computer hardware',
                    'Algorithms' => 'Design efficient problem-solving procedures',
                    'Machine Learning' => 'Develop systems that learn from data',
                    'Cloud Computing' => 'Deploy and manage cloud-based solutions'
                ];

                // Check which skills already exist
                $existing_skills = array_column($skills, 'skill_name');
                
                foreach ($popular_skills as $skill_name => $description):
                    if (!in_array($skill_name, $existing_skills)):
                ?>
                <form method="POST" class="quick-skill-form">
                    <input type="hidden" name="skill_name" value="<?php echo $skill_name; ?>">
                    <input type="hidden" name="description" value="<?php echo $description; ?>">
                    <button type="submit" name="add_skill" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-plus"></i> <?php echo $skill_name; ?>
                    </button>
                </form>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
        </div>
    </div>

<style>
.skill-form .form-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.skills-table-container {
    overflow-x: auto;
}

.skills-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}

.skills-table th,
.skills-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #dee2e6;
    vertical-align: top;
}

.skills-table th {
    background: #f8f9fa;
    font-weight: 600;
    color: #495057;
}

.skills-table tbody tr:hover {
    background: #f8f9fa;
}

.skill-name {
    color: #4CAF50;
}

.description-cell {
    max-width: 250px;
    line-height: 1.4;
    color: #6c757d;
}

.course-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
}

.course-tag {
    background: #4CAF50;
    color: white;
    padding: 2px 6px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: 500;
}

.no-courses {
    color: #6c757d;
    font-style: italic;
    font-size: 0.9rem;
}

.course-count {
    background: #e9ecef;
    color: #495057;
    padding: 4px 8px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.9rem;
}

.delete-form {
    margin: 0;
}

.quick-skills {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.quick-skill-form {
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
    .skill-form .form-grid {
        grid-template-columns: 1fr;
    }
    
    .skills-table {
        font-size: 0.9rem;
    }
    
    .skills-table th,
    .skills-table td {
        padding: 8px;
    }
    
    .description-cell {
        max-width: 150px;
    }
}
</style>

<script>
// Auto-suggest descriptions for common skills
document.getElementById('skill_name').addEventListener('input', function() {
    const skillName = this.value;
    const descriptionField = document.getElementById('description');
    
    if (!descriptionField.value) {
        const suggestions = {
            'Programming': 'Software development and coding skills',
            'Database Management': 'Design and maintain database systems',
            'Network Administration': 'Manage and secure computer networks',
            'System Analysis': 'Analyze and design information systems',
            'Software Engineering': 'Apply engineering principles to software development',
            'Web Development': 'Create and maintain websites and web applications',
            'Data Analysis': 'Extract insights from data',
            'Project Management': 'Plan and execute technology projects',
            'Cybersecurity': 'Protect systems from digital threats',
            'Mobile Development': 'Create applications for mobile devices'
        };
        
        for (const [skill, description] of Object.entries(suggestions)) {
            if (skill.toLowerCase().includes(skillName.toLowerCase()) && skillName.length > 2) {
                descriptionField.value = description;
                break;
            }
        }
    }
});
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
