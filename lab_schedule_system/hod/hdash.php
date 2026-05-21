<?php
// hod/hdash.php
require_once '../includes/config.php';

// Check if user is logged in and is HOD
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

// Get real statistics from database
try {
    // Lab count
    $stmt = $conn->query("SELECT COUNT(*) as count FROM lab");
    $lab_count = $stmt->fetch()['count'];
    
    // Pending requests
    $stmt = $conn->query("SELECT COUNT(*) as count FROM access_requests WHERE status = 0");
    $pending_requests = $stmt->fetch()['count'];
    
    // Teacher count
    $stmt = $conn->query("SELECT COUNT(*) as count FROM teacher");
    $teacher_count = $stmt->fetch()['count'];
    
    // Routine count
    $stmt = $conn->query("SELECT COUNT(*) as count FROM routine");
    $routine_count = $stmt->fetch()['count'];
    
    // Recent labs
    $stmt = $conn->query("SELECT l.*, lr.labroom_name FROM lab l 
                         LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id 
                         ORDER BY l.date DESC LIMIT 5");
    $recent_labs = $stmt->fetchAll();
    
    // Recent requests
    $stmt = $conn->query("SELECT * FROM access_requests WHERE status = 0 
                         ORDER BY created_at DESC LIMIT 5");
    $recent_requests = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $lab_count = $pending_requests = $teacher_count = $routine_count = 0;
    $recent_labs = $recent_requests = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

// Start output buffering
ob_start();
?>

<div class="container-fluid">
    <!-- Stats Row -->
    <div class="row">
        <!-- Lab Sessions Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Lab Sessions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $lab_count; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-flask fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Requests Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Requests</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending_requests; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Teachers Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Teachers</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $teacher_count; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chalkboard-teacher fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Routines Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Routines</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $routine_count; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts & Tables Row -->
    <div class="row">
        <!-- Recent Labs -->
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Lab Sessions</h6>
                    <a href="manage_labs.php" class="btn btn-sm btn-primary">View All</a>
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
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_labs)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No lab sessions found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_labs as $lab): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($lab['title'] ?? 'N/A'); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($lab['date'])); ?></td>
                                        <td><?php echo date('h:i A', strtotime($lab['starttime'])); ?> - <?php echo date('h:i A', strtotime($lab['endtime'])); ?></td>
                                        <td><?php echo htmlspecialchars($lab['labroom_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                $status = $lab['status'] ?? 'Pending';
                                                echo ($status == 'Completed') ? 'success' : 
                                                     (($status == 'Cancelled') ? 'danger' : 'warning'); 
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

        <!-- Recent Requests -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-warning">Pending Access Requests</h6>
                    <a href="approve_requests.php" class="btn btn-sm btn-warning">Manage</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_requests)): ?>
                        <p class="text-muted">No pending requests.</p>
                    <?php else: ?>
                        <?php foreach ($recent_requests as $request): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <h6 class="mb-1"><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></h6>
                            <p class="mb-1 text-muted small"><?php echo htmlspecialchars($request['email']); ?></p>
                            <p class="mb-1 small"><?php echo htmlspecialchars($request['department']); ?> - <?php echo htmlspecialchars($request['position']); ?></p>
                            <span class="badge bg-warning">Pending</span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body text-center">
                    <a href="manage_labs.php" class="btn btn-primary m-2">
                        <i class="fas fa-plus"></i> Add New Lab
                    </a>
                    <a href="manage_teachers.php" class="btn btn-success m-2">
                        <i class="fas fa-user-plus"></i> Add Teacher
                    </a>
                    <a href="manage_routine.php" class="btn btn-info m-2">
                        <i class="fas fa-calendar-plus"></i> Create Routine
                    </a>
                    <a href="approve_requests.php" class="btn btn-warning m-2">
                        <i class="fas fa-check-circle"></i> Approve Requests
                    </a>
                </div>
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