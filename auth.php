<?php
// start session and load database connection and constants
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/constants.php';

// clear session data and expire the session cookie
function clear_auth_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

// check whether a logged-in active user exists in the current session
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && ($_SESSION['status'] ?? USER_STATUS_ACTIVE) === USER_STATUS_ACTIVE;
}

// enforce login and refresh role/status from the database on each protected request
function require_login(): void {
    global $conn;

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $userId = (int) $_SESSION['user_id'];
    if ($conn instanceof mysqli) {
        $stmt = mysqli_prepare($conn, 'SELECT status, role FROM users WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$row || $row['status'] === USER_STATUS_BANNED || $row['status'] === USER_STATUS_SUSPENDED) {
                clear_auth_session();
                header('Location: login.php');
                exit;
            }

            $_SESSION['status'] = $row['status'];
            $_SESSION['role'] = $row['role'];
        }
    }
}

// check if the current logged-in user has admin privileges
function is_admin(): bool {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN;
}

// block non-admin users from accessing admin-only pages
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('403 - Access denied. Admins only.');
    }
}

// create or reuse the per-session CSRF token
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// render hidden CSRF input field for HTML forms
function csrf_field(): string {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

// verify posted CSRF token against the session token
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($expected === '' || !hash_equals($expected, $token)) {
        http_response_code(403);
        die('403 - Invalid CSRF token.');
    }
}