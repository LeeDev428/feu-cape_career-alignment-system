<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}

$current_page = 'users';
$page_title = 'Student Management';
$page_subtitle = 'View student details, assessment scores, and recommended programs';

// Fetch students with their latest assessment data
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all non-admin users with their assessment data
    $stmt = $pdo->query("
        SELECT u.id, u.first_name, u.last_name, u.email, u.student_id, u.created_at,
               COUNT(DISTINCT ar.assessment_session_id) as assessment_count,
               MAX(ar.created_at) as last_assessment,
               AVG(ar.response_value) as avg_score
        FROM users u
        LEFT JOIN assessment_responses ar ON u.id = ar.user_id
        WHERE u.is_admin = 0
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $students = []; // Initialize as empty array to prevent undefined variable error
}

try {
    // Function to get top recommended programs for a student
    function getTopRecommendations($pdo, $user_id) {
        $stmt = $pdo->prepare("
            SELECT q.category, AVG(ar.response_value) as avg_score
            FROM assessment_responses ar
            JOIN assessment_questions q ON ar.question_id = q.id
            WHERE ar.user_id = ?
            GROUP BY q.category
            ORDER BY avg_score DESC
            LIMIT 3
        ");
        $stmt->execute([$user_id]);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $programs = [
            'Technical Skills' => ['Computer Science', 'Information Technology', 'Software Engineering', 'Cybersecurity'],
            'Creative Expression' => ['Multimedia Arts', 'Graphic Design', 'Digital Marketing', 'Architecture'],
            'Social Impact' => ['Psychology', 'Social Work', 'Education', 'Public Administration'],
            'Leadership & Management' => ['Business Administration', 'Management', 'Entrepreneurship', 'Economics'],
            'Analytical Thinking' => ['Engineering', 'Mathematics', 'Statistics', 'Data Science']
        ];
        
        $recommendations = [];
        foreach ($categories as $category) {
            if (isset($programs[$category['category']])) {
                $recommendations[] = [
                    'category' => $category['category'],
                    'score' => $category['avg_score'],
                    'programs' => $programs[$category['category']]
                ];
            }
        }
        
        return $recommendations;
    }
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

ob_start();
?>

<div class="users-section">
    <div class="section-header">
        <h2><i class="fas fa-graduation-cap"></i> Student Management</h2>
        <div class="header-actions">
            <button class="export-btn" onclick="exportStudentData()">
                <i class="fas fa-download"></i> Export Data
            </button>
            <button class="refresh-btn" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>
    
    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i>
        <?php echo htmlspecialchars($error_message); ?>
    </div>
    <?php endif; ?>
    
    <div class="students-overview">
        <div class="overview-cards">
            <div class="overview-card">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-content">
                    <h3><?php echo count($students); ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            <div class="overview-card">
                <div class="card-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="card-content">
                    <h3><?php echo count(array_filter($students, function($s) { return $s['assessment_count'] > 0; })); ?></h3>
                    <p>Completed Assessments</p>
                </div>
            </div>
            <div class="overview-card">
                <div class="card-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="card-content">
                    <h3><?php 
                        $students_with_scores = array_filter($students, function($s) { return $s['avg_score'] > 0; });
                        if (!empty($students_with_scores)) {
                            echo number_format(array_sum(array_column($students_with_scores, 'avg_score')) / count($students_with_scores), 1);
                        } else {
                            echo '0.0';
                        }
                    ?></h3>
                    <p>Average Score</p>
                </div>
            </div>
            <div class="overview-card">
                <div class="card-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="card-content">
                    <h3><?php echo count(array_filter($students, function($s) { return !empty($s['last_assessment']) && strtotime($s['last_assessment']) > strtotime('-7 days'); })); ?></h3>
                    <p>Recent Activity</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="students-table-container">
        <div class="table-header">
            <h3><i class="fas fa-table"></i> Student Details</h3>
            <div class="search-container">
                <input type="text" id="studentSearch" placeholder="Search students..." onkeyup="filterStudents()">
                <i class="fas fa-search"></i>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="students-table" id="studentsTable">
                <thead>
                    <tr>
                        <th><i class="fas fa-user"></i> Student</th>
                        <th><i class="fas fa-envelope"></i> Email</th>
                        <th><i class="fas fa-calendar"></i> Joined</th>
                        <th><i class="fas fa-clipboard-list"></i> Assessments</th>
                        <th><i class="fas fa-chart-bar"></i> Avg Score</th>
                        <th><i class="fas fa-lightbulb"></i> Top Recommendations</th>
                        <th><i class="fas fa-cogs"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr class="student-row">
                        <td>
                            <div class="student-info">
                                <div class="student-avatar">
                                    <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                                </div>
                                <div class="student-details">
                                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                    <span class="student-id">ID: <?php echo $student['student_id'] ? $student['student_id'] : $student['id']; ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                        <td>
                            <span class="date-badge">
                                <?php echo date('M j, Y', strtotime($student['created_at'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="assessment-badge <?php echo $student['assessment_count'] > 0 ? 'completed' : 'pending'; ?>">
                                <?php echo $student['assessment_count']; ?> completed
                            </span>
                            <?php if ($student['last_assessment']): ?>
                            <small class="last-assessment">
                                Last: <?php echo date('M j', strtotime($student['last_assessment'])); ?>
                            </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($student['avg_score']): ?>
                            <div class="score-display">
                                <span class="score-value <?php echo $student['avg_score'] >= 4 ? 'excellent' : ($student['avg_score'] >= 3 ? 'good' : 'average'); ?>">
                                    <?php echo number_format($student['avg_score'], 1); ?>/5
                                </span>
                                <div class="score-bar">
                                    <div class="score-fill" style="width: <?php echo ($student['avg_score'] / 5) * 100; ?>%"></div>
                                </div>
                            </div>
                            <?php else: ?>
                            <span class="no-data">No data</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="recommendations">
                                <?php 
                                $recommendations = getTopRecommendations($pdo, $student['id']);
                                if (!empty($recommendations)): 
                                ?>
                                    <?php foreach (array_slice($recommendations, 0, 2) as $rec): ?>
                                    <div class="recommendation-item">
                                        <strong><?php echo htmlspecialchars($rec['category']); ?></strong>
                                        <span class="rec-score"><?php echo number_format($rec['score'], 1); ?></span>
                                        <div class="rec-programs">
                                            <?php echo implode(', ', array_slice($rec['programs'], 0, 2)); ?>
                                            <?php if (count($rec['programs']) > 2): ?>...<?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                <span class="no-recommendations">No assessments taken</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-view" onclick="viewStudentDetails(<?php echo $student['id']; ?>)" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-edit" onclick="editStudent(<?php echo $student['id']; ?>)" title="Edit Student">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-export" onclick="exportStudentProfile(<?php echo $student['id']; ?>)" title="Export Profile">
                                    <i class="fas fa-file-export"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="7" class="no-students">
                            <div class="empty-state">
                                <i class="fas fa-user-graduate"></i>
                                <h4>No Students Found</h4>
                                <p>No students have registered yet.</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Student Details Modal -->
<div id="studentModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div id="studentModalContent">
            <!-- Content will be loaded dynamically -->
        </div>
    </div>
</div>

<style>
.users-section {
    padding: 2rem;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e9ecef;
}

.section-header h2 {
    color: #2c3e50;
    margin: 0;
}

.header-actions {
    display: flex;
    gap: 1rem;
}

.export-btn, .refresh-btn {
    background: #4CAF50;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.3s;
}

.refresh-btn {
    background: #3498db;
}

.export-btn:hover {
    background: #45a049;
}

.refresh-btn:hover {
    background: #2980b9;
}

.students-overview {
    margin-bottom: 2rem;
}

.overview-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.overview-card {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.card-icon {
    background: #4CAF50;
    color: white;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.card-content h3 {
    font-size: 2rem;
    margin: 0;
    color: #2c3e50;
}

.card-content p {
    margin: 0;
    color: #7f8c8d;
}

.students-table-container {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    overflow: hidden;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.table-header h3 {
    margin: 0;
    color: #2c3e50;
}

.search-container {
    position: relative;
}

.search-container input {
    padding: 10px 40px 10px 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    width: 250px;
}

.search-container i {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #7f8c8d;
}

.table-responsive {
    overflow-x: auto;
}

.students-table {
    width: 100%;
    border-collapse: collapse;
}

.students-table th {
    background: #f8f9fa;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #2c3e50;
    border-bottom: 2px solid #e9ecef;
}

.students-table td {
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
    vertical-align: top;
}

.student-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.student-avatar {
    width: 40px;
    height: 40px;
    background: #4CAF50;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.student-details strong {
    display: block;
    color: #2c3e50;
}

.student-id {
    font-size: 0.8rem;
    color: #7f8c8d;
}

.date-badge {
    background: #e9ecef;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85rem;
    color: #495057;
}

.assessment-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85rem;
    font-weight: 500;
}

.assessment-badge.completed {
    background: #d4edda;
    color: #155724;
}

.assessment-badge.pending {
    background: #fff3cd;
    color: #856404;
}

.last-assessment {
    display: block;
    font-size: 0.75rem;
    color: #7f8c8d;
    margin-top: 4px;
}

.score-display {
    text-align: center;
}

.score-value {
    font-weight: bold;
    font-size: 1.1rem;
}

.score-value.excellent { color: #27ae60; }
.score-value.good { color: #3498db; }
.score-value.average { color: #f39c12; }

.score-bar {
    width: 60px;
    height: 6px;
    background: #e9ecef;
    border-radius: 3px;
    margin: 5px auto;
    overflow: hidden;
}

.score-fill {
    height: 100%;
    background: linear-gradient(90deg, #4CAF50, #45a049);
    border-radius: 3px;
}

.recommendations {
    max-width: 200px;
}

.recommendation-item {
    margin-bottom: 8px;
    padding: 8px;
    background: #f8f9fa;
    border-radius: 4px;
    border-left: 3px solid #4CAF50;
}

.recommendation-item strong {
    display: block;
    font-size: 0.85rem;
    color: #2c3e50;
}

.rec-score {
    float: right;
    background: #4CAF50;
    color: white;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 0.7rem;
    font-weight: bold;
}

.rec-programs {
    font-size: 0.75rem;
    color: #7f8c8d;
    margin-top: 4px;
}

.no-recommendations, .no-data {
    color: #7f8c8d;
    font-style: italic;
    font-size: 0.9rem;
}

.action-buttons {
    display: flex;
    gap: 5px;
}

.btn-view, .btn-edit, .btn-export {
    background: none;
    border: 1px solid #ddd;
    padding: 8px;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-view:hover {
    background: #3498db;
    color: white;
    border-color: #3498db;
}

.btn-edit:hover {
    background: #f39c12;
    color: white;
    border-color: #f39c12;
}

.btn-export:hover {
    background: #27ae60;
    color: white;
    border-color: #27ae60;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
}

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
    margin: 5% auto;
    padding: 20px;
    border-radius: 10px;
    width: 80%;
    max-width: 800px;
    max-height: 80vh;
    overflow-y: auto;
}

.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover {
    color: black;
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border: 1px solid transparent;
    border-radius: 4px;
}

.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}

@media (max-width: 768px) {
    .section-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .search-container input {
        width: 200px;
    }
    
    .students-table {
        font-size: 0.85rem;
    }
    
    .recommendation-item {
        font-size: 0.8rem;
    }
}
</style>

<script>
function filterStudents() {
    const input = document.getElementById('studentSearch');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('studentsTable');
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;
        
        for (let j = 0; j < cells.length - 1; j++) {
            if (cells[j].textContent.toLowerCase().indexOf(filter) > -1) {
                found = true;
                break;
            }
        }
        
        row.style.display = found ? '' : 'none';
    }
}

function viewStudentDetails(studentId) {
    // This would fetch and display detailed student information
    fetch(`get_student_details.php?id=${studentId}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('studentModalContent').innerHTML = `
                <h2><i class="fas fa-user-graduate"></i> Student Profile</h2>
                <div class="student-profile">
                    <h3>${data.first_name} ${data.last_name}</h3>
                    <p><strong>Email:</strong> ${data.email}</p>
                    <p><strong>Joined:</strong> ${data.created_at}</p>
                    <p><strong>Assessments Completed:</strong> ${data.assessment_count}</p>
                    <p><strong>Average Score:</strong> ${data.avg_score}/5</p>
                    <!-- Add more details as needed -->
                </div>
            `;
            document.getElementById('studentModal').style.display = 'block';
        })
        .catch(error => {
            alert('Error loading student details: ' + error.message);
        });
}

function editStudent(studentId) {
    // Redirect to edit page or open edit modal
    window.location.href = `edit_student.php?id=${studentId}`;
}

function exportStudentProfile(studentId) {
    // Export individual student profile
    window.open(`export_student.php?id=${studentId}`, '_blank');
}

function exportStudentData() {
    // Export all student data
    window.open('export_all_students.php', '_blank');
}

// Close modal when clicking on X or outside
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('studentModal');
    const closeBtn = document.getElementsByClassName('close')[0];
    
    if (closeBtn) {
        closeBtn.onclick = function() {
            modal.style.display = 'none';
        }
    }
    
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
});
    color: #7f8c8d;
}

.coming-soon li {
    margin-bottom: 0.5rem;
}
</style>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
            </div>
        </main>
    </div>
</body>
</html>
