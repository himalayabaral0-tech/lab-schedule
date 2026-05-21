<?php
// get_subject_data.php
require_once "../includes/config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (isset($_GET['id'])) {
    $subjectId = intval($_GET['id']);
    
    try {
        $stmt = $conn->prepare("SELECT * FROM subject WHERE subject_id = ?");
        $stmt->execute([$subjectId]);
        $subject = $stmt->fetch();
        
        if ($subject) {
            echo json_encode([
                'success' => true,
                'subject_id' => $subject['subject_id'],
                'subjectname' => $subject['subjectname'],
                'credithour' => $subject['credithour'],
                'semester' => $subject['semester'],
                'program_id' => $subject['program_id']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Subject not found']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
}
?>