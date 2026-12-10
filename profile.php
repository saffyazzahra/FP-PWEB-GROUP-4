<?php
require_once __DIR__ . '/auth.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($username === '' || strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Username must be between 3 and 50 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $error = 'Please enter a valid email address.';
        } else {
            $dupStmt = mysqli_prepare(
                $conn,
                'SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1'
            );
            mysqli_stmt_bind_param($dupStmt, 'ssi', $username, $email, $userId);
            mysqli_stmt_execute($dupStmt);
            $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($dupStmt));
            mysqli_stmt_close($dupStmt);

            if ($dup) {
                $error = 'That username or email is already taken by another account.';
            } else {
                $updStmt = mysqli_prepare($conn, 'UPDATE users SET username = ?, email = ? WHERE id = ?');
                mysqli_stmt_bind_param($updStmt, 'ssi', $username, $email, $userId);
                if (mysqli_stmt_execute($updStmt)) {
                    $_SESSION['username'] = $username;
                    $success = 'Profile details updated.';
                } else {
                    $error = 'Could not update profile details.';
                }
                mysqli_stmt_close($updStmt);
            }
        }
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $error = 'All password fields are required.';
        } elseif (strlen($newPassword) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New password and confirmation do not match.';
        } else {
            $pwStmt = mysqli_prepare($conn, 'SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            mysqli_stmt_bind_param($pwStmt, 'i', $userId);
            mysqli_stmt_execute($pwStmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($pwStmt));
            mysqli_stmt_close($pwStmt);

            if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
                $error = 'Current password is incorrect.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updPwStmt = mysqli_prepare($conn, 'UPDATE users SET password_hash = ? WHERE id = ?');
                mysqli_stmt_bind_param($updPwStmt, 'si', $newHash, $userId);
                if (mysqli_stmt_execute($updPwStmt)) {
                    $success = 'Password updated successfully.';
                } else {
                    $error = 'Failed to update password.';
                }
                mysqli_stmt_close($updPwStmt);
            }
        }
    }
}

$userStmt = mysqli_prepare($conn, 'SELECT id, username, email, role, status, created_at FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($userStmt, 'i', $userId);
mysqli_stmt_execute($userStmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($userStmt));
mysqli_stmt_close($userStmt);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Fetch user's posted items summary
$itemsStmt = mysqli_prepare(
    $conn,
    'SELECT id, type, title, status, created_at FROM items WHERE posted_by = ? ORDER BY created_at DESC LIMIT 10'
);
mysqli_stmt_bind_param($itemsStmt, 'i', $userId);
mysqli_stmt_execute($itemsStmt);
$myItems = mysqli_fetch_all(mysqli_stmt_get_result($itemsStmt), MYSQLI_ASSOC);
mysqli_stmt_close($itemsStmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — Campus Lost &amp; Found</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f9; margin: 0; padding: 24px; color: #1f2937; }
        .container { max-width: 780px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px; }
        .card { background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .topbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .nav a { margin-left: 14px; text-decoration: none; color: #2563eb; font-weight: 500; }
        .meta { display: flex; gap: 16px; flex-wrap: wrap; font-size: 14px; color: #4b5563; margin-top: 8px; }
        .alert { padding: 12px 14px; border-radius: 6px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 6px; }
        input { width: 100%; box-sizing: border-box; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        button { padding: 10px 16px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; margin-top: 8px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e5e7eb; }
        th { background: #f9fafb; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="topbar">
            <h2 style="margin:0;">My Profile</h2>
            <div class="nav">
                <a href="items.php">Items</a>
                <?php if (is_admin()): ?>
                    <a href="manage_users.php">Users</a>
                    <a href="manage_categories.php">Categories</a>
                    <a href="manage_reports.php">Reports</a>
                <?php endif; ?>
                <a href="logout.php">Log Out</a>
            </div>
        </div>
        <div class="meta">
            <span><strong>Role:</strong> <?= htmlspecialchars($user['role']) ?></span>
            <span><strong>Status:</strong> <?= htmlspecialchars($user['status']) ?></span>
            <span><strong>Member since:</strong> <?= htmlspecialchars($user['created_at']) ?></span>
        </div>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <h3 style="margin-top:0;">Account Details</h3>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required maxlength="50" value="<?= htmlspecialchars($user['username']) ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required maxlength="100" value="<?= htmlspecialchars($user['email']) ?>">
            </div>
            <button type="submit">Save Details</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Change Password</h3>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">New Password (min 8 characters)</label>
                <input type="password" id="new_password" name="new_password" required minlength="8">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
            </div>
            <button type="submit">Update Password</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">My Recent Items</h3>
        <?php if (empty($myItems)): ?>
            <p style="color:#6b7280; font-size:14px; margin:0;">You haven't posted any lost or found items yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Posted</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($myItems as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars(strtoupper($item['type'])) ?></td>
                        <td><?= htmlspecialchars($item['title']) ?></td>
                        <td><?= htmlspecialchars($item['status']) ?></td>
                        <td><?= htmlspecialchars($item['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>