<?php
// hod/get_assignment_data.php
require_once '../includes/config.php';

header('Content-Type: application/json');

$assignment_id = $_GET['id'] ?? 0;

try {
    $stmt = $conn->prepare("
        SELECT teacherRoutine_id, teacher_id, routine_id, subject_id 
        FROM teacher_routine 
        WHERE teacherRoutine_id = ?
    ");
    $stmt->execute([$assignment_id]);
    $assignment = $stmt->fetch();
    
    if ($assignment) {
        echo json_encode([
            'success' => true,
            'teacherRoutine_id' => $assignment['teacherRoutine_id'],
            'teacher_id' => $assignment['teacher_id'],
            'routine_id' => $assignment['routine_id'],
            'subject_id' => $assignment['subject_id']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Assignment not found'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}
?>