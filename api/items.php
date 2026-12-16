
<?php
// set JSON response header and load database connection
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';

// require API key in the X-API-Key request header
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';

if ($apiKey === '') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'API key is required. Use X-API-Key header.'
    ]);
    exit;
}

// validate submitted API key against active SHA-256 key hashes
$stmt = $conn->prepare(
    "SELECT id, key_hash FROM api_keys WHERE revoked = 0"
);

if (!$stmt || !$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error.'
    ]);
    exit;
}

$result = $stmt->get_result();
$validKey = false;

while ($row = $result->fetch_assoc()) {
    // compare SHA-256 hash of incoming key using timing-safe comparison
    if (hash_equals(
        hash('sha256', $apiKey),
        $row['key_hash']
    )) {
        $validKey = true;
        break;
    }
}

$stmt->close();
// enforce per-key rate limit of 60 requests per minute
$rateStmt = $conn->prepare(
    "SELECT id FROM api_keys
     WHERE key_hash = ? AND revoked = 0
     LIMIT 1"
);

$keyHash = hash('sha256', $apiKey);
$rateStmt->bind_param("s", $keyHash);
$rateStmt->execute();
$keyResult = $rateStmt->get_result();
$keyRow = $keyResult->fetch_assoc();
$rateStmt->close();

if ($keyRow) {
    $apiKeyId = (int)$keyRow['id'];

    $rateStmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM api_rate_limits
         WHERE api_key_id = ?
         AND request_time >= NOW() - INTERVAL 1 MINUTE"
    );

    $rateStmt->bind_param("i", $apiKeyId);
    $rateStmt->execute();
    $rateResult = $rateStmt->get_result();
    $rateData = $rateResult->fetch_assoc();
    $rateStmt->close();

    if ((int)$rateData['total'] >= 60) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Rate limit exceeded. Try again later.'
        ]);
        exit;
    }

    $rateStmt = $conn->prepare(
        "INSERT INTO api_rate_limits (api_key_id, request_time)
         VALUES (?, NOW())"
    );

    $rateStmt->bind_param("i", $apiKeyId);
    $rateStmt->execute();
    $rateStmt->close();
}
if (!$validKey) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or revoked API key.'
    ]);
    exit;
}

// read optional category, date range, and radius query parameters
$category = $_GET['category'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$lat = $_GET['lat'] ?? '';
$lng = $_GET['lng'] ?? '';
$radius = $_GET['radius'] ?? '';

// build prepared query returning active open items
$sql = "SELECT
            i.id,
            i.type,
            i.title,
            i.description,
            i.photo_path,
            i.location_lat,
            i.location_lng,
            i.location_label,
            i.event_date,
            i.status,
            c.name AS category,
            i.created_at
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.id
        WHERE i.status = 'open'";

$params = [];
$types = '';

if ($category !== '') {
    $sql .= " AND i.category_id = ?";
    $params[] = filter_var($category, FILTER_VALIDATE_INT);
    $types .= 'i';

    if ($params[0] === false) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Category must be a valid integer ID.'
        ]);
        exit;
    }
}

if ($dateFrom !== '') {
    $date = DateTime::createFromFormat('Y-m-d', $dateFrom);

    if (!$date || $date->format('Y-m-d') !== $dateFrom) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid date_from. Use YYYY-MM-DD.'
        ]);
        exit;
    }

    $sql .= " AND i.event_date >= ?";
    $params[] = $dateFrom;
    $types .= 's';
}

if ($dateTo !== '') {
    $date = DateTime::createFromFormat('Y-m-d', $dateTo);

    if (!$date || $date->format('Y-m-d') !== $dateTo) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid date_to. Use YYYY-MM-DD.'
        ]);
        exit;
    }

    $sql .= " AND i.event_date <= ?";
    $params[] = $dateTo;
    $types .= 's';
}
// apply haversine distance filter when coordinates and radius are provided
if ($lat !== '' && $lng !== '' && $radius !== '') {

    if (!is_numeric($lat) || !is_numeric($lng) ||
        !is_numeric($radius) ||
        $lat < -90 || $lat > 90 ||
        $lng < -180 || $lng > 180 ||
        $radius <= 0 || $radius > 100) {

        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid location or radius. Radius must be 1-100 km.'
        ]);
        exit;
    }

    $sql .= " AND i.location_lat IS NOT NULL
              AND i.location_lng IS NOT NULL
              AND (6371 * ACOS(
                  LEAST(1, GREATEST(-1,
                      COS(RADIANS(?)) *
                      COS(RADIANS(i.location_lat)) *
                      COS(RADIANS(i.location_lng) - RADIANS(?)) +
                      SIN(RADIANS(?)) *
                      SIN(RADIANS(i.location_lat))
                  ))
              )) <= ?";

    array_push($params, (float)$lat, (float)$lng,
        (float)$lat, (float)$radius);

    $types .= 'dddd';
}
$sql .= " ORDER BY i.created_at DESC LIMIT 100";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Could not prepare query.'
    ]);
    exit;
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Could not fetch items.'
    ]);
    exit;
}

$result = $stmt->get_result();
$items = [];

while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

$stmt->close();

echo json_encode([
    'success' => true,
    'count' => count($items),
    'items' => $items
], JSON_PRETTY_PRINT);
?>
