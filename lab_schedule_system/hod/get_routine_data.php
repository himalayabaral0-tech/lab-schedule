<?php
// hod/get_routine_data.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (isset($_GET['id'])) {
    $routineId = intval($_GET['id']);
    
    try {
        $stmt = $conn->prepare("SELECT * FROM routine WHERE routine_id = ?");
        $stmt->execute([$routineId]);
        $routine = $stmt->fetch();
        
        if ($routine) {
            echo json_encode([
                'success' => true,
                'routine_id' => $routine['routine_id'],
                'day' => $routine['day'],
                'starttime' => $routine['starttime'],
                'endtime' => $routine['endtime'],
                'semester' => $routine['semester'],
                'batch_id' => $routine['batch_id'],
                'subject_id' => $routine['subject_id'],
                'teacher_id' => $routine['teacher_id'],
                'status' => $routine['status']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Routine not found']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
}
?>