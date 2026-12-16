<?php
require_once __DIR__ . '/auth.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_login();
$me = (int)$_SESSION['user_id'];
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$q = function (string $sql, string $types = '', array $p = []) use ($conn) {
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$p);
    $st->execute();
    return $st;
};

// load target item and prevent users from reporting their own post
$itemId = (int)($_GET['item_id'] ?? 0);
$item = $itemId > 0 ? $q("SELECT * FROM items WHERE id = ?", "i", [$itemId])->get_result()->fetch_assoc() : null;
if (!$item || $item['status'] === ITEM_STATUS_REMOVED) { http_response_code(404); die("404 - Not found."); }
if ((int)$item['posted_by'] === $me) { http_response_code(403); die("403 - You cannot report your own item."); }

$errors = []; $done = false; $reason = '';

// validate report reason, duplicate reports, and hourly rate limit on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $reason = trim($_POST['reason'] ?? '');
    if (mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
        $errors[] = "Please explain the problem (10 to 1000 characters).";
    }
    // allow only one pending report per user per item
    if ($q("SELECT id FROM reports WHERE reporter_id = ? AND reported_item_id = ? AND status = 'pending'",
           "ii", [$me, $itemId])->get_result()->fetch_assoc()) {
        $errors[] = "You already have a pending report for this item.";
    }
    // limit reports to 5 per hour per user
    $n = (int)$q("SELECT COUNT(*) AS n FROM reports WHERE reporter_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)",
                 "i", [$me])->get_result()->fetch_assoc()['n'];
    if ($n >= 5) { http_response_code(429); die("429 - Too many reports. Try again later."); }

    // save new pending report for admin review
    if (!$errors) {
        $q("INSERT INTO reports (reporter_id, reported_item_id, reason) VALUES (?, ?, ?)", "iis", [$me, $itemId, $reason]);
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Report Item</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<?php require __DIR__ . '/navbar.php'; ?>
<div class="container mt-4">
<div class="card shadow-sm"><div class="card-header bg-danger text-white"><h5 class="mb-0">Report: <?= $e($item['title']) ?></h5></div>
<div class="card-body">
<?php if ($done): ?>
    <div class="alert alert-success">Thank you. An admin will review your report.</div>
    <a href="items.php" class="btn btn-secondary">Back to items</a>
<?php else: ?>
    <?php foreach ($errors as $m): ?><div class="alert alert-danger py-2"><?= $e($m) ?></div><?php endforeach; ?>
    <form method="POST" action="report_submit.php?item_id=<?= $itemId ?>">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">What is wrong with this post?</label>
            <textarea name="reason" class="form-control" rows="4" maxlength="1000" required><?= $e($reason) ?></textarea></div>
        <button class="btn btn-danger">Submit report</button>
        <a href="items.php" class="btn btn-secondary">Cancel</a>
    </form>
<?php endif; ?>
</div></div>
</div></body></html>