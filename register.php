<?php
require_once __DIR__ . '/auth.php';

// redirect users who are already signed in
if (is_logged_in()) {
    header('Location: items.php');
    exit;
}

$errors = [];
$username = '';
$email = '';

// validate registration input and create a new user account
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($username === '' || strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username must be 3–50 characters using letters, numbers, or underscores.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Please enter a valid email address (max 100 characters).';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // check whether email or username is already registered
    if (empty($errors)) {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, username, email, status FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?) LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'ss', $email, $username);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($existing) {
            if (strtolower($existing['email']) === strtolower($email)) {
                $errors[] = 'This email address is already registered and cannot be used to create a new account.';
            }
            if (strtolower($existing['username']) === strtolower($username)) {
                $errors[] = 'That username is already taken.';
            }
        }
    }

    // hash password and insert new active user account
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $defaultRole = ROLE_USER;
        $defaultStatus = USER_STATUS_ACTIVE;

        $insert = mysqli_prepare(
            $conn,
            'INSERT INTO users (username, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($insert, 'sssss', $username, $email, $passwordHash, $defaultRole, $defaultStatus);

        if (mysqli_stmt_execute($insert)) {
            $newUserId = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($insert);

            // sign the new user in right after registration
            session_regenerate_id(true);
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $defaultRole;
            $_SESSION['status'] = $defaultStatus;

            header('Location: items.php');
            exit;
        } else {
            $errors[] = 'Could not create account right now. Please try again.';
            mysqli_stmt_close($insert);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Campus Lost &amp; Found</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0 0 2rem 0; color: #1f2937; }
        .card { max-width: 420px; margin: 2rem auto; background: #fff; padding: 1.75rem; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
        h1 { margin-top: 0; font-size: 1.4rem; }
        .field { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 0.35rem; font-weight: 600; font-size: 0.9rem; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; box-sizing: border-box; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; }
        button { width: 100%; padding: 0.7rem; background: #2563eb; color: #fff; border: 0; border-radius: 6px; font-size: 0.95rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.9rem; }
        .alert-error ul { margin: 0; padding-left: 1.2rem; }
        .footer-link { margin-top: 1rem; text-align: center; font-size: 0.9rem; }
        a { color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<div class="card">
    <h1>Create Account</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <?= csrf_field() ?>

        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="50" value="<?= htmlspecialchars($username) ?>" required>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= htmlspecialchars($email) ?>" required>
        </div>

        <div class="field">
            <label for="password">Password (min. 8 characters)</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="field">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <button type="submit">Register &amp; Sign In</button>
    </form>

    <div class="footer-link">
        Already have an account? <a href="login.php">Log in</a>
    </div>
</div>
</body>
</html>