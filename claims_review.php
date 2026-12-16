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

$flash = ''; $flashOk = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $claimId = (int)($_POST['claim_id'] ?? 0);
    $action  = $_POST['action'] ?? '';

    if ($claimId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
        $flash = "Invalid request.";
    } else {
        $ok = false;
        try {
            $conn->begin_transaction();

            // Lock the row so two reviews cannot decide the same claim at once.
            $c = $q("SELECT c.id, c.item_id, c.claimed_by, c.status, i.posted_by, i.status AS item_status
                     FROM claims c JOIN items i ON c.item_id = i.id
                     WHERE c.id = ? FOR UPDATE", "i", [$claimId])->get_result()->fetch_assoc();

            if (!$c || (!is_admin() && (int)$c['posted_by'] !== $me)) {
                $flash = "Claim not found.";                  // missing OR not yours: same answer (IDOR)
            } elseif ((int)$c['claimed_by'] === $me) {
                $flash = "You cannot review your own claim."; // self-approval blocked
            } elseif ($c['status'] !== CLAIM_STATUS_PENDING) {
                $flash = "This claim was already reviewed.";
            } elseif ($action === 'approve' && $c['item_status'] !== ITEM_STATUS_OPEN) {
                $flash = "The item is no longer open.";
            } else {
                $new = $action === 'approve' ? CLAIM_STATUS_APPROVED : CLAIM_STATUS_REJECTED;
                $q("UPDATE claims SET status = ?, reviewed_at = NOW() WHERE id = ? AND status = 'pending'",
                   "si", [$new, $claimId]);
                if ($action === 'approve') {
                    $q("UPDATE claims SET status = 'rejected', reviewed_at = NOW()
                        WHERE item_id = ? AND id <> ? AND status = 'pending'", "ii", [$c['item_id'], $claimId]);
                    $q("UPDATE items SET status = 'claimed' WHERE id = ?", "i", [$c['item_id']]);
                }
                $flash = "Claim " . $new . ".";
                $ok = true;
            }
            $ok ? $conn->commit() : $conn->rollback();
        } catch (Throwable $ex) {
            try { $conn->rollback(); } catch (Throwable $ignored) {}
            error_log($ex->getMessage());
            $flash = "Server error.";
            $ok = false;
        }
        $flashOk = $ok;
    }
}

// Admin sees all pending claims; everyone else only claims on items they posted.
$sql = "SELECT c.id, c.evidence_description, c.evidence_photo, c.claimed_by,
               i.title, i.type, u.username AS claimant, o.username AS owner
        FROM claims c
        JOIN items i ON c.item_id = i.id
        JOIN users u ON c.claimed_by = u.id
        JOIN users o ON i.posted_by = o.id
        WHERE c.status = 'pending' AND i.status = 'open'";
$list = is_admin()
    ? $q($sql . " ORDER BY c.id")->get_result()->fetch_all(MYSQLI_ASSOC)
    : $q($sql . " AND i.posted_by = ? ORDER BY c.id", "i", [$me])->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Review Claims</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<nav class="navbar navbar-dark bg-dark"><div class="container">
    <a class="navbar-brand" href="items.php">Lost &amp; Found</a>
    <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
</div></nav>
<div class="container mt-4">
<h3>Pending claims</h3>
<a href="items.php" class="btn btn-secondary btn-sm mb-3">Back to items</a>
<?php if ($flash): ?><div class="alert <?= $flashOk ? 'alert-success' : 'alert-danger' ?>"><?= $e($flash) ?></div><?php endif; ?>

<table class="table table-bordered align-middle bg-white">
    <thead class="table-dark"><tr><th>Item</th><th>Claimant</th><th>Proof</th><th>Evidence</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
        <tr>
            <td><?= $e($r['title']) ?> <span class="badge bg-secondary"><?= $e($r['type']) ?></span><br>
                <small class="text-muted">posted by <?= $e($r['owner']) ?></small></td>
            <td><?= $e($r['claimant']) ?></td>
            <td><?= $e($r['evidence_description']) ?></td>
            <td><?php if ($r['evidence_photo']): ?>
                <a href="uploads/<?= $e($r['evidence_photo']) ?>" target="_blank" rel="noopener">
                    <img src="uploads/<?= $e($r['evidence_photo']) ?>" style="height:60px" alt="evidence"></a>
                <?php endif; ?></td>
            <td>
                <a href="messages.php?claim_id=<?= (int)$r['id'] ?>" class="btn btn-outline-secondary btn-sm mb-1">Chat</a>
                <?php if ((int)$r['claimed_by'] === $me): ?>
                    <span class="text-muted small">Your own claim</span>
                <?php else: ?>
                    <form method="POST" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="claim_id" value="<?= (int)$r['id'] ?>">
                        <button name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                        <button name="action" value="reject" class="btn btn-danger btn-sm">Reject</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="5" class="text-center text-muted">No pending claims.</td></tr><?php endif; ?>
    </tbody>
</table>
</div></body></html>