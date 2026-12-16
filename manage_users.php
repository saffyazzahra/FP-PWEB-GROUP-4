<?php
require_once __DIR__ . '/auth.php';
// require authenticated admin access before managing user statuses
require_login();
require_admin();

$allowedStatuses = [
    USER_STATUS_ACTIVE,
    USER_STATUS_SUSPENDED,
    USER_STATUS_BANNED,
];

$success = '';
$error = '';

// update target user's status while preventing admins from suspending/banning themselves
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $targetUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';

    if (!$targetUserId || $targetUserId <= 0) {
        $error = 'Invalid user selected.';
    } elseif (!in_array($newStatus, $allowedStatuses, true)) {
        $error = 'Invalid user status value.';
    } elseif ($targetUserId === (int) ($_SESSION['user_id'] ?? 0) && $newStatus !== USER_STATUS_ACTIVE) {
        $error = 'You cannot suspend or ban your own currently active admin account.';
    } else {
        $update = mysqli_prepare($conn, 'UPDATE users SET status = ? WHERE id = ?');
        mysqli_stmt_bind_param($update, 'si', $newStatus, $targetUserId);

        if (mysqli_stmt_execute($update)) {
            $success = 'User status updated successfully.';
        } else {
            $error = 'Failed to update user status.';
        }
        mysqli_stmt_close($update);
    }
}

// load all registered users for the admin table
$users = [];
$query = mysqli_query($conn, 'SELECT id, username, email, role, status, created_at FROM users ORDER BY id ASC');
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $users[] = $row;
    }
    mysqli_free_result($query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0 0 2rem 0; color: #1f2937; }
        .container { max-width: 980px; margin: 2rem auto; background: #fff; padding: 1.75rem; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem; }
        h1 { margin: 0; font-size: 1.4rem; }
        .nav-links a { margin-left: 1rem; color: #2563eb; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-top: 0.75rem; }
        th, td { padding: 0.7rem 0.75rem; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 0.9rem; }
        th { background: #f8fafc; font-weight: 700; }
        select { padding: 0.35rem 0.5rem; border: 1px solid #cbd5e1; border-radius: 5px; }
        button { padding: 0.4rem 0.75rem; background: #2563eb; color: #fff; border: 0; border-radius: 5px; font-size: 0.85rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .inline-form { display: flex; gap: 0.5rem; align-items: center; margin: 0; }
        .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<div class="container">
    <div class="top-bar">
        <h1>Manage Users</h1>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert-ok"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Joined</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int) $u['id'] ?></td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
                <td><?= htmlspecialchars($u['created_at']) ?></td>
                <td>
                    <form class="inline-form" method="POST" action="manage_users.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <select name="status">
                            <?php foreach ($allowedStatuses as $st): ?>
                                <option value="<?= htmlspecialchars($st) ?>" <?= $u['status'] === $st ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>