<?php
// hod/get_lab_data.php
require_once '../includes/config.php';

header('Content-Type: application/json');

// Check if user is logged in and is HOD
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'No lab ID provided']);
    exit();
}

$labId = intval($_GET['id']);

try {
    $stmt = $conn->prepare("
        SELECT l.*, lr.labroom_name, u.full_name
        FROM lab l
        LEFT JOIN labroom lr ON l.labroom_id = lr.labroom_id
        LEFT JOIN user u ON l.user_id = u.user_id
        WHERE l.labid = ?
    ");
    $stmt->execute([$labId]);
    $lab = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lab) {
        echo json_encode(['success' => false, 'message' => 'Lab session not found']);
        exit();
    }

    // Format date for input field
    $lab['date'] = date('Y-m-d', strtotime($lab['date']));
    
    echo json_encode([
        'success' => true,
        'labid' => $lab['labid'],
        'title' => $lab['title'],
        'date' => $lab['date'],
        'starttime' => $lab['starttime'],
        'endtime' => $lab['endtime'],
        'labroom_id' => $lab['labroom_id'],
        'status' => $lab['status'],
        'remarks' => $lab['remarks'],
        'batch' => $lab['batch'],
        'program' => $lab['program'],
        'semester' => $lab['semester'],
        'subject' => $lab['subject']
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>