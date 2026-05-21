<?php
// lab_assistant/lab_rooms.php
session_start();
require_once '../includes/db_connect.php';

// 🔐 Security: Check if user is logged in AND is Lab Instructor (role_id = 7)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$lab_rooms = [];

try {
    // ✅ FIXED QUERY: Select only 'id' and 'name'.
    // Removed 'capacity' and 'status' to prevent errors if those columns don't exist in your DB yet.
    $stmt = $conn->prepare("SELECT labroom_id, labroom_name FROM labroom ORDER BY labroom_name ASC");
    
    // Check if the query preparation failed (e.g., table doesn't exist)
    if (!$stmt) {
        throw new Exception("Database Error: " . $conn->error);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $lab_rooms = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} catch (Exception $e) {
    // Log error and set empty array to prevent crashes
    error_log("Lab Rooms Error: " . $e->getMessage());
    $lab_rooms = [];
}

ob_start();
?>

<!-- Content Area -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-door-open me-2"></i>Lab Rooms</h6>
    </div>
    <div class="card-body">
        
        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th>Lab Room Name</th>
                        <th style="width: 20%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lab_rooms)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted">
                                <i class="fas fa-door-closed fa-2x mb-2"></i><br>
                                No lab rooms found.
                                <br><small>Please contact Admin to set up rooms.</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lab_rooms as $index => $room): ?>
                        <tr>
                            <td class="text-center fw-bold"><?php echo $index + 1; ?></td>
                            <td class="fw-bold text-primary"><?php echo htmlspecialchars($room['labroom_name']); ?></td>
                            <td>
                                <a href="view_labs.php" class="btn btn-sm btn-outline-info" title="View Schedule">
                                    <i class="fas fa-calendar-alt"></i> Schedule
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
?>
