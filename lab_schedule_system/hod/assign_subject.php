<?php
// hod/assign_subject.php
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../index.php');
    exit();
}

/* ==========================
   ACADEMIC YEAR HELPERS
========================== */
function adToBsYear($date) {
    $timestamp = strtotime($date);
    $year = date('Y', $timestamp);
    $month = date('n', $timestamp);
    return ($month < 4) ? $year + 56 : $year + 57;
}

function bsYearToStartDate($bsYear) {
    $adYear = $bsYear - 57;
    return "$adYear-04-14";
}

function ensureMasterYears($conn, $startYear, $endYear) {
    $existing = $conn->prepare("SELECT master_id, startdate FROM master_year WHERE YEAR(startdate) BETWEEN ? AND ?");
    $existing->execute([$startYear - 57, $endYear - 56]);
    $existingYears = [];
    while ($row = $existing->fetch()) {
        $bs = adToBsYear($row['startdate']);
        $existingYears[$bs] = $row['master_id'];
    }
    for ($year = $startYear; $year <= $endYear; $year++) {
        if (!isset($existingYears[$year])) {
            $startdate = bsYearToStartDate($year);
            $enddate = date('Y-m-d', strtotime('+1 year', strtotime($startdate)));
            $stmt = $conn->prepare("INSERT INTO master_year (startdate, enddate, status) VALUES (?, ?, 'Active')");
            $stmt->execute([$startdate, $enddate]);
        }
    }
}

define('BS_YEAR_START', 2075);
define('BS_YEAR_END', 2082);
ensureMasterYears($conn, BS_YEAR_START, BS_YEAR_END);

