<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload_helper.php';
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

// load target item and ensure user is not claiming their own open post
$itemId = (int)($_GET['item_id'] ?? 0);
$item = $itemId > 0 ? $q("SELECT * FROM items WHERE id = ?", "i", [$itemId])->get_result()->fetch_assoc() : null;
if (!$item || $item['status'] === ITEM_STATUS_REMOVED) { http_response_code(404); die("404 - Not found."); }

if ((int)$item['posted_by'] === $me) { http_response_code(403); die("403 - You cannot claim your own item."); }
if ($item['status'] !== ITEM_STATUS_OPEN) die("This item is no longer available for claims.");

$errors = [];
$text = '';

// validate claim proof, rate limits, duplicate claims, and evidence photo on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $text = trim($_POST['evidence_description'] ?? '');
    if (mb_strlen($text) < 10 || mb_strlen($text) > 2000) {
        $errors[] = "Please describe your proof (10 to 2000 characters).";
    }

    // limit claim submissions to 5 per 10 minutes per user
    $n = (int)$q("SELECT COUNT(*) AS n FROM claims WHERE claimed_by = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)",
                 "i", [$me])->get_result()->fetch_assoc()['n'];
    if ($n >= 5) { http_response_code(429); die("429 - Too many claims. Try again later."); }

    // check for an existing claim before relying on the database unique constraint
    if ($q("SELECT id FROM claims WHERE item_id = ? AND claimed_by = ?", "ii", [$itemId, $me])->get_result()->fetch_assoc()) {
        $errors[] = "You have already claimed this item.";
    }

    // validate and store required claim evidence photo
    $photo = null;
    if (!$errors) {
        $upErr = '';
        $photo = handle_upload('evidence_photo', $upErr);
        if ($photo === false) $errors[] = "Evidence photo: " . $upErr;
    }

    // save new pending claim and redirect to the user's claims list
    if (!$errors) {
        try {
            $q("INSERT INTO claims (item_id, claimed_by, evidence_description, evidence_photo, status)
                VALUES (?, ?, ?, ?, 'pending')", "iiss", [$itemId, $me, $text, $photo]);
            header("Location: my_claims.php");
            exit;
        } catch (mysqli_sql_exception $ex) {
            if ((int)$ex->getCode() === 1062) $errors[] = "You have already claimed this item.";
            else { error_log($ex->getMessage()); $errors[] = "Could not save the claim."; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Submit Claim</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<?php require __DIR__ . '/navbar.php'; ?>
<div class="container mt-4">
<div class="card shadow-sm"><div class="card-header bg-primary text-white"><h5 class="mb-0">Claim: <?= $e($item['title']) ?></h5></div>
<div class="card-body">
    <?php foreach ($errors as $m): ?><div class="alert alert-danger py-2"><?= $e($m) ?></div><?php endforeach; ?>
    <form method="POST" action="claim_submit.php?item_id=<?= $itemId ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Why is this yours? (details only the owner knows)</label>
            <textarea name="evidence_description" class="form-control" rows="4" required><?= $e($text) ?></textarea></div>
        <div class="mb-3"><label class="form-label">Evidence photo (JPG/PNG/WebP, max 2MB)</label>
            <input type="file" name="evidence_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp" required></div>
        <button class="btn btn-primary">Submit claim</button>
        <a href="items.php" class="btn btn-secondary">Cancel</a>
    </form>
</div></div>
</div></body></html>