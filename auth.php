<?php
// auth.php — include on the FIRST line of every page that needs login/role/CSRF checks.
// Does NOT force-redirect on include (so public pages can include it too) —
// call require_login() / require_admin() explicitly on pages that need the gate.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/config.php';
include_once __DIR__ . '/constants.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN;
}

function require_admin() {
    if (!is_admin()) {
        http_response_code(403);
        die("403 - Access denied. Admins only.");
    }
}

// --- CSRF protection ---
// Put <?= csrf_field() ?> inside every form that uses method="POST".
// Call verify_csrf() at the top of the script that handles that POST.

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die("403 - Invalid CSRF token.");
    }
}
?>
