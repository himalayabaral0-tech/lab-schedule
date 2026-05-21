<?php
// lab_assistant/reports.php
session_start();
require_once '../includes/db_connect.php';

// 🔐 Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$instructor_id = $_SESSION['user_id'];
$lab_reports = [];
$stats = ['labs' => 0, 'remarks' => 0, 'activities' => 0];

// Default filters: Last 7 days
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

try {
    // 1. Fetch Basic Stats
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab WHERE user_id = ? AND date BETWEEN ? AND ?");
    $stmt->bind_param("iss", $instructor_id, $start_date, $end_date);
    $stmt->execute();
    $stats['labs'] = $stmt->get_result()->fetch_assoc()['count'];

    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab WHERE user_id = ? AND remarks != '' AND remarks IS NOT NULL AND date BETWEEN ? AND ?");
    $stmt->bind_param("iss", $instructor_id, $start_date, $end_date);
    $stmt->execute();
    $stats['remarks'] = $stmt->get_result()->fetch_assoc()['count'];

    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM activity_log WHERE user_id = ? AND created_at BETWEEN ? AND ?");
    $stmt->bind_param("iss", $instructor_id, $start_date, $end_date);
    $stmt->execute();
    $stats['activities'] = $stmt->get_result()->fetch_assoc()['count'];

    // 2. Fetch Report Data (Labs with details)
    $stmt = $conn->prepare("
        SELECT l.title, l.date, l.starttime, l.endtime, l.status, l.remarks, lr.labroom_name
        FROM lab l
        LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id
        WHERE l.user_id = ? AND l.date BETWEEN ? AND ?
        ORDER BY l.date DESC, l.starttime DESC
    ");
    $stmt->bind_param("iss", $instructor_id, $start_date, $end_date);
    $stmt->execute();
    $lab_reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

} catch (Exception $e) {
    error_log("Reports error: " . $e->getMessage());
}

ob_start();
?>

<!-- Simple Filter Form -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Lab Reports</h6>
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
            <i class="fas fa-print"></i> Print
        </button>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="small font-weight-bold">Start Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-4">
                <label class="small font-weight-bold">End Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary btn-sm w-100">Generate Report</button>
            </div>
        </form>
    </div>
</div>

<!-- Simple Stats Row -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card border-left-primary shadow-sm py-2">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Labs</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['labs']; ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-flask fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-left-success shadow-sm py-2">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">With Remarks</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['remarks']; ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-comment fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-left-info shadow-sm py-2">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Activities</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['activities']; ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-clipboard-list fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Report Table -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Detailed Report List</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Lab Title</th>
                        <th>Room</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lab_reports)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No records found for the selected period.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lab_reports as $lab): 
                            $statusClass = match(strtolower($lab['status'] ?? '')) {
                                'completed' => 'bg-secondary',
                                'ongoing' => 'bg-success',
                                'cancelled' => 'bg-danger',
                                default => 'bg-info'
                            };
                        ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($lab['date'])); ?></td>
                            <td class="fw-bold"><?php echo htmlspecialchars($lab['title']); ?></td>
                            <td><?php echo htmlspecialchars($lab['labroom_name'] ?? 'N/A'); ?></td>
                            <td><?php echo date('h:i A', strtotime($lab['starttime'])) . ' - ' . date('h:i A', strtotime($lab['endtime'])); ?></td>
                            <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($lab['status'] ?? 'Scheduled'); ?></span></td>
                            <td class="small"><?php echo htmlspecialchars($lab['remarks'] ?? '-'); ?></td>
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