<?php
require_once "../includes/config.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { echo json_encode(['hasConflict' => false]); exit(); }
$teacher_id = $_GET['teacher_id'] ?? 0;
$routine_id = $_GET['routine_id'] ?? 0;
if (!$teacher_id || !$routine_id) { echo json_encode(['hasConflict' => false]); exit(); }
try {
    $routineStmt = $conn->prepare("SELECT day, starttime, endtime FROM routine WHERE routine_id = ?");
    $routineStmt->execute([$routine_id]);
    $newSlot = $routineStmt->fetch();
    if (!$newSlot) { echo json_encode(['hasConflict' => false]); exit(); }
    $conflictStmt = $conn->prepare("SELECT COUNT(*) as count FROM teacher_routine tr JOIN routine r ON tr.routine_id = r.routine_id WHERE tr.teacher_id = ? AND r.day = ? AND ((r.starttime <= ? AND r.endtime > ?) OR (r.starttime < ? AND r.endtime >= ?) OR (r.starttime >= ? AND r.endtime <= ?))");
    $conflictStmt->execute([$teacher_id, $newSlot['day'], $newSlot['starttime'], $newSlot['starttime'], $newSlot['endtime'], $newSlot['endtime'], $newSlot['starttime'], $newSlot['endtime']]);
    $hasConflict = $conflictStmt->fetch()['count'] > 0;
    echo json_encode(['hasConflict' => $hasConflict, 'message' => $hasConflict ? 'Teacher has another class at this time!' : '']);
} catch (Exception $e) { echo json_encode(['hasConflict' => false]); }
?>