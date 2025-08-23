<?php
require_once '../config.php';

// Check if user is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}

$current_page = 'questions';
$page_title = 'Manage Assessment Questions';
$page_subtitle = 'Create and manage questions for career assessment';

// Initialize messages
$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if (isset($_POST['add_question'])) {
            // Add new question
            $question_text = trim($_POST['question_text']);
            $category = trim($_POST['category']);
            $choices = $_POST['choices'];
            $choice_values = $_POST['choice_values'];
            $correct_answer = !empty($_POST['correct_answer']) ? (int)$_POST['correct_answer'] : null;
            
            // Validation
            if (empty($question_text)) {
                $error_message = "Question text is required.";
            } elseif (empty($choices[0]) || empty($choices[1])) {
                $error_message = "At least two choices are required.";
            } else {
                $pdo->beginTransaction();
                
                try {
                    // Insert question
                    $stmt = $pdo->prepare("INSERT INTO assessment_questions (question_text, category, created_by) VALUES (?, ?, ?)");
                    $stmt->execute([$question_text, $category, $_SESSION['user_id']]);
                    $question_id = $pdo->lastInsertId();
                    
                    // Insert choices
                    $stmt = $pdo->prepare("INSERT INTO question_choices (question_id, choice_text, choice_value) VALUES (?, ?, ?)");
                    $correct_choice_id = null;
                    
                    foreach ($choices as $index => $choice_text) {
                        $choice_text = trim($choice_text);
                        if (!empty($choice_text)) {
                            $choice_value = isset($choice_values[$index]) ? (int)$choice_values[$index] : ($index + 1);
                            $stmt->execute([$question_id, $choice_text, $choice_value]);
                            
                            // Store the choice ID if this is the correct answer
                            if ($correct_answer === ($index + 1)) {
                                $correct_choice_id = $pdo->lastInsertId();
                            }
                        }
                    }
                    
                    // Update question with correct answer if specified
                    if ($correct_choice_id) {
                        $stmt = $pdo->prepare("UPDATE assessment_questions SET correct_choice_id = ? WHERE id = ?");
                        $stmt->execute([$correct_choice_id, $question_id]);
                    }
                    
                    $pdo->commit();
                    $success_message = "Question added successfully!";
                    
                    // Clear form data by redirecting
                    header("Location: questions.php?success=1");
                    exit();
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
            
        } elseif (isset($_POST['delete_question'])) {
            // Delete question (soft delete)
            $question_id = (int)$_POST['question_id'];
            
            $pdo->beginTransaction();
            try {
                // Soft delete question
                $stmt = $pdo->prepare("UPDATE assessment_questions SET is_active = 0 WHERE id = ?");
                $stmt->execute([$question_id]);
                
                // Soft delete choices
                $stmt = $pdo->prepare("UPDATE question_choices SET is_active = 0 WHERE question_id = ?");
                $stmt->execute([$question_id]);
                
                $pdo->commit();
                $success_message = "Question deleted successfully!";
                
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
        
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Question added successfully!";
}

// Get existing questions with their choices
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all available skills for the category dropdown
    $stmt = $pdo->query("SELECT * FROM skills ORDER BY skill_name");
    $available_skills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("
        SELECT q.*, 
               COUNT(c.id) as choice_count,
               u.first_name, u.last_name
        FROM assessment_questions q 
        LEFT JOIN question_choices c ON q.id = c.question_id AND c.is_active = 1
        LEFT JOIN users u ON q.created_by = u.id
        WHERE q.is_active = 1 
        GROUP BY q.id 
        ORDER BY q.created_at DESC
    ");
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $questions = [];
    $available_skills = [];
    $error_message = "Could not load questions: " . $e->getMessage();
}

ob_start();
?>

<!-- Success/Error Messages -->
<?php if (!empty($success_message)): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
</div>
<?php endif; ?>

<?php if (!empty($error_message)): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
</div>
<?php endif; ?>

<style>
/* Additional styles for questions page */
.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.5rem;
    display: block;
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
    background-color: #fff;
}

.form-control:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-select {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    background-color: #fff;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m1 6 7 7 7-7'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    background-size: 16px 12px;
    padding-right: 2.5rem;
}

.form-text {
    font-size: 0.875rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.choice-row {
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1rem;
    transition: all 0.3s;
}

.choice-row:hover {
    border-color: #3498db;
    box-shadow: 0 2px 10px rgba(52, 152, 219, 0.1);
}

.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s;
    cursor: pointer;
    font-size: 1rem;
}

.btn-primary {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
}

.btn-outline-primary {
    background: transparent;
    color: #3498db;
    border: 2px solid #3498db;
}

.btn-outline-primary:hover {
    background: #3498db;
    color: white;
}

.btn-outline-danger {
    background: transparent;
    color: #e74c3c;
    border: 2px solid #e74c3c;
    padding: 0.5rem 1rem;
}

.btn-outline-danger:hover {
    background: #e74c3c;
    color: white;
}

.btn-outline-info {
    background: transparent;
    color: #17a2b8;
    border: 2px solid #17a2b8;
    padding: 0.5rem 1rem;
}

.btn-outline-info:hover {
    background: #17a2b8;
    color: white;
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: 10px;
    border: none;
    margin-bottom: 2rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.alert-success {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
    box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
}

.alert-danger {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
}

.card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    border: none;
    margin-bottom: 2rem;
    overflow: hidden;
}

.card-header {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    padding: 1.5rem 2rem;
    border-bottom: 1px solid #dee2e6;
}

.card-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.card-body {
    padding: 2rem;
}

.row {
    display: flex;
    flex-wrap: wrap;
    margin: 0 -0.75rem;
}

.col-md-8 {
    flex: 0 0 66.666667%;
    max-width: 66.666667%;
    padding: 0 0.75rem;
}

.col-md-4 {
    flex: 0 0 33.333333%;
    max-width: 33.333333%;
    padding: 0 0.75rem;
}

.col-md-3 {
    flex: 0 0 25%;
    max-width: 25%;
    padding: 0 0.75rem;
}

.col-md-1 {
    flex: 0 0 8.333333%;
    max-width: 8.333333%;
    padding: 0 0.75rem;
}

.col-md-6 {
    flex: 0 0 50%;
    max-width: 50%;
    padding: 0 0.75rem;
}

.col-lg-4 {
    flex: 0 0 33.333333%;
    max-width: 33.333333%;
    padding: 0 0.75rem;
}

.mb-2 { margin-bottom: 0.5rem; }
.mb-3 { margin-bottom: 1rem; }
.mb-4 { margin-bottom: 1.5rem; }

.h-100 { height: 100%; }

.d-flex { display: flex; }
.justify-content-between { justify-content: space-between; }
.align-items-start { align-items: flex-start; }
.align-items-center { align-items: center; }

.text-center { text-align: center; }
.text-muted { color: #6c757d; }

.py-5 { padding: 3rem 0; }

.badge {
    display: inline-block;
    padding: 0.35em 0.65em;
    font-size: 0.75em;
    font-weight: 700;
    line-height: 1;
    color: #fff;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 0.375rem;
}

.bg-primary { background-color: #3498db !important; }

.btn-group {
    display: inline-flex;
    vertical-align: middle;
    gap: 0.25rem;
}

.d-inline { display: inline; }

.question-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-top: 1.5rem;
}

.question-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    padding: 1.5rem;
    border: 2px solid #f8f9fa;
    transition: all 0.3s;
}

.question-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    border-color: #3498db;
}

.question-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.question-header h6 {
    font-size: 1rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
}

.question-content {
    margin-bottom: 1rem;
}

.question-content p {
    color: #34495e;
    line-height: 1.5;
    margin: 0;
}

.question-meta {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    font-size: 0.875rem;
    color: #7f8c8d;
}

.question-actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
}

