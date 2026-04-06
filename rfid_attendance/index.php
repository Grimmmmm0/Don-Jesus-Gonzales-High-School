<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl($_SESSION['role']));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $user = login($username, $password);
    if ($user) {
        header('Location: ' . getDashboardUrl($user['role']));
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}

$schoolName = getSetting('school_name') ?: 'Don Jesus Gonzales High School';
$schoolLogo = getSetting('school_logo') ?: 'school_logo.jpg';
$logoUrl    = $schoolLogo ? BASE_URL . '/uploads/logo/' . rawurlencode($schoolLogo) : '';
$urlError   = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($schoolName); ?> — Attendance System</title>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

:root {
  --bg:       #050c1a;
  --bg2:      #071224;
  --bg3:      #0a1930;
  --border:   #112240;
  --border2:  #1a3460;
  --text:     #cdd9f0;
  --text2:    #7a9cc4;
  --text3:    #3d5a80;
  --royal:    #1a3fc4;
  --royal2:   #1530a0;
  --gold:     #f0a500;
  --gold2:    #cc8800;
  --mono: 'IBM Plex Mono', monospace;
  --sans: 'IBM Plex Sans', sans-serif;
}

html,body{height:100%;font-family:var(--sans);background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased}

.page {
  display: grid;
  grid-template-columns: 1fr 480px;
  min-height: 100vh;
}

