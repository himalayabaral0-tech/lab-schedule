<?php
// lab_assistant/messages.php
session_start();
require_once '../includes/db_connect.php';

// 🔐 Security: Check if user is logged in AND is Lab Instructor (role_id = 7)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 7) {
    header('Location: ../index.php');
    exit();
}

$instructor_id = $_SESSION['user_id'];
$messages = [];
$pending_count = 0;

/* ==========================
   FETCH MESSAGES
========================== */
try {
    // Fetch all messages for Lab Instructors
    $query = "
        SELECT m.*, u.full_name as sender_name, u.email as sender_email 
        FROM messages m
        LEFT JOIN user u ON m.sender_id = u.user_id
        WHERE m.recipient_role = 'Lab Instructor'
        ORDER BY m.created_at DESC
    ";
    
    $stmt = $conn->query($query);
    if ($stmt) {
        $messages = $stmt->fetch_all(MYSQLI_ASSOC);
        
        // Count pending messages
        foreach ($messages as $msg) {
            if ($msg['verified'] == 0) $pending_count++;
        }
    }

} catch (Exception $e) {
    error_log("Messages error: " . $e->getMessage());
}

/* ==========================
   HANDLE AJAX VERIFICATION
========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'verify_message') {
        $msg_id = intval($_POST['message_id']);
        $response_text = trim($_POST['response_text']);
        
        // Update message: Mark as verified and add response
        $stmt = $conn->prepare("UPDATE messages SET verified = 1, response = ? WHERE message_id = ? AND recipient_role = 'Lab Instructor'");
        $stmt->bind_param("si", $response_text, $msg_id);
        $success = $stmt->execute();
        $stmt->close();
        
        // Log activity
        if ($success) {
            $log = $conn->prepare("INSERT INTO activity_log (user_id, action_type, description) VALUES (?, 'Verification', ?)");
            $desc = "Verified message ID $msg_id";
            $log->bind_param("is", $instructor_id, $desc);
            $log->execute();
            $log->close();
        }
        
        echo json_encode(['success' => $success]);
        exit;
    }
    
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

ob_start();
?>

<!-- Messages Interface -->
<div class="row">
    <!-- Inbox List -->
    <div class="col-lg-12">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-inbox me-2"></i> Inbox 
                    <?php if ($pending_count > 0): ?>
                        <span class="badge bg-danger ms-2"><?php echo $pending_count; ?> Pending</span>
                    <?php endif; ?>
                </h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($messages)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-envelope-open-text fa-3x mb-3"></i>
                        <h5>Message Center</h5>
                        <p>No messages found.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($messages as $msg): 
                            $is_pending = ($msg['verified'] == 0);
                            $badgeClass = $is_pending ? 'bg-warning text-dark' : 'bg-success';
                            $badgeText = $is_pending ? 'Pending' : 'Verified';
                        ?>
                        <div class="list-group-item list-group-item-action p-4 border-bottom" data-msg-id="<?php echo $msg['message_id']; ?>">
                            <div class="row align-items-start">
                                <!-- Sender Info -->
                                <div class="col-md-3 border-end">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-light rounded-circle p-2 me-2 text-center" style="width:35px; height:35px;">
                                            <i class="fas fa-user text-secondary"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold small"><?php echo htmlspecialchars($msg['sender_name'] ?? 'Admin'); ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;"><?php echo htmlspecialchars($msg['sender_email'] ?? 'N/A'); ?></div>
                                        </div>
                                    </div>
                                    <span class="badge <?php echo $badgeClass; ?> mt-1"><?php echo $badgeText; ?></span>
                                    <div class="small text-muted mt-2">
                                        <i class="far fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($msg['created_at'])); ?>
                                    </div>
                                </div>

                                <!-- Content -->
                                <div class="col-md-6">
                                    <div class="bg-light p-3 rounded mb-2" style="min-height: 80px;">
                                        <?php echo nl2br(htmlspecialchars($msg['content'])); ?>
                                    </div>
                                    
                                    <!-- Response Section -->
                                    <?php if (!empty($msg['response'])): ?>
                                        <div class="alert alert-success p-2 mt-2 small">
                                            <strong><i class="fas fa-reply me-1"></i>Response:</strong> <?php echo nl2br(htmlspecialchars($msg['response'])); ?>
                                        </div>
                                    <?php elseif ($is_pending): ?>
                                        <div class="response-box mt-2" style="display:none;">
                                            <label class="form-label small fw-bold">Your Response / Verification:</label>
                                            <textarea class="form-control response-text mb-2" rows="2" placeholder="Enter your feedback or verification details..."></textarea>
                                            <button class="btn btn-sm btn-success submit-response">
                                                <i class="fas fa-check-circle"></i> Submit Response
                                            </button>
                                        </div>
                                        <button class="btn btn-sm btn-outline-primary verify-btn" data-id="<?php echo $msg['message_id']; ?>">
                                            <i class="fas fa-reply me-1"></i> Respond
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle Response Box
    document.querySelectorAll('.verify-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.list-group-item');
            const box = card.querySelector('.response-box');
            box.style.display = box.style.display === 'none' ? 'block' : 'none';
        });
    });

    // Submit Response via AJAX
    document.querySelectorAll('.submit-response').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.list-group-item');
            const msgId = card.dataset.msgId;
            const responseText = card.querySelector('.response-text').value;

            if (!responseText.trim()) {
                alert("Please enter a response before submitting.");
                return;
            }

            // Disable button to prevent double submit
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=verify_message&message_id=${msgId}&response_text=${encodeURIComponent(responseText)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert("Response sent successfully!");
                    location.reload(); // Refresh to update UI
                } else {
                    alert("Error sending response.");
                    this.disabled = false;
                    this.innerHTML = '<i class="fas fa-check-circle"></i> Submit Response';
                }
            })
            .catch(err => {
                console.error(err);
                alert("Connection error.");
                this.disabled = false;
            });
        });
    });
</script>

<?php
$content = ob_get_clean();
require 'layout.php';
?>