<?php
$pageTitle = 'Attendance — Teacher';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('teacher');

$db = getDB();
$teacherId = (int)$_SESSION['user_id'];

// Get teacher's section IDs
$secStmt = $db->prepare("SELECT id, section_name FROM sections WHERE teacher_id=?");
$secStmt->bind_param("i", $teacherId);
$secStmt->execute();
$sectionsRes = $secStmt->get_result();
$sectionIds = [];
$sectionList = [];
while ($s = $sectionsRes->fetch_assoc()) {
    $sectionIds[] = $s['id'];
    $sectionList[$s['id']] = $s['section_name'];
}
$inList = !empty($sectionIds) ? implode(',', array_map('intval', $sectionIds)) : '0';

// Filters
$filterSection = (int)($_GET['section_id'] ?? 0);
$filterStatus  = $_GET['status'] ?? '';
$filterPeriod  = $_GET['period'] ?? 'day';
$filterDate    = $_GET['date'] ?? date('Y-m-d');

// Build WHERE
$where  = ["a.section_id IN ($inList)"];
$params = [];
$types  = '';

if ($filterSection > 0 && in_array($filterSection, $sectionIds)) {
    $where[] = "a.section_id = ?";
    $params[] = $filterSection;
    $types .= 'i';
}

if ($filterPeriod === 'week') {
    $where[] = "a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
} elseif ($filterPeriod === 'month') {
    $where[] = "YEAR(a.date)=YEAR(CURDATE()) AND MONTH(a.date)=MONTH(CURDATE())";
} else {
    $where[] = "a.date = ?";
    $params[] = $filterDate;
    $types .= 's';
}

