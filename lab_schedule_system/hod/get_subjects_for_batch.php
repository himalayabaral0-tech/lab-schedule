<?php
require_once "../includes/config.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) { echo json_encode(['success' => false]); exit(); }
$batch_id = $_GET['batch_id'] ?? 0;
$semester = $_GET['semester'] ?? 0;
if (!$batch_id || !$semester) { echo json_encode(['success' => false]); exit(); }
try {
    $stmt = $conn->prepare("SELECT b.program_id FROM batch b WHERE b.batch_id = ?");
    $stmt->execute([$batch_id]);
    $batch = $stmt->fetch();
    if (!$batch) { echo json_encode(['success' => false]); exit(); }
    // ✅ Filter subjects by program AND semester
    $subjStmt = $conn->prepare("SELECT subject_id, subjectname, credithour FROM subject WHERE program_id = ? AND semester = ? AND status = 1 ORDER BY subjectname");
    $subjStmt->execute([$batch['program_id'], $semester]);
    $subjects = $subjStmt->fetchAll();
    echo json_encode(['success' => true, 'subjects' => $subjects]);
} catch (Exception $e) { echo json_encode(['success' => false, 'message' => $e->getMessage()]); }
?>