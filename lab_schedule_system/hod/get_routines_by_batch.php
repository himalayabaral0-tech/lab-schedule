<?php
require_once "../includes/config.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    echo json_encode(['success' => false]);
    exit();
}
$batch_id = $_GET['batch_id'] ?? 0;
if (!$batch_id) { echo json_encode(['success' => false]); exit(); }
$stmt = $conn->prepare("SELECT r.routine_id, r.day, r.starttime, r.endtime, r.semester, b.batchname FROM routine r LEFT JOIN batch b ON r.batch_id = b.batch_id WHERE r.batch_id = ? AND r.status = 'Approved' ORDER BY r.day, r.starttime");
$stmt->execute([$batch_id]);
$routines = $stmt->fetchAll();
echo json_encode(['success' => true, 'routines' => $routines]);
?>