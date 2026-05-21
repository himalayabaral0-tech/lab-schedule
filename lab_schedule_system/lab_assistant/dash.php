<?php
// lab_assistant/dash.php - Simplified (no chart)
session_start();
require_once '../includes/db_connect.php';

// Security: Lab Instructor only (role_id = 7)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$current_date = date('Y-m-d');
$current_day = date('l');
$instructor_id = $_SESSION['user_id'];
$instructor_name = $_SESSION['full_name'] ?? 'Lab Instructor';

// Fetch dashboard data
try {
    // Stats
    $result = $conn->query("SELECT COUNT(*) as count FROM labroom");
    $stats['lab_rooms'] = $result->fetch_assoc()['count'] ?? 0;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM routine WHERE day = ? AND status = 'Approved'");
    $stmt->bind_param("s", $current_day);
    $stmt->execute();
    $stats['today_sessions'] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
    $stmt->close();
    
    $result = $conn->query("SELECT COUNT(*) as count FROM messages WHERE recipient_role = 'Lab Instructor' AND verified = 0");
    $stats['pending_msgs'] = $result->fetch_assoc()['count'] ?? 0;
    
    $result = $conn->query("SELECT COUNT(*) as count FROM batch");
    $stats['total_batches'] = $result->fetch_assoc()['count'] ?? 0;
    
    // Today's labs
    $stmt = $conn->prepare("
        SELECT l.*, lr.labroom_name 
        FROM lab l 
        LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id 
        WHERE DATE(l.date) = ? 
        ORDER BY l.starttime
    ");
    $stmt->bind_param("s", $current_date);
    $stmt->execute();
    $todayLabs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Upcoming labs (next 7 days)
    $result = $conn->query("
        SELECT l.*, lr.labroom_name 
        FROM lab l 
        LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id 
        WHERE l.date >= CURDATE() AND l.date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY l.date, l.starttime 
        LIMIT 10
    ");
    $upcomingLabs = $result->fetch_all(MYSQLI_ASSOC);
    
    // Batches for dropdown
    $result = $conn->query("SELECT batch_id, batchname, current_semester FROM batch ORDER BY batchname");
    $batches = $result->fetch_all(MYSQLI_ASSOC);
    
    // Pending messages
    $result = $conn->query("
        SELECT m.*, u.full_name as sender_name 
        FROM messages m 
        LEFT JOIN user u ON m.sender_id = u.user_id 
        WHERE m.recipient_role = 'Lab Instructor' AND m.verified = 0 
        ORDER BY m.created_at DESC 
        LIMIT 10
    ");
    $pendingMessages = $result->fetch_all(MYSQLI_ASSOC);
    
    // Recent activities
    $stmt = $conn->prepare("
        (SELECT 'log' as source, log_id as id, action_type, description, created_at 
         FROM activity_log WHERE user_id = ?)
        UNION
        (SELECT 'lab' as source, labid as id, 'Lab Remark' as action_type, 
                CONCAT('Lab: ', title, ' - ', remarks) as description, 
                IF(date='0000-00-00', NOW(), date) as created_at
         FROM lab WHERE user_id = ? AND remarks IS NOT NULL AND remarks != '')
        ORDER BY created_at DESC LIMIT 10
    ");
    $stmt->bind_param("ii", $instructor_id, $instructor_id);
    $stmt->execute();
    $recentActivities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stats = ['lab_rooms' => 0, 'today_sessions' => 0, 'pending_msgs' => 0, 'total_batches' => 0];
    $todayLabs = $upcomingLabs = $batches = $pendingMessages = $recentActivities = [];
}

// Handle POST actions (same as before)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if ($action === 'verify_message') {
        $msg_id = intval($_POST['message_id']);
        $response_text = trim($_POST['response_text']);
        $stmt = $conn->prepare("UPDATE messages SET verified = 1, response = ? WHERE message_id = ?");
        $stmt->bind_param("si", $response_text, $msg_id);
        $success = $stmt->execute();
        if ($success) {
            $log = $conn->prepare("INSERT INTO activity_log (user_id, action_type, description) VALUES (?, 'Verification', ?)");
            $desc = "Verified message ID $msg_id";
            $log->bind_param("is", $instructor_id, $desc);
            $log->execute();
            $log->close();
        }
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    }
    
    if ($action === 'update_batch') {
        $batch_id = intval($_POST['batch_id']);
        $new_sem = intval($_POST['new_semester']);
        $stmt = $conn->prepare("UPDATE batch SET current_semester = ? WHERE batch_id = ?");
        $stmt->bind_param("ii", $new_sem, $batch_id);
        $success = $stmt->execute();
        if ($success) {
            $log = $conn->prepare("INSERT INTO activity_log (user_id, action_type, description) VALUES (?, 'Batch Update', ?)");
            $desc = "Updated batch ID $batch_id to semester $new_sem";
            $log->bind_param("is", $instructor_id, $desc);
            $log->execute();
            $log->close();
        }
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    }
    
    if ($action === 'add_activity') {
        $desc = trim($_POST['activity_desc']);
        $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action_type, description) VALUES (?, 'Manual Log', ?)");
        $stmt->bind_param("is", $instructor_id, $desc);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    }
    
    if ($action === 'add_remark') {
        $labid = intval($_POST['labid']);
        $remark = trim($_POST['remark']);
        $stmt = $conn->prepare("UPDATE lab SET remarks = ? WHERE labid = ?");
        $stmt->bind_param("si", $remark, $labid);
        $success = $stmt->execute();
        if ($success) {
            $log = $conn->prepare("INSERT INTO activity_log (user_id, action_type, description) VALUES (?, 'Remark Added', ?)");
            $desc = "Added remark to lab ID $labid";
            $log->bind_param("is", $instructor_id, $desc);
            $log->execute();
            $log->close();
        }
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    }
    
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

ob_start();
?>

<div class="container-fluid">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-1">Welcome, <?php echo htmlspecialchars($instructor_name); ?>!</h4>
                            <p class="text-muted mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>
                                <?php echo date('l, F j, Y'); ?> | <span id="current-time"></span>
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-primary p-3"><i class="fas fa-flask"></i> Lab Instructor</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Lab Rooms</h6>
                            <h3 class="mb-0"><?php echo $stats['lab_rooms']; ?></h3>
                        </div>
                        <i class="fas fa-door-open fa-2x text-primary opacity-50"></i>
                    </div>
                    <a href="lab_rooms.php" class="small text-primary mt-2 d-block">View Details →</a>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Today's Sessions</h6>
                            <h3 class="mb-0"><?php echo $stats['today_sessions']; ?></h3>
                        </div>
                        <i class="fas fa-calendar-check fa-2x text-success opacity-50"></i>
                    </div>
                    <a href="view_labs.php?date=<?php echo $current_date; ?>" class="small text-success mt-2 d-block">View Schedule →</a>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Pending Verifications</h6>
                            <h3 class="mb-0"><?php echo $stats['pending_msgs']; ?></h3>
                        </div>
                        <i class="fas fa-clock fa-2x text-warning opacity-50"></i>
                    </div>
                    <a href="#pendingList" class="small text-warning mt-2 d-block">Review →</a>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Batches</h6>
                            <h3 class="mb-0"><?php echo $stats['total_batches']; ?></h3>
                        </div>
                        <i class="fas fa-users fa-2x text-info opacity-50"></i>
                    </div>
                    <a href="manage_batch.php" class="small text-info mt-2 d-block">Manage →</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Two columns: Today's Labs + Pending Verifications -->
    <div class="row mb-4">
        <div class="col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0"><i class="fas fa-calendar-day text-primary me-2"></i>Today's Labs (<?php echo $current_day; ?>)</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($todayLabs)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                            <p class="text-muted mb-0">No labs scheduled today</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($todayLabs as $lab): ?>
                            <div class="list-group-item px-0 py-2">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($lab['title']); ?></strong>
                                    <small class="text-primary"><?php echo date('h:i A', strtotime($lab['starttime'])); ?></small>
                                </div>
                                <div class="small text-muted">
                                    <i class="fas fa-door-open me-1"></i> <?php echo htmlspecialchars($lab['labroom_name'] ?? 'TBA'); ?>
                                    <span class="badge bg-secondary ms-2"><?php echo htmlspecialchars($lab['status'] ?? 'Scheduled'); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4" id="pendingList">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0"><i class="fas fa-check-square text-warning me-2"></i>Pending Verifications</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($pendingMessages)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                            <p class="text-muted mb-0">All clear – no pending messages</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingMessages as $msg): ?>
                        <div class="border rounded p-2 mb-2" data-msg-id="<?php echo $msg['message_id']; ?>">
                            <p class="small mb-1"><?php echo nl2br(htmlspecialchars($msg['content'])); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">From: <?php echo htmlspecialchars($msg['sender_name'] ?? 'Unknown'); ?></span>
                                <button class="btn btn-sm btn-outline-primary verify-btn">Verify</button>
                            </div>
                            <div class="response-box mt-2" style="display:none;">
                                <textarea class="form-control form-control-sm response-text mb-1" rows="2" placeholder="Response..."></textarea>
                                <button class="btn btn-sm btn-success submit-response">Submit</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions & Recent Activities -->
    <div class="row mb-4">
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0"><i class="fas fa-sync-alt text-primary me-2"></i>Quick Actions</h6>
                </div>
                <div class="card-body">
                    <label class="small fw-bold">Update Batch Semester</label>
                    <div class="input-group input-group-sm mb-3">
                        <select id="batchSelect" class="form-select">
                            <option value="">Select Batch</option>
                            <?php foreach ($batches as $batch): ?>
                            <option value="<?php echo $batch['batch_id']; ?>"><?php echo htmlspecialchars($batch['batchname']); ?> (Sem <?php echo $batch['current_semester']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" id="newSemester" class="form-control" placeholder="Sem" min="1" max="8" style="max-width:70px;">
                        <button id="updateBatchBtn" class="btn btn-primary">Update</button>
                    </div>
                    <div id="batchUpdateMsg" class="small text-muted mb-2"></div>

                    <label class="small fw-bold">Log Activity</label>
                    <div class="input-group input-group-sm">
                        <input type="text" id="activityDesc" class="form-control" placeholder="Describe activity...">
                        <button id="logActivityBtn" class="btn btn-success">Log</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0"><i class="fas fa-history text-primary me-2"></i>Recent Activities</h6>
                </div>
                <div class="card-body" style="max-height: 250px; overflow-y: auto;">
                    <?php if (empty($recentActivities)): ?>
                        <p class="text-muted small mb-0">No recent activities</p>
                    <?php else: ?>
                        <?php foreach ($recentActivities as $act): ?>
                        <div class="border-bottom pb-2 mb-2">
                            <div class="small fw-bold"><?php echo htmlspecialchars($act['action_type']); ?></div>
                            <div class="small text-muted"><?php echo htmlspecialchars(substr($act['description'], 0, 80)); ?></div>
                            <div class="text-muted small"><?php echo date('M d, H:i', strtotime($act['created_at'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Labs Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i>Upcoming Lab Sessions (Next 7 Days)</h6>
            <a href="view_labs.php" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Title</th><th>Date</th><th>Time</th><th>Room</th><th>Status</th><th>Remarks</th><th style="width:80px">Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($upcomingLabs)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">No upcoming labs scheduled</td></tr>
                        <?php else: ?>
                            <?php foreach ($upcomingLabs as $lab): 
                                $statusClass = match(strtolower($lab['status'] ?? '')) {
                                    'ongoing' => 'bg-success',
                                    'completed' => 'bg-secondary',
                                    'cancelled' => 'bg-danger',
                                    default => 'bg-info'
                                };
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($lab['title']); ?></td>
                                <td><?php echo $lab['date'] != '0000-00-00' ? date('M d, Y', strtotime($lab['date'])) : 'TBD'; ?></td>
                                <td><?php echo date('h:i A', strtotime($lab['starttime'])); ?></td>
                                <td><?php echo htmlspecialchars($lab['labroom_name'] ?? 'N/A'); ?></td>
                                <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($lab['status'] ?? 'Scheduled'); ?></span></td>
                                <td class="small"><?php echo htmlspecialchars($lab['remarks'] ?? '-'); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary remarkBtn" data-labid="<?php echo $lab['labid']; ?>"><i class="fas fa-edit"></i></button>
                                    <div class="remarkForm mt-1" style="display:none;">
                                        <textarea class="form-control form-control-sm remarkText" rows="2" placeholder="Add remark..."></textarea>
                                        <button class="btn btn-sm btn-success saveRemarkBtn mt-1">Save</button>
                                    </div>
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

<script>
// Time update
function updateTime() {
    const now = new Date();
    document.getElementById('current-time').innerText = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
}
updateTime();
setInterval(updateTime, 1000);

// Message verification toggle
document.querySelectorAll('.verify-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const container = this.closest('.border');
        const box = container.querySelector('.response-box');
        box.style.display = box.style.display === 'none' ? 'block' : 'none';
    });
});

// Submit response
document.querySelectorAll('.submit-response').forEach(btn => {
    btn.addEventListener('click', function() {
        const container = this.closest('.border');
        const msgId = container.dataset.msgId;
        const response = container.querySelector('.response-text').value;
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=verify_message&message_id=${msgId}&response_text=${encodeURIComponent(response)}`
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                container.style.opacity = '0.5';
                alert('Verified!');
                setTimeout(() => location.reload(), 1000);
            } else alert('Error');
        });
    });
});

// Batch update
document.getElementById('updateBatchBtn').addEventListener('click', function() {
    const batchId = document.getElementById('batchSelect').value;
    const newSem = document.getElementById('newSemester').value;
    const msg = document.getElementById('batchUpdateMsg');
    if(!batchId || !newSem) { msg.innerText = 'Select batch and semester'; return; }
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update_batch&batch_id=${batchId}&new_semester=${newSem}`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            msg.innerText = '✓ Updated! Reloading...';
            setTimeout(() => location.reload(), 1500);
        } else msg.innerText = '✗ Failed';
    });
});

// Log activity
document.getElementById('logActivityBtn').addEventListener('click', function() {
    const desc = document.getElementById('activityDesc').value.trim();
    if(!desc) return alert('Enter description');
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=add_activity&activity_desc=${encodeURIComponent(desc)}`
    })
    .then(res => res.json())
    .then(data => { if(data.success) location.reload(); else alert('Error'); });
});

// Lab remarks toggle & save
document.querySelectorAll('.remarkBtn').forEach(btn => {
    btn.addEventListener('click', function() {
        const form = this.nextElementSibling;
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    });
});
document.querySelectorAll('.saveRemarkBtn').forEach(btn => {
    btn.addEventListener('click', function() {
        const row = this.closest('tr');
        const labid = row.querySelector('.remarkBtn').dataset.labid;
        const remark = row.querySelector('.remarkText').value.trim();
        if(!remark) return alert('Enter remark');
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=add_remark&labid=${labid}&remark=${encodeURIComponent(remark)}`
        })
        .then(res => res.json())
        .then(data => { if(data.success) location.reload(); else alert('Error'); });
    });
});
</script>

<?php
$content = ob_get_clean();
require 'layout.php';
?>