if ($filterStatus) {
    $where[] = "a.status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

$whereStr = implode(' AND ', $where);

// Export CSV
if (isset($_GET['export'])) {
    $sql = "SELECT s.full_name, s.student_id_no, sec.section_name, a.date, a.time_in, a.status
            FROM attendance a
            JOIN students s ON a.student_id=s.id
            LEFT JOIN sections sec ON a.section_id=sec.id
            WHERE $whereStr ORDER BY a.date DESC, a.time_in DESC";
    $stmt = $db->prepare($sql);
    if (!empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result();
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Full Name','Student ID','Section','Date','Time In','Status']);
    while ($r = $rows->fetch_assoc()) {
        fputcsv($out, [$r['full_name'],$r['student_id_no'],$r['section_name'],$r['date'],date('h:i A',strtotime($r['time_in'])),$r['status']]);
    }
    fclose($out);
    exit;
}

// Stats
$statsSQL = "SELECT status, COUNT(*) as cnt FROM attendance a WHERE $whereStr GROUP BY status";
$stmtStats = $db->prepare($statsSQL);
if (!empty($params)) $stmtStats->bind_param($types, ...$params);
$stmtStats->execute();
$statsRes = $stmtStats->get_result();
$stats = ['present'=>0,'late'=>0,'suspended'=>0];
while ($sr = $statsRes->fetch_assoc()) $stats[$sr['status']] = $sr['cnt'];

// Pagination
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset  = ($page - 1) * $perPage;

$countSQL = "SELECT COUNT(*) as total FROM attendance a WHERE $whereStr";
$stmtCnt = $db->prepare($countSQL);
if (!empty($params)) $stmtCnt->bind_param($types, ...$params);
$stmtCnt->execute();
$total      = $stmtCnt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($total / $perPage);

$mainSQL = "SELECT a.*, s.full_name, s.photo, sec.section_name
            FROM attendance a
            JOIN students s ON a.student_id=s.id
            LEFT JOIN sections sec ON a.section_id=sec.id
            WHERE $whereStr ORDER BY a.date DESC, a.time_in DESC
            LIMIT $perPage OFFSET $offset";
$stmtMain = $db->prepare($mainSQL);
if (!empty($params)) $stmtMain->bind_param($types, ...$params);
$stmtMain->execute();
$attendance = $stmtMain->get_result();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Attendance Records</div>
        <div class="page-subtitle">View and filter your sections' attendance</div>
    </div>
    <a href="?<?php echo http_build_query(array_merge($_GET, ['export'=>1])); ?>" class="btn btn-success">Export CSV</a>
</div>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);max-width:480px;margin-bottom:20px;">
    <div class="stat-card stat-present"><div class="stat-num"><?php echo $stats['present']; ?></div><div class="stat-label">Present</div></div>
    <div class="stat-card stat-late"><div class="stat-num"><?php echo $stats['late']; ?></div><div class="stat-label">Late</div></div>
    <div class="stat-card stat-suspended"><div class="stat-num"><?php echo $stats['suspended']; ?></div><div class="stat-label">Suspended</div></div>
</div>

<!-- Filters -->
<form method="GET" class="filter-bar">
    <select name="period" class="form-control" onchange="this.form.submit()">
        <option value="day"   <?php echo $filterPeriod==='day'?'selected':''; ?>>Single Day</option>
        <option value="week"  <?php echo $filterPeriod==='week'?'selected':''; ?>>This Week</option>
        <option value="month" <?php echo $filterPeriod==='month'?'selected':''; ?>>This Month</option>
    </select>
    <?php if ($filterPeriod === 'day'): ?>
    <input type="date" name="date" value="<?php echo $filterDate; ?>" class="form-control" onchange="this.form.submit()">
    <?php endif; ?>
    <select name="section_id" class="form-control" onchange="this.form.submit()">
        <option value="0">All My Sections</option>
        <?php foreach ($sectionList as $sid => $sname): ?>
        <option value="<?php echo $sid; ?>" <?php echo $filterSection==$sid?'selected':''; ?>>
            <?php echo htmlspecialchars($sname); ?>
        </option>
        <?php endforeach; ?>
    </select>
    <select name="status" class="form-control" onchange="this.form.submit()">
        <option value="">All Status</option>
        <option value="present"   <?php echo $filterStatus==='present'?'selected':''; ?>>Present</option>
        <option value="late"      <?php echo $filterStatus==='late'?'selected':''; ?>>Late</option>
        <option value="suspended" <?php echo $filterStatus==='suspended'?'selected':''; ?>>Suspended</option>
    </select>
    <input type="text" id="table-search" class="form-control" placeholder="Search...">
</form>

<div class="table-wrapper">
    <table>
        <thead>
            <tr><th>Student</th><th>Section</th><th>Date</th><th>Time In</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php if ($attendance->num_rows === 0): ?>
            <tr><td colspan="5" class="text-center text-muted" style="padding:28px;">No records found for the selected filters.</td></tr>
            <?php else: while ($row = $attendance->fetch_assoc()):
                $photoUrl = (!empty($row['photo']) && $row['photo'] !== 'default.png')
                    ? BASE_URL . '/uploads/students/' . rawurlencode($row['photo'])
                    : BASE_URL . '/assets/img/default-student.svg';
            ?>
            <tr>
                <td>
                    <div class="student-cell">
                        <img src="<?php echo $photoUrl; ?>" alt="" class="student-thumb"
                             onerror="this.src='<?php echo BASE_URL; ?>/assets/img/default-student.svg'">
                        <div>
                            <div><?php echo htmlspecialchars($row['full_name']); ?></div>
                        </div>
                    </div>
                </td>
                <td><?php echo htmlspecialchars($row['section_name'] ?? '—'); ?></td>
                <td class="time-cell"><?php echo $row['date']; ?></td>
                <td class="time-cell"><?php echo date('h:i A', strtotime($row['time_in'])); ?></td>
                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
            </tr>
            <?php endwhile; endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?<?php echo http_build_query(array_merge($_GET, ['page'=>$i])); ?>"
       class="<?php echo $i === $page ? 'current' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
