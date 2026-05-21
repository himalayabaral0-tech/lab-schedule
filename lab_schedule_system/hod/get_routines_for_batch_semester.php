<?php
require_once "../includes/config.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { echo json_encode(['success' => false]); exit(); }
$batch_id = $_GET['batch_id'] ?? 0;
$semester = $_GET['semester'] ?? 0;
if (!$batch_id || !$semester) { echo json_encode(['success' => false]); exit(); }
// ✅ Filter routines by batch AND semester
$stmt = $conn->prepare("SELECT routine_id, day, starttime, endtime FROM routine WHERE batch_id = ? AND semester = ? AND status = 'Approved' ORDER BY day, starttime");
$stmt->execute([$batch_id, $semester]);
$routines = $stmt->fetchAll();
echo json_encode(['success' => true, 'routines' => $routines]);
?>