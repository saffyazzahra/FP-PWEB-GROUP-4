<?php
// return preset ITS Surabaya campus locations with fixed coordinates
function get_its_campus_presets(): array {
    return [
        [
            'name'     => 'ITS Department of Informatics (Teknik Informatika)',
            'keywords' => ['informatics', 'informatika', 'if its', 'tc its'],
            'lat'      => -7.281700,
            'lng'      => 112.794700,
        ],
        [
            'name'     => 'Perpustakaan Pusat ITS (Central Library)',
            'keywords' => ['perpustakaan', 'library', 'perpus'],
            'lat'      => -7.281600,
            'lng'      => 112.795500,
        ],
        [
            'name'     => 'Rektorat ITS',
            'keywords' => ['rektorat', 'rectorate'],
            'lat'      => -7.282300,
            'lng'      => 112.794900,
        ],
        [
            'name'     => 'Graha Sepuluh Nopember ITS',
            'keywords' => ['graha'],
            'lat'      => -7.285600,
            'lng'      => 112.795200,
        ],
        [
            'name'     => 'Student Community Center (SCC) ITS',
            'keywords' => ['scc', 'student community', 'kantin pusat'],
            'lat'      => -7.283200,
            'lng'      => 112.795700,
        ],
        [
            'name'     => 'Masjid Manarul Ilmi ITS',
            'keywords' => ['masjid', 'manarul ilmi', 'mosque'],
            'lat'      => -7.283600,
            'lng'      => 112.794600,
        ],
        [
            'name'     => 'Bundaran ITS',
            'keywords' => ['bundaran', 'roundabout'],
            'lat'      => -7.286900,
            'lng'      => 112.793200,
        ],
        [
            'name'     => 'Asrama Mahasiswa ITS',
            'keywords' => ['asrama', 'dorm', 'dormitory'],
            'lat'      => -7.278500,
            'lng'      => 112.791800,
        ],
        [
            'name'     => 'Tower 1 / Tower 2 ITS',
            'keywords' => ['tower 1', 'tower 2', 'tower its'],
            'lat'      => -7.279700,
            'lng'      => 112.797300,
        ],
    ];
}

// resolve coordinates from text using campus presets first and Nominatim as fallback
function geocode_location_fallback(string $label): ?array {
    $clean = trim($label);
    if ($clean === '') {
        return null;
    }

    $lower = mb_strtolower($clean, 'UTF-8');
    foreach (get_its_campus_presets() as $preset) {
        if ($lower === mb_strtolower($preset['name'], 'UTF-8')) {
            return ['lat' => $preset['lat'], 'lng' => $preset['lng']];
        }
        foreach ($preset['keywords'] as $kw) {
            if (mb_strpos($lower, $kw, 0, 'UTF-8') !== false) {
                return ['lat' => $preset['lat'], 'lng' => $preset['lng']];
            }
        }
    }

    // bias query toward ITS Surabaya and call OpenStreetMap Nominatim with a short timeout
    $query = $clean;
    if (mb_strpos($lower, 'surabaya', 0, 'UTF-8') === false && mb_strpos($lower, 'its', 0, 'UTF-8') === false) {
        $query .= ', ITS Surabaya, Indonesia';
    }
    $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' . rawurlencode($query);

    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 3,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_HTTPHEADER     => ['User-Agent: CampusLostAndFoundITS/1.0'],
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (is_string($res) && $code === 200) {
                $body = $res;
            }
        }
    } elseif (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 3,
                'header'  => "User-Agent: CampusLostAndFoundITS/1.0\r\n",
            ],
        ]);
        $res = @file_get_contents($url, false, $ctx);
        if (is_string($res)) {
            $body = $res;
        }
    }

    if (!is_string($body) || $body === '') {
        return null;
    }

    $data = json_decode($body, true);
    if (!is_array($data) || empty($data[0]['lat']) || empty($data[0]['lon'])) {
        return null;
    }

    $lat = (float)$data[0]['lat'];
    $lng = (float)$data[0]['lon'];
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return null;
    }

    return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
}

