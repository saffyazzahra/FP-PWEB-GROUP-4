<?php
// health.php — quick check that the server runs AND the DB connection works.
// Everyone should get {"status":"ok"} here before building anything else.
// Safe to delete before final submission.
include 'config.php';
header('Content-Type: application/json');

if ($conn) {
    echo json_encode(['status' => 'ok']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'db_error']);
}
?>
