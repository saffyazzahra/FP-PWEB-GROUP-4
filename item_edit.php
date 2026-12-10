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

$id = (int)($_GET['id'] ?? 0);
$item = $id > 0 ? $q("SELECT * FROM items WHERE id = ?", "i", [$id])->get_result()->fetch_assoc() : null;

// Missing OR not yours -> the same 404 (IDOR: don't confirm that others' items exist).
if (!$item || (!is_admin() && (int)$item['posted_by'] !== $me)) { http_response_code(404); die("404 - Not found."); }
if ($item['status'] === ITEM_STATUS_REMOVED && !is_admin()) { http_response_code(404); die("404 - Not found."); }

$categories = $q("SELECT id, name FROM categories ORDER BY name")->get_result()->fetch_all(MYSQLI_ASSOC);
$errors = [];
$v = [
    'type' => $item['type'], 'title' => $item['title'], 'description' => (string)$item['description'],
    'category_id' => (int)$item['category_id'], 'event_date' => (string)$item['event_date'],
    'location_label' => (string)$item['location_label'],
    'location_lat' => (string)$item['location_lat'], 'location_lng' => (string)$item['location_lng'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $v['category_id'] = (int)$v['category_id'];

    if (!in_array($v['type'], [ITEM_TYPE_LOST, ITEM_TYPE_FOUND], true)) $errors[] = "Type must be lost or found.";
    if ($v['title'] === '' || mb_strlen($v['title']) > 150) $errors[] = "Title is required (max 150 characters).";
    if (mb_strlen($v['description']) > 2000) $errors[] = "Description is too long (max 2000 characters).";
    if (mb_strlen($v['location_label']) > 255) $errors[] = "Location label is too long.";
    if (!$q("SELECT id FROM categories WHERE id = ?", "i", [$v['category_id']])->get_result()->fetch_assoc()) {
        $errors[] = "Please choose a valid category.";
    }

    $date = $v['event_date'] === '' ? null : $v['event_date'];
    if ($date !== null) {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) $errors[] = "Date must be YYYY-MM-DD.";
    }

    $lat = $lng = null;
    if ($v['location_lat'] !== '' || $v['location_lng'] !== '') {
        if (!is_numeric($v['location_lat']) || !is_numeric($v['location_lng'])
            || $v['location_lat'] < -90 || $v['location_lat'] > 90
            || $v['location_lng'] < -180 || $v['location_lng'] > 180) {
            $errors[] = "Invalid map coordinates.";
        } else { $lat = (float)$v['location_lat']; $lng = (float)$v['location_lng']; }
    }

    $photo = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upErr = '';
        $photo = handle_upload('photo', $upErr);
        if ($photo === false) { $photo = null; $errors[] = $upErr; }
    }

    if (!$errors) {
        $sql = "UPDATE items SET category_id=?, type=?, title=?, description=?, location_label=?,
                       location_lat=?, location_lng=?, event_date=?, photo_path=COALESCE(?, photo_path)
                WHERE id=?";
        $types = "issssddssi";
        $params = [$v['category_id'], $v['type'], $v['title'],
                   $v['description'] === '' ? null : $v['description'],
                   $v['location_label'] === '' ? null : $v['location_label'],
                   $lat, $lng, $date, $photo, $id];
        if (!is_admin()) {                       // ownership enforced again inside the query
            $sql .= " AND posted_by = ?"; $types .= "i"; $params[] = $me;
        }
        $q($sql, $types, $params);
        header("Location: items.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Item</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<nav class="navbar navbar-dark bg-dark"><div class="container">
    <a class="navbar-brand" href="items.php">Lost &amp; Found</a>
    <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
</div></nav>
<div class="container mt-4">
<div class="card shadow-sm"><div class="card-header bg-warning"><h5 class="mb-0">Edit item</h5></div>
<div class="card-body">
    <?php foreach ($errors as $m): ?><div class="alert alert-danger py-2"><?= $e($m) ?></div><?php endforeach; ?>
    <form method="POST" action="item_edit.php?id=<?= $id ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Type</label>
            <select name="type" class="form-select" required>
                <option value="lost"  <?= $v['type'] === 'lost'  ? 'selected' : '' ?>>Lost</option>
                <option value="found" <?= $v['type'] === 'found' ? 'selected' : '' ?>>Found</option>
            </select></div>
        <div class="mb-3"><label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" maxlength="150" required value="<?= $e($v['title']) ?>"></div>
        <div class="mb-3"><label class="form-label">Category</label>
            <select name="category_id" class="form-select" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $v['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="mb-3"><label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="4" maxlength="2000"><?= $e($v['description']) ?></textarea></div>
        <div class="mb-3"><label class="form-label">Date lost / found</label>
            <input type="date" name="event_date" class="form-control" value="<?= $e($v['event_date']) ?>"></div>

        <!-- Location: Person C attaches Nominatim search + Leaflet picker to these ids. -->
        <div class="mb-3"><label class="form-label">Location</label>
            <input type="text" id="location_label" name="location_label" class="form-control" maxlength="255" value="<?= $e($v['location_label']) ?>">
            <input type="hidden" id="location_lat" name="location_lat" value="<?= $e($v['location_lat']) ?>">
            <input type="hidden" id="location_lng" name="location_lng" value="<?= $e($v['location_lng']) ?>">
            <div id="location-picker"></div></div>

        <div class="mb-3"><label class="form-label">New photo (optional, leave empty to keep the current one)</label>
            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
        <button type="submit" class="btn btn-warning">Update</button>
        <a href="items.php" class="btn btn-secondary">Cancel</a>
    </form>
</div></div>
</div></body></html>