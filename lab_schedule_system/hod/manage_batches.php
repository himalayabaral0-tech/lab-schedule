<?php
// hod/manage_batches.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($_POST['action'] == 'add') {
            $stmt = $conn->prepare("INSERT INTO batch (batchname, master_id, program_id) 
                                  VALUES (?, ?, ?)");
            $stmt->execute([
                $_POST['batchname'],
                $_POST['master_id'],
                $_POST['program_id']
            ]);
            $_SESSION['success'] = "Batch added successfully!";
        }
        elseif ($_POST['action'] == 'delete') {
            $stmt = $conn->prepare("DELETE FROM batch WHERE batch_id = ?");
            $stmt->execute([$_POST['batch_id']]);
            $_SESSION['success'] = "Batch deleted successfully!";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header('Location: manage_batches.php');
    exit();
}

// Get all batches with related data
try {
    $stmt = $conn->query("SELECT b.*, m.year_name, p.program_name 
                         FROM batch b 
                         LEFT JOIN master_year m ON b.master_id = m.master_id 
                         LEFT JOIN program p ON b.program_id = p.program_id 
                         ORDER BY b.batchname");
    $batches = $stmt->fetchAll();
    
    // Get master years for dropdown
    $stmt = $conn->query("SELECT * FROM master_year WHERE status = 'Active'");
    $years = $stmt->fetchAll();
    
    // Get programs for dropdown
    $stmt = $conn->query("SELECT * FROM program WHERE status = 'Active'");
    $programs = $stmt->fetchAll();
} catch(PDOException $e) {
    $batches = $years = $programs = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manage Batches</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBatchModal">
            <i class="fas fa-plus"></i> Add New Batch
        </button>
    </div>

    <!-- Batches Table -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Batch Name</th>
                            <th>Academic Year</th>
                            <th>Program</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($batches)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No batches found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($batches as $batch): ?>
                            <tr>
                                <td><?php echo $batch['batch_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($batch['batchname']); ?></strong></td>
                                <td><?php echo htmlspecialchars($batch['year_name']); ?></td>
                                <td><?php echo htmlspecialchars($batch['program_name']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editBatch(<?php echo $batch['batch_id']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteBatch(<?php echo $batch['batch_id']; ?>)">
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

<!-- Add Batch Modal -->
<div class="modal fade" id="addBatchModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Batch</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Batch Name *</label>
                        <input type="text" name="batchname" class="form-control" required 
                               placeholder="e.g., BCA 2024, CSIT 2025">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Academic Year *</label>
                        <select name="master_id" class="form-control" required>
                            <option value="">Select Academic Year</option>
                            <?php foreach ($years as $year): ?>
                                <option value="<?php echo $year['master_id']; ?>">
                                    <?php echo htmlspecialchars($year['year_name']); ?>
                                </option>
                            <?php endforeach; ?>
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
                    <button type="submit" class="btn btn-primary">Save Batch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editBatch(batchId) {
    alert('Edit functionality for batch ID: ' + batchId);
}

function deleteBatch(batchId) {
    if (confirm('Are you sure you want to delete this batch?\n\nThis action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="batch_id" value="${batchId}">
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