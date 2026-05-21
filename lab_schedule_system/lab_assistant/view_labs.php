<?php
// lab_assistant/view_labs.php
session_start();
require_once '../includes/db_connect.php';

// 🔐 Security: Check if user is logged in AND is Lab Instructor (role_id = 7)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$instructor_id = $_SESSION['user_id'];
$instructor_name = $_SESSION['full_name'] ?? 'Lab Instructor';

/* ==========================
   FETCH LAB DATA
========================== */

// Initialize filter variables
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'All';

try {
    // Base query
    $query = "
        SELECT l.*, lr.labroom_name 
        FROM lab l 
        LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id 
        WHERE 1=1
    ";
    $params = [];
    $types = "";

    // Apply Date Filter
    if (!empty($filter_date)) {
        $query .= " AND l.date = ?";
        $params[] = $filter_date;
        $types .= "s";
    }

    // Apply Status Filter
    if ($filter_status !== 'All') {
        $query .= " AND l.status = ?";
        $params[] = $filter_status;
        $types .= "s";
    }

    // Order by date and time
    $query .= " ORDER BY l.date DESC, l.starttime DESC";

    // Prepare and execute
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $labs = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} catch (Exception $e) {
    error_log("View Labs error: " . $e->getMessage());
    $labs = [];
}

/* ==========================
   HANDLE AJAX ACTIONS
========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add_remark') {
        $labid = intval($_POST['labid']);
        $remark = trim($_POST['remark']);
        $stmt = $conn->prepare("UPDATE lab SET remarks = ? WHERE labid = ?");
        $stmt->bind_param("si", $remark, $labid);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

ob_start();
?>

<!-- Content Header Area -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-list-alt me-2"></i>View Lab Sessions</h6>
    </div>
    <div class="card-body">
        
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label small font-weight-bold">Filter by Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($filter_date); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small font-weight-bold">Filter by Status</label>
                <select name="status" class="form-control">
                    <option value="All" <?php echo $filter_status == 'All' ? 'selected' : ''; ?>>All Statuses</option>
                    <option value="Scheduled" <?php echo $filter_status == 'Scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                    <option value="Ongoing" <?php echo $filter_status == 'Ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                    <option value="Completed" <?php echo $filter_status == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="Cancelled" <?php echo $filter_status == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Apply Filters</button>
                <a href="view_labs.php" class="btn btn-secondary ms-2"><i class="fas fa-times"></i> Clear</a>
            </div>
        </form>

        <!-- Results Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($labs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="fas fa-folder-open fa-2x mb-2"></i><br>
                                No lab sessions found matching your criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($labs as $lab): 
                            // Determine badge color based on status
                            $statusBadgeClass = match(strtolower($lab['status'] ?? '')) {
                                'ongoing' => 'bg-success',
                                'completed' => 'bg-secondary',
                                'cancelled' => 'bg-danger',
                                default => 'bg-info'
                            };
                            
                            // Format Date
                            $displayDate = ($lab['date'] != '0000-00-00' && !empty($lab['date'])) 
                                ? date('M d, Y', strtotime($lab['date'])) 
                                : 'TBD';
                        ?>
                        <tr>
                            <td class="font-weight-bold"><?php echo htmlspecialchars($lab['title']); ?></td>
                            <td><?php echo $displayDate; ?></td>
                            <td>
                                <?php 
                                    if(!empty($lab['starttime']) && $lab['starttime'] != '00:00:00') {
                                        echo date('h:i A', strtotime($lab['starttime'])) . ' - ' . date('h:i A', strtotime($lab['endtime']));
                                    } else {
                                        echo 'All Day';
                                    }
                                ?>
                            </td>
                            <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($lab['labroom_name'] ?? 'N/A'); ?></span></td>
                            <td><span class="badge <?php echo $statusBadgeClass; ?>"><?php echo htmlspecialchars($lab['status'] ?? 'Scheduled'); ?></span></td>
                            <td class="small text-muted remark-display"><?php echo htmlspecialchars($lab['remarks'] ?? ''); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary remarkBtn" data-labid="<?php echo $lab['labid']; ?>" title="Edit Remark">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <div class="remarkForm mt-1" style="display:none;">
                                    <textarea class="form-control form-control-sm remarkText" rows="2" placeholder="Add remark..."><?php echo htmlspecialchars($lab['remarks'] ?? ''); ?></textarea>
                                    <button class="btn btn-sm btn-success saveRemarkBtn mt-1 w-100">Save</button>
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

<script>
    // Lab Remarks Toggle and Save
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
            
            // Optimistic UI update
            const displayCell = row.querySelector('.remark-display');
            const originalText = displayCell.innerText;
            displayCell.innerText = remark ? remark : '-';
            displayCell.style.fontWeight = 'bold';

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=add_remark&labid=${labid}&remark=${encodeURIComponent(remark)}`
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    row.querySelector('.remarkForm').style.display = 'none';
                    // Reset font weight after a moment
                    setTimeout(() => { displayCell.style.fontWeight = 'normal'; }, 500);
                } else {
                    alert('Error saving remark');
                    displayCell.innerText = originalText; // Revert on error
                }
            })
            .catch(() => {
                alert('Connection error');
                displayCell.innerText = originalText;
            });
        });
    });
</script>

<?php
$content = ob_get_clean();
require 'layout.php';
?>