<?php
require_once __DIR__ . '/auth.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_login();

$me = (int)$_SESSION['user_id'];

// block non-POST delete attempts and enforce ownership on GET checks
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $getId = (int)($_GET['id'] ?? 0);
    if ($getId > 0) {
        $chk = $conn->prepare("SELECT posted_by FROM items WHERE id = ? LIMIT 1");
        $chk->bind_param("i", $getId);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();

        if (!$row) {
            http_response_code(404);
            die("404 - Not found.");
        }
        if ((int)$row['posted_by'] !== $me) {
            http_response_code(403);
            die("403 - Unauthorized. You can only delete your own items.");
        }
    }
    http_response_code(405);
    header('Allow: POST');
    die("405 - POST only.");
}

// verify CSRF token and confirm the logged-in user owns the item before deleting
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    die("404 - Not found.");
}

// check item existence and ownership before executing DELETE
$chk = $conn->prepare("SELECT posted_by FROM items WHERE id = ? LIMIT 1");
$chk->bind_param("i", $id);
$chk->execute();
$row = $chk->get_result()->fetch_assoc();
$chk->close();

if (!$row) {
    http_response_code(404);
    die("404 - Not found.");
}
if ((int)$row['posted_by'] !== $me) {
    http_response_code(403);
    die("403 - Unauthorized. You can only delete your own items.");
}

// delete item only when both item ID and owner ID match
$st = $conn->prepare("DELETE FROM items WHERE id = ? AND posted_by = ?");
$st->bind_param("ii", $id, $me);
$st->execute();

if ($st->affected_rows === 0) {
    http_response_code(404);
    die("404 - Not found.");
}

header("Location: items.php");
exit;
