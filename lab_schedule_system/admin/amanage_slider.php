<?php
require_once '../includes/db_connect.php';
require_once 'auth_check.php';

$success = '';
$error = '';

// ADD SLIDER IMAGE
if (isset($_POST['add_slider'])) {
    if (!empty($_FILES['image']['name'])) {
        $img = $_FILES['image']['name'];
        $tmp = $_FILES['image']['tmp_name'];
        $size = $_FILES['image']['size'];
        $error_code = $_FILES['image']['error'];
        
        // Check for upload errors
        if ($error_code !== UPLOAD_ERR_OK) {
            $error = "File upload failed with error code: $error_code";
        }
        // Check file size (max 5MB)
        elseif ($size > 5 * 1024 * 1024) {
            $error = "File size must be less than 5MB";
        }
        // Check file type
        else {
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_extension = strtolower(pathinfo($img, PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, $allowed_extensions)) {
                $error = "Only JPG, PNG, GIF, and WebP images are allowed";
            } else {
                // Generate unique filename
                $newName = time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = "../uploads/slider/" . $newName;
                
                // Create directory if it doesn't exist
                if (!is_dir("../uploads/slider")) {
                    mkdir("../uploads/slider", 0755, true);
                }
                
                if (move_uploaded_file($tmp, $upload_path)) {
                    // Resize image if needed
                    list($width, $height) = getimagesize($upload_path);
                    if ($width > 1920 || $height > 1080) {
                        // You could add image resizing function here
                    }
                    
                    $newName = mysqli_real_escape_string($conn, $newName);
                    mysqli_query($conn,
                        "INSERT INTO slider (image, status) VALUES ('$newName', 1)"
                    );
                    
                    $_SESSION['success'] = "Slider image uploaded successfully!";
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = "Failed to upload file. Please try again.";
                }
            }
        }
    } else {
        $error = "Please select an image to upload";
    }
}

// TOGGLE SLIDER STATUS
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    
    // Get current status
    $current = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT status FROM slider WHERE slider_id = $id"
    ));
    
    $result = mysqli_query($conn,
        "UPDATE slider 
         SET status = IF(status=1,0,1) 
         WHERE slider_id = $id"
    );
    
    if ($result) {
        if ($current['status'] == 1) {
            $_SESSION['success'] = "Slider deactivated successfully!";
        } else {
            $_SESSION['success'] = "Slider activated successfully!";
        }
        header("Location: dashboard.php");
        exit;
    }
}

// DELETE SLIDER
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $q = mysqli_query($conn,
        "SELECT image FROM slider WHERE slider_id = $id"
    );

    if ($row = mysqli_fetch_assoc($q)) {
        $file_path = "../uploads/slider/" . $row['image'];
        
        // Delete file if exists
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Delete from database
        mysqli_query($conn,
            "DELETE FROM slider WHERE slider_id = $id"
        );
        
        $_SESSION['success'] = "Slider deleted successfully!";
        header("Location: dashboard.php");
        exit;
    }
}

// Check for session messages
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// FETCH SLIDERS for admin panel (show all)
$sliders = mysqli_query($conn,
    "SELECT * FROM slider ORDER BY slider_id DESC"
);

// FETCH ACTIVE SLIDERS for index page (only active ones)
$active_sliders = mysqli_query($conn,
    "SELECT * FROM slider WHERE status = 1 ORDER BY slider_id DESC"
);

ob_start();
?>

<h3 class="mb-4">Slider Management</h3>

<!-- Success/Error Messages -->
<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Info Box -->
<div class="alert alert-info mb-4">
    <i class="fas fa-info-circle me-2"></i>
    <strong>Note:</strong> Only active sliders (status: Active) will be displayed on the homepage. 
    Disabled sliders won't appear on the main website.
</div>

<!-- ADD SLIDER FORM -->
<div class="card mb-4 shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Add New Slider Image</h5>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" id="sliderForm">
            <div class="mb-3">
                <label class="form-label">Select Image</label>
                <input type="file" name="image" class="form-control" required 
                       accept=".jpg,.jpeg,.png,.gif,.webp"
                       onchange="previewImage(event)">
                <div class="form-text">
                    Maximum file size: 5MB. Allowed formats: JPG, PNG, GIF, WebP
                </div>
            </div>
            
            <div class="mb-3" id="imagePreviewContainer" style="display:none;">
                <label class="form-label">Preview:</label>
                <div class="border p-2 rounded text-center">
                    <img id="imagePreview" src="#" alt="Preview" class="img-fluid" style="max-height: 200px;">
                </div>
            </div>
            
            <button type="submit" name="add_slider" class="btn btn-success">
                <i class="fas fa-upload me-2"></i>Upload Slider
            </button>
        </form>
    </div>
