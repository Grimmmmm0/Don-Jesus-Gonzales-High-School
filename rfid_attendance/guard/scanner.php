<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('guard');

$schoolName = getSetting('school_name') ?: 'RFID Attendance System';
$schoolLogo = getSetting('school_logo') ?: '';
$logoUrl    = $schoolLogo ? BASE_URL . '/uploads/logo/' . rawurlencode($schoolLogo) : '';
$db = getDB();

// Today's scan history (last 30)
$history = $db->query("
    SELECT a.*, s.full_name, s.photo, sec.section_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    LEFT JOIN sections sec ON a.section_id = sec.id
    WHERE a.date = CURDATE()
    ORDER BY a.id DESC
    LIMIT 30
");
$historyRows = [];
while ($row = $history->fetch_assoc()) {
    $historyRows[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner — <?php echo htmlspecialchars($schoolName); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=IBM+Plex+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>window.BASE_URL = '<?php echo BASE_URL; ?>';</script>
</head>
<body class="role-guard">

<!-- Hidden RFID Input - always focused -->
<input type="text" id="rfid-input" class="rfid-input" autocomplete="off" aria-label="RFID Input" tabindex="0">

<!-- Scanner Layout -->
<div class="scanner-page">
    <header class="scanner-header">
        <div class="scanner-brand">
            <?php if ($logoUrl): ?>
            <img src="<?php echo $logoUrl; ?>" alt="Logo" class="scanner-logo-img"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
            <span style="font-size:22px;color:var(--guard);display:none;">&#9632;</span>
            <?php else: ?>
            <span style="font-size:22px;color:var(--guard)">&#9632;</span>
            <?php endif; ?>
            <div>
                <div class="scanner-brand-name"><?php echo htmlspecialchars($schoolName); ?></div>
                <div class="scanner-guard-name">Guard Station &mdash; <?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
            </div>
        </div>
        <div style="display:flex;gap:12px;align-items:center;">
            <span style="font-family:var(--font-mono);font-size:0.75rem;color:var(--text3);">
                Cutoff: <?php echo date('h:i A', strtotime(getSetting('cutoff_time') ?? '07:30:00')); ?>
            </span>
            <a href="<?php echo BASE_URL; ?>/includes/logout.php" class="btn btn-logout">Logout</a>
        </div>
    </header>

    <div class="scanner-main">
        <!-- Left: Clock + Scan Prompt -->
        <div class="scanner-left">
            <div class="scanner-clock" id="live-clock">00:00:00</div>
            <div class="scanner-date" id="live-date"></div>
            <div class="scan-prompt" id="scan-prompt">
                <div class="scan-icon">&#8776;</div>
                <div class="scan-prompt-text">Tap RFID Card to Scan</div>
                <div style="font-family:var(--font-mono);font-size:0.7rem;color:var(--text3);margin-top:4px;">
                    Card reader is active &mdash; focus is maintained automatically
                </div>
            </div>
            <!-- Manual test input for keyboards/testing -->
            <div style="margin-top:24px;">
                <div style="font-family:var(--font-mono);font-size:0.65rem;color:var(--text3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.08em;">Manual / Test Scan</div>
                <div style="display:flex;gap:8px;">
                    <input type="text" id="manual-rfid" class="form-control" placeholder="Type RFID UID..."
                           style="font-family:var(--font-mono);font-size:0.8rem;"
                           autocomplete="off">
                    <button onclick="triggerManualScan()" class="btn btn-primary" style="white-space:nowrap;">Scan</button>
                </div>
            </div>
        </div>

        <!-- Right: History -->
        <div class="scanner-right">
            <div class="scan-history-title">Today's Scan History</div>
            <ul class="scan-history-list" id="scan-history-list">
                <?php if (empty($historyRows)): ?>
                <li class="scan-empty">No scans today yet</li>
                <?php else: foreach ($historyRows as $row):
                    $photoUrl = (!empty($row['photo']) && $row['photo'] !== 'default.png')
                        ? BASE_URL . '/uploads/students/' . rawurlencode($row['photo'])
                        : BASE_URL . '/assets/img/default-student.svg';
                ?>
                <li class="scan-history-item">
                    <img src="<?php echo $photoUrl; ?>" alt="" class="scan-history-photo"
                         onerror="this.src='<?php echo BASE_URL; ?>/assets/img/default-student.svg'">
                    <div class="scan-history-info">
                        <div class="scan-history-name"><?php echo htmlspecialchars($row['full_name']); ?></div>
                        <div class="scan-history-meta">
                            <?php echo htmlspecialchars($row['section_name'] ?? 'No section'); ?> &middot;
                            <?php echo date('h:i:s A', strtotime($row['time_in'])); ?>
                        </div>
                    </div>
                    <span class="scan-history-status <?php echo $row['status']; ?>">
                        <?php echo strtoupper($row['status']); ?>
                    </span>
                </li>
                <?php endforeach; endif; ?>
            </ul>
        </div>
    </div>
</div>

<!-- Scan Result Modal -->
<div class="modal-overlay hidden" id="scan-modal-overlay" onclick="if(event.target===this)closeScanModal()">
    <div class="modal scan-modal">
        <button class="modal-close" onclick="closeScanModal()">&#10005;</button>
        <div class="scan-photo-wrap status-present" id="modal-photo-wrap">
            <img id="modal-photo" src="<?php echo BASE_URL; ?>/assets/img/default-student.svg"
                 alt="Student Photo"
                 onerror="this.src='<?php echo BASE_URL; ?>/assets/img/default-student.svg'">
        </div>
        <div class="scan-name" id="modal-name">Student Name</div>
        <div class="scan-section" id="modal-section">Section</div>
        <div class="scan-status-display present" id="modal-status">PRESENT</div>
        <div class="scan-time" id="modal-time"></div>
        <div class="scan-error" id="modal-error"></div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
<script>
// Manual scan button trigger
function triggerManualScan() {
    const input = document.getElementById('manual-rfid');
    const uid = input.value.trim();
    if (!uid) { alert('Please enter an RFID UID.'); return; }
    if (typeof processRFID === 'function') {
        processRFID(uid);
    }
    input.value = '';
}
document.getElementById('manual-rfid').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); triggerManualScan(); }
});
</script>
</body>
</html>
