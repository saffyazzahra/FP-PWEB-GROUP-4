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

$claimId = (int)($_GET['claim_id'] ?? 0);
$claim = $claimId > 0 ? $q(
    "SELECT c.id, c.claimed_by, c.status, i.title, i.posted_by,
            u.username AS claimant, o.username AS owner
     FROM claims c
     JOIN items i ON c.item_id = i.id
     JOIN users u ON c.claimed_by = u.id
     JOIN users o ON i.posted_by = o.id
     WHERE c.id = ?", "i", [$claimId])->get_result()->fetch_assoc() : null;

// IDOR: only the claimant and the item's poster may open this thread.
if (!$claim || ((int)$claim['claimed_by'] !== $me && (int)$claim['posted_by'] !== $me)) {
    http_response_code(404); die("404 - Not found.");
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $text = trim($_POST['message_text'] ?? '');
    if ($text === '' || mb_strlen($text) > 1000) $errors[] = "Message must be 1 to 1000 characters.";

    // Rate limit: max 10 messages per minute per user.
    $n = (int)$q("SELECT COUNT(*) AS n FROM messages WHERE sender_id = ? AND sent_at > (NOW() - INTERVAL 1 MINUTE)",
                 "i", [$me])->get_result()->fetch_assoc()['n'];
    if ($n >= 10) { http_response_code(429); die("429 - Too many messages. Slow down."); }

    if (!$errors) {
        // sender_id from the session; claim_id already authorized above.
        $q("INSERT INTO messages (claim_id, sender_id, message_text) VALUES (?, ?, ?)", "iis", [$claimId, $me, $text]);
        header("Location: messages.php?claim_id=" . $claimId);   // avoid resubmit on refresh
        exit;
    }
}

// Mark the other person's messages as read.
$q("UPDATE messages SET read_at = NOW() WHERE claim_id = ? AND sender_id <> ? AND read_at IS NULL", "ii", [$claimId, $me]);

$msgs = $q("SELECT m.sender_id, m.message_text, m.sent_at, u.username
            FROM messages m JOIN users u ON m.sender_id = u.id
            WHERE m.claim_id = ? ORDER BY m.id", "i", [$claimId])->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Messages</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<nav class="navbar navbar-dark bg-dark"><div class="container">
    <a class="navbar-brand" href="items.php">Lost &amp; Found</a>
    <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
</div></nav>
<div class="container mt-4">
<h3>Chat: <?= $e($claim['title']) ?></h3>
<p class="text-muted small">Between <?= $e($claim['owner']) ?> (poster) and <?= $e($claim['claimant']) ?> (claimant)</p>
<a href="my_claims.php" class="btn btn-secondary btn-sm mb-3">Back</a>
<?php foreach ($errors as $m): ?><div class="alert alert-danger py-2"><?= $e($m) ?></div><?php endforeach; ?>

<div class="card mb-3"><div class="card-body" style="max-height:400px;overflow:auto">
<?php foreach ($msgs as $m): $mine = (int)$m['sender_id'] === $me; ?>
    <div class="mb-2 <?= $mine ? 'text-end' : '' ?>">
        <span class="badge <?= $mine ? 'bg-primary' : 'bg-secondary' ?>"><?= $e($m['username']) ?></span>
        <small class="text-muted"><?= $e($m['sent_at']) ?></small>
        <div><?= nl2br($e($m['message_text'])) ?></div>
    </div>
<?php endforeach; ?>
<?php if (!$msgs): ?><p class="text-muted mb-0">No messages yet.</p><?php endif; ?>
</div></div>

<form method="POST" action="messages.php?claim_id=<?= $claimId ?>">
    <?= csrf_field() ?>
    <div class="input-group">
        <textarea name="message_text" class="form-control" rows="2" maxlength="1000" required></textarea>
        <button class="btn btn-primary">Send</button>
    </div>
</form>
</div></body></html>