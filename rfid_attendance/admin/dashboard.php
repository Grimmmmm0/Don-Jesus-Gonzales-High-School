<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');

$db = getDB();

// Stats
$totalStudents = $db->query("SELECT COUNT(*) as c FROM students")->fetch_assoc()['c'];
$totalUsers    = $db->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$totalSections = $db->query("SELECT COUNT(*) as c FROM sections")->fetch_assoc()['c'];

$todayPresent   = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='present'")->fetch_assoc()['c'];
$todayLate      = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='late'")->fetch_assoc()['c'];
$todaySuspended = $db->query("SELECT COUNT(*) as c FROM attendance WHERE date=CURDATE() AND status='suspended'")->fetch_assoc()['c'];
$todayAbsent    = $totalStudents - $todayPresent - $todayLate - $todaySuspended;
if ($todayAbsent < 0) $todayAbsent = 0;

// Recent attendance
$recentAttendance = $db->query("
    SELECT a.*, s.full_name, s.photo, sec.section_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    LEFT JOIN sections sec ON a.section_id = sec.id
    ORDER BY a.id DESC LIMIT 10
");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Overview for <?php echo date('l, F d, Y'); ?></div>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card stat-total">
        <div class="stat-num"><?php echo $totalStudents; ?></div>
        <div class="stat-label">Total Students</div>
    </div>
    <div class="stat-card stat-present">
        <div class="stat-num"><?php echo $todayPresent; ?></div>
        <div class="stat-label">Present Today</div>
    </div>
    <div class="stat-card stat-late">
        <div class="stat-num"><?php echo $todayLate; ?></div>
        <div class="stat-label">Late Today</div>
    </div>
    <div class="stat-card stat-absent">
        <div class="stat-num"><?php echo $todayAbsent; ?></div>
        <div class="stat-label">Absent Today</div>
    </div>
    <div class="stat-card stat-suspended">
        <div class="stat-num"><?php echo $todaySuspended; ?></div>
        <div class="stat-label">Suspended</div>
    </div>
    <div class="stat-card stat-total">
        <div class="stat-num"><?php echo $totalUsers; ?></div>
        <div class="stat-label">System Users</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-title">Quick Actions</div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="<?php echo BASE_URL; ?>/admin/students.php?action=add" class="btn btn-primary">+ Add Student</a>
        <a href="<?php echo BASE_URL; ?>/admin/users.php?action=add" class="btn">+ Add User</a>
        <a href="<?php echo BASE_URL; ?>/admin/sections.php?action=add" class="btn">+ Add Section</a>
        <a href="<?php echo BASE_URL; ?>/admin/attendance.php" class="btn">View All Attendance</a>
        <a href="<?php echo BASE_URL; ?>/admin/settings.php" class="btn">System Settings</a>
    </div>
</div>

<!-- Recent Attendance -->
<div class="card">
    <div class="card-title">Recent Attendance Logs</div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Section</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $recentAttendance->fetch_assoc()): 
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
                    <td class="time-cell"><?php echo $row['date']; ?></td>
                    <td class="time-cell"><?php echo date('h:i A', strtotime($row['time_in'])); ?></td>
                    <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
