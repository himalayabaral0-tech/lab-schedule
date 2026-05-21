<?php
// check_time_conflict.php
require_once "../includes/config.php";

$day = $_GET['day'] ?? '';
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$batch_id = $_GET['batch'] ?? 0;
$exclude_id = $_GET['exclude_id'] ?? 0;

header('Content-Type: application/json');

try {
    $sql = "SELECT COUNT(*) as count FROM routine 
            WHERE batch_id = ? AND day = ? AND status != 'Rejected'
            AND routine_id != ?
            AND (
                (starttime <= ? AND endtime > ?) OR
                (starttime < ? AND endtime >= ?) OR
                (starttime >= ? AND endtime <= ?)
            )";
    
    $params = [$batch_id, $day, $exclude_id, $start, $start, $end, $end, $start, $end];
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo json_encode([
            'hasConflict' => true,
            'message' => 'Time conflict! This batch already has a class at this time.'
        ]);
    } else {
        echo json_encode([
            'hasConflict' => false,
            'message' => 'No time conflicts found.'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'hasConflict' => false,
        'message' => 'Error checking conflicts'
    ]);
}
?>