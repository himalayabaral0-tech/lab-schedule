<?php
require_once "../includes/config.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    echo json_encode(['success' => false]);
    exit();
}
$batch_id = $_GET['batch_id'] ?? 0;
if (!$batch_id) {
    echo json_encode(['success' => false]);
    exit();
}
$stmt = $conn->prepare("SELECT b.batchname, p.program_id, p.programcode, p.program_name FROM batch b LEFT JOIN program p ON b.program_id = p.program_id WHERE b.batch_id = ?");
$stmt->execute([$batch_id]);
$batch = $stmt->fetch();
if ($batch) {
    echo json_encode(['success' => true, 'program_id' => $batch['program_id'], 'programcode' => $batch['programcode'], 'program_name' => $batch['program_name']]);
} else {
    echo json_encode(['success' => false]);
}
?>