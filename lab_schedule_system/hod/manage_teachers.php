<?php
// hod/manage_teachers.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($_POST['action'] == 'add') {
            $stmt = $conn->prepare("INSERT INTO teacher (teacher_name, phone_no, designation) 
                                  VALUES (?, ?, ?)");
            $stmt->execute([
                $_POST['teacher_name'],
                $_POST['phone_no'],
                $_POST['designation']
            ]);
            $_SESSION['success'] = "Teacher added successfully!";
        }
        elseif ($_POST['action'] == 'delete') {
            $stmt = $conn->prepare("DELETE FROM teacher WHERE teacher_id = ?");
            $stmt->execute([$_POST['teacher_id']]);
            $_SESSION['success'] = "Teacher deleted successfully!";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header('Location: manage_teachers.php');
    exit();
}

// Get all teachers
try {
    $stmt = $conn->query("SELECT * FROM teacher ORDER BY teacher_name");
    $teachers = $stmt->fetchAll();
} catch(PDOException $e) {
    $teachers = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manage Teachers</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
            <i class="fas fa-plus"></i> Add Teacher
        </button>
    </div>

    <!-- Teachers Table -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Designation</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($teachers)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No teachers found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $teacher): ?>
                            <tr>
                                <td><?php echo $teacher['teacher_id']; ?></td>
                                <td><?php echo htmlspecialchars($teacher['teacher_name']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['phone_no']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['designation']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editTeacher(<?php echo $teacher['teacher_id']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteTeacher(<?php echo $teacher['teacher_id']; ?>)">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Teacher Modal -->
<div class="modal fade" id="addTeacherModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Teacher</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Teacher Name *</label>
                        <input type="text" name="teacher_name" class="form-control" required 
                               placeholder="Enter teacher's full name">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone_no" class="form-control" 
                               placeholder="Enter phone number">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Designation</label>
                        <select name="designation" class="form-control">
                            <option value="">Select Designation</option>
                            <option value="Professor">Professor</option>
                            <option value="Associate Professor">Associate Professor</option>
                            <option value="Assistant Professor">Assistant Professor</option>
                            <option value="Lecturer">Lecturer</option>
                            <option value="Lab Instructor">Lab Instructor</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editTeacher(teacherId) {
    alert('Edit functionality for teacher ID: ' + teacherId);
}

function deleteTeacher(teacherId) {
    if (confirm('Are you sure you want to delete this teacher?\n\nThis action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="teacher_id" value="${teacherId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php
$content = ob_get_clean();
require 'layout.php';
?>