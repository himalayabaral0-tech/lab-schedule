<?php
// hod/layout.php

// Check if user is logged in as HOD
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HOD Dashboard - Lab Schedule System</title>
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
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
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
            background-color: #1a252f;
            text-align: center;
            border-bottom: 1px solid #34495e;
        }
        .sidebar-header h4 {
            color: #3498db;
            font-weight: 600;
            margin: 0;
        }
        .sidebar-header p {
            color: #95a5a6;
            font-size: 0.9rem;
            margin: 5px 0 0 0;
        }
        .user-info {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #34495e;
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
            border: 3px solid #3498db;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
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
            color: #ecf0f1;
            font-weight: 600;
            font-size: 0.95rem;
        }
        .user-info small {
            color: #bdc3c7;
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
            border-bottom: 1px solid #34495e;
        }
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        .sidebar-menu li a:hover {
            background-color: #34495e;
            color: white;
            padding-left: 25px;
        }
        .sidebar-menu li a.active {
            background-color: #3498db;
            color: white;
            border-left: 4px solid #2980b9;
            font-weight: 500;
        }
        .sidebar-menu li a i {
            width: 20px;
            margin-right: 12px;
            text-align: center;
            font-size: 1rem;
        }
        .sidebar-menu li a.text-danger:hover {
            background-color: #e74c3c;
            color: white;
        }
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 20px;
            background-color: #f8f9fa;
            min-height: 100vh;
            transition: margin-left 0.3s;
        }
        .content-header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }
        .content-header h1 {
            color: #2c3e50;
            font-weight: 600;
            font-size: 1.5rem;
        }
        .content-area {
            min-height: calc(100vh - 150px);
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
                margin-left: -260px;
                transition: margin-left 0.3s;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .main-content {
                margin-left: 0;
            }
            .mobile-menu-btn {
                display: block;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 999;
                background: #3498db;
                color: white;
                border: none;
                border-radius: 4px;
                padding: 8px 12px;
                font-size: 1.2rem;
            }
        }
        /* Custom Scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: #1a252f;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: #3498db;
            border-radius: 3px;
        }
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: #2980b9;
        }
        /* Alert animations */
        .alert {
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Button (visible only on small screens) -->
    <button class="mobile-menu-btn d-none d-md-none" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-laptop-code"></i> Lab Schedule System</h4>
            <p>Head of Department Panel</p>
        </div>
        
        <div class="user-info">
            <div class="avatar">
                <?php if (!empty($_SESSION['profile_image'])): ?>
                    <img src="../<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" 
                         alt="Profile" 
                         onerror="this.style.display='none'; this.parentNode.innerHTML='<i class=\'fas fa-user-tie\'></i>';">
                <?php else: ?>
                    <?php 
                    $name = $_SESSION['full_name'] ?? 'HOD';
                    $initials = '';
                    $words = explode(' ', $name);
                    foreach ($words as $word) {
                        if (!empty($word)) {
                            $initials .= strtoupper(substr($word, 0, 1));
                        }
                    }
                    if (!empty($initials)): ?>
                        <div style="color: white; font-weight: bold; font-size: 1.2rem;">
                            <?php echo substr($initials, 0, 2); ?>
                        </div>
                    <?php else: ?>
                        <i class="fas fa-user-tie"></i>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <h6><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'HOD'); ?></h6>
            <small><?php echo htmlspecialchars($_SESSION['email'] ?? 'hod@college.edu'); ?></small>
            <div class="mt-2">
                <span class="badge bg-warning">HOD</span>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="hdash.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'hdash.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="manage_labs.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_labs.php' ? 'active' : ''; ?>">
                    <i class="fas fa-flask"></i> Manage Labs
                </a>
            </li>
            <li>
                <a href="manage_routine.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_routine.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i> Manage Routine
                </a>
            </li>
            <li>
                <a href="manage_teachers.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_teachers.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chalkboard-teacher"></i> Manage Teachers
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
                <a href="approve_requests.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'approve_requests.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-check"></i> Approve Requests
                </a>
            </li>
            <li>
                <a href="profile.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-cog"></i> Profile Settings
                </a>
            </li>
            <li>
                <a href="../logout.php" class="text-danger" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer text-center p-3">
            <small class="text-muted">© <?php echo date('Y'); ?> Lab Schedule System</small>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Content Header -->
        <div class="content-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <?php
                        $current_page = basename($_SERVER['PHP_SELF']);
                        
                        $titles = [
                            'hdash.php' => 'Dashboard',
                            'manage_labs.php' => 'Manage Lab Sessions',
                            'manage_routine.php' => 'Manage Routine',
                            'manage_teachers.php' => 'Manage Teachers',
                            'manage_batches.php' => 'Manage Batches',
                            'manage_subjects.php' => 'Manage Subjects',
                            'approve_requests.php' => 'Approve Access Requests',
                            'profile.php' => 'Profile Settings'
                        ];
                        
                        echo $titles[$current_page] ?? 'HOD Panel';
                        ?>
                    </h1>
                    <p class="text-muted mb-0">
                        <i class="fas fa-calendar-day"></i> <?php echo date('l, F j, Y'); ?> | 
                        <i class="fas fa-clock"></i> <span id="current-time"></span>
                    </p>
                </div>
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <a href="profile.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <?php
            // Display messages
            if (isset($_SESSION['success'])) {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i> ' . $_SESSION['success'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['success']);
            }
            
            if (isset($_SESSION['error'])) {
                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i> ' . $_SESSION['error'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['error']);
            }
            
            if (isset($_SESSION['warning'])) {
                echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i> ' . $_SESSION['warning'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['warning']);
            }
            
            // Content from individual pages will be included here
            if (isset($content)) {
                echo $content;
            }
            ?>
        </div>
        
        <!-- Footer -->
        <footer class="mt-4 pt-3 border-top">
            <div class="row">
                <div class="col-md-12 text-center">
                    <p class="text-muted small">
                        <i class="fas fa-laptop-code"></i> Lab Schedule System v1.0 | 
                        <i class="fas fa-user-shield"></i> HOD Panel | 
                        <i class="fas fa-database"></i> <?php echo date('Y'); ?> 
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
        
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (mobileMenuBtn && sidebar) {
                mobileMenuBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                });
                
                // Close sidebar when clicking outside on mobile
                mainContent.addEventListener('click', function() {
                    if (window.innerWidth <= 768 && sidebar.classList.contains('active')) {
                        sidebar.classList.remove('active');
                    }
                });
            }
            
            // Check screen width and show/hide mobile menu button
            function checkScreenWidth() {
                if (window.innerWidth <= 768) {
                    mobileMenuBtn.classList.remove('d-none');
                    sidebar.style.marginLeft = '-260px';
                } else {
                    mobileMenuBtn.classList.add('d-none');
                    sidebar.style.marginLeft = '0';
                    sidebar.classList.remove('active');
                }
            }
            
            // Initial check
            checkScreenWidth();
            
            // Check on resize
            window.addEventListener('resize', checkScreenWidth);
            
            // Add active class to current page in sidebar
            const currentPage = window.location.pathname.split('/').pop();
            const menuLinks = document.querySelectorAll('.sidebar-menu a');
            menuLinks.forEach(link => {
                const href = link.getAttribute('href');
                if (href === currentPage) {
                    link.classList.add('active');
                }
            });
        });
        
        // Confirm before logout
        const logoutLinks = document.querySelectorAll('a[href*="logout.php"]');
        logoutLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to logout?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>