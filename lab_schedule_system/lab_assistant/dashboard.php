<?php
// lab_assistant/dashboard.php
require_once '../includes/config.php';

// Check if user is logged in as Lab Assistant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Lab Assistant') {
    header('Location: ../index.php');
    exit();
}

// Get statistics
try {
    // Total Labs
    $stmt = $conn->query("SELECT COUNT(*) as count FROM lab");
    $total_labs = $stmt->fetch()['count'];
    
    // Scheduled Labs
    $stmt = $conn->query("SELECT COUNT(*) as count FROM lab WHERE status = 'Scheduled'");
    $scheduled_labs = $stmt->fetch()['count'];
    
    // Completed Labs
    $stmt = $conn->query("SELECT COUNT(*) as count FROM lab WHERE status = 'Completed'");
    $completed_labs = $stmt->fetch()['count'];

    // Ongoing Labs
    $stmt = $conn->query("SELECT COUNT(*) as count FROM lab WHERE status = 'Ongoing'");
    $ongoing_labs = $stmt->fetch()['count'];
    
    // Recent labs
    $stmt = $conn->query("SELECT l.*, lr.labroom_name, u.full_name as created_by 
                         FROM lab l 
                         LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id 
                         LEFT JOIN user u ON l.user_id = u.user_id
                         ORDER BY l.date DESC LIMIT 10");
    $recent_labs = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $total_labs = $scheduled_labs = $completed_labs = $ongoing_labs = 0;
    $recent_labs = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

// Start output buffering
ob_start();
?>

<div class="container-fluid">
    <!-- Stats Row -->
    <div class="row">
        <!-- Total Labs Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Sessions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_labs; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-flask fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scheduled Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Scheduled</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $scheduled_labs; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

         <!-- Ongoing Card -->
         <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Ongoing</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $ongoing_labs; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-spinner fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Completed Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Completed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $completed_labs; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-double fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Labs Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Recent Lab Access</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Lab Room</th>
                            <th>Created By</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_labs)): ?>
                            <tr>
                                <td colspan="6" class="text-center">No lab sessions found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_labs as $lab): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($lab['title'] ?? 'N/A'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($lab['date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($lab['starttime'])); ?> - <?php echo date('h:i A', strtotime($lab['endtime'])); ?></td>
                                <td><?php echo htmlspecialchars($lab['labroom_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($lab['created_by'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        $status = $lab['status'] ?? 'Pending';
                                        echo ($status == 'Completed') ? 'success' : 
                                             (($status == 'Cancelled') ? 'danger' : 
                                             (($status == 'Ongoing') ? 'info' : 'warning')); 
                                    ?>">
                                        <?php echo $status; ?>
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

<?php
// Get the captured content
$content = ob_get_clean();

// Include layout
require 'layout.php';
?>
