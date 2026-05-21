<?php
// hod/get_teacher_data.php
require_once '../includes/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if ID is provided
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
    exit();
}

$teacherId = intval($_GET['id']);

// Validate ID
if ($teacherId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit();
}

try {
    // Prepare and execute query
    $stmt = $conn->prepare("SELECT * FROM teacher WHERE teacher_id = ?");
    $stmt->execute([$teacherId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($teacher) {
        // Normalize designation field
        $designation = trim($teacher['designation'] ?? '');
        
        // Debug mode - uncomment to see raw data
        $debug_mode = false; // Set to true for debugging
        
        if ($debug_mode) {
            echo json_encode([
                'success' => true,
                'teacher_id' => $teacher['teacher_id'],
                'teacher_name' => $teacher['teacher_name'],
                'phone_no' => $teacher['phone_no'],
                'designation' => $designation,
                'debug' => [
                    'raw_designation' => $teacher['designation'],
                    'designation_length' => strlen($teacher['designation']),
                    'designation_hex' => bin2hex($teacher['designation']),
                    'trimmed_designation' => $designation,
                    'lowercase_designation' => strtolower($designation)
                ]
            ]);
        } else {
            // Normal response
            $valid_designations = ['All', 'Professor', 'Assoc Prof', 'Asst Prof', 'Lecturer', 'Not Specified'];
            
            // Validate designation against expected values
            if (!in_array($designation, $valid_designations)) {
                // If designation doesn't match, check case-insensitive
                $lower_designation = strtolower($designation);
                $lower_valid = array_map('strtolower', $valid_designations);
                
                if (in_array($lower_designation, $lower_valid)) {
                    // Fix case to match expected format
                    $index = array_search($lower_designation, $lower_valid);
                    $designation = $valid_designations[$index];
                } else {
                    // Default to 'Not Specified' if invalid
                    $designation = 'Not Specified';
                }
            }
            
            echo json_encode([
                'success' => true,
                'teacher_id' => $teacher['teacher_id'],
                'teacher_name' => $teacher['teacher_name'],
                'phone_no' => $teacher['phone_no'],
                'designation' => $designation,
                'designation_options' => $valid_designations // Optional: send valid options to frontend
            ]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Teacher not found']);
    }
} catch(PDOException $e) {
    error_log("Database error in get_teacher_data.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>