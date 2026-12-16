<?php
require_once __DIR__ . '/auth.php';
// require admin privileges to review and moderate abuse reports
require_admin();

$allowedStatuses = ['pending', 'reviewed', 'dismissed', 'action_taken'];
$allowedModActions = ['none', 'remove_item', 'suspend_user', 'ban_user'];

$success = '';
$error = '';

// update report status and execute optional moderation action inside a transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $reportId = (int) ($_POST['report_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    $modAction = $_POST['mod_action'] ?? 'none';
    $adminId = (int) $_SESSION['user_id'];

    if ($reportId <= 0 || !in_array($newStatus, $allowedStatuses, true) || !in_array($modAction, $allowedModActions, true)) {
        $error = 'Invalid report update request.';
    } else {
        $fetchStmt = mysqli_prepare($conn, 'SELECT reported_item_id, reported_user_id FROM reports WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($fetchStmt, 'i', $reportId);
        mysqli_stmt_execute($fetchStmt);
        $report = mysqli_fetch_assoc(mysqli_stmt_get_result($fetchStmt));
        mysqli_stmt_close($fetchStmt);

        if (!$report) {
            $error = 'Report not found.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                // execute selected moderation action on the reported item or user
                if ($modAction === 'remove_item') {
                    if (empty($report['reported_item_id'])) {
                        throw new RuntimeException('No item is attached to this report.');
                    }
                    $itemId = (int) $report['reported_item_id'];
                    $itemStmt = mysqli_prepare($conn, "UPDATE items SET status = 'removed' WHERE id = ?");
                    mysqli_stmt_bind_param($itemStmt, 'i', $itemId);
                    mysqli_stmt_execute($itemStmt);
                    mysqli_stmt_close($itemStmt);
                } elseif ($modAction === 'suspend_user' || $modAction === 'ban_user') {
                    if (empty($report['reported_user_id'])) {
                        throw new RuntimeException('No user is attached to this report.');
                    }
                    $targetUserId = (int) $report['reported_user_id'];
                    if ($targetUserId === $adminId) {
                        throw new RuntimeException('You cannot suspend or ban your own admin account.');
                    }
                    $targetStatus = ($modAction === 'ban_user') ? 'banned' : 'suspended';
                    $userStmt = mysqli_prepare($conn, 'UPDATE users SET status = ? WHERE id = ?');
                    mysqli_stmt_bind_param($userStmt, 'si', $targetStatus, $targetUserId);
                    mysqli_stmt_execute($userStmt);
                    mysqli_stmt_close($userStmt);
                }

                // promote pending status to action_taken when a moderation penalty was applied
                if ($modAction !== 'none' && $newStatus === 'pending') {
                    $newStatus = 'action_taken';
                }

                // record review status, reviewer ID, and timestamp
                $updStmt = mysqli_prepare(
                    $conn,
                    'UPDATE reports SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?'
                );
                mysqli_stmt_bind_param($updStmt, 'sii', $newStatus, $adminId, $reportId);
                mysqli_stmt_execute($updStmt);
                mysqli_stmt_close($updStmt);

                mysqli_commit($conn);
                $success = "Report #{$reportId} updated ({$newStatus}).";
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $error = $e->getMessage();
            }
        }
    }
}

// fetch filtered reports with reporter, target item/user, and reviewer details
$filterStatus = $_GET['status'] ?? 'all';
$sql = "
    SELECT
        r.id,
        r.reason,
        r.status,
        r.created_at,
        r.reviewed_at,
        r.reported_item_id,
        r.reported_user_id,
        rep.username AS reporter_username,
        ru.username AS reported_username,
        ru.status AS reported_user_status,
        i.title AS reported_item_title,
        i.status AS reported_item_status,
        rev.username AS reviewer_username
    FROM reports r
    JOIN users rep ON rep.id = r.reporter_id
    LEFT JOIN users ru ON ru.id = r.reported_user_id
    LEFT JOIN items i ON i.id = r.reported_item_id
    LEFT JOIN users rev ON rev.id = r.reviewed_by
";

