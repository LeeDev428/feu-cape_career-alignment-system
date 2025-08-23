<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../login.php');
    exit();
}

$current_page = 'retake_requests';
$page_title = 'Retake Requests';
$page_subtitle = 'Approve or deny student assessment retake requests';

// Handle approval/denial
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if (isset($_POST['approve_retake'])) {
            $feedback_id = (int)$_POST['feedback_id'];
            
            $stmt = $pdo->prepare("
                UPDATE assessment_feedback 
                SET retake_assessment = 1, 
                    retake_approved_by = ?, 
                    retake_approved_date = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $feedback_id]);
            
            $success_message = "Retake request approved successfully!";
        }
        
        if (isset($_POST['deny_retake'])) {
            $feedback_id = (int)$_POST['feedback_id'];
            
            $stmt = $pdo->prepare("
                UPDATE assessment_feedback 
                SET retake_request_date = NULL 
                WHERE id = ?
            ");
            $stmt->execute([$feedback_id]);
            
            $success_message = "Retake request denied.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Error processing request: " . $e->getMessage();
    }
}

// Get pending retake requests
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("
        SELECT af.id, af.user_id, af.assessment_session_id, af.rating, af.feedback_text, 
               af.retake_request_date, af.retake_assessment, af.retake_approved_date,
               CONCAT(u.first_name, ' ', u.last_name) as user_name, u.email,
               COUNT(ar.id) as total_questions,
               AVG(ar.response_value) as avg_score,
               MIN(ar.created_at) as assessment_date
        FROM assessment_feedback af
        JOIN users u ON af.user_id = u.id
        JOIN assessment_responses ar ON ar.user_id = af.user_id AND ar.assessment_session_id = af.assessment_session_id
        WHERE af.retake_request_date IS NOT NULL
        GROUP BY af.id, af.user_id, af.assessment_session_id, af.rating, af.feedback_text, 
                 af.retake_request_date, af.retake_assessment, af.retake_approved_date,
                 u.first_name, u.last_name, u.email
        ORDER BY af.retake_request_date DESC
    ");
    $retake_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Could not load retake requests: " . $e->getMessage();
    $retake_requests = [];
}

