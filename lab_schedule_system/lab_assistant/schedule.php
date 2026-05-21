<?php
// lab_assistant/schedule.php
session_start();
require_once '../includes/db_connect.php';

// 🔐 Security: Check if user is logged in AND is Lab Instructor (role_id = 7)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$instructor_id = $_SESSION['user_id'];
$schedule_data = [];
$error_message = "";

try {
    // Fetch Approved Routines
    // Joins routine with batch, program, teacher_routine, subject, and teacher
    $query = "
        SELECT 
            r.routine_id, r.day, r.starttime, r.endtime, r.semester, r.status,
            b.batchname, p.program_name, 
            s.subjectname, t.teacher_name
        FROM routine r
        LEFT JOIN batch b ON r.batch_id = b.batch_id
        LEFT JOIN program p ON b.program_id = p.program_id
        LEFT JOIN teacher_routine tr ON r.routine_id = tr.routine_id
        LEFT JOIN subject s ON tr.subject_id = s.subject_id
        LEFT JOIN teacher t ON tr.teacher_id = t.teacher_id
        WHERE r.status = 'Approved'
        ORDER BY 
            FIELD(r.day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
            r.starttime ASC
    ";
    
    $stmt = $conn->query($query);
    
    if (!$stmt) {
        throw new Exception("Error fetching schedule: " . $conn->error);
    }
    
    $schedule_data = $stmt->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    $schedule_data = [];
}

ob_start();
?>

<!-- Content Header Area -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-calendar-alt me-2"></i>Weekly Lab Schedule</h6>
    </div>
    <div class="card-body">
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <br><small>Note: Please ensure all database tables are set up correctly.</small>
            </div>
        <?php endif; ?>

        <?php if (empty($schedule_data) && empty($error_message)): ?>
            <div class="text-center py-4 text-muted">
                <i class="fas fa-calendar-times fa-3x mb-3"></i>
                <h5>No Approved Schedules Found</h5>
                <p>Please contact the HOD or Admin to approve the routine schedule.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 15%;">Day</th>
                            <th style="width: 20%;">Time</th>
                            <th style="width: 20%;">Subject</th>
                            <th style="width: 25%;">Batch / Program</th>
                            <th style="width: 15%;">Teacher</th>
                            <th style="width: 5%;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedule_data as $item): ?>
                        <tr>
                            <td class="fw-bold text-primary">
                                <?php echo htmlspecialchars($item['day'] ?? 'N/A'); ?>
                            </td>
                            <td>
                                <?php 
                                    if(!empty($item['starttime']) && $item['starttime'] != '00:00:00') {
                                        echo '<i class="far fa-clock text-muted me-1"></i>' . date('h:i A', strtotime($item['starttime'])) . ' - ' . date('h:i A', strtotime($item['endtime']));
                                    } else {
                                        echo 'All Day';
                                    }
                                ?>
                            </td>
                            <td class="fw-bold"><?php echo htmlspecialchars($item['subjectname'] ?? 'General Lab'); ?></td>
                            <td>
                                <span class="d-block fw-bold text-dark"><?php echo htmlspecialchars($item['batchname'] ?? 'N/A'); ?></span>
                                <small class="text-muted"><?php echo htmlspecialchars($item['program_name'] ?? 'N/A'); ?> (Sem <?php echo htmlspecialchars($item['semester'] ?? '-'); ?>)</small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded-circle p-2 me-2 text-center" style="width:32px; height:32px;">
                                        <i class="fas fa-user text-secondary"></i>
                                    </div>
                                    <?php echo htmlspecialchars($item['teacher_name'] ?? 'N/A'); ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-success px-2 py-1"><?php echo htmlspecialchars($item['status'] ?? 'Approved'); ?></span>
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