if (in_array($filterStatus, $allowedStatuses, true)) {
    $sql .= " WHERE r.status = ? ORDER BY r.created_at DESC";
    $listStmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($listStmt, 's', $filterStatus);
} else {
    $filterStatus = 'all';
    $sql .= " ORDER BY FIELD(r.status, 'pending', 'reviewed', 'action_taken', 'dismissed'), r.created_at DESC";
    $listStmt = mysqli_prepare($conn, $sql);
}

mysqli_stmt_execute($listStmt);
$reports = mysqli_fetch_all(mysqli_stmt_get_result($listStmt), MYSQLI_ASSOC);
mysqli_stmt_close($listStmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reports — Campus Lost &amp; Found</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f9; margin: 0; padding: 0 0 24px 0; color: #1f2937; }
        .container { max-width: 1120px; margin: 24px auto; background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .topbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
        .nav a { margin-left: 14px; text-decoration: none; color: #2563eb; font-weight: 500; }
        .filters { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
        .filters a { padding: 6px 12px; border-radius: 6px; text-decoration: none; background: #eef2ff; color: #374151; font-size: 14px; }
        .filters a.active { background: #2563eb; color: #fff; }
        .alert { padding: 12px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        th { background: #f9fafb; font-weight: 600; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-reviewed { background: #dbeafe; color: #1e40af; }
        .badge-dismissed { background: #e5e7eb; color: #374151; }
        .badge-action_taken { background: #fee2e2; color: #991b1b; }
        select, button { padding: 6px 8px; border-radius: 6px; border: 1px solid #d1d5db; font-size: 13px; }
        button { background: #2563eb; color: #fff; border: none; cursor: pointer; font-weight: 500; }
        button:hover { background: #1d4ed8; }
        .action-form { display: flex; flex-direction: column; gap: 6px; min-width: 170px; }
        .muted { color: #6b7280; font-size: 12px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<div class="container">
    <div class="topbar">
        <h2 style="margin:0;">Manage Reports</h2>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="filters">
        <?php foreach (array_merge(['all'], $allowedStatuses) as $st): ?>
            <a href="manage_reports.php?status=<?= urlencode($st) ?>" class="<?= $filterStatus === $st ? 'active' : '' ?>">
                <?= htmlspecialchars(ucwords(str_replace('_', ' ', $st))) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($reports)): ?>
        <p class="muted">No reports found for this filter.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Reporter</th>
                    <th>Target</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Reviewed By</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $r): ?>
                <tr>
                    <td>#<?= (int) $r['id'] ?><br><span class="muted"><?= htmlspecialchars($r['created_at']) ?></span></td>
                    <td><?= htmlspecialchars($r['reporter_username']) ?></td>
                    <td>
                        <?php if (!empty($r['reported_item_id'])): ?>
                            <div><strong>Item #<?= (int) $r['reported_item_id'] ?>:</strong> <?= htmlspecialchars($r['reported_item_title'] ?? '[Deleted]') ?>
                                <?php if (!empty($r['reported_item_status'])): ?>
                                    <span class="muted">(<?= htmlspecialchars($r['reported_item_status']) ?>)</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($r['reported_user_id'])): ?>
                            <div><strong>User:</strong> <?= htmlspecialchars($r['reported_username'] ?? '[Deleted]') ?>
                                <?php if (!empty($r['reported_user_status'])): ?>
                                    <span class="muted">(<?= htmlspecialchars($r['reported_user_status']) ?>)</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?= nl2br(htmlspecialchars($r['reason'])) ?></td>
                    <td><span class="badge badge-<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                    <td>
                        <?php if (!empty($r['reviewer_username'])): ?>
                            <?= htmlspecialchars($r['reviewer_username']) ?><br>
                            <span class="muted"><?= htmlspecialchars($r['reviewed_at'] ?? '') ?></span>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" class="action-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">
                            <select name="status">
                                <?php foreach ($allowedStatuses as $st): ?>
                                    <option value="<?= htmlspecialchars($st) ?>" <?= $r['status'] === $st ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="mod_action">
                                <option value="none">No extra action</option>
                                <?php if (!empty($r['reported_item_id'])): ?>
                                    <option value="remove_item">Remove reported item</option>
                                <?php endif; ?>
                                <?php if (!empty($r['reported_user_id'])): ?>
                                    <option value="suspend_user">Suspend reported user</option>
                                    <option value="ban_user">Ban reported user</option>
                                <?php endif; ?>
                            </select>
                            <button type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>