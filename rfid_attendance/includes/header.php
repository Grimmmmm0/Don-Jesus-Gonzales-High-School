<?php
require_once __DIR__ . '/auth.php';
$schoolName = getSetting('school_name') ?: 'RFID Attendance System';
$schoolLogo = getSetting('school_logo') ?: '';
$logoUrl    = $schoolLogo ? BASE_URL . '/uploads/logo/' . rawurlencode($schoolLogo) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? $schoolName; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=IBM+Plex+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="role-<?php echo $_SESSION['role'] ?? 'guest'; ?>">
<nav class="navbar">
    <div class="nav-brand">
        <?php if ($logoUrl): ?>
        <img src="<?php echo $logoUrl; ?>" alt="Logo" class="nav-logo-img"
             onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
        <span class="nav-logo" style="display:none;">&#9632;</span>
        <?php else: ?>
        <span class="nav-logo">&#9632;</span>
        <?php endif; ?>
        <span class="nav-title"><?php echo htmlspecialchars($schoolName); ?></span>
        <span class="nav-badge"><?php echo strtoupper($_SESSION['role'] ?? ''); ?></span>
    </div>
    <div class="nav-user">
        <span class="nav-username"><?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?></span>
        <a href="<?php echo BASE_URL; ?>/includes/logout.php" class="btn btn-logout">Logout</a>
    </div>
</nav>
<div class="layout">
    <?php if (($_SESSION['role'] ?? '') !== 'guard'): ?>
    <aside class="sidebar">
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <ul class="sidebar-nav">
            <li><a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : ''; ?>">&#9632; Dashboard</a></li>
            <li><a href="<?php echo BASE_URL; ?>/admin/students.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'students.php') ? 'active' : ''; ?>">&#9632; Students</a></li>
            <li><a href="<?php echo BASE_URL; ?>/admin/sections.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'sections.php') ? 'active' : ''; ?>">&#9632; Sections</a></li>
            <li><a href="<?php echo BASE_URL; ?>/admin/users.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'users.php') ? 'active' : ''; ?>">&#9632; Users</a></li>
            <li><a href="<?php echo BASE_URL; ?>/admin/attendance.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'attendance.php') ? 'active' : ''; ?>">&#9632; Attendance Logs</a></li>
            <li><a href="<?php echo BASE_URL; ?>/admin/settings.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'settings.php') ? 'active' : ''; ?>">&#9632; Settings</a></li>
        </ul>
        <?php elseif ($_SESSION['role'] === 'teacher'): ?>
        <ul class="sidebar-nav">
            <li><a href="<?php echo BASE_URL; ?>/teacher/dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : ''; ?>">&#9632; Dashboard</a></li>
            <li><a href="<?php echo BASE_URL; ?>/teacher/students.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'students.php') ? 'active' : ''; ?>">&#9632; My Students</a></li>
            <li><a href="<?php echo BASE_URL; ?>/teacher/attendance.php" class="<?php echo (basename($_SERVER['PHP_SELF']) === 'attendance.php') ? 'active' : ''; ?>">&#9632; Attendance</a></li>
        </ul>
        <?php endif; ?>
    </aside>
    <?php endif; ?>
    <main class="main-content">
