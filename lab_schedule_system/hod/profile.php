<?php
// hod/profile.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

// Get current user data
$user = [];
try {
    $stmt = $conn->prepare("SELECT * FROM user WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    // If user not found, set default values
    if (!$user) {
        $user = [
            'full_name' => $_SESSION['full_name'] ?? 'HOD User',
            'email' => $_SESSION['email'] ?? 'hod@example.com',
            'phone' => '',
            'photo' => null,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
} catch(PDOException $e) {
    $_SESSION['error'] = "Error loading profile: " . $e->getMessage();
    
    // Set default values on error
    $user = [
        'full_name' => $_SESSION['full_name'] ?? 'HOD User',
        'email' => $_SESSION['email'] ?? 'hod@example.com',
        'phone' => '',
        'photo' => null,
        'created_at' => date('Y-m-d H:i:s')
    ];
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $current_password = trim($_POST['current_password']);
        $new_password = trim($_POST['new_password']);
        $confirm_password = trim($_POST['confirm_password']);
        
        // Validate required fields
        if (empty($full_name) || empty($email)) {
            $_SESSION['error'] = "Full name and email are required!";
            header('Location: profile.php');
            exit();
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "Invalid email format!";
            header('Location: profile.php');
            exit();
        }
        
        // Check if email is already taken by another user
        $stmt = $conn->prepare("SELECT user_id FROM user WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Email is already taken by another user!";
            header('Location: profile.php');
            exit();
        }
        
        // Handle profile image upload - using 'photo' column
        $photo = $user['photo']; // Keep existing image by default
        
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $image = $_FILES['profile_image'];
            
            // Validate image
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($image['type'], $allowed_types)) {
                $_SESSION['error'] = "Invalid image type. Only JPG, PNG, GIF, and WebP are allowed.";
                header('Location: profile.php');
                exit();
            }
            
            if ($image['size'] > $max_size) {
                $_SESSION['error'] = "Image is too large. Maximum size is 2MB.";
                header('Location: profile.php');
                exit();
            }
            
            // Generate unique filename
            $file_extension = pathinfo($image['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/profile_images/' . $filename;
            
            // Delete old profile image if exists
            if (!empty($user['photo']) && file_exists('../' . $user['photo'])) {
                unlink('../' . $user['photo']);
            }
            
            // Upload new image
            if (move_uploaded_file($image['tmp_name'], $upload_path)) {
                $photo = 'uploads/profile_images/' . $filename;
            } else {
                $_SESSION['error'] = "Failed to upload image. Please try again.";
                header('Location: profile.php');
                exit();
            }
        }
        
        // Update basic info - using 'photo' column
        $stmt = $conn->prepare("UPDATE user SET full_name = ?, email = ?, phone = ?, photo = ? WHERE user_id = ?");
        $stmt->execute([$full_name, $email, $phone, $photo, $_SESSION['user_id']]);
        
        // Update password if provided
        $password_updated = false;
        if (!empty($current_password) && !empty($new_password)) {
            if ($new_password === $confirm_password) {
                // Verify current password
                $stmt = $conn->prepare("SELECT password FROM user WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $db_user = $stmt->fetch();
                
                if ($db_user && password_verify($current_password, $db_user['password'])) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
                    $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                    $password_updated = true;
                } else {
                    $_SESSION['error'] = "Current password is incorrect!";
                    header('Location: profile.php');
                    exit();
                }
            } else {
                $_SESSION['error'] = "New passwords do not match!";
                header('Location: profile.php');
                exit();
            }
        }
        
        // Update session data
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        $_SESSION['profile_image'] = $photo;
        
        // Set success message
        if ($password_updated && !empty($_FILES['profile_image']['name'])) {
            $_SESSION['success'] = "Profile, password, and image updated successfully!";
        } elseif ($password_updated) {
            $_SESSION['success'] = "Profile and password updated successfully!";
        } elseif (!empty($_FILES['profile_image']['name'])) {
            $_SESSION['success'] = "Profile and image updated successfully!";
        } else {
            $_SESSION['success'] = "Profile updated successfully!";
        }
        
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
    }
    header('Location: profile.php');
    exit();
}

ob_start();
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-primary text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-user-cog"></i> Profile Settings
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST" id="profileForm" enctype="multipart/form-data">
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <label class="form-label">Profile Picture</label>
                                <div class="d-flex align-items-center">
                                    <div class="me-4">
                                        <!-- Profile Image Preview -->
                                        <div id="imagePreview" 
                                             style="width: 120px; height: 120px; border-radius: 50%; 
                                                    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); 
                                                    display: flex; align-items: center; justify-content: center; 
                                                    font-size: 48px; color: white; overflow: hidden; 
                                                    background-size: cover; background-position: center;">
                                            <?php if (!empty($user['photo'])): ?>
                                                <img src="../<?php echo htmlspecialchars($user['photo']); ?>" 
                                                     alt="Profile Picture" 
                                                     style="width: 100%; height: 100%; object-fit: cover;">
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
                                                echo substr($initials, 0, 2);
                                                ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <input type="file" name="profile_image" class="form-control" 
                                               id="profileImageInput" accept="image/*">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> 
                                            Maximum file size: 2MB. Allowed types: JPG, PNG, GIF, WebP
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" required 
                                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                                       placeholder="Enter your full name">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required 
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                       placeholder="Enter your email address">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="Enter phone number (optional)">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role</label>
                                <input type="text" class="form-control" value="Head of Department" readonly
                                       style="background-color: #f8f9fa;">
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <h6 class="mb-3 text-primary">
                            <i class="fas fa-key"></i> Change Password
                        </h6>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control"
                                       placeholder="Enter current password"
                                       id="currentPassword">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control"
                                       placeholder="Enter new password"
                                       id="newPassword">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control"
                                       placeholder="Confirm new password"
                                       id="confirmPassword">
                            </div>
                        </div>
                        
                        <!-- Password Strength Indicator -->
                        <div class="mb-3" id="passwordStrength" style="display: none;">
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                            <small class="text-muted" id="passwordText"></small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            Leave password fields blank if you don't want to change your password.
                            <br>
                            <small>Password must be at least 8 characters long.</small>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                            <a href="hdash.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- User Information Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-success text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-user-tie"></i> Account Information
                    </h6>
                </div>
                <div class="card-body text-center">
                    <div class="mb-4">
                        <!-- Profile Image Display -->
                        <div class="profile-image-container" 
                             style="width: 150px; height: 150px; margin: 0 auto; border-radius: 50%; 
                                    border: 4px solid #3498db; overflow: hidden; position: relative;">
                            <?php if (!empty($user['photo'])): ?>
                                <img src="../<?php echo htmlspecialchars($user['photo']); ?>" 
                                     alt="Profile Picture" 
                                     style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; 
                                            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); 
                                            display: flex; align-items: center; justify-content: center; 
                                            font-size: 60px; color: white;">
                                    <?php 
                                    $name = $_SESSION['full_name'] ?? 'HOD';
                                    $initials = '';
                                    $words = explode(' ', $name);
                                    foreach ($words as $word) {
                                        if (!empty($word)) {
                                            $initials .= strtoupper(substr($word, 0, 1));
                                        }
                                    }
                                    echo substr($initials, 0, 2);
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="image-overlay" 
                                 style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
                                        background: rgba(0,0,0,0.5); display: none; align-items: center; 
                                        justify-content: center; color: white; font-size: 14px;">
                                Change Photo
                            </div>
                        </div>
                    </div>
                    
                    <h5 class="mb-1"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'HOD User'); ?></h5>
                    <p class="text-muted mb-2">
                        <i class="fas fa-briefcase"></i> Head of Department
                    </p>
                    <p class="text-muted mb-3">
                        <i class="fas fa-envelope"></i> 
                        <?php echo htmlspecialchars($_SESSION['email'] ?? 'hod@example.com'); ?>
                    </p>
                    
                    <hr>
                    
                    <div class="text-start">
                        <p class="mb-2">
                            <strong><i class="fas fa-id-card"></i> User ID:</strong> 
                            <span class="badge bg-primary"><?php echo $_SESSION['user_id'] ?? 'N/A'; ?></span>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-calendar-plus"></i> Account Created:</strong> 
                            <?php 
                            $created_at = $user['created_at'] ?? date('Y-m-d H:i:s');
                            echo date('M d, Y', strtotime($created_at)); 
                            ?>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-sign-in-alt"></i> Last Login:</strong> 
                            <?php echo date('M d, Y h:i A'); ?>
                        </p>
                        <p class="mb-2">
                            <strong><i class="fas fa-image"></i> Profile Image:</strong> 
                            <?php if (!empty($user['photo'])): ?>
                                <span class="badge bg-success">Uploaded</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Not Set</span>
                            <?php endif; ?>
                        </p>
                        <p class="mb-0">
                            <strong><i class="fas fa-shield-alt"></i> Account Status:</strong> 
                            <span class="badge bg-success">Active</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- System Info Card -->
            <div class="card shadow">
                <div class="card-header py-3 bg-info text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-server"></i> System Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <strong><i class="fas fa-clock"></i> Current Time:</strong> 
                        <span id="system-time" class="badge bg-dark"><?php echo date('h:i:s A'); ?></span>
                    </div>
                    <div class="mb-2">
                        <strong><i class="fas fa-calendar-day"></i> Server Date:</strong> 
                        <?php echo date('F j, Y'); ?>
                    </div>
                    <div class="mb-2">
                        <strong><i class="fas fa-code"></i> PHP Version:</strong> 
                        <span class="badge bg-secondary"><?php echo phpversion(); ?></span>
                    </div>
                    <div class="mb-2">
                        <strong><i class="fas fa-database"></i> Database:</strong> 
                        <span class="badge bg-success">lab_schedule_system</span>
                    </div>
                    <div class="mb-2">
                        <strong><i class="fas fa-user-shield"></i> User Role:</strong> 
                        <span class="badge bg-warning">HOD</span>
                    </div>
                    <div class="mt-3 text-center">
                        <a href="../logout.php" class="btn btn-danger btn-sm">
                            <i class="fas fa-sign-out-alt"></i> Logout from All Devices
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Update system time
function updateSystemTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { 
        hour: '2-digit', 
        minute: '2-digit',
        second: '2-digit',
        hour12: true 
    });
    document.getElementById('system-time').textContent = timeString;
}

