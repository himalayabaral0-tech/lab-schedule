<?php
// hod/manage_labs.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] == 'add') {
                $stmt = $conn->prepare("INSERT INTO lab (title, date, starttime, endtime, status, remarks, labroom_id, user_id) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['title'],
                    $_POST['date'],
                    $_POST['starttime'],
                    $_POST['endtime'],
                    $_POST['status'],
                    $_POST['remarks'],
                    $_POST['labroom_id'],
                    $_SESSION['user_id']
                ]);
                $_SESSION['success'] = "Lab session added successfully!";
            }
            elseif ($_POST['action'] == 'update') {
                $stmt = $conn->prepare("UPDATE lab SET title=?, date=?, starttime=?, endtime=?, status=?, remarks=?, labroom_id=? WHERE labid=?");
                $stmt->execute([
                    $_POST['title'],
                    $_POST['date'],
                    $_POST['starttime'],
                    $_POST['endtime'],
                    $_POST['status'],
                    $_POST['remarks'],
                    $_POST['labroom_id'],
                    $_POST['labid']
                ]);
                $_SESSION['success'] = "Lab session updated successfully!";
            }
            elseif ($_POST['action'] == 'delete') {
                $stmt = $conn->prepare("DELETE FROM lab WHERE labid = ?");
                $stmt->execute([$_POST['labid']]);
                $_SESSION['success'] = "Lab session deleted successfully!";
            }
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
        header('Location: manage_labs.php');
        exit();
    }
}

// Get all labs
try {
    $stmt = $conn->query("SELECT l.*, lr.labroom_name, u.full_name 
                         FROM lab l 
                         LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id 
                         LEFT JOIN user u ON l.user_id = u.user_id 
                         ORDER BY l.date DESC");
    $labs = $stmt->fetchAll();
    
    // Get lab rooms for dropdown
    $stmt = $conn->query("SELECT * FROM labroom ORDER BY labroom_name");
    $labrooms = $stmt->fetchAll();
} catch(PDOException $e) {
    $labs = $labrooms = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manage Lab Sessions</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLabModal">
            <i class="fas fa-plus"></i> Add New Lab
        </button>
    </div>

    <!-- Labs Table -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Lab Room</th>
                            <th>Created By</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($labs)): ?>
                            <tr>
                                <td colspan="8" class="text-center">No lab sessions found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($labs as $lab): ?>
                            <tr>
                                <td><?php echo $lab['labid']; ?></td>
                                <td><?php echo htmlspecialchars($lab['title']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($lab['date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($lab['starttime'])) . ' - ' . date('h:i A', strtotime($lab['endtime'])); ?></td>
                                <td><?php echo htmlspecialchars($lab['labroom_name']); ?></td>
                                <td><?php echo htmlspecialchars($lab['full_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo ($lab['status'] == 'Completed') ? 'success' : 
                                             (($lab['status'] == 'Cancelled') ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo $lab['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editLab(<?php echo $lab['labid']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteLab(<?php echo $lab['labid']; ?>)">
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

<!-- Add Lab Modal -->
<div class="modal fade" id="addLabModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Lab Session</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Lab Title *</label>
                            <input type="text" name="title" class="form-control" required 
                                   placeholder="Enter lab title">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date *</label>
                            <input type="date" name="date" class="form-control" required 
                                   value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Time *</label>
                            <input type="time" name="starttime" class="form-control" required 
                                   value="09:00">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Time *</label>
                            <input type="time" name="endtime" class="form-control" required 
                                   value="11:00">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Lab Room *</label>
                            <select name="labroom_id" class="form-control" required>
                                <option value="">Select Lab Room</option>
                                <?php foreach ($labrooms as $room): ?>
                                    <option value="<?php echo $room['labroom_id']; ?>">
                                        <?php echo htmlspecialchars($room['labroom_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-control" required>
                                <option value="Scheduled">Scheduled</option>
                                <option value="Ongoing">Ongoing</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3" 
                                  placeholder="Any additional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Lab Session</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editLab(labId) {
    alert('Edit functionality for lab ID: ' + labId + '\n\nIn a real application, this would open an edit modal with pre-filled data.');
}

function deleteLab(labId) {
    if (confirm('Are you sure you want to delete this lab session?\n\nThis action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="labid" value="${labId}">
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