<?php
// admin/layout.php
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Lab Schedule System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #004aad 0%, #002d72 100%);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar-header {
            padding: 25px 20px;
            background-color: #002d72;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-header h4 {
            color: #ffcc00;
            font-weight: 600;
            margin: 0;
        }
        .sidebar-header p {
            color: rgba(255,255,255,0.8);
            font-size: 0.9rem;
            margin: 5px 0 0 0;
        }
        .user-info {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .user-info .avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 3px solid #ffcc00;
            background: linear-gradient(135deg, #004aad 0%, #002d72 100%);
        }
        .user-info .avatar i {
            font-size: 24px;
            color: white;
        }
        .user-info .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .user-info h6 {
            margin: 0;
            color: #fff;
            font-weight: 600;
            font-size: 0.95rem;
        }
        .user-info small {
            color: rgba(255,255,255,0.8);
            font-size: 0.8rem;
            display: block;
            margin-top: 5px;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        .sidebar-menu li a:hover {
            background-color: rgba(255,255,255,0.1);
            color: #ffcc00;
            padding-left: 25px;
        }
        .sidebar-menu li a.active {
            background-color: rgba(255,255,255,0.15);
            color: #ffcc00;
            border-left: 4px solid #ffcc00;
            font-weight: 500;
        }
        .sidebar-menu li a i {
            width: 20px;
            margin-right: 12px;
            text-align: center;
            font-size: 1rem;
        }
        .sidebar-menu li a.text-danger:hover {
            background-color: rgba(231, 76, 60, 0.8);
            color: white;
        }
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 20px;
            background-color: #f8f9fa;
            min-height: 100vh;
            transition: margin-left 0.3s;
            display: flex;
            flex-direction: column;
        }
        .content-header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #004aad;
        }
        .content-header h1 {
            color: #2c3e50;
            font-weight: 600;
            font-size: 1.5rem;
        }
        .content-area {
            flex: 1;
            margin-bottom: 20px;
        }
        
        /* Footer Styles */
        .main-footer {
            padding: 1rem 0;
            border-top: 1px solid #dee2e6;
            background-color: white;
            margin-top: auto;
        }
        .main-footer .container-fluid {
            padding-left: 15px;
            padding-right: 15px;
        }
        
        /* Stats Cards */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card.border-left-primary {
            border-left: 4px solid #4e73df !important;
        }
        
        .card.border-left-success {
            border-left: 4px solid #1cc88a !important;
        }
        
        .card.border-left-info {
            border-left: 4px solid #36b9cc !important;
        }
        
        .card.border-left-warning {
            border-left: 4px solid #f6c23e !important;
        }
        
        .card.border-left-danger {
            border-left: 4px solid #e74a3b !important;
        }
        
        .text-xs {
            font-size: 0.8rem;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .quick-action-btn {
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .admin-badge {
            background: linear-gradient(135deg, #004aad 0%, #002d72 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            .main-content {
                margin-left: 0;
            }
            .main-footer {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-laptop-code"></i> Lab Schedule System</h4>
            <p>Administrator Panel</p>
        </div>
        
        <div class="user-info">
            <div class="avatar">
                <?php 
                $profile_image = $_SESSION['profile_image'] ?? null;
                if (!empty($profile_image)): 
                ?>
                    <img src="../<?php echo htmlspecialchars($profile_image); ?>" 
                         alt="Profile" 
                         style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <?php 
                    $name = $_SESSION['full_name'] ?? 'Admin';
                    $initials = '';
                    $words = explode(' ', $name);
                    foreach ($words as $word) {
                        if (!empty($word)) {
                            $initials .= strtoupper(substr($word, 0, 1));
                        }
                    }
                    if (!empty($initials)): 
                    ?>
                        <div style="color: #ffcc00; font-weight: bold; font-size: 1.2rem;">
                            <?php echo substr($initials, 0, 2); ?>
                        </div>
                    <?php else: ?>
                        <i class="fas fa-user-shield" style="color: #ffcc00;"></i>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <h6><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Administrator'); ?></h6>
            <small><?php echo htmlspecialchars($_SESSION['email'] ?? 'admin@system.com'); ?></small>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="manage_users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users-cog"></i> Manage Users
                </a>
            </li>
            <li>
                <a href="amanage_slider.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'amanage_slider.php' ? 'active' : ''; ?>">
                    <i class="fas fa-images"></i> Manage Sliders
                </a>
            </li>
            <li>
                <a href="manage_labs.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_labs.php' ? 'active' : ''; ?>">
                    <i class="fas fa-flask"></i> Manage Labs
                </a>
            </li>
            <li>
                <a href="manage_teachers.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_teachers.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chalkboard-teacher"></i> Manage Teachers
                </a>
            </li>
            <li>
                <a href="manage_routine.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_routine.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i> Manage Routine
                </a>
            </li>
            <li>
                <a href="manage_departments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_departments.php' ? 'active' : ''; ?>">
                    <i class="fas fa-building"></i> Manage Departments
                </a>
            </li>
            <li>
                <a href="manage_batches.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_batches.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Manage Batches
                </a>
            </li>
            <li>
                <a href="manage_subjects.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_subjects.php' ? 'active' : ''; ?>">
                    <i class="fas fa-book"></i> Manage Subjects
                </a>
            </li>
            <li>
                <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i> Reports & Analytics
                </a>
            </li>
            <li>
                <a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i> System Settings
                </a>
            </li>
            <li>
                <a href="activity_logs.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'activity_logs.php' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> Activity Logs
                </a>
            </li>
            <li>
                <a href="logout.php" class="text-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Content Header -->
        <div class="content-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <?php
                        $page_title = 'Dashboard';
                        $current_page = basename($_SERVER['PHP_SELF']);
                        
                        $titles = [
                            'index.php' => 'Admin Dashboard',
                            'manage_users.php' => 'Manage Users',
                            'manage_sliders.php' => 'Manage Sliders',
                            'manage_labs.php' => 'Manage Labs',
                            'manage_teachers.php' => 'Manage Teachers',
                            'manage_routine.php' => 'Manage Routine',
                            'manage_departments.php' => 'Manage Departments',
                            'manage_batches.php' => 'Manage Batches',
                            'manage_subjects.php' => 'Manage Subjects',
                            'reports.php' => 'Reports & Analytics',
                            'settings.php' => 'System Settings',
                            'activity_logs.php' => 'Activity Logs',
                            'profile.php' => 'Profile Settings'
                        ];
                        
                        echo $titles[$current_page] ?? 'Admin Panel';
                        ?>
                    </h1>
                    <p class="text-muted mb-0">
                        <?php echo date('l, F j, Y'); ?> | 
                        <span id="current-time"></span>
                    </p>
                </div>
                <div>
                    <span class="admin-badge">
                        <i class="fas fa-user-shield me-1"></i> Administrator
                    </span>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <?php
            // Display messages
            if (isset($_SESSION['success'])) {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>' . $_SESSION['success'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['success']);
            }
            
            if (isset($_SESSION['error'])) {
                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>' . $_SESSION['error'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['error']);
            }
            
            if (isset($_SESSION['warning'])) {
                echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>' . $_SESSION['warning'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['warning']);
            }
            
            if (isset($_SESSION['info'])) {
                echo '<div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle me-2"></i>' . $_SESSION['info'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['info']);
            }
            
            // Content from individual pages will be included here
            if (isset($content)) {
                echo $content;
            }
            ?>
        </div>
        
        <!-- Footer -->
        <footer class="main-footer">
            <div class="container-fluid">
                <div class="text-center">
                    <p class="mb-0 small text-muted">
                        <i class="fas fa-laptop-code me-1" style="color: #004aad;"></i>
                        Lab Schedule System • 
                        <i class="fas fa-user-shield mx-1" style="color: #004aad;"></i>
                        Admin Panel • 
                        <i class="fas fa-server mx-1" style="color: #004aad;"></i>
                        Version 2.0 • 
                        <i class="fas fa-copyright mx-1" style="color: #004aad;"></i>
                        <?php echo date('Y'); ?> All rights reserved
                    </p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update current time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit',
                hour12: true 
            });
            document.getElementById('current-time').textContent = timeString;
        }
        
        updateTime();
        setInterval(updateTime, 1000);
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Auto refresh dashboard every 60 seconds (only on dashboard page)
        if (window.location.pathname.includes('index.php')) {
            setTimeout(() => {
                window.location.reload();
            }, 60000);
        }
    </script>
</body>
</html>