// Check password strength
function checkPasswordStrength(password) {
    let strength = 0;
    const strengthBar = document.querySelector('#passwordStrength .progress-bar');
    const strengthText = document.getElementById('passwordText');
    const passwordDiv = document.getElementById('passwordStrength');
    
    if (password.length >= 8) strength += 25;
    if (/[A-Z]/.test(password)) strength += 25;
    if (/[0-9]/.test(password)) strength += 25;
    if (/[^A-Za-z0-9]/.test(password)) strength += 25;
    
    strengthBar.style.width = strength + '%';
    
    if (strength < 50) {
        strengthBar.className = 'progress-bar bg-danger';
        strengthText.textContent = 'Weak password';
    } else if (strength < 75) {
        strengthBar.className = 'progress-bar bg-warning';
        strengthText.textContent = 'Moderate password';
    } else {
        strengthBar.className = 'progress-bar bg-success';
        strengthText.textContent = 'Strong password';
    }
    
    passwordDiv.style.display = 'block';
}

// Validate password match
function validatePasswords() {
    const newPass = document.getElementById('newPassword').value;
    const confirmPass = document.getElementById('confirmPassword').value;
    const currentPass = document.getElementById('currentPassword').value;
    
    // Only validate if new password is being set
    if (newPass || confirmPass || currentPass) {
        if (newPass !== confirmPass) {
            alert('New passwords do not match!');
            return false;
        }
        
        if (newPass.length > 0 && newPass.length < 8) {
            alert('Password must be at least 8 characters long!');
            return false;
        }
        
        if ((newPass || confirmPass) && !currentPass) {
            alert('Please enter your current password to change password!');
            return false;
        }
    }
    
    return true;
}