/* LEFT PANEL */
.left {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: flex-start;
  padding: 60px 72px;
  overflow: hidden;
  background: linear-gradient(145deg, #050c1a 0%, #071224 40%, #09183a 100%);
}
.l-grid {
  position: absolute; inset: 0;
  background-image:
    linear-gradient(rgba(26,63,196,0.10) 1px, transparent 1px),
    linear-gradient(90deg, rgba(26,63,196,0.10) 1px, transparent 1px);
  background-size: 52px 52px;
  pointer-events: none;
}
.left::before {
  content: ''; position: absolute; top: 0; left: 0;
  width: 2px; height: 40%;
  background: linear-gradient(to bottom, var(--royal), transparent);
}
.left::after {
  content: ''; position: absolute; top: 0; left: 0;
  width: 40%; height: 2px;
  background: linear-gradient(to right, var(--royal), transparent);
}
.l-orb-blue {
  position: absolute; width: 600px; height: 600px; border-radius: 50%;
  background: radial-gradient(circle, rgba(26,63,196,0.18) 0%, rgba(26,63,196,0.06) 40%, transparent 68%);
  top: -160px; right: -100px; pointer-events: none;
}
.l-orb-gold {
  position: absolute; width: 280px; height: 280px; border-radius: 50%;
  background: radial-gradient(circle, rgba(240,165,0,0.08) 0%, transparent 70%);
  bottom: -40px; left: 60px; pointer-events: none;
}
.l-badge {
  position: absolute; top: 36px; left: 72px;
  display: flex; align-items: center; gap: 9px; z-index: 2;
}
.l-badge-dot {
  width: 7px; height: 7px; border-radius: 50%;
  background: var(--gold); box-shadow: 0 0 10px rgba(240,165,0,0.9);
  animation: pulse-dot 2.2s ease-in-out infinite;
}
@keyframes pulse-dot {
  0%,100%{ opacity:1; transform:scale(1); }
  50%    { opacity:0.55; transform:scale(1.4); }
}
.l-badge-text { font-family:var(--mono); font-size:0.67rem; letter-spacing:0.15em; text-transform:uppercase; color:var(--text3); }
.l-watermark {
  position: absolute; top: 28px; right: 48px;
  width: 140px; height: 140px; opacity: 0.055;
  border-radius: 50%; overflow: hidden; pointer-events: none; z-index: 1;
}
.l-watermark img { width:100%; height:100%; object-fit:contain; filter:grayscale(1) brightness(2); }

/* Logo lockup in left panel */
.l-logo {
  display: flex; align-items: center; gap: 16px;
  margin-bottom: 28px; position: relative; z-index: 2;
}
.l-logo-img {
  width: 60px; height: 60px; border-radius: 50%; object-fit: cover; flex-shrink: 0;
  border: 2px solid rgba(26,63,196,0.4);
  box-shadow: 0 0 0 1px rgba(26,63,196,0.15), 0 4px 18px rgba(0,8,30,0.5);
}
.l-logo-name { font-size:0.86rem; font-weight:600; color:var(--text); line-height:1.3; }
.l-logo-tag { font-family:var(--mono); font-size:0.58rem; letter-spacing:0.14em; color:var(--text3); text-transform:uppercase; margin-top:2px; }

.l-eyebrow {
  font-family:var(--mono); font-size:0.67rem; letter-spacing:0.22em;
  text-transform:uppercase; color:var(--royal); margin-bottom:14px;
  display:flex; align-items:center; gap:12px; position:relative; z-index:2;
}
.l-eyebrow::before { content:''; display:inline-block; width:24px; height:1px; background:var(--royal); }

.l-title {
  font-size: clamp(2rem, 2.8vw, 2.9rem);
  font-weight: 700; line-height: 1.08; letter-spacing: -0.025em;
  margin-bottom: 18px; position: relative; z-index: 2;
}
.l-t1 { color:var(--text); display:block; }
.l-t2 { color:var(--gold); display:block; text-shadow:0 0 36px rgba(240,165,0,0.22); }

.l-desc {
  font-size:0.9rem; font-weight:300; color:var(--text3); line-height:1.75;
  max-width:380px; margin-bottom:32px; position:relative; z-index:2;
}

.l-pills { display:flex; flex-wrap:wrap; gap:8px; position:relative; z-index:2; }
.l-pill {
  display:flex; align-items:center; gap:7px; padding:6px 13px;
  background:rgba(26,63,196,0.07); border:1px solid rgba(26,63,196,0.2);
  border-radius:999px; font-family:var(--mono); font-size:0.64rem; letter-spacing:0.06em; color:var(--text2);
}
.l-pill-dot { width:5px; height:5px; border-radius:50%; background:var(--gold); flex-shrink:0; box-shadow:0 0 6px rgba(240,165,0,0.7); }

.l-footer {
  position:absolute; bottom:28px; left:72px;
  font-family:var(--mono); font-size:0.62rem; color:var(--text3); letter-spacing:0.08em; z-index:2;
}

/* RIGHT PANEL */
.right {
  position:relative; display:flex; align-items:center; justify-content:center;
  padding: 44px 52px; background:var(--bg2); border-left:1px solid var(--border);
}
.right::before {
  content:''; position:absolute; top:15%; left:-1px; width:1px; height:70%;
  background:linear-gradient(to bottom, transparent, var(--royal), transparent); opacity:0.6;
}
.right::after {
  content:''; position:absolute; bottom:0; right:0; width:30%; height:1px;
  background:linear-gradient(to left, var(--gold2), transparent); opacity:0.4;
}

.card { width:100%; max-width:348px; }

.card-logo { display:flex; justify-content:center; margin-bottom:18px; }
.logo-frame { position:relative; width:84px; height:84px; }
.logo-frame::before {
  content:''; position:absolute; inset:-5px; border-radius:50%;
  border:1.5px solid rgba(26,63,196,0.32);
}
.logo-frame::after {
  content:''; position:absolute; inset:-11px; border-radius:50%;
  border:1px solid rgba(240,165,0,0.16);
}
.logo-img {
  width:84px; height:84px; border-radius:50%; object-fit:cover; display:block;
  border:2px solid rgba(26,63,196,0.4);
  box-shadow: 0 0 0 1px rgba(26,63,196,0.15), 0 8px 28px rgba(0,8,30,0.6);
}
.logo-placeholder {
  width:84px; height:84px; border-radius:50%;
  background:rgba(26,63,196,0.12); border:2px solid rgba(26,63,196,0.3);
  display:flex; align-items:center; justify-content:center;
}

.card-head { text-align:center; margin-bottom:20px; }
.card-school {
  font-size:0.72rem; font-weight:500; color:var(--gold);
  font-family:var(--mono); text-transform:uppercase; letter-spacing:0.1em; margin-bottom:5px;
}
.card-title { font-size:1.2rem; font-weight:600; color:var(--text); letter-spacing:-0.01em; margin-bottom:4px; }
.card-sub { font-family:var(--mono); font-size:0.62rem; color:var(--text3); letter-spacing:0.12em; text-transform:uppercase; }

.alert {
  display:flex; align-items:flex-start; gap:10px; padding:10px 13px; border-radius:6px;
  font-size:0.82rem; line-height:1.45; margin-bottom:16px; border-left:2px solid;
}
.alert-error {
  background:rgba(224,68,90,0.07); border-color:#e0445a;
  border-right:1px solid rgba(224,68,90,0.12); border-top:1px solid rgba(224,68,90,0.12);
  border-bottom:1px solid rgba(224,68,90,0.12); color:#f08090;
}
.alert-warning {
  background:rgba(240,165,0,0.07); border-color:var(--gold);
  border-right:1px solid rgba(240,165,0,0.12); border-top:1px solid rgba(240,165,0,0.12);
  border-bottom:1px solid rgba(240,165,0,0.12); color:#f5c878;
}

.field { margin-bottom:12px; }
.field-label { display:block; font-family:var(--mono); font-size:0.63rem; text-transform:uppercase; letter-spacing:0.14em; color:var(--text3); margin-bottom:6px; }
.field-wrap { position:relative; }
.field-icon { position:absolute; left:13px; top:50%; transform:translateY(-50%); color:var(--text3); display:flex; pointer-events:none; }
.field-input {
  display:block; width:100%; padding:11px 13px 11px 40px;
  background:rgba(5,12,26,0.75); border:1px solid var(--border2); border-radius:6px;
  color:var(--text); font-family:var(--sans); font-size:0.9rem; outline:none;
  transition:border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.field-input::placeholder { color:var(--text3); }
.field-input:focus {
  border-color:var(--royal); background:rgba(5,12,26,0.92);
  box-shadow:0 0 0 3px rgba(26,63,196,0.14), inset 0 1px 2px rgba(0,0,0,0.3);
}

.forgot-row { display:flex; justify-content:flex-end; margin:-2px 0 16px; }
.forgot-link { font-size:0.74rem; color:var(--text3); text-decoration:none; letter-spacing:0.01em; transition:color 0.15s; }
.forgot-link:hover { color:var(--gold); }

.btn-signin {
  display:flex; align-items:center; justify-content:center; gap:8px;
  width:100%; padding:12px;
  background:linear-gradient(135deg, var(--royal) 0%, var(--royal2) 100%);
  border:none; border-radius:6px; color:#fff;
  font-family:var(--sans); font-size:0.91rem; font-weight:600; letter-spacing:0.03em;
  cursor:pointer; transition:opacity 0.18s, transform 0.12s;
  box-shadow:0 4px 22px rgba(26,63,196,0.38), inset 0 1px 0 rgba(255,255,255,0.1);
  margin-bottom:10px; position:relative; overflow:hidden;
}
.btn-signin::before {
  content:''; position:absolute; top:0; left:0; right:0; height:1px;
  background:linear-gradient(90deg, transparent, rgba(240,165,0,0.55), transparent);
}
.btn-signin:hover { opacity:0.88; }
.btn-signin:active { transform:scale(0.985); }

.btn-apply {
  display:block; width:100%; padding:11px; background:transparent;
  border:1px solid var(--border2); border-radius:6px; color:var(--text2);
  font-family:var(--sans); font-size:0.87rem; font-weight:500;
  text-align:center; text-decoration:none; cursor:pointer;
  transition:background 0.18s, border-color 0.18s, color 0.18s;
}
.btn-apply:hover { background:rgba(26,63,196,0.08); border-color:rgba(26,63,196,0.4); color:var(--text); }

.divider { display:flex; align-items:center; gap:12px; margin:12px 0; }
.div-line { flex:1; height:1px; background:var(--border); }
.div-text { font-family:var(--mono); font-size:0.6rem; color:var(--text3); letter-spacing:0.1em; text-transform:uppercase; }

.hint { margin-top:18px; padding:11px 14px; background:rgba(5,12,26,0.55); border:1px solid var(--border); border-radius:6px; text-align:center; }
.hint-label { font-family:var(--mono); font-size:0.58rem; letter-spacing:0.15em; text-transform:uppercase; color:var(--text3); margin-bottom:6px; }
.hint-creds { font-family:var(--mono); font-size:0.65rem; color:var(--text3); line-height:1.9; }
.hint-creds b { color:var(--text2); font-weight:500; }

@media (max-width: 920px) {
  .page { grid-template-columns:1fr; }
  .left { padding:40px 32px 44px; align-items:center; text-align:center; min-height:260px; }
  .left::before,.left::after { display:none; }
  .l-badge { left:50%; transform:translateX(-50%); top:24px; }
  .l-logo { justify-content:center; }
  .l-eyebrow { justify-content:center; }
  .l-desc { margin-left:auto; margin-right:auto; }
  .l-pills { justify-content:center; }
  .l-footer { left:50%; transform:translateX(-50%); white-space:nowrap; }
  .l-watermark { display:none; }
  .right { border-left:none; border-top:1px solid var(--border); padding:40px 24px 56px; }
  .right::before,.right::after { display:none; }
}
</style>
</head>
<body>
<div class="page">

  <!-- LEFT PANEL -->
  <div class="left">
    <div class="l-grid"></div>
    <div class="l-orb-blue"></div>
    <div class="l-orb-gold"></div>

    <?php if ($logoUrl): ?>
    <div class="l-watermark"><img src="<?php echo $logoUrl; ?>" alt=""></div>
    <?php endif; ?>

    <div class="l-badge">
      <div class="l-badge-dot"></div>
      <span class="l-badge-text">System Active</span>
    </div>

    <div style="position:relative;z-index:2;width:100%;">

      <?php if ($logoUrl): ?>
      <div class="l-logo">
        <img src="<?php echo $logoUrl; ?>" alt="School Logo" class="l-logo-img" onerror="this.style.display='none'">
        <div>
          <div class="l-logo-name">Don Jesus Gonzales<br>High School</div>
          <div class="l-logo-tag">Mexico, Pampanga</div>
        </div>
      </div>
      <?php endif; ?>

      <div class="l-eyebrow">RFID Attendance Monitoring</div>

      <h1 class="l-title">
        <span class="l-t1">Smart Attendance.</span>
        <span class="l-t2">Real-Time Insight.</span>
      </h1>

      <p class="l-desc">
        Official attendance platform for Don Jesus Gonzales High School — powered by RFID technology for real-time tracking and instant parent notifications.
      </p>

      <div class="l-pills">
        <div class="l-pill"><div class="l-pill-dot"></div>Real-time RFID Scanning</div>
        <div class="l-pill"><div class="l-pill-dot"></div>Instant Notifications</div>
        <div class="l-pill"><div class="l-pill-dot"></div>Attendance Reports</div>
        <div class="l-pill"><div class="l-pill-dot"></div>Multi-role Access</div>
      </div>
    </div>

    <div class="l-footer">&copy; <?php echo date('Y'); ?> Don Jesus Gonzales High School &mdash; Mexico, Pampanga</div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="right">
    <div class="card">

      <div class="card-logo">
        <div class="logo-frame">
          <?php if ($logoUrl): ?>
            <img src="<?php echo $logoUrl; ?>" alt="School Logo" class="logo-img"
                 onerror="this.outerHTML='<div class=\'logo-placeholder\'><svg width=\'36\' height=\'36\' viewBox=\'0 0 40 40\' fill=\'none\'><circle cx=\'20\' cy=\'16\' r=\'7\' fill=\'#1a3fc4\'/><path d=\'M6 38c0-7.7 6.3-14 14-14s14 6.3 14 14\' stroke=\'#1a3fc4\' stroke-width=\'2.5\' stroke-linecap=\'round\'/></svg></div>'">
          <?php else: ?>
            <div class="logo-placeholder">
              <svg width="36" height="36" viewBox="0 0 40 40" fill="none">
                <circle cx="20" cy="16" r="7" fill="#1a3fc4"/>
                <path d="M6 38c0-7.7 6.3-14 14-14s14 6.3 14 14" stroke="#1a3fc4" stroke-width="2.5" stroke-linecap="round"/>
              </svg>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card-head">
        <div class="card-school">Don Jesus Gonzales High School</div>
        <div class="card-title">Welcome back</div>
        <div class="card-sub">Sign in to your account</div>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-error">
        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" style="flex-shrink:0;margin-top:1px"><circle cx="7.5" cy="7.5" r="6.5" stroke="currentColor" stroke-width="1.4"/><path d="M7.5 4.5v3.5M7.5 10.5h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
        <?php echo htmlspecialchars($error); ?>
      </div>
      <?php endif; ?>
      <?php if ($urlError === 'unauthorized'): ?>
      <div class="alert alert-warning">
        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" style="flex-shrink:0;margin-top:1px"><path d="M7.5 2L13.5 12.5H1.5L7.5 2Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/><path d="M7.5 6v3M7.5 10.5h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
        You are not authorized to access that page.
      </div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="field">
          <label class="field-label" for="username">Username</label>
          <div class="field-wrap">
            <span class="field-icon">
              <svg width="15" height="15" viewBox="0 0 15 15" fill="none"><circle cx="7.5" cy="5" r="3" stroke="currentColor" stroke-width="1.3"/><path d="M1.5 13.5c0-3.3 2.7-6 6-6s6 2.7 6 6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
            </span>
            <input type="text" id="username" name="username" class="field-input"
                   placeholder="Enter your username" autocomplete="username"
                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                   required autofocus>
          </div>
        </div>

        <div class="field">
          <label class="field-label" for="password">Password</label>
          <div class="field-wrap">
            <span class="field-icon">
              <svg width="15" height="15" viewBox="0 0 15 15" fill="none"><rect x="2" y="6" width="11" height="8" rx="1.5" stroke="currentColor" stroke-width="1.3"/><path d="M5 6V4.5a2.5 2.5 0 015 0V6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
            </span>
            <input type="password" id="password" name="password" class="field-input"
                   placeholder="Enter your password" autocomplete="current-password" required>
          </div>
        </div>

        <div class="forgot-row">
          <a href="#" class="forgot-link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-signin">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none"><path d="M13 7.5H2M9 3.5l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          Sign In
        </button>
      </form>

      <div class="divider">
        <div class="div-line"></div>
        <div class="div-text">or</div>
        <div class="div-line"></div>
      </div>

      <a href="#" class="btn-apply">Apply online now</a>

      <div class="hint">
        <div class="hint-label">Default Credentials</div>
        <div class="hint-creds">
          <b>admin</b> / password &nbsp;&bull;&nbsp;
          <b>teacher1</b> / password &nbsp;&bull;&nbsp;
          <b>guard1</b> / password
        </div>
      </div>

    </div>
  </div>

</div>
<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
