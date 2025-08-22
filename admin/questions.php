<?php
require_once '../config.php';

$current_page = 'questions';
$page_title = 'Manage Assessment Questions';
$page_subtitle = 'Create and manage questions for career assessment';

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
            
            if (!empty($question_text) && !empty($choices[0])) {
                $pdo->beginTransaction();
                
                // Insert question
                $stmt = $pdo->prepare("INSERT INTO assessment_questions (question_text, category, created_by) VALUES (?, ?, ?)");
                $stmt->execute([$question_text, $category, $_SESSION['user_id']]);
                $question_id = $pdo->lastInsertId();
                
                // Insert choices
                $stmt = $pdo->prepare("INSERT INTO question_choices (question_id, choice_text, choice_value) VALUES (?, ?, ?)");
                foreach ($choices as $index => $choice_text) {
                    if (!empty(trim($choice_text))) {
                        $choice_value = isset($choice_values[$index]) ? (int)$choice_values[$index] : ($index + 1);
                        $stmt->execute([$question_id, trim($choice_text), $choice_value]);
                    }
                }
                
                $pdo->commit();
                $success_message = "Question added successfully!";
            } else {
                $error_message = "Please fill in the question text and at least one choice.";
            }
        } elseif (isset($_POST['delete_question'])) {
            // Delete question
            $question_id = (int)$_POST['question_id'];
            $stmt = $pdo->prepare("UPDATE assessment_questions SET is_active = 0 WHERE id = ?");
            $stmt->execute([$question_id]);
            $success_message = "Question deleted successfully!";
        }
        
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

// Get existing questions
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("
        SELECT q.*, COUNT(c.id) as choice_count 
        FROM assessment_questions q 
        LEFT JOIN question_choices c ON q.id = c.question_id AND c.is_active = 1
        WHERE q.is_active = 1 
        GROUP BY q.id 
        ORDER BY q.created_at DESC
    ");
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $questions = [];
    $error_message = "Could not load questions: " . $e->getMessage();
}

ob_start();
?>

<?php if (isset($success_message)): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="alert alert-error">
    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
</div>
<?php endif; ?>

<!-- Add New Question Form -->
<div class="question-form-section">
    <h2><i class="fas fa-plus-circle"></i> Add New Question</h2>
    
    <form method="POST" class="question-form">
        <div class="form-group">
            <label for="question_text">Question Text:</label>
            <textarea id="question_text" name="question_text" rows="3" required 
                      placeholder="Enter the assessment question..."></textarea>
        </div>
        
        <div class="form-group">
            <label for="category">Category:</label>
            <input type="text" id="category" name="category" 
                   placeholder="e.g., Technical Skills, Social Skills, etc.">
        </div>
        
        <div class="choices-section">
            <label>Answer Choices:</label>
            <div id="choices-container">
                <div class="choice-row">
                    <input type="text" name="choices[]" placeholder="Choice 1" required>
                    <input type="number" name="choice_values[]" placeholder="Value (1-5)" min="1" max="5" value="1">
                    <button type="button" class="remove-choice" style="display: none;">Remove</button>
                </div>
                <div class="choice-row">
                    <input type="text" name="choices[]" placeholder="Choice 2" required>
                    <input type="number" name="choice_values[]" placeholder="Value (1-5)" min="1" max="5" value="2">
                    <button type="button" class="remove-choice" style="display: none;">Remove</button>
                </div>
            </div>
            
            <button type="button" id="add-choice" class="btn btn-secondary">
                <i class="fas fa-plus"></i> Add Another Choice
            </button>
        </div>
        
        <button type="submit" name="add_question" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Question
        </button>
    </form>
</div>

<!-- Existing Questions -->
<div class="questions-list-section">
    <h2><i class="fas fa-list"></i> Existing Questions (<?php echo count($questions); ?>)</h2>
    
    <?php if (empty($questions)): ?>
    <div class="no-questions">
        <i class="fas fa-question-circle"></i>
        <p>No questions found. Create your first assessment question above.</p>
    </div>
    <?php else: ?>
    <div class="questions-grid">
        <?php foreach ($questions as $question): ?>
        <div class="question-card">
            <div class="question-header">
                <h3>Question #<?php echo $question['id']; ?></h3>
                <span class="category-badge"><?php echo htmlspecialchars($question['category'] ?: 'General'); ?></span>
            </div>
            
            <div class="question-content">
                <p><?php echo htmlspecialchars($question['question_text']); ?></p>
            </div>
            
            <div class="question-meta">
                <span><i class="fas fa-list"></i> <?php echo $question['choice_count']; ?> choices</span>
                <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($question['created_at'])); ?></span>
            </div>
            
            <div class="question-actions">
                <button class="btn btn-small btn-info view-choices" data-question-id="<?php echo $question['id']; ?>">
                    <i class="fas fa-eye"></i> View Choices
                </button>
                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this question?')">
                    <input type="hidden" name="question_id" value="<?php echo $question['id']; ?>">
                    <button type="submit" name="delete_question" class="btn btn-small btn-danger">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal for viewing choices -->
