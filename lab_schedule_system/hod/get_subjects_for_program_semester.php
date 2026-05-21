<?php
require_once "../includes/config.php";
header("Content-Type: application/json");

$program_id = $_GET["program_id"] ?? 0;
$semester = $_GET["semester"] ?? 0;

if (!$program_id || !$semester) {
    echo json_encode(["success" => false, "subjects" => []]);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT subject_id, subjectname, credithour FROM subject WHERE program_id = ? AND semester = ? AND status = 1 ORDER BY subjectname");
    $stmt->execute([$program_id, $semester]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "subjects" => $subjects]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>