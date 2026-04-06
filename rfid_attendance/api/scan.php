<?php
// Buffer ALL output so PHP warnings/notices never corrupt the JSON response
ob_start();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

// Discard any output already buffered (warnings from includes)
ob_clean();

header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['role'] !== 'guard') {
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$rfidUid = trim($input['rfid_uid'] ?? '');

if (empty($rfidUid)) {
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'No RFID UID provided']);
    exit;
}

$db = getDB();

// Find student by RFID UID
$stmt = $db->prepare("
    SELECT s.*, sec.section_name 
    FROM students s 
    LEFT JOIN sections sec ON s.section_id = sec.id 
    WHERE s.rfid_uid = ?
");
$stmt->bind_param("s", $rfidUid);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'Student not found. RFID not registered.']);
    exit;
}

// Check duplicate scan
$dupMinutes = (int)(getSetting('duplicate_scan_minutes') ?? 5);
$stmtDup = $db->prepare("
    SELECT id FROM attendance 
    WHERE student_id = ? AND date = CURDATE() 
    AND time_in >= SUBTIME(CURTIME(), SEC_TO_TIME(? * 60))
    ORDER BY id DESC LIMIT 1
");
$stmtDup->bind_param("ii", $student['id'], $dupMinutes);
$stmtDup->execute();
$dupResult = $stmtDup->get_result();

if ($dupResult->num_rows > 0) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => "Already scanned within the last {$dupMinutes} minutes."
    ]);
    exit;
}

// Determine status
if ($student['status'] === 'suspended') {
    $attendanceStatus = 'suspended';
} else {
    $cutoffTime = getSetting('cutoff_time') ?? '07:30:00';
    $currentTime = date('H:i:s');
    $attendanceStatus = ($currentTime <= $cutoffTime) ? 'present' : 'late';
}

// Save attendance
$guardId = $_SESSION['user_id'];
$stmtIns = $db->prepare("
    INSERT INTO attendance (student_id, section_id, date, time_in, status, scanned_by)
    VALUES (?, ?, CURDATE(), CURTIME(), ?, ?)
");
// section_id may be NULL for students with no section assigned
$sectionIdVal = isset($student['section_id']) ? (int)$student['section_id'] : null;
$stmtIns->bind_param("iisi", $student['id'], $sectionIdVal, $attendanceStatus, $guardId);
$stmtIns->execute();
$attendanceId = $db->insert_id;

// Build attendance array for notification
$attendance = [
    'id'       => $attendanceId,
    'time_in'  => date('H:i:s'),
    'status'   => $attendanceStatus
];

// Send notification asynchronously (fire and forget)
if ($attendanceStatus !== 'suspended') {
    sendParentNotification($student, $attendance);
}

// Build response
$photoUrl = '';
if (!empty($student['photo']) && $student['photo'] !== 'default.png') {
    $photoUrl = BASE_URL . '/uploads/students/' . rawurlencode($student['photo']);
} else {
    $photoUrl = BASE_URL . '/assets/img/default-student.svg';
}

// Discard any warnings that may have printed during notification sending
ob_clean();

echo json_encode([
    'success'   => true,
    'full_name' => $student['full_name'],
    'section'   => $student['section_name'] ?? 'No Section',
    'photo_url' => $photoUrl,
    'status'    => $attendanceStatus,
    'time'      => date('h:i:s A'),
    'student_id'=> $student['id']
]);
ob_end_flush();
?>
