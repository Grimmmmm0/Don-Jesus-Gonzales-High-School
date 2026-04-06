<?php
$pageTitle = 'Attendance Logs — Admin';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');

$db = getDB();

// Filters
$filterDate    = $_GET['date'] ?? date('Y-m-d');
$filterSection = (int)($_GET['section_id'] ?? 0);
$filterStatus  = $_GET['status'] ?? '';
$filterPeriod  = $_GET['period'] ?? 'day'; // day | week | month

// Build WHERE
$where = ['1=1'];
$params = [];
$types = '';

if ($filterPeriod === 'week') {
    $where[] = "a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
} elseif ($filterPeriod === 'month') {
    $where[] = "YEAR(a.date)=YEAR(CURDATE()) AND MONTH(a.date)=MONTH(CURDATE())";
} else {
    $where[] = "a.date = ?";
    $params[] = $filterDate;
    $types .= 's';
}

if ($filterSection > 0) { $where[] = "a.section_id = ?"; $params[] = $filterSection; $types .= 'i'; }
if ($filterStatus)       { $where[] = "a.status = ?";     $params[] = $filterStatus;  $types .= 's'; }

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

// Stats for this filter
$stats = ['present'=>0,'late'=>0,'suspended'=>0];
$sqlStats = "SELECT status, COUNT(*) as cnt FROM attendance a WHERE $whereStr GROUP BY status";
$stmtStats = $db->prepare($sqlStats);
if (!empty($params)) $stmtStats->bind_param($types, ...$params);
$stmtStats->execute();
$statsRes = $stmtStats->get_result();
while ($sr = $statsRes->fetch_assoc()) $stats[$sr['status']] = $sr['cnt'];

// Main query - paginated
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$sqlCount = "SELECT COUNT(*) as total FROM attendance a WHERE $whereStr";
$stmtCount = $db->prepare($sqlCount);
if (!empty($params)) $stmtCount->bind_param($types, ...$params);
$stmtCount->execute();
$total = $stmtCount->get_result()->fetch_assoc()['total'];
$totalPages = ceil($total / $perPage);

$sqlMain = "SELECT a.*, s.full_name, s.photo, s.student_id_no, sec.section_name, u.full_name as guard_name
            FROM attendance a 
            JOIN students s ON a.student_id=s.id 
            LEFT JOIN sections sec ON a.section_id=sec.id 
            LEFT JOIN users u ON a.scanned_by=u.id
            WHERE $whereStr ORDER BY a.date DESC, a.time_in DESC LIMIT $perPage OFFSET $offset";
$stmtMain = $db->prepare($sqlMain);
if (!empty($params)) $stmtMain->bind_param($types, ...$params);
$stmtMain->execute();
$attendance = $stmtMain->get_result();

$sections = $db->query("SELECT id, section_name FROM sections ORDER BY section_name");

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Attendance Logs</div>
        <div class="page-subtitle">Full system attendance records</div>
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
        <option value="day" <?php echo $filterPeriod==='day'?'selected':''; ?>>Today/Date</option>
        <option value="week" <?php echo $filterPeriod==='week'?'selected':''; ?>>This Week</option>
        <option value="month" <?php echo $filterPeriod==='month'?'selected':''; ?>>This Month</option>
    </select>
    <?php if ($filterPeriod === 'day'): ?>
    <input type="date" name="date" value="<?php echo $filterDate; ?>" class="form-control" onchange="this.form.submit()">
    <?php endif; ?>
    <select name="section_id" class="form-control" onchange="this.form.submit()">
        <option value="0">All Sections</option>
        <?php while ($sec = $sections->fetch_assoc()): ?>
        <option value="<?php echo $sec['id']; ?>" <?php echo $filterSection==$sec['id']?'selected':''; ?>>
            <?php echo htmlspecialchars($sec['section_name']); ?>
        </option>
        <?php endwhile; ?>
    </select>
    <select name="status" class="form-control" onchange="this.form.submit()">
        <option value="">All Status</option>
        <option value="present" <?php echo $filterStatus==='present'?'selected':''; ?>>Present</option>
        <option value="late" <?php echo $filterStatus==='late'?'selected':''; ?>>Late</option>
        <option value="suspended" <?php echo $filterStatus==='suspended'?'selected':''; ?>>Suspended</option>
    </select>
    <input type="text" id="table-search" class="form-control" placeholder="Search...">
</form>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>ID No.</th>
                <th>Section</th>
                <th>Date</th>
                <th>Time In</th>
                <th>Status</th>
                <th>Guard</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $attendance->fetch_assoc()):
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
                <td class="text-mono text-sm"><?php echo htmlspecialchars($row['student_id_no'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($row['section_name'] ?? '—'); ?></td>
                <td class="time-cell"><?php echo $row['date']; ?></td>
                <td class="time-cell"><?php echo date('h:i:s A', strtotime($row['time_in'])); ?></td>
                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                <td class="text-sm text-muted"><?php echo htmlspecialchars($row['guard_name'] ?? '—'); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?<?php echo http_build_query(array_merge($_GET, ['page'=>$i])); ?>"
       class="<?php echo $i === $page ? 'current' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