.no-questions-state {
    text-align: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: 12px;
    margin: 2rem 0;
}

.no-questions-state i {
    font-size: 4rem;
    color: #bdc3c7;
    margin-bottom: 1rem;
}

.no-questions-state h5 {
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.no-questions-state p {
    color: #7f8c8d;
    margin: 0;
}

@media (max-width: 768px) {
    .col-md-8, .col-md-4, .col-md-3, .col-md-1, .col-md-6, .col-lg-4 {
        flex: 0 0 100%;
        max-width: 100%;
        margin-bottom: 1rem;
    }
    
    .question-grid {
        grid-template-columns: 1fr;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    .question-header {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .question-actions {
        justify-content: center;
    }
}
</style>

<!-- Add New Question Form -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title">
            <i class="fas fa-plus-circle"></i> Add New Question
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" id="question-form">
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group">
                        <label for="question_text" class="form-label">Question Text *</label>
                        <textarea id="question_text" name="question_text" class="form-control" rows="3" required 
                                  placeholder="Enter the assessment question..."></textarea>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="category" class="form-label">Category (Skill)*</label>
                        <select id="category" name="category" class="form-control" required>
                            <option value="">Select a skill category...</option>
                            <?php foreach ($available_skills as $skill): ?>
                            <option value="<?php echo htmlspecialchars($skill['skill_name']); ?>">
                                <?php echo htmlspecialchars($skill['skill_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Categories are based on available skills</small>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Answer Choices *</label>
                <div id="choices-container">
                    <div class="choice-row">
                        <div class="row">
                            <div class="col-md-8">
                                <input type="text" name="choices[]" class="form-control" placeholder="Choice 1" required>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="choice_values[]" class="form-control" placeholder="Weight (1-5)" min="1" max="5" value="1" title="For subjective questions only - weight of this choice">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger remove-choice" style="display: none;">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="choice-row">
                        <div class="row">
                            <div class="col-md-8">
                                <input type="text" name="choices[]" class="form-control" placeholder="Choice 2" required>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="choice_values[]" class="form-control" placeholder="Weight (1-5)" min="1" max="5" value="2" title="For subjective questions only - weight of this choice">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger remove-choice" style="display: none;">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="button" id="add-choice" class="btn btn-outline-primary">
                    <i class="fas fa-plus"></i> Add Another Choice
                </button>
                <div class="form-text" style="margin-top: 0.5rem;">
                    <strong>Note:</strong> The "Weight" field is only used for subjective questions (where no correct answer is specified). 
                    For questions with a correct answer, scoring is based on correctness (5 points for correct, 0 for incorrect).
                </div>
            </div>

            <div class="form-group">
                <label for="correct_answer" class="form-label">Correct Answer (Optional)</label>
                <select id="correct_answer" name="correct_answer" class="form-select">
                    <option value="">-- No specific correct answer (subjective) --</option>
                    <option value="1">Choice 1</option>
                    <option value="2">Choice 2</option>
                </select>
                <div class="form-text">
                    <strong>Important:</strong> If you select a correct answer, students will get 5 points for correct choice and 0 points for incorrect choices. 
                    If no correct answer is selected, students will get points based on the "Weight" values you assigned to each choice.
                </div>
            </div>
            
            <button type="submit" name="add_question" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Question
            </button>
        </form>
    </div>
</div>

<!-- Existing Questions -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title">
            <i class="fas fa-list"></i> Existing Questions (<?php echo count($questions); ?>)
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($questions)): ?>
        <div class="no-questions-state">
            <i class="fas fa-question-circle"></i>
            <h5>No questions found</h5>
            <p>Create your first assessment question above.</p>
        </div>
        <?php else: ?>
        <div class="question-grid">
            <?php foreach ($questions as $question): ?>
            <div class="question-card">
                <div class="question-header">
                    <h6>Question #<?php echo $question['id']; ?></h6>
                    <?php if ($question['category']): ?>
                    <span class="badge bg-primary"><?php echo htmlspecialchars($question['category']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="question-content">
                    <p><?php echo htmlspecialchars($question['question_text']); ?></p>
                </div>
                <div class="question-meta">
                    <span><i class="fas fa-list"></i> <?php echo $question['choice_count']; ?> choices</span>
                    <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($question['created_at'])); ?></span>
                </div>
                <div class="question-actions">
                    <button class="btn btn-outline-info view-choices" 
                            data-question-id="<?php echo $question['id']; ?>"
                            onclick="viewChoices(<?php echo $question['id']; ?>)">
                        <i class="fas fa-eye"></i>
                    </button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this question?')">
                        <input type="hidden" name="question_id" value="<?php echo $question['id']; ?>">
                        <button type="submit" name="delete_question" class="btn btn-outline-danger">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- View Choices Modal -->
<div id="viewChoicesModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div style="background-color: white; margin: 5% auto; padding: 0; width: 80%; max-width: 600px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <div style="padding: 1.5rem 2rem; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #f8f9fa, #e9ecef); border-radius: 15px 15px 0 0;">
            <h5 style="margin: 0; color: #2c3e50; font-weight: 700;">Question Choices</h5>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #6c757d;">&times;</button>
        </div>
        <div id="modal-choices-content" style="padding: 2rem;">
            Loading...
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let choiceCount = 2;
    
    // Add choice functionality
    document.getElementById('add-choice').addEventListener('click', function() {
        choiceCount++;
        const container = document.getElementById('choices-container');
        const newChoice = document.createElement('div');
        newChoice.className = 'choice-row';
        newChoice.innerHTML = `
            <div class="row">
                <div class="col-md-8">
                    <input type="text" name="choices[]" class="form-control" placeholder="Choice ${choiceCount}">
                </div>
                <div class="col-md-3">
                    <input type="number" name="choice_values[]" class="form-control" placeholder="Weight (1-5)" min="1" max="5" value="${choiceCount}" title="For subjective questions only - weight of this choice">
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-danger remove-choice">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(newChoice);
        updateRemoveButtons();
        updateCorrectAnswerOptions();
    });
    
    // Remove choice functionality
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-choice')) {
            e.target.closest('.choice-row').remove();
            choiceCount--;
            updateRemoveButtons();
            updateCorrectAnswerOptions();
        }
    });
    
    function updateRemoveButtons() {
        const removeButtons = document.querySelectorAll('.remove-choice');
        const choiceRows = document.querySelectorAll('.choice-row');
        
        removeButtons.forEach(btn => {
            btn.style.display = choiceRows.length > 2 ? 'block' : 'none';
        });
    }
    
    function updateCorrectAnswerOptions() {
        const select = document.getElementById('correct_answer');
        const choiceRows = document.querySelectorAll('.choice-row');
        
        // Clear existing options except the first one
        while (select.children.length > 1) {
            select.removeChild(select.lastChild);
        }
        
        // Add options for each choice
        choiceRows.forEach((row, index) => {
            const option = document.createElement('option');
            option.value = index + 1;
            option.textContent = `Choice ${index + 1}`;
            select.appendChild(option);
        });
    }
    
    // Initialize
    updateRemoveButtons();
});

function viewChoices(questionId) {
    const modal = document.getElementById('viewChoicesModal');
    const content = document.getElementById('modal-choices-content');
    content.innerHTML = 'Loading...';
    modal.style.display = 'block';
    
    fetch('get_choices.php?question_id=' + questionId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = '<div style="display: flex; flex-direction: column; gap: 1rem;">';
                data.choices.forEach((choice, index) => {
                    html += `
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: #f8f9fa; border-radius: 8px; border: 2px solid #e9ecef;">
                            <span style="font-weight: 500; color: #2c3e50;">${choice.choice_text}</span>
                            <span style="background: #3498db; color: white; padding: 0.25rem 0.75rem; border-radius: 15px; font-size: 0.875rem; font-weight: 600;">Value: ${choice.choice_value}</span>
                        </div>
                    `;
                });
                html += '</div>';
                content.innerHTML = html;
            } else {
                content.innerHTML = '<div style="text-align: center; color: #e74c3c; padding: 2rem;"><i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 1rem;"></i><br>Error loading choices</div>';
            }
        })
        .catch(error => {
            content.innerHTML = '<div style="text-align: center; color: #e74c3c; padding: 2rem;"><i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 1rem;"></i><br>Error loading choices</div>';
        });
}

function closeModal() {
    document.getElementById('viewChoicesModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('viewChoicesModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
