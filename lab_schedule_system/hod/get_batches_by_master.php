<?php
require_once "../includes/config.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { echo json_encode(['success' => false]); exit(); }
$master_id = $_GET['master_id'] ?? 0;
if (!$master_id) { echo json_encode(['success' => false]); exit(); }
// ✅ Include current_semester in batch data
$stmt = $conn->prepare("SELECT b.batch_id, b.batchname, b.program_id, p.programcode, b.current_semester FROM batch b LEFT JOIN program p ON b.program_id = p.program_id WHERE b.master_id = ? ORDER BY b.batchname");
$stmt->execute([$master_id]);
$batches = $stmt->fetchAll();
echo json_encode(['success' => true, 'batches' => $batches]);
?>