</div>

<!-- SLIDER LIST -->
<div class="card shadow">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0"><i class="fas fa-images me-2"></i>All Sliders</h5>
            <small class="text-light">Total: <?= mysqli_num_rows($sliders) ?> | 
            Active: <?= mysqli_num_rows($active_sliders) ?> | 
            Disabled: <?= mysqli_num_rows($sliders) - mysqli_num_rows($active_sliders) ?></small>
        </div>
        <span class="badge bg-light text-dark">
            <i class="fas fa-eye me-1"></i><?= mysqli_num_rows($active_sliders) ?> visible on homepage
        </span>
    </div>
    <div class="card-body">
        <?php if (mysqli_num_rows($sliders) == 0): ?>
        <div class="text-center py-4">
            <i class="fas fa-images fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">No slider images found</h5>
            <p class="text-muted">Upload your first slider image using the form above.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="80">#ID</th>
                        <th width="100">Preview</th>
                        <th>Filename</th>
                        <th width="120">Status</th>
                        <th width="200">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($s = mysqli_fetch_assoc($sliders)): 
                    $is_active = $s['status'] == 1;
                ?>
                <tr class="<?= $is_active ? '' : 'table-secondary' ?>">
                    <td class="fw-bold">#<?= $s['slider_id'] ?></td>
                    <td>
                        <img src="../uploads/slider/<?= htmlspecialchars($s['image']) ?>" 
                             class="img-thumbnail" 
                             style="width: 80px; height: 60px; object-fit: cover;"
                             alt="Slider <?= $s['slider_id'] ?>"
                             onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📷</text></svg>';">
                    </td>
                    <td>
                        <div class="fw-semibold text-truncate" style="max-width: 200px;">
                            <?= htmlspecialchars($s['image']) ?>
                        </div>
                        <?php if (!$is_active): ?>
                        <small class="text-danger">
                            <i class="fas fa-eye-slash me-1"></i>Not visible on homepage
                        </small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($is_active): ?>
                        <span class="badge bg-success">
                            <i class="fas fa-check-circle me-1"></i> Active
                            <small class="ms-1">(Visible)</small>
                        </span>
                        <?php else: ?>
                        <span class="badge bg-secondary">
                            <i class="fas fa-times-circle me-1"></i> Disabled
                            <small class="ms-1">(Hidden)</small>
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="d-flex gap-2">
                            <?php if ($is_active): ?>
                                <a href="?toggle=<?= $s['slider_id'] ?>" 
                                   class="btn btn-warning btn-sm px-3"
                                   title="Hide this slider from homepage">
                                    <i class="fas fa-eye-slash me-1"></i>Disable
                                </a>
                            <?php else: ?>
                                <a href="?toggle=<?= $s['slider_id'] ?>" 
                                   class="btn btn-success btn-sm px-3"
                                   title="Show this slider on homepage">
                                    <i class="fas fa-eye me-1"></i>Enable
                                </a>
                            <?php endif; ?>
                            
                            <a href="?delete=<?= $s['slider_id'] ?>" 
                               onclick="return confirm('Are you sure you want to delete slider #<?= $s['slider_id'] ?>?\n\nImage: <?= addslashes($s['image']) ?>')"
                               class="btn btn-danger btn-sm px-3"
                               title="Permanently delete this slider">
                                <i class="fas fa-trash me-1"></i>Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- How it works section -->
<div class="card shadow mt-4">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>How Slider Status Works</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="d-flex mb-3">
                    <div class="me-3">
                        <span class="badge bg-success p-2">
                            <i class="fas fa-check fa-lg"></i>
                        </span>
                    </div>
                    <div>
                        <h6 class="mb-1">Active Sliders</h6>
                        <p class="text-muted mb-0">Will be displayed on the homepage slider/carousel.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex mb-3">
                    <div class="me-3">
                        <span class="badge bg-secondary p-2">
                            <i class="fas fa-times fa-lg"></i>
                        </span>
                    </div>
                    <div>
                        <h6 class="mb-1">Disabled Sliders</h6>
                        <p class="text-muted mb-0">Will NOT be displayed on homepage but remain in database.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Image preview function
function previewImage(event) {
    const input = event.target;
    const preview = document.getElementById('imagePreview');
    const container = document.getElementById('imagePreviewContainer');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            container.style.display = 'block';
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '#';
        container.style.display = 'none';
    }
}

// Auto-dismiss alerts
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php
$content = ob_get_clean();
require 'layout.php';