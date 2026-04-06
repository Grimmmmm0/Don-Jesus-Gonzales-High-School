<?php
require_once __DIR__ . '/config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin($role = null) {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    if ($role !== null) {
        if (is_array($role)) {
            if (!in_array($_SESSION['role'], $role)) {
                header('Location: ' . BASE_URL . '/index.php?error=unauthorized');
                exit;
            }
        } else {
            if ($_SESSION['role'] !== $role) {
                header('Location: ' . BASE_URL . '/index.php?error=unauthorized');
                exit;
            }
        }
    }
}

function login($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) return false;

    $verified = false;

    // Try bcrypt verify first
    if (password_verify($password, $user['password'])) {
        $verified = true;
    }
    // Fallback: plain-text password (first-time setup), then auto-rehash
    elseif ($user['password'] === $password) {
        $verified = true;
    }

    if ($verified) {
        // If stored password is not a valid bcrypt hash, rehash it now
        $info = password_get_info($user['password']);
        if (empty($info['algo'])) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $upd = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->bind_param("si", $newHash, $user['id']);
            $upd->execute();
        }
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        return $user;
    }
    return false;
}

function logout() {
    session_destroy();
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

function getDashboardUrl($role) {
    switch ($role) {
        case 'admin':   return BASE_URL . '/admin/dashboard.php';
        case 'teacher': return BASE_URL . '/teacher/dashboard.php';
        case 'guard':   return BASE_URL . '/guard/scanner.php';
        default:        return BASE_URL . '/index.php';
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
