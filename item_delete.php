<?php
require_once __DIR__ . '/auth.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {      // a link or <img> can never delete anything
    http_response_code(405); header('Allow: POST'); die("405 - POST only.");
}
verify_csrf();

$me = (int)$_SESSION['user_id'];
$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { http_response_code(404); die("404 - Not found."); }

if (is_admin()) {
    $st = $conn->prepare("DELETE FROM items WHERE id = ?");
    $st->bind_param("i", $id);
} else {
    // Ownership inside the query: someone else's id deletes 0 rows.
    $st = $conn->prepare("DELETE FROM items WHERE id = ? AND posted_by = ?");
    $st->bind_param("ii", $id, $me);
}
$st->execute();

if ($st->affected_rows === 0) { http_response_code(404); die("404 - Not found."); }

header("Location: items.php");
exit;