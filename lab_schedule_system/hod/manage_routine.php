<?php
// hod/manage_routine.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($_POST['action'] == 'add') {
            $stmt = $conn->prepare("INSERT INTO routine (day, starttime, endtime, semester, batch_id, status) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['day'],
                $_POST['starttime'],
                $_POST['endtime'],
                $_POST['semester'],
                $_POST['batch_id'],
                'Pending'
            ]);
            $_SESSION['success'] = "Routine added successfully!";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header('Location: manage_routine.php');
    exit();
}

// Get all routines with batch info
try {
    $stmt = $conn->query("SELECT r.*, b.batchname, p.program_name 
                         FROM routine r 
                         LEFT JOIN batch b ON r.batch_id = b.batch_id 
                         LEFT JOIN program p ON b.program_id = p.program_id 
                         ORDER BY FIELD(r.day, 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), r.starttime");
    $routines = $stmt->fetchAll();
    
    // Get batches for dropdown
    $stmt = $conn->query("SELECT b.*, p.program_name FROM batch b LEFT JOIN program p ON b.program_id = p.program_id");
    $batches = $stmt->fetchAll();
} catch(PDOException $e) {
    $routines = $batches = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manage Routines</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoutineModal">
            <i class="fas fa-plus"></i> Add Routine
        </button>
    </div>

    <!-- Routines Table -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Semester</th>
                            <th>Batch</th>
                            <th>Program</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($routines)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No routines found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($routines as $routine): ?>
                            <tr>
                                <td><?php echo $routine['routine_id']; ?></td>
                                <td><strong><?php echo $routine['day']; ?></strong></td>
                                <td><?php echo date('h:i A', strtotime($routine['starttime'])) . ' - ' . date('h:i A', strtotime($routine['endtime'])); ?></td>
                                <td><?php echo htmlspecialchars($routine['semester']); ?></td>
                                <td><?php echo htmlspecialchars($routine['batchname']); ?></td>
                                <td><?php echo htmlspecialchars($routine['program_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo ($routine['status'] == 'Approved') ? 'success' : 
                                             (($routine['status'] == 'Rejected') ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo $routine['status']; ?>
                                    </span>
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

<!-- Add Routine Modal -->
<div class="modal fade" id="addRoutineModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Routine</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Day *</label>
                            <select name="day" class="form-control" required>
                                <option value="">Select Day</option>
                                <option value="Sunday">Sunday</option>
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                                <option value="Saturday">Saturday</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester *</label>
                            <select name="semester" class="form-control" required>
                                <option value="">Select Semester</option>
                                <?php for($i = 1; $i <= 8; $i++): ?>
                                    <option value="Semester <?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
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
                    
                    <div class="mb-3">
                        <label class="form-label">Batch *</label>
                        <select name="batch_id" class="form-control" required>
                            <option value="">Select Batch</option>
                            <?php foreach ($batches as $batch): ?>
                                <option value="<?php echo $batch['batch_id']; ?>">
                                    <?php echo htmlspecialchars($batch['batchname'] . ' - ' . $batch['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Routine</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
?>