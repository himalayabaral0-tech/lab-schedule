<?php
require_once "../includes/config.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    echo json_encode(['success' => false]);
    exit();
}
$program_id = $_GET['program_id'] ?? 0;
if (!$program_id) { echo json_encode(['success' => false]); exit(); }
$stmt = $conn->prepare("SELECT subject_id, subjectname, credithour FROM subject WHERE program_id = ? AND status = 1 ORDER BY subjectname");
$stmt->execute([$program_id]);
$subjects = $stmt->fetchAll();
echo json_encode(['success' => true, 'subjects' => $subjects]);
?>