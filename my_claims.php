<?php
require_once __DIR__ . '/auth.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_login();
$me = (int)$_SESSION['user_id'];
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

// Only the caller's own claims: claimed_by comes from the session.
$st = $conn->prepare("SELECT c.id, c.status, c.evidence_description, c.created_at, i.title
                      FROM claims c JOIN items i ON c.item_id = i.id
                      WHERE c.claimed_by = ? ORDER BY c.id DESC");
$st->bind_param("i", $me);
$st->execute();
$claims = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Claims</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<nav class="navbar navbar-dark bg-dark"><div class="container">
    <a class="navbar-brand" href="items.php">Lost &amp; Found</a>
    <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
</div></nav>
<div class="container mt-4">
<h3>My claims</h3>
<a href="items.php" class="btn btn-secondary btn-sm mb-3">Back to items</a>
<table class="table table-bordered table-striped bg-white">
    <thead class="table-dark"><tr><th>Item</th><th>My proof</th><th>Status</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($claims as $c): ?>
        <tr>
            <td><?= $e($c['title']) ?></td>
            <td><?= $e($c['evidence_description']) ?></td>
            <td><span class="badge <?= $c['status'] === 'approved' ? 'bg-success' : ($c['status'] === 'rejected' ? 'bg-danger' : 'bg-secondary') ?>"><?= $e($c['status']) ?></span></td>
            <td><?= $e($c['created_at']) ?></td>
            <td><a href="messages.php?claim_id=<?= (int)$c['id'] ?>" class="btn btn-outline-secondary btn-sm">Chat</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$claims): ?><tr><td colspan="5" class="text-center text-muted">No claims yet.</td></tr><?php endif; ?>
    </tbody>
</table>
</div></body></html>