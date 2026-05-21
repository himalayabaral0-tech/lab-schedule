<?php
session_start();
require_once "../db.php";

// =================== ADMIN SESSION CHECK ===================
// Only logged-in admins can access
if(!isset($_SESSION['user_id'])){
    header("Location: index.php"); // redirect to login
    exit;
}

// Verify that session role_id is Admin role
$role_query = mysqli_query($conn, "SELECT role_id FROM role WHERE role_name='Admin' LIMIT 1");
$admin_role = mysqli_fetch_assoc($role_query);
if($_SESSION['role_id'] != $admin_role['role_id']){
    header("Location: index.php"); // redirect to login
    exit;
}

// =================== SLIDER MANAGEMENT ===================
$message = "";

// Upload folder path
$upload_dir = __DIR__ . "/../uploads/slider/";

// Handle new image upload
if(isset($_POST['upload'])){
    $file = $_FILES['image'];
    $filename = time().'_'.$file['name'];
    $target = $upload_dir . $filename;

    if(move_uploaded_file($file['tmp_name'], $target)){
        mysqli_query($conn, "INSERT INTO slider (image, status) VALUES ('$filename',1)");
        $message = "Image uploaded successfully!";
    } else {
        $message = "Failed to upload image.";
    }
}

// Handle enable/disable slider
if(isset($_GET['toggle'])){
    $id = intval($_GET['toggle']);
    $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM slider WHERE slider_id=$id"));
    $new_status = $current['status']==1 ? 0 : 1;
    mysqli_query($conn, "UPDATE slider SET status=$new_status WHERE slider_id=$id");
    header("Location: dashboard.php");
    exit;
}

// Handle delete slider
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $img = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM slider WHERE slider_id=$id"));
    if(file_exists($upload_dir.$img['image'])){
        unlink($upload_dir.$img['image']);
    }
    mysqli_query($conn, "DELETE FROM slider WHERE slider_id=$id");
    header("Location: dashboard.php");
    exit;
}

// Handle update/replace slider image
if(isset($_POST['update_image'])){
    $id = intval($_POST['slider_id']);
    $file = $_FILES['image'];
    $filename = time().'_'.$file['name'];
    $target = $upload_dir . $filename;

    if(move_uploaded_file($file['tmp_name'], $target)){
        // Delete old image
        $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM slider WHERE slider_id=$id"));
        if(file_exists($upload_dir.$old['image'])){
            unlink($upload_dir.$old['image']);
        }
        mysqli_query($conn, "UPDATE slider SET image='$filename' WHERE slider_id=$id");
        $message = "Image updated successfully!";
    } else {
        $message = "Failed to update image.";
    }
}

// If edit requested, fetch slider info
$edit_slider = null;
if(isset($_GET['edit'])){
    $edit_id = intval($_GET['edit']);
    $edit_slider = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM slider WHERE slider_id=$edit_id"));
}

// Fetch all sliders (most recent first)
$sliders = mysqli_query($conn, "SELECT * FROM slider ORDER BY slider_id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - Slider Management</title>
    <style>
        body{font-family:Arial,sans-serif;padding:20px;background:#f4f4f4;}
        h2, h3{margin-bottom:20px;}
        .message{color:green;margin-bottom:15px;}
        form{margin-bottom:20px;}
        table{width:100%;border-collapse:collapse;background:white;box-shadow:0 0 10px rgba(0,0,0,0.1);}
        th, td{padding:10px;text-align:center;border:1px solid #ddd;}
        th{background:#007bff;color:white;}
        a{text-decoration:none;color:#007bff;}
        a:hover{text-decoration:underline;}
        .btn{padding:5px 10px;border:none;border-radius:5px;cursor:pointer;}
        .btn-enable{background:#28a745;color:white;}
        .btn-disable{background:#ffc107;color:white;}
        .btn-delete{background:#dc3545;color:white;}
        .btn-update{background:#17a2b8;color:white;}
        input[type=file]{padding:5px;}
    </style>
</head>
<body>

<h2>Slider Management</h2>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> | <a href="logout.php">Logout</a></p>

<?php if($message!=""){ echo "<div class='message'>".htmlspecialchars($message)."</div>"; } ?>

<!-- Update Form if editing -->
<?php if($edit_slider){ ?>
    <h3>Update Slider Image (ID: <?php echo $edit_slider['slider_id']; ?>)</h3>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="slider_id" value="<?php echo $edit_slider['slider_id']; ?>">
        <input type="file" name="image" required>
        <button type="submit" name="update_image" class="btn btn-update">Update Image</button>
    </form>
<?php } ?>

<!-- Upload Form -->
<h3>Upload New Slider Image</h3>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="image" required>
    <button type="submit" name="upload" class="btn btn-enable">Upload Image</button>
</form>

<!-- Slider Table -->
<table>
    <tr>
        <th>ID</th>
        <th>Image</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    <?php while($row=mysqli_fetch_assoc($sliders)){ ?>
        <tr>
            <td><?php echo $row['slider_id']; ?></td>
            <td><img src="../uploads/slider/<?php echo htmlspecialchars($row['image']); ?>" width="120"></td>
            <td><?php echo $row['status']==1?"Active":"Inactive"; ?></td>
            <td>
                <a href="?toggle=<?php echo $row['slider_id']; ?>" class="btn <?php echo $row['status']==1?'btn-disable':'btn-enable'; ?>">
                    <?php echo $row['status']==1?"Disable":"Enable"; ?>
                </a>
                <a href="?edit=<?php echo $row['slider_id']; ?>" class="btn btn-update">Update</a>
                <a href="?delete=<?php echo $row['slider_id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure?')">Delete</a>
            </td>
        </tr>
    <?php } ?>
</table>

</body>
</html>
