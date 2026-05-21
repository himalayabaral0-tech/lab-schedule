<?php
// lab_assistant/profile.php
session_start();
require_once '../includes/db_connect.php';

// 🔐 Security: Check if user is logged in AND is Lab Instructor (role_id = 7)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

// Initialize with session data as safe fallback
$user = [
    'full_name' => $_SESSION['full_name'] ?? 'Lab Instructor',
    'email' => $_SESSION['email'] ?? 'instructor@lab.edu'
];

// Try to fetch from database - only safe columns
try {
    $stmt = $conn->prepare("SELECT full_name, email FROM user WHERE user_id = ?");
    
    // ✅ Critical: Check if prepare succeeded
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $db_user = $result->fetch_assoc();
        $user['full_name'] = $db_user['full_name'] ?? $user['full_name'];
        $user['email'] = $db_user['email'] ?? $user['email'];
    }
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    // Continue with session data - don't crash
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Update Profile
    if ($_POST['action'] === 'update_profile') {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        
        if (empty($full_name) || empty($email)) {
            $message = "Name and email are required!";
            $message_type = "danger";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Invalid email format!";
            $message_type = "danger";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE user SET full_name = ?, email = ? WHERE user_id = ?");
                if (!$stmt) throw new Exception("Update failed: " . $conn->error);
                
                $stmt->bind_param("ssi", $full_name, $email, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                    $message = "✓ Profile updated successfully!";
                    $message_type = "success";
                }
                $stmt->close();
            } catch (Exception $e) {
                $message = "✗ Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
    
    // Change Password
    if ($_POST['action'] === 'change_password') {
        $current = trim($_POST['current_password']);
        $new = trim($_POST['new_password']);
        $confirm = trim($_POST['confirm_password']);
        
        if (!empty($current) && !empty($new)) {
            if ($new !== $confirm) {
                $message = "✗ New passwords don't match!";
                $message_type = "danger";
            } elseif (strlen($new) < 8) {
                $message = "✗ Password must be at least 8 characters!";
                $message_type = "danger";
            } else {
                try {
                    // Verify current password
                    $stmt = $conn->prepare("SELECT password FROM user WHERE user_id = ?");
                    if ($stmt) {
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        $row = $res->fetch_assoc();
                        $stmt->close();
                        
                        if ($row && (password_verify($current, $row['password']) || $current === $row['password'])) {
                            $hashed = password_hash($new, PASSWORD_DEFAULT);
                            $stmt = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
                            if ($stmt) {
                                $stmt->bind_param("si", $hashed, $user_id);
                                $stmt->execute();
                                $stmt->close();
                                $message = "✓ Password changed successfully!";
                                $message_type = "success";
                            }
                        } else {
                            $message = "✗ Current password is incorrect!";
                            $message_type = "danger";
                        }
                    }
                } catch (Exception $e) {
                    $message = "✗ Password update failed";
                    $message_type = "danger";
                }
            }
        }
    }
}

ob_start();
?>

<!-- Profile Content -->
<div class="container-fluid">
    <div class="row">
        <!-- Left: Edit Form -->
        <div class="col-lg-8">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Profile Settings Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-primary text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-user-cog me-2"></i>Profile Settings
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="mb-3">
                            <label class="form-label small font-weight-bold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label small font-weight-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            <small class="text-muted">Email changes may require admin approval.</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </form>
                    
                    <hr class="my-4">
                    
                    <!-- Password Change Section -->
                    <h6 class="mb-3 text-danger">
                        <i class="fas fa-key me-2"></i>Change Password
                    </h6>
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <input type="password" name="current_password" class="form-control form-control-sm" 
                                       placeholder="Current password">
                            </div>
                            <div class="col-md-4">
                                <input type="password" name="new_password" class="form-control form-control-sm" 
                                       placeholder="New password (8+ chars)">
                            </div>
                            <div class="col-md-4">
                                <input type="password" name="confirm_password" class="form-control form-control-sm" 
                                       placeholder="Confirm new password">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-danger btn-sm mt-2">
                            <i class="fas fa-key me-1"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Account Info Card -->
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-success text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-flask me-2"></i>Account Information
                    </h6>
                </div>
                <div class="card-body text-center">
                    <!-- Avatar with Initials -->
                    <div class="rounded-circle bg-primary text-white mx-auto mb-3 d-flex align-items-center justify-content-center" 
                         style="width: 100px; height: 100px; font-size: 2rem; font-weight: bold;">
                        <?php 
                        $name = $user['full_name'];
                        $parts = explode(' ', trim($name));
                        $initials = strtoupper(($parts[0][0] ?? '') . ($parts[1][0] ?? ''));
                        echo $initials ?: 'LI';
                        ?>
                    </div>
                    
                    <h5 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                    <p class="text-muted mb-1">Lab Instructor</p>
                    <p class="small text-muted mb-3">
                        <i class="fas fa-envelope me-1"></i>
                        <?php echo htmlspecialchars($user['email']); ?>
                    </p>
                    
                    <hr>
                    
                    <div class="text-start small">
                        <p class="mb-2">
                            <strong><i class="fas fa-id-card me-1"></i>User ID:</strong> 
                            <span class="badge bg-primary">#<?php echo $user_id; ?></span>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-user-shield me-1"></i>Role:</strong> 
                            <span class="badge bg-warning text-dark">Lab Instructor</span>
                        </p>
                        <p class="mb-0">
                            <strong><i class="fas fa-check-circle me-1"></i>Status:</strong> 
                            <span class="badge bg-success">Active</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- System Info Card -->
            <div class="card shadow">
                <div class="card-header py-3 bg-info text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-server me-2"></i>System Info
                    </h6>
                </div>
                <div class="card-body small">
                    <p class="mb-2">
                        <i class="far fa-clock me-1"></i> 
                        <span id="sys-time"><?php echo date('h:i:s A'); ?></span>
                    </p>
                    <p class="mb-2">
                        <i class="far fa-calendar me-1"></i> 
                        <?php echo date('l, F j, Y'); ?>
                    </p>
                    <p class="mb-0">
                        <i class="fas fa-code me-1"></i> 
                        PHP <?php echo phpversion(); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Update system time every second
setInterval(function() {
    const now = new Date();
    const timeStr = now.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit', 
        second: '2-digit',
        hour12: true
    });
    document.getElementById('sys-time').textContent = timeStr;
}, 1000);
</script>

<?php
$content = ob_get_clean();
require 'layout.php';
?>