<div id="choices-modal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Question Choices</h3>
        <div id="choices-list"></div>
    </div>
</div>

<style>
.alert {
    padding: 1rem;
    border-radius: 5px;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
}

.alert i {
    margin-right: 10px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.question-form-section, .questions-list-section {
    margin-bottom: 3rem;
}

.question-form-section h2, .questions-list-section h2 {
    color: #2c3e50;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
}

.question-form-section h2 i, .questions-list-section h2 i {
    margin-right: 10px;
}

.question-form {
    background: #f8f9fa;
    padding: 2rem;
    border-radius: 10px;
    border: 2px solid #e9ecef;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: #2c3e50;
    font-weight: 500;
}

.form-group input, .form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}

.choices-section {
    margin-bottom: 1.5rem;
}

.choice-row {
    display: flex;
    gap: 10px;
    margin-bottom: 10px;
    align-items: center;
}

.choice-row input[type="text"] {
    flex: 1;
}

.choice-row input[type="number"] {
    width: 120px;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    font-size: 1rem;
    transition: all 0.3s;
}

.btn i {
    margin-right: 5px;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-primary:hover {
    background: #2980b9;
}

.btn-secondary {
    background: #95a5a6;
    color: white;
}

.btn-secondary:hover {
    background: #7f8c8d;
}

.btn-small {
    padding: 5px 10px;
    font-size: 0.9rem;
}

.btn-info {
    background: #17a2b8;
    color: white;
}

.btn-info:hover {
    background: #138496;
}

.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn-danger:hover {
    background: #c0392b;
}

.remove-choice {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 3px;
    cursor: pointer;
}

.questions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 1.5rem;
}

.question-card {
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 1.5rem;
    transition: all 0.3s;
}

.question-card:hover {
    border-color: #3498db;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.question-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.question-header h3 {
    color: #2c3e50;
    margin: 0;
}

.category-badge {
    background: #3498db;
    color: white;
    padding: 3px 8px;
    border-radius: 15px;
    font-size: 0.8rem;
}

.question-content p {
    color: #2c3e50;
    line-height: 1.5;
    margin-bottom: 1rem;
}

.question-meta {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    color: #7f8c8d;
    font-size: 0.9rem;
}

.question-actions {
    display: flex;
    gap: 10px;
}

.no-questions {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
}

.no-questions i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: #bdc3c7;
}

/* Modal styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 15% auto;
    padding: 20px;
    border-radius: 10px;
    width: 80%;
    max-width: 600px;
    position: relative;
}

.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    position: absolute;
    right: 15px;
    top: 10px;
}

.close:hover {
    color: black;
}

@media (max-width: 768px) {
    .questions-grid {
        grid-template-columns: 1fr;
    }
    
    .choice-row {
        flex-direction: column;
        align-items: stretch;
    }
    
    .choice-row input[type="number"] {
        width: 100%;
    }
}
</style>

<script>
// Add/Remove choice functionality
let choiceCount = 2;

document.getElementById('add-choice').addEventListener('click', function() {
    choiceCount++;
    const container = document.getElementById('choices-container');
    const choiceRow = document.createElement('div');
    choiceRow.className = 'choice-row';
    choiceRow.innerHTML = `
        <input type="text" name="choices[]" placeholder="Choice ${choiceCount}">
        <input type="number" name="choice_values[]" placeholder="Value (1-5)" min="1" max="5" value="${choiceCount}">
        <button type="button" class="remove-choice">Remove</button>
    `;
    container.appendChild(choiceRow);
    
    // Show remove buttons if more than 2 choices
    if (choiceCount > 2) {
        document.querySelectorAll('.remove-choice').forEach(btn => {
            btn.style.display = 'inline-block';
        });
    }
});

// Remove choice functionality
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-choice')) {
        e.target.parentElement.remove();
        choiceCount--;
        
        // Hide remove buttons if only 2 choices left
        if (choiceCount <= 2) {
            document.querySelectorAll('.remove-choice').forEach(btn => {
                btn.style.display = 'none';
            });
        }
    }
});

// View choices modal
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('view-choices') || e.target.parentElement.classList.contains('view-choices')) {
        const questionId = e.target.dataset.questionId || e.target.parentElement.dataset.questionId;
        loadChoices(questionId);
    }
});

// Modal functionality
const modal = document.getElementById('choices-modal');
const closeBtn = document.querySelector('.close');

closeBtn.onclick = function() {
    modal.style.display = 'none';
}

window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

function loadChoices(questionId) {
    // You would typically make an AJAX call here
    // For now, we'll show a placeholder
    const choicesList = document.getElementById('choices-list');
    choicesList.innerHTML = '<p>Loading choices for question #' + questionId + '...</p>';
    modal.style.display = 'block';
    
    // Simulate loading (in real implementation, make AJAX call)
    setTimeout(() => {
        choicesList.innerHTML = '<p>Choices would be loaded here via AJAX</p>';
    }, 500);
}
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
            </div>
        </main>
    </div>
</body>
</html>