// load Leaflet stylesheet and set mini-map dimensions for item forms
function render_location_picker_head(): void {
    echo '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">' . "\n";
    echo '<style>#location-picker { height: 280px; width: 100%; border-radius: 8px; border: 1px solid #ced4da; margin-top: 8px; z-index: 1; }</style>' . "\n";
}

// render campus preset dropdown, location text input, hidden coordinates, and map container
function render_location_picker_field(string $label, string $lat, string $lng): void {
    $e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $presets = get_its_campus_presets();
    ?>
    <div class="mb-3">
        <label class="form-label" for="location_label">Location (ITS Surabaya Campus)</label>
        <div class="row g-2 mb-2">
            <div class="col-md-5">
                <select id="its_preset_select" class="form-select">
                    <option value="">Choose an ITS campus preset (optional)...</option>
                    <?php foreach ($presets as $p): ?>
                        <option
                            value="<?= $e($p['name']) ?>"
                            data-lat="<?= $e((string)$p['lat']) ?>"
                            data-lng="<?= $e((string)$p['lng']) ?>"
                            <?= $label === $p['name'] ? 'selected' : '' ?>
                        ><?= $e($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7">
                <div class="input-group">
                    <input type="text" id="location_label" name="location_label" class="form-control" maxlength="255"
                           placeholder="e.g. Perpustakaan Pusat ITS, Informatics Lab 2"
                           value="<?= $e($label) ?>">
                    <button type="button" id="btn_geocode_search" class="btn btn-outline-primary">Find on Map</button>
                    <button type="button" id="btn_clear_pin" class="btn btn-outline-secondary">Clear Pin</button>
                </div>
            </div>
        </div>
        <input type="hidden" id="location_lat" name="location_lat" value="<?= $e($lat) ?>">
        <input type="hidden" id="location_lng" name="location_lng" value="<?= $e($lng) ?>">
        <div id="location-picker"></div>
        <div id="location-status" class="form-text mt-1">
            Click anywhere on the map, drag the pin, choose an ITS preset, or search to set map coordinates.
        </div>
    </div>
    <?php
}

// initialize Leaflet map picker, preset handler, and Nominatim search script
function render_location_picker_scripts(): void {
    ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    (function () {
        const ITS_DEFAULT = [-7.2817, 112.7947];
        const latInput = document.getElementById('location_lat');
        const lngInput = document.getElementById('location_lng');
        const labelInput = document.getElementById('location_label');
        const presetSelect = document.getElementById('its_preset_select');
        const searchBtn = document.getElementById('btn_geocode_search');
        const clearBtn = document.getElementById('btn_clear_pin');
        const statusEl = document.getElementById('location-status');

        if (!latInput || !lngInput || !labelInput || !document.getElementById('location-picker')) {
            return;
        }

        // center map on existing coordinates when editing or ITS default when creating
        const initLat = parseFloat(latInput.value);
        const initLng = parseFloat(lngInput.value);
        const hasInitial = Number.isFinite(initLat) && Number.isFinite(initLng)
            && latInput.value.trim() !== '' && lngInput.value.trim() !== '';

        const map = L.map('location-picker').setView(
            hasInitial ? [initLat, initLng] : ITS_DEFAULT,
            16
        );

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        let marker = null;

        function updateStatus(lat, lng, note) {
            if (lat === null || lng === null) {
                statusEl.textContent = note || 'No map pin set yet. Click the map or select an ITS preset to pin this item.';
                return;
            }
            statusEl.textContent = (note ? note + ' — ' : '') + 'Pinned at: ' + lat.toFixed(6) + ', ' + lng.toFixed(6);
        }

        // update hidden coordinate fields and draggable map marker
        function setPin(lat, lng, note, centerMap) {
            const fixedLat = Number(lat.toFixed(7));
            const fixedLng = Number(lng.toFixed(7));
            latInput.value = fixedLat;
            lngInput.value = fixedLng;

            if (!marker) {
                marker = L.marker([fixedLat, fixedLng], { draggable: true }).addTo(map);
                marker.on('dragend', function (ev) {
                    const pos = ev.target.getLatLng();
                    setPin(pos.lat, pos.lng, 'Pin moved', false);
                });
            } else {
                marker.setLatLng([fixedLat, fixedLng]);
            }

            if (centerMap) {
                map.setView([fixedLat, fixedLng], 17);
            }
            updateStatus(fixedLat, fixedLng, note || 'Pin set');
        }

        function clearPin() {
            latInput.value = '';
            lngInput.value = '';
            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }
            // apply selected ITS preset coordinates and label
        if (presetSelect) {
                presetSelect.value = '';
            }
            updateStatus(null, null);
        }

        if (hasInitial) {
            setPin(initLat, initLng, 'Saved location', true);
        } else {
            updateStatus(null, null);
        }

        // handle map clicks and reverse-geocode a label if the field is empty
        map.on('click', async function (ev) {
            const lat = ev.latlng.lat;
            const lng = ev.latlng.lng;
            setPin(lat, lng, 'Pinned on map', false);

            if (labelInput.value.trim() === '') {
                try {
                    const res = await fetch(
                        'https://nominatim.openstreetmap.org/reverse?format=json&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng),
                        { headers: { 'Accept': 'application/json' } }
                    );
                    if (res.ok) {
                        const data = await res.json();
                        if (data && data.display_name && labelInput.value.trim() === '') {
                            labelInput.value = data.display_name.slice(0, 255);
                        }
                    }
                } catch (_) {
                    // keep coordinates even if reverse-geocoding is unavailable
                }
            }
        });

        // apply selected ITS preset coordinates and label
        if (presetSelect) {
            presetSelect.addEventListener('change', function () {
                const opt = presetSelect.options[presetSelect.selectedIndex];
                if (!opt || !opt.value) {
                    return;
                }
                const pLat = parseFloat(opt.getAttribute('data-lat'));
                const pLng = parseFloat(opt.getAttribute('data-lng'));
                labelInput.value = opt.value;
                if (Number.isFinite(pLat) && Number.isFinite(pLng)) {
                    setPin(pLat, pLng, 'Preset selected', true);
                }
            });
        }

        // look up typed location via OpenStreetMap Nominatim when Find on Map is clicked
        if (searchBtn) {
            searchBtn.addEventListener('click', async function () {
                const q = labelInput.value.trim();
                if (!q) {
                    updateStatus(null, null, 'Type a location name first, then click Find on Map.');
                    return;
                }
                searchBtn.disabled = true;
                const oldText = searchBtn.textContent;
                searchBtn.textContent = 'Searching...';

                try {
                    const scoped = /surabaya|its/i.test(q) ? q : (q + ', ITS Surabaya, Indonesia');
                    const res = await fetch(
                        'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(scoped),
                        { headers: { 'Accept': 'application/json' } }
                    );
                    if (!res.ok) throw new Error('Search failed');
                    const results = await res.json();
                    if (Array.isArray(results) && results.length > 0) {
                        const hit = results[0];
                        const rLat = parseFloat(hit.lat);
                        const rLng = parseFloat(hit.lon);
                        if (Number.isFinite(rLat) && Number.isFinite(rLng)) {
                            setPin(rLat, rLng, 'Found via OpenStreetMap', true);
                        }
                    } else {
                        updateStatus(
                            latInput.value ? parseFloat(latInput.value) : null,
                            lngInput.value ? parseFloat(lngInput.value) : null,
                            'No exact OpenStreetMap match — click the map or choose an ITS preset instead.'
                        );
                    }
                } catch (_) {
                    updateStatus(
                        latInput.value ? parseFloat(latInput.value) : null,
                        lngInput.value ? parseFloat(lngInput.value) : null,
                        'Map search unavailable — click the map or choose an ITS preset.'
                    );
                } finally {
                    searchBtn.disabled = false;
                    searchBtn.textContent = oldText;
                }
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', clearPin);
        }
    })();
    </script>
    <?php
}
