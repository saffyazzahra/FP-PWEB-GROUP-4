<?php
require_once __DIR__ . '/auth.php';

// redirect users who are already signed in
if (is_logged_in()) {
    header('Location: items.php');
    exit;
}

$error = '';
$identifier = '';

// verify credentials and account status on login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } else {
        // look up account by either username or email
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, username, email, password_hash, role, status FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'ss', $identifier, $identifier);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid username/email or password.';
        } elseif ($user['status'] === USER_STATUS_BANNED) {
            $error = 'This account is banned and cannot access the platform.';
        } elseif ($user['status'] === USER_STATUS_SUSPENDED) {
            $error = 'This account is currently suspended. Please contact an administrator.';
        } else {
            // regenerate session ID after login to prevent session fixation
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['status'] = $user['status'];

            header('Location: items.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Campus Lost &amp; Found</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0 0 2rem 0; color: #1f2937; }
        .card { max-width: 400px; margin: 2rem auto; background: #fff; padding: 1.75rem; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
        h1 { margin-top: 0; font-size: 1.4rem; }
        .field { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 0.35rem; font-weight: 600; font-size: 0.9rem; }
        input[type="text"], input[type="password"] { width: 100%; box-sizing: border-box; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; }
        button { width: 100%; padding: 0.7rem; background: #2563eb; color: #fff; border: 0; border-radius: 6px; font-size: 0.95rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.9rem; }
        .footer-link { margin-top: 1rem; text-align: center; font-size: 0.9rem; }
        a { color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<div class="card">
    <h1>Sign In</h1>

    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <?= csrf_field() ?>

        <div class="field">
            <label for="identifier">Username or Email</label>
            <input type="text" id="identifier" name="identifier" maxlength="100" value="<?= htmlspecialchars($identifier) ?>" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">Log In</button>
    </form>

    <div class="footer-link">
        Don't have an account? <a href="register.php">Create one</a>
    </div>
</div>
</body>
</html>