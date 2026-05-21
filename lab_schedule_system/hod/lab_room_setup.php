<?php
// hod/lab_room_setup.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

/* ==========================
   HANDLE FORM ACTIONS
========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $stmt = $conn->prepare("
                INSERT INTO labroom (labroom_name)
                VALUES (?)
            ");
            
            $stmt->execute([
                trim($_POST['labroom_name'])
            ]);
            
            $_SESSION['success'] = "Lab room added successfully!";
        }
        elseif ($action === 'update') {
            $stmt = $conn->prepare("
                UPDATE labroom 
                SET labroom_name = ?
                WHERE labroom_id = ?
            ");
            
            $stmt->execute([
                trim($_POST['labroom_name']),
                intval($_POST['labroom_id'])
            ]);
            
            $_SESSION['success'] = "Lab room updated successfully!";
        }
        elseif ($action === 'delete') {
            // Check if lab room has any scheduled sessions
            $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM lab WHERE labroom_id = ?");
            $checkStmt->execute([$_POST['labroom_id']]);
            $result = $checkStmt->fetch();
            
            if ($result['count'] > 0) {
                $_SESSION['warning'] = "Cannot delete lab room. Room has scheduled sessions. Please delete sessions first.";
            } else {
                $stmt = $conn->prepare("DELETE FROM labroom WHERE labroom_id = ?");
                $stmt->execute([$_POST['labroom_id']]);
                $_SESSION['success'] = "Lab room deleted successfully!";
            }
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header('Location: lab_room_setup.php');
    exit();
}

/* ==========================
   FETCH DATA
========================== */
$lab_rooms = [];

try {
    $stmt = $conn->query("
        SELECT * FROM labroom 
        ORDER BY labroom_name
    ");
    $lab_rooms = $stmt->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = "Error loading lab rooms: " . $e->getMessage();
}

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Lab Room Setup</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLabRoomModal">
            <i class="fas fa-plus"></i> Add Lab Room
        </button>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['warning'])): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['warning']); unset($_SESSION['warning']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
                <input type="text" id="roomSearch" class="form-control" 
                       placeholder="Search lab rooms..." onkeyup="searchRooms()">
            </div>
        </div>
    </div>

    <!-- Lab Rooms Table -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="roomsTable">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Lab Room Name</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lab_rooms)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="fas fa-door-open fa-2x mb-2"></i>
                                        <p>No lab rooms found. Add your first lab room!</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lab_rooms as $room): ?>
                            <tr>
                                <td class="fw-bold"><?php echo $room['labroom_id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($room['labroom_name']); ?></strong>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editLabRoom(<?php echo $room['labroom_id']; ?>, '<?php echo htmlspecialchars($room['labroom_name']); ?>')">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteLabRoom(<?php echo $room['labroom_id']; ?>, '<?php echo htmlspecialchars($room['labroom_name']); ?>')">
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

<!-- Add Lab Room Modal -->
<div class="modal fade" id="addLabRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="addLabRoomForm">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Lab Room</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Lab Room Name <span class="text-danger">*</span></label>
                        <input type="text" name="labroom_name" class="form-control" required 
                               placeholder="e.g., Computer Lab 1, Physics Lab, Chemistry Lab">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Lab Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Lab Room Modal -->
<div class="modal fade" id="editLabRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="editLabRoomForm">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Lab Room</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="labroom_id" id="editLabRoomId">
                    
                    <div class="mb-3">
                        <label class="form-label">Lab Room Name <span class="text-danger">*</span></label>
                        <input type="text" name="labroom_name" class="form-control" required 
                               id="editLabRoomName" placeholder="e.g., Computer Lab 1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update Lab Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Function to edit lab room
function editLabRoom(roomId, roomName) {
    document.getElementById('editLabRoomId').value = roomId;
    document.getElementById('editLabRoomName').value = roomName;
    
    const editModal = new bootstrap.Modal(document.getElementById('editLabRoomModal'));
    editModal.show();
}

// Function to delete lab room
function deleteLabRoom(roomId, roomName) {
    if (confirm(`Are you sure you want to delete "${roomName}"?\n\nThis action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="labroom_id" value="${roomId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Search function
function searchRooms() {
    const searchTerm = document.getElementById('roomSearch').value.toLowerCase().trim();
    const rows = document.querySelectorAll('#roomsTable tbody tr');
    
    rows.forEach(row => {
        const nameCell = row.cells[1];
        if (nameCell) {
            const nameText = nameCell.textContent.toLowerCase();
            row.style.display = nameText.includes(searchTerm) || searchTerm === '' ? '' : 'none';
        }
    });
}

// Clear add form when modal is closed
document.getElementById('addLabRoomModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('addLabRoomForm').reset();
});
</script>

<?php
$content = ob_get_clean();
require 'layout.php';
?>