// Preview image before upload
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.style.backgroundImage = `url(${e.target.result})`;
            preview.style.backgroundSize = 'cover';
            preview.style.backgroundPosition = 'center';
            preview.innerHTML = ''; // Clear initials
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Validate image file
function validateImage(input) {
    const file = input.files[0];
    if (!file) return true;
    
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    const maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!allowedTypes.includes(file.type)) {
        alert('Invalid image type. Only JPG, PNG, GIF, and WebP are allowed.');
        input.value = '';
        return false;
    }
    
    if (file.size > maxSize) {
        alert('Image is too large. Maximum size is 2MB.');
        input.value = '';
        return false;
    }
    
    return true;
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    setInterval(updateSystemTime, 1000);
    
    const newPasswordInput = document.getElementById('newPassword');
    newPasswordInput.addEventListener('input', function() {
        checkPasswordStrength(this.value);
    });
    
    const profileForm = document.getElementById('profileForm');
    profileForm.addEventListener('submit', function(e) {
        if (!validatePasswords()) {
            e.preventDefault();
        }
    });
    
    const imageInput = document.getElementById('profileImageInput');
    imageInput.addEventListener('change', function() {
        if (validateImage(this)) {
            previewImage(this);
        }
    });
    
    // Click profile image to trigger file input
    const profileImageContainer = document.querySelector('.profile-image-container');
    const imageOverlay = profileImageContainer.querySelector('.image-overlay');
    
    profileImageContainer.addEventListener('mouseenter', function() {
        imageOverlay.style.display = 'flex';
    });
    
    profileImageContainer.addEventListener('mouseleave', function() {
        imageOverlay.style.display = 'none';
    });
    
    profileImageContainer.addEventListener('click', function() {
        imageInput.click();
    });
});
</script>

<style>
.profile-image-container:hover {
    cursor: pointer;
    transform: scale(1.02);
    transition: transform 0.3s ease;
}

#imagePreview {
    transition: all 0.3s ease;
}

#imagePreview:hover {
    transform: scale(1.05);
}
</style>

<?php
$content = ob_get_clean();
require 'layout.php';
?>