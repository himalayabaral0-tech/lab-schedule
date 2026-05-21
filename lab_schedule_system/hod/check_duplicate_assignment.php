<?php
require_once "../includes/config.php";
$teacher_id = $_GET['teacher_id'] ?? 0;
$routine_id = $_GET['routine_id'] ?? 0;
$exclude_id = $_GET['exclude_id'] ?? 0;
header('Content-Type: application/json');
if (!$teacher_id || !$routine_id) { echo json_encode(['exists' => false]); exit(); }
try {
    $sql = "SELECT COUNT(*) as c FROM teacher_routine WHERE teacher_id = ? AND routine_id = ?";
    $params = [$teacher_id, $routine_id];
    if ($exclude_id) { $sql .= " AND teacherRoutine_id != ?"; $params[] = $exclude_id; }
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $exists = $stmt->fetch()['c'] > 0;
    echo json_encode(['exists' => $exists, 'message' => $exists ? 'This teacher is already assigned to this time slot!' : '']);
} catch (Exception $e) { echo json_encode(['exists' => false]); }
?>