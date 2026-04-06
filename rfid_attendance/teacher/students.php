<?php
$pageTitle = 'My Students — Teacher';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('teacher');

$db = getDB();
$teacherId = (int)$_SESSION['user_id'];

// Get teacher's section IDs
$secStmt = $db->prepare("SELECT id, section_name, grade_level FROM sections WHERE teacher_id=?");
$secStmt->bind_param("i", $teacherId);
$secStmt->execute();
$sectionsRes = $secStmt->get_result();
$sectionIds = [];
$sectionList = [];
while ($s = $sectionsRes->fetch_assoc()) {
    $sectionIds[] = $s['id'];
    $sectionList[$s['id']] = $s;
}
$inList = !empty($sectionIds) ? implode(',', array_map('intval', $sectionIds)) : '0';

$filterSection = (int)($_GET['section_id'] ?? 0);
$filterStatus  = $_GET['status'] ?? '';

// View student profile
$profileId = (int)($_GET['profile'] ?? 0);

if ($profileId > 0) {
    // Verify student belongs to teacher's sections
    $profStmt = $db->prepare("SELECT s.*, sec.section_name FROM students s LEFT JOIN sections sec ON s.section_id=sec.id WHERE s.id=? AND s.section_id IN ($inList)");
    $profStmt->bind_param("i", $profileId);
    $profStmt->execute();
    $profileStudent = $profStmt->get_result()->fetch_assoc();
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title"><?php echo isset($profileStudent) ? 'Student Profile' : 'My Students'; ?></div>
        <div class="page-subtitle">
            <?php if (isset($profileStudent)): ?>
                <?php echo htmlspecialchars($profileStudent['section_name'] ?? ''); ?>
            <?php else: ?>
                Students in your assigned sections
            <?php endif; ?>
        </div>
    </div>
    <?php if (isset($profileStudent)): ?>
    <a href="?" class="btn">← Back to List</a>
    <?php endif; ?>
</div>

<?php if (isset($profileStudent) && $profileStudent): ?>
<!-- Profile View -->
<div class="card">
    <div class="student-profile-grid">
        <?php
        $photoUrl = (!empty($profileStudent['photo']) && $profileStudent['photo'] !== 'default.png')
            ? BASE_URL . '/uploads/students/' . rawurlencode($profileStudent['photo'])
            : BASE_URL . '/assets/img/default-student.svg';
        ?>
        <img src="<?php echo $photoUrl; ?>" alt="Student Photo" class="student-profile-photo"
             onerror="this.src='<?php echo BASE_URL; ?>/assets/img/default-student.svg'">
        <div>
            <div style="font-size:1.4rem;font-weight:600;color:var(--text);margin-bottom:4px;">
                <?php echo htmlspecialchars($profileStudent['full_name']); ?>
            </div>
            <div style="font-family:var(--font-mono);font-size:0.8rem;color:var(--text3);margin-bottom:16px;">
                <?php echo htmlspecialchars($profileStudent['section_name'] ?? 'No Section'); ?>
            </div>
            <span class="badge badge-<?php echo $profileStudent['status']; ?>" style="margin-bottom:20px;display:inline-block;">
                <?php echo $profileStudent['status']; ?>
            </span>
            <div class="profile-info-grid" style="margin-top:12px;">
                <div>
                    <div class="profile-field-label">Student ID</div>
                    <div class="profile-field-value text-mono"><?php echo htmlspecialchars($profileStudent['student_id_no'] ?? '—'); ?></div>
                </div>
                <div>
                    <div class="profile-field-label">RFID UID</div>
                    <div class="profile-field-value text-mono"><?php echo htmlspecialchars($profileStudent['rfid_uid']); ?></div>
                </div>
                <div>
                    <div class="profile-field-label">Parent Email</div>
                    <div class="profile-field-value"><?php echo htmlspecialchars($profileStudent['parent_email'] ?? '—'); ?></div>
                </div>
                <div>
                    <div class="profile-field-label">Parent Phone</div>
                    <div class="profile-field-value"><?php echo htmlspecialchars($profileStudent['parent_phone'] ?? '—'); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Student Attendance Summary -->
<?php
$attMonth = $db->prepare("
    SELECT status, COUNT(*) as cnt 
    FROM attendance 
    WHERE student_id=? AND YEAR(date)=YEAR(CURDATE()) AND MONTH(date)=MONTH(CURDATE())
    GROUP BY status
");
$attMonth->bind_param("i", $profileId);
$attMonth->execute();
$monthStats = ['present'=>0,'late'=>0,'suspended'=>0];
$mRes = $attMonth->get_result();
while ($mr = $mRes->fetch_assoc()) $monthStats[$mr['status']] = $mr['cnt'];
?>
<div class="card">
    <div class="card-title">This Month's Summary</div>
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);max-width:400px;">
        <div class="stat-card stat-present"><div class="stat-num"><?php echo $monthStats['present']; ?></div><div class="stat-label">Present</div></div>
        <div class="stat-card stat-late"><div class="stat-num"><?php echo $monthStats['late']; ?></div><div class="stat-label">Late</div></div>
        <div class="stat-card stat-suspended"><div class="stat-num"><?php echo $monthStats['suspended']; ?></div><div class="stat-label">Suspended</div></div>
    </div>
</div>

<!-- Recent Attendance Records -->
<div class="card">
    <div class="card-title">Recent Attendance Records</div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Date</th><th>Time In</th><th>Status</th></tr></thead>
            <tbody>
                <?php
                $recAtt = $db->prepare("SELECT * FROM attendance WHERE student_id=? ORDER BY date DESC, time_in DESC LIMIT 30");
                $recAtt->bind_param("i", $profileId);
                $recAtt->execute();
                $recRes = $recAtt->get_result();
                while ($ar = $recRes->fetch_assoc()):
                ?>
                <tr>
                    <td class="time-cell"><?php echo $ar['date']; ?></td>
                    <td class="time-cell"><?php echo date('h:i A', strtotime($ar['time_in'])); ?></td>
                    <td><span class="badge badge-<?php echo $ar['status']; ?>"><?php echo $ar['status']; ?></span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<!-- Students List -->
<?php if (empty($sectionIds)): ?>
<div class="alert alert-warning">No sections assigned to you yet. Contact the administrator.</div>
<?php else: ?>

<div class="filter-bar">
    <input type="text" id="table-search" class="form-control" placeholder="Search students...">
    <select class="form-control" onchange="location.href='?section_id='+this.value">
        <option value="0">All My Sections</option>
        <?php foreach ($sectionList as $sec): ?>
        <option value="<?php echo $sec['id']; ?>" <?php echo $filterSection==$sec['id']?'selected':''; ?>>
            <?php echo htmlspecialchars($sec['section_name']); ?>
        </option>
        <?php endforeach; ?>
    </select>
    <select class="form-control" onchange="filterByStatus(this.value)">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="suspended">Suspended</option>
    </select>
</div>

<div class="table-wrapper">
    <table>
        <thead>
            <tr><th>Student</th><th>Student ID</th><th>Section</th><th>Status</th><th>Today</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php
            $secFilter = $filterSection > 0 ? "AND s.section_id = $filterSection" : "AND s.section_id IN ($inList)";
            $students = $db->query("
                SELECT s.*, sec.section_name,
                    (SELECT status FROM attendance WHERE student_id=s.id AND date=CURDATE() ORDER BY id DESC LIMIT 1) as today_status
                FROM students s
                LEFT JOIN sections sec ON s.section_id=sec.id
                WHERE 1=1 $secFilter
                ORDER BY s.full_name
            ");
            while ($row = $students->fetch_assoc()):
                $photoUrl = (!empty($row['photo']) && $row['photo'] !== 'default.png')
                    ? BASE_URL . '/uploads/students/' . rawurlencode($row['photo'])
                    : BASE_URL . '/assets/img/default-student.svg';
            ?>
            <tr data-status="<?php echo $row['status']; ?>">
                <td>
                    <div class="student-cell">
                        <img src="<?php echo $photoUrl; ?>" alt="" class="student-thumb"
                             onerror="this.src='<?php echo BASE_URL; ?>/assets/img/default-student.svg'">
                        <?php echo htmlspecialchars($row['full_name']); ?>
                    </div>
                </td>
                <td class="text-mono text-sm"><?php echo htmlspecialchars($row['student_id_no'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($row['section_name'] ?? '—'); ?></td>
                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                <td>
                    <?php if ($row['today_status']): ?>
                        <span class="badge badge-<?php echo $row['today_status']; ?>"><?php echo $row['today_status']; ?></span>
                    <?php else: ?>
                        <span class="badge badge-absent">absent</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="?profile=<?php echo $row['id']; ?>" class="btn btn-sm">Profile</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php endif; ?>

<script>
function filterByStatus(val) {
    document.querySelectorAll('tbody tr').forEach(row => {
        row.style.display = (!val || row.dataset.status === val) ? '' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
