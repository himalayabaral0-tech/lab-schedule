<?php
// hod/manage_subjects.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($_POST['action'] == 'add') {
            $stmt = $conn->prepare("INSERT INTO subject (subjectname, credithour, program_id) 
                                  VALUES (?, ?, ?)");
            $stmt->execute([
                $_POST['subjectname'],
                $_POST['credithour'],
                $_POST['program_id']
            ]);
            $_SESSION['success'] = "Subject added successfully!";
        }
        elseif ($_POST['action'] == 'delete') {
            $stmt = $conn->prepare("DELETE FROM subject WHERE subject_id = ?");
            $stmt->execute([$_POST['subject_id']]);
            $_SESSION['success'] = "Subject deleted successfully!";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header('Location: manage_subjects.php');
    exit();
}

// Get all subjects with program info
try {
    $stmt = $conn->query("SELECT s.*, p.programcode, p.program_name 
                         FROM subject s 
                         LEFT JOIN program p ON s.program_id = p.program_id 
                         ORDER BY s.subjectname");
    $subjects = $stmt->fetchAll();
    
    // Get programs for dropdown
    $stmt = $conn->query("SELECT * FROM program WHERE status = 'Active' ORDER BY program_name");
    $programs = $stmt->fetchAll();
} catch(PDOException $e) {
    $subjects = $programs = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manage Subjects</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="fas fa-plus"></i> Add New Subject
        </button>
    </div>

    <!-- Subjects Table -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Subject Name</th>
                            <th>Credit Hours</th>
                            <th>Program</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subjects)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No subjects found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><?php echo $subject['subject_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($subject['subjectname']); ?></strong></td>
                                <td><?php echo $subject['credithour']; ?> credits</td>
                                <td>
                                    <?php echo htmlspecialchars($subject['programcode'] . ' - ' . $subject['program_name']); ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editSubject(<?php echo $subject['subject_id']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteSubject(<?php echo $subject['subject_id']; ?>)">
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

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Subject</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" name="subjectname" class="form-control" required 
                               placeholder="e.g., Database Management, Web Programming">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Credit Hours *</label>
                        <select name="credithour" class="form-control" required>
                            <option value="">Select Credit Hours</option>
                            <?php for($i = 1; $i <= 6; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> credit<?php echo $i > 1 ? 's' : ''; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Program *</label>
                        <select name="program_id" class="form-control" required>
                            <option value="">Select Program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['program_id']; ?>">
                                    <?php echo htmlspecialchars($program['programcode'] . ' - ' . $program['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editSubject(subjectId) {
    alert('Edit functionality for subject ID: ' + subjectId);
}

function deleteSubject(subjectId) {
    if (confirm('Are you sure you want to delete this subject?\n\nThis action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="subject_id" value="${subjectId}">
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