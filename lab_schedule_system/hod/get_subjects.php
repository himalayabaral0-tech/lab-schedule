<?php
require_once "../includes/config.php";
header("Content-Type: application/json");
$batch = $_GET["batch"] ?? 0;
$sem = $_GET["sem"] ?? 0;
if (!$batch || !$sem) { echo json_encode([]); exit; }

// Get program_id from batch
$stmt = $conn->prepare("SELECT program_id FROM batch WHERE batch_id = ?");
$stmt->execute([$batch]);
$program_id = $stmt->fetchColumn();

// Get subjects for this program + semester
$stmt = $conn->prepare("SELECT subject_id, subjectname, subject_code FROM subject 
                        WHERE program_id = ? AND semester = ? AND status = 1 
                        ORDER BY subjectname");
$stmt->execute([$program_id, $sem]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>