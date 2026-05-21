<?php
// lab_assistant/activity_log.php
session_start();
require_once '../includes/db_connect.php';

// 🔐 Security: Check if user is logged in AND is Lab Instructor (role_id = 7)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$instructor_id = $_SESSION['user_id'];
$activities = [];
$error_message = "";

/* ==========================
   FETCH ACTIVITY LOGS
========================== */
try {
    // Combine entries from the dedicated activity_log table 
    // AND recent remarks from the lab table to show a complete history
    $query = "
        (SELECT 
            'System Log' as source, 
            log_id as id, 
            action_type, 
            description, 
            created_at 
         FROM activity_log 
         WHERE user_id = ?)
         
        UNION ALL

        (SELECT 
            'Lab Remark' as source, 
            labid as id, 
            'Lab Remark' as action_type, 
            CONCAT('Lab: ', title, ' - ', remarks) as description, 
            IF(date='0000-00-00', NOW(), date) as created_at
         FROM lab 
         WHERE user_id = ? AND remarks IS NOT NULL AND remarks != '')
         
        ORDER BY created_at DESC
    ";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare Error: " . $conn->error);
    }
    
    $stmt->bind_param("ii", $instructor_id, $instructor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $activities = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} catch (Exception $e) {
    $error_message = $e->getMessage();
    $activities = [];
}

ob_start();
?>

<!-- Content Header Area -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-history me-2"></i>Activity Log History</h6>
    </div>
    <div class="card-body">
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($activities)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-clipboard-check fa-3x mb-3"></i>
                <h5>No Activity Found</h5>
                <p>You haven't logged any activities or remarks yet.</p>
                <a href="dash.php" class="btn btn-sm btn-primary mt-2">
                    <i class="fas fa-plus"></i> Log New Activity
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 15%;">Date & Time</th>
                            <th style="width: 15%;">Source</th>
                            <th style="width: 20%;">Action Type</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activities as $log): ?>
                        <tr>
                            <td class="small text-muted">
                                <i class="far fa-clock me-1"></i>
                                <?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?>
                            </td>
                            <td>
                                <?php if ($log['source'] === 'System Log'): ?>
                                    <span class="badge bg-info">System</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Lab Remark</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-bold text-dark"><?php echo htmlspecialchars($log['action_type']); ?></span>
                            </td>
                            <td class="text-dark">
                                <?php echo htmlspecialchars($log['description']); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require 'layout.php';
?>