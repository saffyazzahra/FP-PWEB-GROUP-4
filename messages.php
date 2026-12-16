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

$hasClaimParam = isset($_GET['claim_id']) && $_GET['claim_id'] !== '';

// render conversation inbox when no specific claim thread is selected
if (!$hasClaimParam) {
    // fetch claim threads involving the user along with unread counts and latest message
    $threads = $q(
        "SELECT c.id, c.status, c.claimed_by, i.title, i.type, i.posted_by,
                u.username AS claimant, o.username AS owner,
                (SELECT COUNT(*) FROM messages m
                 WHERE m.claim_id = c.id AND m.sender_id <> ? AND m.read_at IS NULL) AS unread_count,
                (SELECT m2.message_text FROM messages m2
                 WHERE m2.claim_id = c.id ORDER BY m2.id DESC LIMIT 1) AS last_message,
                (SELECT m3.sent_at FROM messages m3
                 WHERE m3.claim_id = c.id ORDER BY m3.id DESC LIMIT 1) AS last_sent_at
         FROM claims c
         JOIN items i ON c.item_id = i.id
         JOIN users u ON c.claimed_by = u.id
         JOIN users o ON i.posted_by = o.id
         WHERE c.claimed_by = ? OR i.posted_by = ?
         ORDER BY COALESCE((SELECT MAX(m4.id) FROM messages m4 WHERE m4.claim_id = c.id), 0) DESC, c.id DESC",
        "iii",
        [$me, $me, $me]
    )->get_result()->fetch_all(MYSQLI_ASSOC);
    ?>
    <!DOCTYPE html>
    <html lang="en"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Messages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="bg-light">
    <?php require __DIR__ . '/navbar.php'; ?>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Messages</h3>
            <a href="items.php" class="btn btn-secondary btn-sm">Back to items</a>
        </div>
        <?php if (!$threads): ?>
            <div class="card"><div class="card-body text-muted">No claim conversations yet. Submit a claim or review a claim on one of your items to start chatting.</div></div>
        <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($threads as $t):
                    $isOwner = (int)$t['posted_by'] === $me;
                    $otherParty = $isOwner ? $t['claimant'] : $t['owner'];
                    $unread = (int)$t['unread_count'];
                ?>
                    <a href="messages.php?claim_id=<?= (int)$t['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-start">
                        <div class="me-3">
                            <div class="fw-semibold">
                                <?= $e($t['title']) ?>
                                <span class="badge bg-secondary"><?= $e($t['type']) ?></span>
                                <span class="badge <?= $t['status'] === 'approved' ? 'bg-success' : ($t['status'] === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                    <?= $e($t['status']) ?>
                                </span>
                            </div>
                            <div class="small text-muted">
                                With <strong><?= $e($otherParty) ?></strong> (<?= $isOwner ? 'claimant' : 'item poster' ?>)
                            </div>
                            <?php if ($t['last_message'] !== null): ?>
                                <div class="small text-truncate mt-1" style="max-width: 600px;"><?= $e($t['last_message']) ?></div>
                            <?php else: ?>
                                <div class="small text-muted fst-italic mt-1">No messages yet</div>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <?php if ($unread > 0): ?>
                                <span class="badge bg-primary rounded-pill"><?= $unread ?> unread</span>
                            <?php endif; ?>
                            <?php if ($t['last_sent_at']): ?>
                                <div class="small text-muted mt-1"><?= $e($t['last_sent_at']) ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    </body></html>
    <?php
    exit;
}

// load claim metadata and verify the user is either the claimant or item poster
$claimId = (int)$_GET['claim_id'];
$claim = $claimId > 0 ? $q(
    "SELECT c.id, c.claimed_by, c.status, i.title, i.posted_by,
            u.username AS claimant, o.username AS owner
     FROM claims c
     JOIN items i ON c.item_id = i.id
     JOIN users u ON c.claimed_by = u.id
     JOIN users o ON i.posted_by = o.id
     WHERE c.id = ?", "i", [$claimId])->get_result()->fetch_assoc() : null;

// return 404 for missing threads or unauthorized users to prevent IDOR
if (!$claim || ((int)$claim['claimed_by'] !== $me && (int)$claim['posted_by'] !== $me)) {
    http_response_code(404); die("404 - Not found.");
}

// validate, rate-limit, and store a new chat message on POST
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $text = trim($_POST['message_text'] ?? '');
    if ($text === '' || mb_strlen($text) > 1000) $errors[] = "Message must be 1 to 1000 characters.";

    // limit messages to 10 per minute per user
    $n = (int)$q("SELECT COUNT(*) AS n FROM messages WHERE sender_id = ? AND sent_at > (NOW() - INTERVAL 1 MINUTE)",
                 "i", [$me])->get_result()->fetch_assoc()['n'];
    if ($n >= 10) { http_response_code(429); die("429 - Too many messages. Slow down."); }

    // save message with sender ID from session and redirect to avoid duplicate resubmit
    if (!$errors) {
        $q("INSERT INTO messages (claim_id, sender_id, message_text) VALUES (?, ?, ?)", "iis", [$claimId, $me, $text]);
        header("Location: messages.php?claim_id=" . $claimId);
        exit;
    }
}

// mark incoming messages from the other party as read
$q("UPDATE messages SET read_at = NOW() WHERE claim_id = ? AND sender_id <> ? AND read_at IS NULL", "ii", [$claimId, $me]);

// fetch full chronological message history for this claim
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
<?php require __DIR__ . '/navbar.php'; ?>
<div class="container mt-4">
<h3>Chat: <?= $e($claim['title']) ?></h3>
<p class="text-muted small">Between <?= $e($claim['owner']) ?> (poster) and <?= $e($claim['claimant']) ?> (claimant)</p>
<a href="messages.php" class="btn btn-secondary btn-sm mb-3">All Messages</a>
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
