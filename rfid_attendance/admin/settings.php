<?php
$pageTitle = 'Settings — Admin';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin('admin');

$db = getDB();
$msg = ''; $msgType = 'success';

// Ensure uploads/logo directory exists
$logoDir = __DIR__ . '/../uploads/logo/';
if (!is_dir($logoDir)) mkdir($logoDir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_email'])) {
    // ── Test email only — do not save settings ──
    require_once __DIR__ . '/../includes/notifications.php';
    $testTo = trim($_POST['test_email_to'] ?? '');
    if (filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
        $result  = sendTestEmail($testTo);
        $ok      = $result['ok'];
        $msg     = $ok ? "✅ Test email sent to {$testTo}! Check your inbox." : "❌ Failed: " . $result['error'];
        $msgType = $ok ? 'success' : 'error';
    } else {
        $msg     = 'Please enter a valid email address to test.';
        $msgType = 'error';
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ── Save settings ──

    // Checkboxes: unchecked = '0', checked = '1'
    foreach (['notifications_enabled', 'email_enabled', 'sms_enabled'] as $k) {
        $val  = isset($_POST[$k]) ? '1' : '0';
        $stmt = $db->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
        $stmt->bind_param("sss", $k, $val, $val);
        $stmt->execute();
    }

    foreach (['school_name','cutoff_time','duplicate_scan_minutes',
              'smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from','smtp_from_name',
              'twilio_sid','twilio_token','twilio_from'] as $k) {
        $val  = trim($_POST[$k] ?? '');
        $stmt = $db->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
        $stmt->bind_param("sss", $k, $val, $val);
        $stmt->execute();
    }

    // Handle logo upload
    if (!empty($_FILES['school_logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['school_logo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
            $msg = 'Invalid logo format. Use JPG, PNG, GIF, WEBP or SVG.';
            $msgType = 'error';
        } else {
            $oldLogo = getSetting('school_logo');
            if ($oldLogo && file_exists($logoDir . $oldLogo)) unlink($logoDir . $oldLogo);
            $logoName = 'logo_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['school_logo']['tmp_name'], $logoDir . $logoName)) {
                $stmt = $db->prepare("INSERT INTO settings (setting_key,setting_value) VALUES ('school_logo',?) ON DUPLICATE KEY UPDATE setting_value=?");
                $stmt->bind_param("ss", $logoName, $logoName);
                $stmt->execute();
            } else {
                $msg = 'Failed to upload logo.'; $msgType = 'error';
            }
        }
    }

    // Handle logo removal
    if (isset($_POST['remove_logo'])) {
        $oldLogo = getSetting('school_logo');
        if ($oldLogo && file_exists($logoDir . $oldLogo)) unlink($logoDir . $oldLogo);
        $stmt = $db->prepare("INSERT INTO settings (setting_key,setting_value) VALUES ('school_logo','') ON DUPLICATE KEY UPDATE setting_value=''");
        $stmt->execute();
    }

    if (empty($msg)) $msg = 'Settings saved successfully.';
}

// Load all settings for display
$allSettings = [];
$res = $db->query("SELECT setting_key, setting_value FROM settings");
while ($r = $res->fetch_assoc()) $allSettings[$r['setting_key']] = $r['setting_value'];

function sv($allSettings, $key, $default = '') {
    return htmlspecialchars($allSettings[$key] ?? $default);
}

$currentLogo = $allSettings['school_logo'] ?? '';
$logoUrl = ($currentLogo)
    ? BASE_URL . '/uploads/logo/' . rawurlencode($currentLogo)
    : '';

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">System Settings</div>
        <div class="page-subtitle">Configure logo, notifications, SMTP, and attendance rules</div>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType; ?>" data-auto-dismiss><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<div class="card">

    <!-- BRANDING -->
    <div class="settings-section">
        <div class="settings-section-title">Branding</div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">School Name</label>
                <input type="text" name="school_name" class="form-control" value="<?php echo sv($allSettings,'school_name','My School'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Attendance Cutoff Time</label>
                <input type="time" name="cutoff_time" class="form-control" value="<?php echo sv($allSettings,'cutoff_time','07:30'); ?>">
                <small class="text-muted text-sm">Students arriving after this time are marked Late</small>
            </div>
        </div>

        <!-- Logo Upload -->
        <div class="form-group">
            <label class="form-label">School Logo</label>
            <div class="logo-upload-wrap">
                <div class="logo-preview-box" id="logo-preview-box">
                    <?php if ($logoUrl): ?>
                    <img src="<?php echo $logoUrl; ?>" alt="Logo" id="logo-preview-img"
                         onerror="this.style.display='none';document.getElementById('logo-placeholder').style.display='flex'">
                    <span id="logo-placeholder" style="display:none;font-size:28px;color:var(--text3);">&#9632;</span>
                    <?php else: ?>
                    <img src="" alt="" id="logo-preview-img" style="display:none;">
                    <span id="logo-placeholder" style="font-size:28px;color:var(--text3);">&#9632;</span>
                    <?php endif; ?>
                </div>
                <div class="logo-upload-info">
                    <input type="file" name="school_logo" id="logo-file" accept="image/*"
                           class="form-control" style="margin-bottom:8px;">
                    <p>Accepted: JPG, PNG, GIF, WEBP, SVG &mdash; max 2MB</p>
                    <p>Logo appears in navbar, login page, and guard scanner.</p>
                    <?php if ($currentLogo): ?>
                    <label style="display:flex;align-items:center;gap:8px;margin-top:8px;cursor:pointer;font-family:var(--font-mono);font-size:0.75rem;color:var(--suspended);">
                        <input type="checkbox" name="remove_logo" value="1"> Remove current logo
                    </label>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-group" style="max-width:300px;">
            <label class="form-label">Duplicate Scan Window (minutes)</label>
            <input type="number" name="duplicate_scan_minutes" class="form-control" min="1" max="60"
                   value="<?php echo sv($allSettings,'duplicate_scan_minutes','5'); ?>">
            <small class="text-muted text-sm">Prevent re-scanning within this many minutes</small>
        </div>
    </div>

    <!-- NOTIFICATIONS -->
    <div class="settings-section">
        <div class="settings-section-title">Notification Toggles</div>
        <div class="form-row">
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-family:var(--font-mono);font-size:0.8rem;color:var(--text2);">
                    <input type="checkbox" name="notifications_enabled" value="1"
                           <?php echo ($allSettings['notifications_enabled'] ?? '1') ? 'checked' : ''; ?>>
                    Enable Parent Notifications
                </label>
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-family:var(--font-mono);font-size:0.8rem;color:var(--text2);">
                    <input type="checkbox" name="email_enabled" value="1"
                           <?php echo ($allSettings['email_enabled'] ?? '1') ? 'checked' : ''; ?>>
                    Enable Email Notifications
                </label>
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-family:var(--font-mono);font-size:0.8rem;color:var(--text2);">
                    <input type="checkbox" name="sms_enabled" value="1"
                           <?php echo ($allSettings['sms_enabled'] ?? '0') ? 'checked' : ''; ?>>
                    Enable SMS Notifications (Twilio)
                </label>
            </div>
        </div>
    </div>

    <!-- SMTP -->
    <div class="settings-section">
        <div class="settings-section-title">SMTP Email Configuration</div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">SMTP Host</label>
                <input type="text" name="smtp_host" class="form-control" placeholder="smtp.gmail.com"
                       value="<?php echo sv($allSettings,'smtp_host'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">SMTP Port</label>
                <input type="number" name="smtp_port" class="form-control" placeholder="587"
                       value="<?php echo sv($allSettings,'smtp_port','587'); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">SMTP Username</label>
                <input type="text" name="smtp_user" class="form-control" placeholder="your@gmail.com"
                       value="<?php echo sv($allSettings,'smtp_user'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">SMTP Password / App Password</label>
                <input type="password" name="smtp_pass" class="form-control"
                       value="<?php echo sv($allSettings,'smtp_pass'); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">From Email Address</label>
                <input type="email" name="smtp_from" class="form-control"
                       value="<?php echo sv($allSettings,'smtp_from'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">From Name</label>
                <input type="text" name="smtp_from_name" class="form-control"
                       value="<?php echo sv($allSettings,'smtp_from_name','RFID Attendance System'); ?>">
            </div>
        </div>
    </div>

    <!-- TWILIO -->
    <div class="settings-section">
        <div class="settings-section-title">Twilio SMS Configuration</div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Twilio Account SID</label>
                <input type="text" name="twilio_sid" class="form-control"
                       value="<?php echo sv($allSettings,'twilio_sid'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Twilio Auth Token</label>
                <input type="password" name="twilio_token" class="form-control"
                       value="<?php echo sv($allSettings,'twilio_token'); ?>">
            </div>
        </div>
        <div class="form-group" style="max-width:300px;">
            <label class="form-label">Twilio From Number</label>
            <input type="text" name="twilio_from" class="form-control" placeholder="+1234567890"
                   value="<?php echo sv($allSettings,'twilio_from'); ?>">
        </div>
    </div>

    <!-- TEST EMAIL -->
    <div class="settings-section">
        <div class="settings-section-title">Send Test Email</div>
        <p style="font-size:13px;color:var(--text3);margin:0 0 14px;">Save your SMTP settings first, then use this to verify emails are working.</p>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <input type="email" name="test_email_to" class="form-control" placeholder="parent@example.com"
                   style="max-width:300px;" value="<?php echo htmlspecialchars($_POST['test_email_to'] ?? ''); ?>">
            <button type="submit" name="test_email" value="1" class="btn" style="background:var(--accent2,#4a6fa5);color:#fff;white-space:nowrap;">
                📧 Send Test Email
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Save All Settings</button>
</div>
</form>

<script>
// Live logo preview
document.getElementById('logo-file').addEventListener('change', function() {
    var file = this.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function(e) {
        var img = document.getElementById('logo-preview-img');
        var placeholder = document.getElementById('logo-placeholder');
        img.src = e.target.result;
        img.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
    };
    reader.readAsDataURL(file);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
