<?php
$pageTitle = 'Teacher Dashboard';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('teacher');

$db = getDB();
$teacherId = (int)$_SESSION['user_id'];

// Get sections assigned to this teacher
$sectionsResult = $db->prepare("SELECT id, section_name, grade_level FROM sections WHERE teacher_id = ?");
$sectionsResult->bind_param("i", $teacherId);
$sectionsResult->execute();
$sections = $sectionsResult->get_result();
$sectionIds = [];
$sectionList = [];
while ($s = $sections->fetch_assoc()) {
    $sectionIds[] = $s['id'];
    $sectionList[$s['id']] = $s;
}

$hasSection = !empty($sectionIds);
$inList = $hasSection ? implode(',', array_map('intval', $sectionIds)) : '0';

// Today's stats for this teacher's sections
$todayPresent   = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='present' AND section_id IN ($inList)")->fetch_assoc()['c'];
$todayLate      = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='late' AND section_id IN ($inList)")->fetch_assoc()['c'];
$todaySuspended = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='suspended' AND section_id IN ($inList)")->fetch_assoc()['c'];
$totalStudents  = $db->query("SELECT COUNT(*) as c FROM students WHERE section_id IN ($inList)")->fetch_assoc()['c'];
$todayAbsent    = max(0, $totalStudents - $todayPresent - $todayLate - $todaySuspended);

// Recent attendance for teacher's sections
$recentAtt = $db->query("
    SELECT a.*, s.full_name, s.photo, sec.section_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    LEFT JOIN sections sec ON a.section_id = sec.id
    WHERE a.date = CURDATE() AND a.section_id IN ($inList)
    ORDER BY a.id DESC LIMIT 15
");

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Your sections — <?php echo date('l, F d, Y'); ?></div>
    </div>
</div>

<?php if (!$hasSection): ?>
<div class="alert alert-warning">No sections are assigned to you yet. Contact the administrator.</div>
<?php else: ?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card stat-total">
        <div class="stat-num"><?php echo $totalStudents; ?></div>
        <div class="stat-label">My Students</div>
    </div>
    <div class="stat-card stat-present">
        <div class="stat-num"><?php echo $todayPresent; ?></div>
        <div class="stat-label">Present</div>
    </div>
    <div class="stat-card stat-late">
        <div class="stat-num"><?php echo $todayLate; ?></div>
        <div class="stat-label">Late</div>
    </div>
    <div class="stat-card stat-absent">
        <div class="stat-num"><?php echo $todayAbsent; ?></div>
        <div class="stat-label">Absent</div>
    </div>
    <div class="stat-card stat-suspended">
        <div class="stat-num"><?php echo $todaySuspended; ?></div>
        <div class="stat-label">Suspended</div>
    </div>
</div>

<!-- Section overview cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:24px;">
    <?php foreach ($sectionList as $sec): 
        $secId = $sec['id'];
        $scnt = $db->query("SELECT COUNT(*) as c FROM students WHERE section_id=$secId")->fetch_assoc()['c'];
        $spresent = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='present' AND section_id=$secId")->fetch_assoc()['c'];
        $slate = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='late' AND section_id=$secId")->fetch_assoc()['c'];
    ?>
    <div class="card" style="margin-bottom:0;">
        <div style="font-family:var(--font-mono);font-size:0.75rem;color:var(--text3);text-transform:uppercase;letter-spacing:0.1em;margin-bottom:8px;">
            <?php echo htmlspecialchars($sec['grade_level'] ?? ''); ?>
        </div>
        <div style="font-size:1rem;font-weight:600;color:var(--text);margin-bottom:12px;">
            <?php echo htmlspecialchars($sec['section_name']); ?>
        </div>
        <div style="display:flex;gap:12px;font-family:var(--font-mono);font-size:0.8rem;">
            <span style="color:var(--present);"><?php echo $spresent; ?> present</span>
            <span style="color:var(--late);"><?php echo $slate; ?> late</span>
            <span style="color:var(--text3);"><?php echo $scnt; ?> total</span>
        </div>
        <div style="margin-top:10px;display:flex;gap:8px;">
            <a href="<?php echo BASE_URL; ?>/teacher/students.php?section_id=<?php echo $secId; ?>" class="btn btn-sm">View Students</a>
            <a href="<?php echo BASE_URL; ?>/teacher/attendance.php?section_id=<?php echo $secId; ?>" class="btn btn-sm">Attendance</a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Today's live attendance -->
<div class="card">
    <div class="card-title">Today's Attendance — Live Feed
        <span style="float:right;font-size:0.7rem;color:var(--text3);" id="last-refresh">Auto-refreshes every 30s</span>
    </div>
    <div class="table-wrapper" id="live-table">
        <table>
            <thead>
                <tr><th>Student</th><th>Section</th><th>Time In</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if ($recentAtt->num_rows === 0): ?>
                <tr><td colspan="4" class="text-center text-muted" style="padding:28px;">No attendance recorded yet today.</td></tr>
                <?php else: while ($row = $recentAtt->fetch_assoc()):
                    $photoUrl = (!empty($row['photo']) && $row['photo'] !== 'default.png')
                        ? BASE_URL . '/uploads/students/' . rawurlencode($row['photo'])
                        : BASE_URL . '/assets/img/default-student.svg';
                ?>
                <tr>
                    <td>
                        <div class="student-cell">
                            <img src="<?php echo $photoUrl; ?>" alt="" class="student-thumb"
                                 onerror="this.src='<?php echo BASE_URL; ?>/assets/img/default-student.svg'">
                            <?php echo htmlspecialchars($row['full_name']); ?>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($row['section_name'] ?? '—'); ?></td>
                    <td class="time-cell"><?php echo date('h:i A', strtotime($row['time_in'])); ?></td>
                    <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Auto-refresh teacher dashboard every 30 seconds
setInterval(function() {
    location.reload();
}, 30000);
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