ob_start();
?>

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

    .stats-row {
        margin-bottom: 2rem;
    }

    .stats-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        border: 1px solid var(--border-color);
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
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

    .stats-card.pending .icon {
        background: linear-gradient(135deg, #ffc107, #e0a800);
        color: white;
    }

    .stats-card.approved .icon {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
    }

    .stats-card.total .icon {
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

    .request-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        border: 1px solid var(--border-color);
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .request-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }

    .request-header {
        display: flex;
        justify-content: between;
        align-items: flex-start;
        margin-bottom: 1rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .student-info h5 {
        margin: 0;
        color: var(--text-dark);
        font-weight: 600;
    }

    .student-info .text-muted {
        font-size: 0.9rem;
    }

    .assessment-summary {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 1rem;
        margin: 1rem 0;
    }

    .assessment-summary .row > div {
        text-align: center;
    }

    .assessment-summary .metric-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-color);
    }

    .assessment-summary .metric-label {
        font-size: 0.85rem;
        color: #6c757d;
        text-transform: uppercase;
        font-weight: 500;
    }

    .feedback-content {
        background: #fff8dc;
        border-left: 4px solid #ffc107;
        padding: 1rem;
        border-radius: 0 10px 10px 0;
        margin: 1rem 0;
    }

    .rating-display {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .star {
        color: #ffc107;
        font-size: 1.2rem;
    }

    .star.empty {
        color: #e9ecef;
    }

    .action-buttons {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }

    .btn-modern {
        padding: 0.7rem 1.5rem;
        border-radius: 10px;
        font-weight: 600;
        border: none;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-approve {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
    }

    .btn-approve:hover {
        background: linear-gradient(135deg, #218838, #1ea085);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
    }

    .btn-deny {
        background: linear-gradient(135deg, #dc3545, #c82333);
        color: white;
    }

    .btn-deny:hover {
        background: linear-gradient(135deg, #c82333, #bd2130);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
    }

    .badge-status {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
    }

    .badge-pending {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }

    .badge-approved {
        background: #d1edff;
        color: #0c5460;
        border: 1px solid #b8daff;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #6c757d;
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    @media (max-width: 768px) {
        .request-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .action-buttons {
            justify-content: center;
        }
        
        .assessment-summary .row > div {
            margin-bottom: 1rem;
        }
    }
</style>

<!-- Statistics Cards -->
<div class="row stats-row">
    <div class="col-md-4 mb-3">
        <div class="stats-card pending">
            <div class="icon">
                <i class="fas fa-clock"></i>
            </div>
            <h3><?php echo count(array_filter($retake_requests, function($r) { return $r['retake_assessment'] == 0; })); ?></h3>
            <p>Pending Requests</p>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="stats-card approved">
            <div class="icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3><?php echo count(array_filter($retake_requests, function($r) { return $r['retake_assessment'] == 1; })); ?></h3>
            <p>Approved Requests</p>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="stats-card total">
            <div class="icon">
                <i class="fas fa-list"></i>
            </div>
            <h3><?php echo count($retake_requests); ?></h3>
            <p>Total Requests</p>
        </div>
    </div>
</div>

<!-- Retake Requests -->
<div class="requests-container">
    <?php if (empty($retake_requests)): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h4>No Retake Requests</h4>
            <p>There are currently no retake requests to review.</p>
        </div>
    <?php else: ?>
        <?php foreach ($retake_requests as $request): ?>
            <div class="request-card">
                <div class="request-header">
                    <div class="student-info">
                        <h5><i class="fas fa-user me-2"></i><?php echo htmlspecialchars($request['user_name']); ?></h5>
                        <p class="text-muted mb-1"><?php echo htmlspecialchars($request['email']); ?></p>
                        <small class="text-muted">
                            <i class="fas fa-calendar me-1"></i>
                            Requested: <?php echo date('F j, Y g:i A', strtotime($request['retake_request_date'])); ?>
                        </small>
                    </div>
                    <div class="status-badge">
                        <?php if ($request['retake_assessment'] == 1): ?>
                            <span class="badge-status badge-approved">
                                <i class="fas fa-check me-1"></i>Approved
                            </span>
                            <br><small class="text-muted">
                                <?php echo date('M j, Y', strtotime($request['retake_approved_date'])); ?>
                            </small>
                        <?php else: ?>
                            <span class="badge-status badge-pending">
                                <i class="fas fa-clock me-1"></i>Pending
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Assessment Summary -->
                <div class="assessment-summary">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="metric-value"><?php echo $request['total_questions']; ?></div>
                            <div class="metric-label">Questions</div>
                        </div>
                        <div class="col-md-3">
                            <div class="metric-value"><?php echo number_format($request['avg_score'], 1); ?>%</div>
                            <div class="metric-label">Average Score</div>
                        </div>
                        <div class="col-md-3">
                            <div class="metric-value"><?php echo date('M j', strtotime($request['assessment_date'])); ?></div>
                            <div class="metric-label">Assessment Date</div>
                        </div>
                       
                    </div>
                </div>

                <!-- Feedback Content -->
                <div class="feedback-content">
                    <div class="rating-display">
                        <strong>Rating:</strong>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star star <?php echo $i <= $request['rating'] ? '' : 'empty'; ?>"></i>
                        <?php endfor; ?>
                        <span class="ms-2">(<?php echo $request['rating']; ?>/5)</span>
                    </div>
                    <?php if (!empty($request['feedback_text'])): ?>
                        <div class="feedback-text">
                            <strong>Feedback:</strong>
                            <p class="mb-0 mt-1"><?php echo nl2br(htmlspecialchars($request['feedback_text'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Action Buttons -->
                <?php if ($request['retake_assessment'] == 0): ?>
                    <div class="action-buttons">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="feedback_id" value="<?php echo $request['id']; ?>">
                            <button type="submit" name="approve_retake" class="btn btn-approve btn-modern"
                                    onclick="return confirm('Are you sure you want to approve this retake request?')">
                                <i class="fas fa-check"></i>Approve Retake
                            </button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="feedback_id" value="<?php echo $request['id']; ?>">
                            <button type="submit" name="deny_retake" class="btn btn-deny btn-modern"
                                    onclick="return confirm('Are you sure you want to deny this retake request?')">
                                <i class="fas fa-times"></i>Deny Request
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        This retake request has been approved. The student can now retake the assessment.
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();

// Custom JavaScript for this page
$custom_js = '<script>
    // Show success/error messages
    ' . (isset($success_message) ? 'Swal.fire({
        icon: "success",
        title: "Success!",
        text: "' . addslashes($success_message) . '",
        timer: 3000,
        showConfirmButton: false
    });' : '') . '
    
    ' . (isset($error_message) ? 'Swal.fire({
        icon: "error",
        title: "Error!",
        text: "' . addslashes($error_message) . '"
    });' : '') . '
</script>';

include 'layout.php';
?>
