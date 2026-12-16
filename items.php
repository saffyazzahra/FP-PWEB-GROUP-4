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

$type   = $_GET['type'] ?? '';
$cat    = (int)($_GET['category'] ?? 0);
$search = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', [ITEM_STATUS_CLAIMED, ITEM_STATUS_RESOLVED], true)
          ? $_GET['status'] : ITEM_STATUS_OPEN;      // 'removed' is never listed

$sql = "SELECT i.id, i.type, i.title, i.status, i.location_label, i.photo_path, i.event_date,
               i.posted_by, c.name AS category, u.username
        FROM items i
        JOIN categories c ON i.category_id = c.id
        JOIN users u ON i.posted_by = u.id
        WHERE i.status = ?";
$types = "s"; $params = [$status];
if (in_array($type, [ITEM_TYPE_LOST, ITEM_TYPE_FOUND], true)) { $sql .= " AND i.type = ?"; $types .= "s"; $params[] = $type; }
if ($cat > 0)      { $sql .= " AND i.category_id = ?"; $types .= "i"; $params[] = $cat; }
if ($search !== '') { $sql .= " AND (i.title LIKE ? OR i.description LIKE ?)"; $types .= "ss"; $like = '%' . $search . '%'; $params[] = $like; $params[] = $like; }
$sql .= " ORDER BY i.id DESC";

$items = $q($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
$categories = $q("SELECT id, name FROM categories ORDER BY name")->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lost &amp; Found Items</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<nav class="navbar navbar-dark bg-dark"><div class="container">
    <a class="navbar-brand" href="items.php">Lost &amp; Found</a>
    <div class="d-flex gap-2">
        <a href="my_claims.php" class="btn btn-outline-light btn-sm">My claims</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</div></nav>
<div class="container mt-4">

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Lost &amp; Found Items</h3>
    <div>
        <a href="claims_review.php" class="btn btn-outline-danger btn-sm">Review claims</a>
        <a href="item_create.php" class="btn btn-success btn-sm">+ Post item</a>
    </div>
</div>

<form method="GET" class="row g-2 mb-4">
    <div class="col-md-3"><input type="text" name="q" class="form-control" placeholder="Search..." value="<?= $e($search) ?>"></div>
    <div class="col-md-2">
        <select name="type" class="form-select">
            <option value="">All types</option>
            <option value="lost"  <?= $type === 'lost'  ? 'selected' : '' ?>>Lost</option>
            <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="category" class="form-select">
            <option value="0">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <?php foreach ([ITEM_STATUS_OPEN, ITEM_STATUS_CLAIMED, ITEM_STATUS_RESOLVED] as $s): ?>
                <option value="<?= $e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= $e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
</form>

<div class="row g-3">
<?php foreach ($items as $it): $mine = (int)$it['posted_by'] === $me; ?>
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <?php if ($it['photo_path']): ?>
                <img src="uploads/<?= $e($it['photo_path']) ?>" class="card-img-top" style="height:180px;object-fit:cover" alt="">
            <?php endif; ?>
            <div class="card-body">
                <span class="badge <?= $it['type'] === 'lost' ? 'bg-danger' : 'bg-success' ?>"><?= $e($it['type']) ?></span>
                <span class="badge bg-secondary"><?= $e($it['category']) ?></span>
                <h5 class="mt-2"><?= $e($it['title']) ?></h5>
                <p class="small text-muted mb-1"><?= $e($it['location_label'] ?? 'No location') ?> · <?= $e($it['event_date'] ?? '') ?></p>
                <p class="small text-muted">Posted by <?= $e($it['username']) ?></p>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2">
                <?php if ($mine || is_admin()): ?>
                    <a href="item_edit.php?id=<?= (int)$it['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                    <form method="POST" action="item_delete.php" onsubmit="return confirm('Delete this item?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                        <button class="btn btn-danger btn-sm">Delete</button>
                    </form>
                <?php endif; ?>
                <?php if (!$mine): ?>
                    <a href="report_submit.php?item_id=<?= (int)$it['id'] ?>" class="btn btn-outline-danger btn-sm">Report</a>
                    <?php if ($it['status'] === ITEM_STATUS_OPEN): ?>
                        <a href="claim_submit.php?item_id=<?= (int)$it['id'] ?>" class="btn btn-primary btn-sm ms-auto">Claim</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$items): ?><p class="text-muted">No items found.</p><?php endif; ?>
</div>
</div></body></html>