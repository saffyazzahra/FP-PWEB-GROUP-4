<?php
// simple healthcheck endpoint to verify PHP and MySQL connectivity
include 'config.php';
header('Content-Type: application/json');

// return ok when database connection succeeds or 500 on failure
if ($conn) {
    echo json_encode(['status' => 'ok']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'db_error']);
}
?>