/* ==========================
   HANDLE POST ACTIONS
========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'assign') {
            if (empty($_POST['teacher_id']) || empty($_POST['routine_id']) || empty($_POST['subject_id'])) {
                throw new Exception("All fields are required!");
            }
            $checkStmt = $conn->prepare("SELECT COUNT(*) FROM teacher_routine WHERE teacher_id = ? AND routine_id = ?");
            $checkStmt->execute([$_POST['teacher_id'], $_POST['routine_id']]);
            if ($checkStmt->fetchColumn() > 0) {
                throw new Exception("This teacher is already assigned to this time slot!");
            }
            $stmt = $conn->prepare("INSERT INTO teacher_routine (teacher_id, routine_id, subject_id, assigned_date, assigned_by) VALUES (?, ?, ?, CURDATE(), ?)");
            $stmt->execute([$_POST['teacher_id'], $_POST['routine_id'], $_POST['subject_id'], $_SESSION['user_id']]);
            $_SESSION['success'] = "Subject assigned successfully!";
        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM teacher_routine WHERE teacherRoutine_id = ?");
            $stmt->execute([$_POST['teacherRoutine_id']]);
            $_SESSION['success'] = "Assignment deleted successfully!";
        }
    } catch (PDOException|Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: assign_subject.php');
    exit();
}

/* ==========================
   FETCH INITIAL DATA
========================== */
try {
    $masterYears = $conn->query("
        SELECT master_id, startdate 
        FROM master_year 
        WHERE YEAR(startdate) BETWEEN " . (BS_YEAR_START - 57) . " AND " . (BS_YEAR_END - 56) . "
        ORDER BY startdate DESC
    ")->fetchAll();
    foreach ($masterYears as &$year) {
        $year['nepali_year'] = adToBsYear($year['startdate']);
    }
    $teachers = $conn->query("SELECT * FROM teacher ORDER BY teacher_name")->fetchAll();
    $assignments = $conn->query("
        SELECT tr.*, t.teacher_name, t.designation,
               r.day, r.starttime, r.endtime, r.semester,
               b.batchname, p.program_name,
               s.subjectname, s.credithour,
               u.full_name as assigned_by_name,
               DATE_FORMAT(tr.assigned_date, '%Y-%m-%d') as assigned_date_formatted
        FROM teacher_routine tr
        LEFT JOIN teacher t ON tr.teacher_id = t.teacher_id
        LEFT JOIN routine r ON tr.routine_id = r.routine_id
        LEFT JOIN subject s ON tr.subject_id = s.subject_id
        LEFT JOIN user u ON tr.assigned_by = u.user_id
        LEFT JOIN batch b ON r.batch_id = b.batch_id
        LEFT JOIN program p ON b.program_id = p.program_id
        ORDER BY r.day, r.starttime
    ")->fetchAll();
} catch (PDOException $e) {
    $masterYears = $teachers = $assignments = [];
    $_SESSION['error'] = "Error loading data: " . $e->getMessage();
}

ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-tasks"></i> Assign Subject to Teacher</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignSubjectModal"><i class="fas fa-plus"></i> New Assignment</button>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Teachers</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($teachers); ?></div></div><div class="col-auto"><i class="fas fa-chalkboard-teacher fa-2x text-gray-300"></i></div></div></div></div></div>
        <div class="col-md-3"><div class="card border-left-success shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Approved Routines</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $conn->query("SELECT COUNT(*) FROM routine WHERE status='Approved'")->fetchColumn(); ?></div></div><div class="col-auto"><i class="fas fa-calendar-check fa-2x text-gray-300"></i></div></div></div></div></div>
        <div class="col-md-3"><div class="card border-left-info shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-info text-uppercase mb-1">Active Subjects</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $conn->query("SELECT COUNT(*) FROM subject WHERE status=1")->fetchColumn(); ?></div></div><div class="col-auto"><i class="fas fa-book fa-2x text-gray-300"></i></div></div></div></div></div>
        <div class="col-md-3"><div class="card border-left-warning shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center"><div class="col mr-2"><div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Current Assignments</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($assignments); ?></div></div><div class="col-auto"><i class="fas fa-tasks fa-2x text-gray-300"></i></div></div></div></div></div>
    </div>

    <!-- Assignments Table -->
    <div class="card shadow">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-list-check"></i> Current Assignments</h6></div>
        <div class="card-body">
            <?php if (empty($assignments)): ?>
                <div class="text-center py-5"><i class="fas fa-calendar-times fa-4x text-muted mb-3"></i><h4 class="text-muted">No Assignments Yet</h4><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignSubjectModal"><i class="fas fa-plus"></i> Create First Assignment</button></div>
            <?php else: ?>
                <div class="table-responsive"><table class="table table-hover"><thead class="table-dark"><tr><th>ID</th><th>Teacher</th><th>Subject</th><th>Schedule</th><th>Class Details</th><th>Assigned On</th><th>Assigned By</th><th>Actions</th></tr></thead><tbody>
                <?php foreach ($assignments as $assign): ?>
                <tr><td><?php echo $assign['teacherRoutine_id']; ?></td><td><strong><?php echo htmlspecialchars($assign['teacher_name']); ?></strong><br><small><?php echo htmlspecialchars($assign['designation'] ?? ''); ?></small></td><td><strong><?php echo htmlspecialchars($assign['subjectname']); ?></strong><br><small><?php echo $assign['credithour']; ?> CH</small></td><td><span class="badge bg-info"><?php echo $assign['day']; ?></span><br><?php echo date('h:i A', strtotime($assign['starttime'])); ?> – <?php echo date('h:i A', strtotime($assign['endtime'])); ?></td><td><span class="badge bg-secondary"><?php echo htmlspecialchars($assign['batchname']); ?></span><br><small>Sem: <?php echo $assign['semester']; ?></small><br><small><?php echo htmlspecialchars($assign['program_name']); ?></small></td><td><small><?php echo $assign['assigned_date_formatted']; ?></small></td><td><small><?php echo htmlspecialchars($assign['assigned_by_name'] ?? 'System'); ?></small></td><td><button class="btn btn-sm btn-danger" onclick="deleteAssignment(<?php echo $assign['teacherRoutine_id']; ?>)"><i class="fas fa-trash"></i></button></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal: Assign Subject (AUTO semester from batch) -->
<div class="modal fade" id="assignSubjectModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Assign Subject to Teacher</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="assign">
                    <input type="hidden" name="semester" id="semesterHidden">

                    <!-- 1. Academic Year -->
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-calendar-alt"></i> 1. Academic Year *</label>
                        <select id="masterYearSelect" class="form-control" required>
                            <option value="">Select Year</option>
                            <?php foreach ($masterYears as $y): ?>
                                <option value="<?php echo $y['master_id']; ?>"><?php echo $y['nepali_year']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 2. Batch (auto-fills semester) -->
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-users"></i> 2. Batch *</label>
                        <select id="batchSelect" class="form-control" disabled required>
                            <option value="">-- First select a year --</option>
                        </select>
                        <div class="text-muted small mt-1" id="batchSemesterInfo"></div>
                    </div>

                    <!-- 3. Subject (filtered by auto-filled semester) -->
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-book"></i> 3. Subject *</label>
                        <select name="subject_id" id="subjectSelect" class="form-control" disabled required>
                            <option value="">-- Select a batch first --</option>
                        </select>
                        <div class="text-muted small mt-1" id="subjectHelp"></div>
                    </div>

                    <!-- 4. Teacher -->
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-chalkboard-teacher"></i> 4. Teacher *</label>
                        <select name="teacher_id" id="teacherSelect" class="form-control" required>
                            <option value="">Select Teacher</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo $t['teacher_id']; ?>"><?php echo htmlspecialchars($t['teacher_name']); ?> (<?php echo htmlspecialchars($t['designation'] ?? 'Not Specified'); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 5. Time Slot -->
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-clock"></i> 5. Time Slot *</label>
                        <select name="routine_id" id="routineSelect" class="form-control" disabled required>
                            <option value="">-- First select a subject --</option>
                        </select>
                        <div class="text-muted small mt-1" id="routineHelp"></div>
                    </div>

                    <!-- Conflict warning -->
                    <div class="alert alert-warning" id="duplicateWarning" style="display: none;">
                        <i class="fas fa-exclamation-triangle"></i> <span id="warningMessage"></span>
                    </div>

                    <!-- Preview -->
                    <div class="card mt-3" id="previewCard" style="display: none;">
                        <div class="card-header bg-light"><h6 class="mb-0"><i class="fas fa-eye"></i> Assignment Preview</h6></div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4"><small class="text-muted">Teacher:</small><div id="previewTeacher" class="fw-bold">-</div></div>
                                <div class="col-md-4"><small class="text-muted">Subject:</small><div id="previewSubject" class="fw-bold">-</div></div>
                                <div class="col-md-4"><small class="text-muted">Time Slot:</small><div id="previewRoutine" class="fw-bold">-</div></div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i> Assignment recorded by: <strong><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'HOD'); ?></strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="assignBtn" disabled>Create Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// DOM elements
const masterSelect = document.getElementById('masterYearSelect');
const batchSelect = document.getElementById('batchSelect');
const subjectSelect = document.getElementById('subjectSelect');
const teacherSelect = document.getElementById('teacherSelect');
const routineSelect = document.getElementById('routineSelect');
const assignBtn = document.getElementById('assignBtn');
const duplicateWarning = document.getElementById('duplicateWarning');
const warningMessage = document.getElementById('warningMessage');
const previewCard = document.getElementById('previewCard');
const previewTeacher = document.getElementById('previewTeacher');
const previewSubject = document.getElementById('previewSubject');
const previewRoutine = document.getElementById('previewRoutine');
const semesterHidden = document.getElementById('semesterHidden');
const batchSemesterInfo = document.getElementById('batchSemesterInfo');

let selectedBatchId = null;
let autoSemester = null;

// Year change -> load batches
masterSelect.addEventListener('change', async function() {
    const masterId = this.value;
    if (!masterId) {
        batchSelect.innerHTML = '<option value="">-- First select a year --</option>';
        batchSelect.disabled = true;
        resetAfterBatch();
        return;
    }
    try {
        const response = await fetch(`get_batches_by_master.php?master_id=${masterId}`);
        const data = await response.json();
        if (data.success && data.batches.length) {
            batchSelect.innerHTML = '<option value="">Select Batch</option>' + 
                data.batches.map(b => `<option value="${b.batch_id}" data-program-id="${b.program_id}" data-current-sem="${b.current_semester || 1}">${b.batchname}</option>`).join('');
            batchSelect.disabled = false;
        } else {
            batchSelect.innerHTML = '<option value="">No batches found for this year</option>';
            batchSelect.disabled = true;
        }
        resetAfterBatch();
    } catch (e) { console.error(e); }
});

// ✅ Batch change -> AUTO-FILL semester from batch.current_semester
batchSelect.addEventListener('change', async function() {
    selectedBatchId = this.value;
    
    if (!selectedBatchId) {
        resetAfterBatch();
        return;
    }
    
    // ✅ Get the auto-filled semester from the selected batch option
    const selectedOption = batchSelect.options[batchSelect.selectedIndex];
    autoSemester = selectedOption.getAttribute('data-current-sem') || 1;
    
    // ✅ Update hidden field and UI
    semesterHidden.value = autoSemester;
    batchSemesterInfo.innerHTML = `<i class="fas fa-check-circle text-success"></i> Auto-detected: <strong>Semester ${autoSemester}</strong> (from batch settings)`;
    
    // ✅ Load subjects for the auto-filled semester
    await loadSubjectsForSemester(selectedBatchId, autoSemester);
    
    // Reset downstream fields
    routineSelect.innerHTML = '<option value="">-- First select a subject --</option>';
    routineSelect.disabled = true;
    assignBtn.disabled = true;
    duplicateWarning.style.display = 'none';
    previewCard.style.display = 'none';
    document.getElementById('routineHelp').innerHTML = '';
});

// ✅ Load subjects for a given batch and semester
async function loadSubjectsForSemester(batchId, semester) {
    try {
        const response = await fetch(`get_subjects_for_batch.php?batch_id=${batchId}&semester=${semester}`);
        const data = await response.json();
        
        if (data.success && data.subjects.length) {
            subjectSelect.innerHTML = '<option value="">Select Subject</option>' + 
                data.subjects.map(s => `<option value="${s.subject_id}">${s.subjectname} (${s.credithour} CH)</option>`).join('');
            subjectSelect.disabled = false;
            document.getElementById('subjectHelp').innerHTML = `<i class="fas fa-check-circle text-success"></i> ${data.subjects.length} subject(s) for Semester ${semester}`;
        } else {
            subjectSelect.innerHTML = '<option value="">No subjects for this semester</option>';
            subjectSelect.disabled = true;
            document.getElementById('subjectHelp').innerHTML = `<i class="fas fa-exclamation-triangle text-danger"></i> No subjects found for Semester ${semester}`;
        }
    } catch (e) { 
        console.error(e); 
        subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
        subjectSelect.disabled = true;
    }
}

// Subject change -> load routines
subjectSelect.addEventListener('change', async function() {
    const subjectId = this.value;
    if (!subjectId || !selectedBatchId || !autoSemester) {
        routineSelect.innerHTML = '<option value="">-- First select a subject --</option>';
        routineSelect.disabled = true;
        assignBtn.disabled = true;
        return;
    }
    try {
        const resp = await fetch(`get_routines_for_batch_semester.php?batch_id=${selectedBatchId}&semester=${autoSemester}`);
        const data = await resp.json();
        if (data.success && data.routines.length) {
            routineSelect.innerHTML = '<option value="">Select Time Slot</option>' + 
                data.routines.map(r => `<option value="${r.routine_id}" data-day="${r.day}" data-start="${r.starttime}" data-end="${r.endtime}">${r.day} | ${formatTime(r.starttime)} - ${formatTime(r.endtime)}</option>`).join('');
            routineSelect.disabled = false;
            document.getElementById('routineHelp').innerHTML = `<i class="fas fa-info-circle"></i> ${data.routines.length} approved time slot(s)`;
        } else {
            routineSelect.innerHTML = '<option value="">No approved routines for this batch/semester</option>';
            routineSelect.disabled = true;
            document.getElementById('routineHelp').innerHTML = '<i class="fas fa-exclamation-triangle text-danger"></i> No routines available. Create and approve routines first.';
        }
        assignBtn.disabled = true;
        duplicateWarning.style.display = 'none';
        previewCard.style.display = 'none';
    } catch (e) { console.error(e); }
});

function formatTime(time) {
    const [hour, minute] = time.split(':');
    let h = parseInt(hour);
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return `${h}:${minute} ${ampm}`;
}

// Routine change -> check duplicate & update preview
routineSelect.addEventListener('change', async function() {
    const teacherId = teacherSelect.value;
    const routineId = this.value;
    if (!teacherId || !routineId) {
        assignBtn.disabled = true;
        duplicateWarning.style.display = 'none';
        previewCard.style.display = 'none';
        return;
    }
    try {
        const response = await fetch(`check_duplicate_assignment.php?teacher_id=${teacherId}&routine_id=${routineId}`);
        const data = await response.json();
        if (data.exists) {
            duplicateWarning.style.display = 'block';
            warningMessage.innerText = data.message;
            assignBtn.disabled = true;
        } else {
            duplicateWarning.style.display = 'none';
            assignBtn.disabled = false;
        }
    } catch (e) { console.error(e); }
    updatePreview();
});

teacherSelect.addEventListener('change', updatePreview);

function updatePreview() {
    const teacherText = teacherSelect.options[teacherSelect.selectedIndex]?.text || '-';
    const subjectText = subjectSelect.options[subjectSelect.selectedIndex]?.text || '-';
    const routineText = routineSelect.options[routineSelect.selectedIndex]?.text || '-';
    previewTeacher.innerText = teacherText;
    previewSubject.innerText = subjectText;
    previewRoutine.innerText = routineText;
    if (teacherSelect.value && subjectSelect.value && routineSelect.value) {
        previewCard.style.display = 'block';
    } else {
        previewCard.style.display = 'none';
    }
}

function resetAfterBatch() {
    autoSemester = null;
    semesterHidden.value = '';
    batchSemesterInfo.innerHTML = '';
    subjectSelect.innerHTML = '<option value="">-- Select a batch first --</option>';
    subjectSelect.disabled = true;
    routineSelect.innerHTML = '<option value="">-- First select a subject --</option>';
    routineSelect.disabled = true;
    assignBtn.disabled = true;
    duplicateWarning.style.display = 'none';
    previewCard.style.display = 'none';
    document.getElementById('subjectHelp').innerHTML = '';
    document.getElementById('routineHelp').innerHTML = '';
}

function deleteAssignment(id) {
    if (confirm('Remove this assignment? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `<input type="hidden" name="action" value="delete"><input type="hidden" name="teacherRoutine_id" value="${id}">`;
        document.body.appendChild(form);
        form.submit();
    }
}

document.getElementById('assignSubjectModal').addEventListener('hidden.bs.modal', () => {
    document.querySelector('#assignSubjectModal form').reset();
    masterSelect.value = '';
    batchSelect.innerHTML = '<option value="">-- First select a year --</option>';
    batchSelect.disabled = true;
    resetAfterBatch();
});
</script>

<?php
// Helper files (updated for auto semester)
$helpers = [
    'get_batches_by_master.php' => '<?php
require_once "../includes/config.php";
if (!isset($_SESSION[\'user_id\']) || $_SESSION[\'role_id\'] != 2) { echo json_encode([\'success\' => false]); exit(); }
$master_id = $_GET[\'master_id\'] ?? 0;
if (!$master_id) { echo json_encode([\'success\' => false]); exit(); }
// ✅ Include current_semester in batch data
$stmt = $conn->prepare("SELECT b.batch_id, b.batchname, b.program_id, p.programcode, b.current_semester FROM batch b LEFT JOIN program p ON b.program_id = p.program_id WHERE b.master_id = ? ORDER BY b.batchname");
$stmt->execute([$master_id]);
$batches = $stmt->fetchAll();
echo json_encode([\'success\' => true, \'batches\' => $batches]);
?>',
    'get_subjects_for_batch.php' => '<?php
require_once "../includes/config.php";
if (!isset($_SESSION[\'user_id\']) || $_SESSION[\'role_id\'] != 2) { echo json_encode([\'success\' => false]); exit(); }
$batch_id = $_GET[\'batch_id\'] ?? 0;
$semester = $_GET[\'semester\'] ?? 0;
if (!$batch_id || !$semester) { echo json_encode([\'success\' => false]); exit(); }
try {
    $stmt = $conn->prepare("SELECT b.program_id FROM batch b WHERE b.batch_id = ?");
    $stmt->execute([$batch_id]);
    $batch = $stmt->fetch();
    if (!$batch) { echo json_encode([\'success\' => false]); exit(); }
    // ✅ Filter subjects by program AND semester
    $subjStmt = $conn->prepare("SELECT subject_id, subjectname, credithour FROM subject WHERE program_id = ? AND semester = ? AND status = 1 ORDER BY subjectname");
    $subjStmt->execute([$batch[\'program_id\'], $semester]);
    $subjects = $subjStmt->fetchAll();
    echo json_encode([\'success\' => true, \'subjects\' => $subjects]);
} catch (Exception $e) { echo json_encode([\'success\' => false, \'message\' => $e->getMessage()]); }
?>',
    'get_routines_for_batch_semester.php' => '<?php
require_once "../includes/config.php";
if (!isset($_SESSION[\'user_id\']) || $_SESSION[\'role_id\'] != 2) { echo json_encode([\'success\' => false]); exit(); }
$batch_id = $_GET[\'batch_id\'] ?? 0;
$semester = $_GET[\'semester\'] ?? 0;
if (!$batch_id || !$semester) { echo json_encode([\'success\' => false]); exit(); }
// ✅ Filter routines by batch AND semester
$stmt = $conn->prepare("SELECT routine_id, day, starttime, endtime FROM routine WHERE batch_id = ? AND semester = ? AND status = \'Approved\' ORDER BY day, starttime");
$stmt->execute([$batch_id, $semester]);
$routines = $stmt->fetchAll();
echo json_encode([\'success\' => true, \'routines\' => $routines]);
?>',
    'check_duplicate_assignment.php' => '<?php
require_once "../includes/config.php";
$teacher_id = $_GET[\'teacher_id\'] ?? 0;
$routine_id = $_GET[\'routine_id\'] ?? 0;
$exclude_id = $_GET[\'exclude_id\'] ?? 0;
header(\'Content-Type: application/json\');
if (!$teacher_id || !$routine_id) { echo json_encode([\'exists\' => false]); exit(); }
try {
    $sql = "SELECT COUNT(*) as c FROM teacher_routine WHERE teacher_id = ? AND routine_id = ?";
    $params = [$teacher_id, $routine_id];
    if ($exclude_id) { $sql .= " AND teacherRoutine_id != ?"; $params[] = $exclude_id; }
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $exists = $stmt->fetch()[\'c\'] > 0;
    echo json_encode([\'exists\' => $exists, \'message\' => $exists ? \'This teacher is already assigned to this time slot!\' : \'\']);
} catch (Exception $e) { echo json_encode([\'exists\' => false]); }
?>'
];

foreach ($helpers as $file => $content) {
    $path = dirname(__FILE__) . '/' . $file;
    file_put_contents($path, $content);
}

$content = ob_get_clean();
require 'layout.php';
?>