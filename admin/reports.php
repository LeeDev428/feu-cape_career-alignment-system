<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}

$current_page = 'reports';
$page_title = 'Assessment Reports';
$page_subtitle = 'View assessment analytics and generate reports';

ob_start();
?>

<div class="reports-section">
    <h2><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
    <p>This page is under construction. Reporting features will be available soon.</p>
    
    <div class="coming-soon">
        <i class="fas fa-chart-line"></i>
        <h3>Coming Soon</h3>
        <ul>
            <li>Assessment completion rates</li>
            <li>Question response analytics</li>
            <li>Student progress tracking</li>
            <li>Export assessment data</li>
            <li>Generate PDF reports</li>
            <li>Statistical analysis</li>
        </ul>
    </div>
</div>

<style>
.coming-soon {
    background: #f8f9fa;
    padding: 2rem;
    border-radius: 10px;
    text-align: center;
    margin-top: 2rem;
}

.coming-soon i {
    font-size: 3rem;
    color: #3498db;
    margin-bottom: 1rem;
}

.coming-soon h3 {
    color: #2c3e50;
    margin-bottom: 1rem;
}

.coming-soon ul {
    text-align: left;
    display: inline-block;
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
