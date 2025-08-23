<?php
require_once '../config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Admin Panel'; ?> - FEU Roosevelt CAPE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            color: #ecf0f1;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo img {
            width: 40px;
            height: 40px;
            margin-right: 10px;
            border-radius: 50%;
        }

        .admin-badge {
            background: #e74c3c;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-left: 10px;
        }

        .user-info {
            color: #ecf0f1;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: #c0392b;
        }

        .admin-layout {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            width: 100%;
        }
        
        .admin-body {
            display: flex;
            flex: 1;
            width: 100%;
        }

        /* Sidebar */
        .container {
            display: flex !important;
            min-height: calc(100vh - 80px);
            width: 100% !important;
            max-width: 100% !important;
        }

        .sidebar {
            width: 250px !important;
            min-width: 250px !important;
            max-width: 250px !important;
            background: white !important;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            padding: 2rem 0;
            position: relative;
            flex-shrink: 0 !important;
            flex-grow: 0 !important;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #2c3e50;
            text-decoration: none;
            transition: all 0.3s;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #3498db;
            color: white;
        }

        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
        }

        /* Main Content */
        .main-content {
            flex: 1 !important;
            padding: 2rem;
            min-width: 0 !important;
            overflow-x: auto;
        }

        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .page-title {
            color: #2c3e50;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .content-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 2rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                padding: 1rem;
            }
        }

        @media (max-width: 600px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 1rem 0;
            }
            
            .sidebar-menu {
                display: flex;
                overflow-x: auto;
            }
            
            .sidebar-menu li {
                margin-bottom: 0;
                margin-right: 5px;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body class="admin-layout">
    <header class="header">
        <div class="logo">
            <img src="../assets/images/feu.png" alt="FEU Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block'">
            <i class="fas fa-graduation-cap" style="display:none; margin-right: 10px; background: #3498db; color: white; padding: 8px; border-radius: 50%; font-size: 1.2rem;"></i>
            FEU ROOSEVELT CAPE
            <span class="admin-badge">ADMIN</span>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <div class="container">
        <nav class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="<?php echo ($current_page == 'dashboard') ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a></li>
                <li><a href="questions.php" class="<?php echo ($current_page == 'questions') ? 'active' : ''; ?>">
                    <i class="fas fa-question-circle"></i> Manage Questions
                </a></li>
                <li><a href="users.php" class="<?php echo ($current_page == 'users') ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Manage Users
                </a></li>
                <li><a href="courses.php" class="<?php echo ($current_page == 'courses') ? 'active' : ''; ?>">
                    <i class="fas fa-graduation-cap"></i> Manage Courses
                </a></li>
                <li><a href="skills.php" class="<?php echo ($current_page == 'skills') ? 'active' : ''; ?>">
                    <i class="fas fa-cogs"></i> Manage Skills
                </a></li>
                <li><a href="retake_requests.php" class="<?php echo ($current_page == 'retake_requests') ? 'active' : ''; ?>">
                    <i class="fas fa-redo"></i> Retake Requests
                </a></li>
                <li><a href="reports.php" class="<?php echo ($current_page == 'reports') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i> Reports
                </a></li>
                
            </ul>
        </nav>

        <main class="main-content">
            <?php if (isset($page_title)): ?>
            <div class="page-header">
                <h1 class="page-title"><?php echo $page_title; ?></h1>
                <?php if (isset($page_subtitle)): ?>
                <p class="page-subtitle"><?php echo $page_subtitle; ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="content-card">
                <!-- Content will be inserted here -->
                <?php if (isset($content)) echo $content; ?>
            </div>
        </main>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <?php if (isset($custom_js)) echo $custom_js; ?>
</body>
</html>
