
<?php
require_once __DIR__ . '/config.php';

// Fetch all open items that have valid coordinates
$sql = "SELECT
            id,
            title,
            type,
            description,
            location_lat,
            location_lng,
            location_label,
            event_date
        FROM items
        WHERE status = 'open'
          AND location_lat IS NOT NULL
          AND location_lng IS NOT NULL
          AND location_lat BETWEEN -90 AND 90
          AND location_lng BETWEEN -180 AND 180";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to load map data.");
}

$items = [];

while ($row = mysqli_fetch_assoc($result)) {
    $items[] = $row;
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ITS Campus Lost & Found Map</title>

    <!-- Leaflet CSS -->
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #172033;
        }

        header {
            background: #102b50;
            color: white;
            padding: 22px 7%;
        }

        header h1 {
            margin: 0 0 8px;
            font-size: 25px;
        }

        header p {
            margin: 0;
            color: #d6e3f5;
        }

        .container {
            max-width: 1200px;
            margin: 25px auto;
            padding: 0 20px;
        }

        .location-card {
            background: white;
            padding: 18px;
            border-radius: 12px;
            margin-bottom: 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }

        .location-card h2 {
            margin: 0 0 8px;
            font-size: 19px;
        }

        .location-card p {
            color: #64748b;
            margin: 0 0 14px;
        }

        button {
            background: #174ea6;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 11px 17px;
            cursor: pointer;
            font-size: 14px;
        }

        button:hover {
            background: #103b80;
        }

        #map {
            width: 100%;
            height: 580px;
            border-radius: 12px;
            border: 1px solid #dbe3ef;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
            z-index: 1;
        }

        .legend {
            background: white;
            padding: 18px;
            border-radius: 10px;
            margin-top: 18px;
        }

        .legend span {
            margin-right: 20px;
        }

        .footer {
            text-align: center;
            padding: 22px;
            color: #64748b;
        }

        .count {
            font-weight: bold;
            color: #174ea6;
        }

        @media(max-width: 600px) {
            #map {
                height: 450px;
            }

            header h1 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Campus Lost & Found</h1>
    <p>ITS University – Department of Informatics</p>
</header>

<main class="container">

    <section class="location-card">
        <h2>ITS Department of Informatics</h2>

        <p>
            Institut Teknologi Sepuluh Nopember,
            Sukolilo, Surabaya, Indonesia.
        </p>

        <button onclick="goToITS()">
            Return to ITS Informatics
        </button>

        <p style="margin-top:14px;">
            Open reported item locations:
            <span class="count" id="itemCount">0</span>
        </p>
    </section>

    <div id="map"></div>

    <section class="legend">
        <strong>Map Legend</strong>
        <p>
            <span>📍 ITS Informatics</span>
            <span>🔴 Lost Items</span>
            <span>🟢 Found Items</span>
        </p>
    </section>

</main>

<div class="footer">
    Campus Lost & Found Portal | ITS Surabaya
</div>

<!-- Leaflet JavaScript -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

// ITS Informatics approximate campus coordinates
const ITS_LOCATION = [-7.2817, 112.7947];

// Items fetched from PHP and MySQL
const items = <?php
echo json_encode(
    $items,
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);
?>;

// Initialize map
const map = L.map('map').setView(ITS_LOCATION, 16);

// OpenStreetMap tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
}).addTo(map);

// ITS Informatics marker
const itsMarker = L.marker(ITS_LOCATION).addTo(map);

itsMarker.bindPopup(`
    <strong>ITS Department of Informatics</strong><br>
    Institut Teknologi Sepuluh Nopember<br>
    Sukolilo, Surabaya, Indonesia
`);

// Move back to ITS
function goToITS() {
    map.setView(ITS_LOCATION, 16);
    itsMarker.openPopup();
}

// Safely display text in popup
function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

// Display item markers
items.forEach(item => {

    const lat = Number(item.location_lat);
    const lng = Number(item.location_lng);

    if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        lat < -90 || lat > 90 ||
        lng < -180 || lng > 180
    ) {
        return;
    }

    const marker = L.circleMarker([lat, lng], {
        radius: 9,
        color: item.type === 'lost' ? '#dc2626' : '#16a34a',
        fillColor: item.type === 'lost' ? '#ef4444' : '#22c55e',
        fillOpacity: 0.85,
        weight: 2
    }).addTo(map);

    marker.bindPopup(`
        <strong>${escapeHTML(item.title)}</strong><br>
        Type: ${escapeHTML(item.type)}<br>
        Location: ${escapeHTML(item.location_label || 'Not specified')}<br>
        Date: ${escapeHTML(item.event_date || 'Not specified')}
    `);

});

document.getElementById('itemCount').textContent = items.length;

</script>

</body>
</html>
