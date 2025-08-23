<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}

$current_page = 'dashboard';
$page_title = 'Admin Dashboard';
$page_subtitle = 'Manage the FEU Roosevelt CAPE System';

// Get statistics
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Count users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users WHERE is_admin = 0");
    $total_users = $stmt->fetch()['total_users'];
    
    // Count questions
    $stmt = $pdo->query("SELECT COUNT(*) as total_questions FROM assessment_questions WHERE is_active = 1");
    $total_questions = $stmt->fetch()['total_questions'];
    
    // Count responses
    $stmt = $pdo->query("SELECT COUNT(*) as total_responses FROM assessment_responses");
    $total_responses = $stmt->fetch()['total_responses'];
    
    // Count active assessments (unique sessions)
    $stmt = $pdo->query("SELECT COUNT(DISTINCT assessment_session_id) as active_assessments FROM assessment_responses WHERE DATE(created_at) = CURDATE()");
    $active_assessments = $stmt->fetch()['active_assessments'];
    
} catch (PDOException $e) {
    $total_users = $total_questions = $total_responses = $active_assessments = 0;
}

ob_start();
?>

<div class="dashboard-stats">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $total_users; ?></h3>
                <p>Total Students</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-question-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $total_questions; ?></h3>
                <p>Assessment Questions</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $total_responses; ?></h3>
                <p>Total Responses</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $active_assessments; ?></h3>
                <p>Today's Assessments</p>
            </div>
        </div>
    </div>
</div>

<div class="quick-actions">
    <h2 style="color: #2c3e50; margin-bottom: 1rem;">Quick Actions</h2>
    <div class="action-grid">
        <a href="questions.php" class="action-card">
            <i class="fas fa-plus-circle"></i>
            <h3>Create Questions</h3>
            <p>Add new assessment questions and choices</p>
        </a>
        
        <a href="users.php" class="action-card">
            <i class="fas fa-user-plus"></i>
            <h3>Manage Users</h3>
            <p>View and manage student accounts</p>
        </a>
        
        <a href="reports.php" class="action-card">
            <i class="fas fa-file-alt"></i>
            <h3>View Reports</h3>
            <p>Generate assessment reports and analytics</p>
        </a>
        
        <a href="../dashboard.php" class="action-card">
            <i class="fas fa-eye"></i>
            <h3>Student View</h3>
            <p>See how students experience the system</p>
        </a>
    </div>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.stat-card {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 2rem;
    border-radius: 10px;
    display: flex;
    align-items: center;
    box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    font-size: 3rem;
    margin-right: 1.5rem;
    opacity: 0.8;
}

.stat-content h3 {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
    font-weight: bold;
}

.stat-content p {
    font-size: 1.1rem;
    opacity: 0.9;
}

.action-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.action-card {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    text-decoration: none;
    color: #2c3e50;
    text-align: center;
    border: 2px solid #ecf0f1;
    transition: all 0.3s;
}

.action-card:hover {
    border-color: #3498db;
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.action-card i {
    font-size: 3rem;
    color: #3498db;
    margin-bottom: 1rem;
}

.action-card h3 {
    margin-bottom: 0.5rem;
    color: #2c3e50;
}

.action-card p {
    color: #7f8c8d;
    line-height: 1.5;
}
</style>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
