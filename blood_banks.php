<?php
$pageTitle = 'Nearby Blood Banks';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$cityFilter = sanitize($_GET['city'] ?? '');
if ($cityFilter) {
    $stmt = $conn->prepare("SELECT * FROM blood_banks WHERE status='Active' AND city LIKE ? ORDER BY name");
    $likeCity = "%$cityFilter%";
    $stmt->bind_param('s', $likeCity);
    $stmt->execute();
    $banks = $stmt->get_result();
} else {
    $banks = $conn->query("SELECT * FROM blood_banks WHERE status='Active' ORDER BY name");
}
?>

<section class="container mt-4" style="padding-bottom:40px;">
    <h2 class="text-center mb-3">&#127973; Nearby Blood Banks</h2>

    <!-- Search Filter -->
    <form method="GET" class="card" style="max-width:600px;margin:0 auto 30px;">
        <div class="form-row">
            <div class="form-group" style="margin-bottom:0;">
                <input type="text" name="city" class="form-control" placeholder="Search by city..." value="<?= sanitize($cityFilter) ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <button type="submit" class="btn btn-primary btn-block">Search</button>
            </div>
        </div>
        <?php if ($cityFilter): ?>
            <a href="/project_blood/blood_banks.php" style="font-size:.9rem;">Clear filter</a>
        <?php endif; ?>
    </form>

    <!-- Map -->
    <div id="map" style="height:400px;border-radius:var(--radius);box-shadow:var(--shadow);margin-bottom:30px;z-index:1;"></div>

    <!-- Blood Bank Cards -->
    <?php if ($banks->num_rows > 0): ?>
        <div class="bb-grid">
            <?php while ($b = $banks->fetch_assoc()): ?>
                <div class="bb-card" data-lat="<?= $b['latitude'] ?>" data-lng="<?= $b['longitude'] ?>" data-name="<?= sanitize($b['name']) ?>">
                    <h3><?= sanitize($b['name']) ?></h3>
                    <p class="bb-detail"><strong>&#128205; Address:</strong> <?= sanitize($b['address']) ?>, <?= sanitize($b['city']) ?></p>
                    <p class="bb-detail"><strong>&#128222; Phone:</strong> <?= sanitize($b['phone']) ?></p>
                    <?php if ($b['email']): ?>
                        <p class="bb-detail"><strong>&#9993; Email:</strong> <?= sanitize($b['email']) ?></p>
                    <?php endif; ?>
                    <p class="bb-detail"><strong>&#128336; Hours:</strong> <?= sanitize($b['operating_hours']) ?></p>
                    <?php if ($b['latitude'] && $b['longitude']): ?>
                        <a href="https://www.google.com/maps?q=<?= $b['latitude'] ?>,<?= $b['longitude'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-info mt-1">View on Google Maps</a>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">No blood banks found<?= $cityFilter ? ' in "' . sanitize($cityFilter) . '"' : '' ?>. Check back later!</div>
    <?php endif; ?>
</section>

<!-- Leaflet CSS + JS (open-source map) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.bb-card[data-lat][data-lng]');
    const markers = [];

    // Collect valid coordinates
    cards.forEach(card => {
        const lat = parseFloat(card.dataset.lat);
        const lng = parseFloat(card.dataset.lng);
        if (lat && lng) markers.push({ lat, lng, name: card.dataset.name });
    });

    const mapEl = document.getElementById('map');
    if (!mapEl) return;

    // Default center (India) - adjust as needed
    let center = [20.5937, 78.9629];
    let zoom = 5;

    if (markers.length > 0) {
        center = [markers[0].lat, markers[0].lng];
        zoom = markers.length === 1 ? 14 : 10;
    }

    const map = L.map('map').setView(center, zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    const redIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-red.png',
        shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
        iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
    });

    const bounds = [];
    markers.forEach(m => {
        L.marker([m.lat, m.lng], { icon: redIcon })
         .addTo(map)
         .bindPopup('<strong>' + m.name + '</strong>');
        bounds.push([m.lat, m.lng]);
    });

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [40, 40] });
    }

    // Try to get user's location
    if (navigator.geolocation && markers.length === 0) {
        navigator.geolocation.getCurrentPosition(function(pos) {
            map.setView([pos.coords.latitude, pos.coords.longitude], 12);
            L.marker([pos.coords.latitude, pos.coords.longitude])
             .addTo(map)
             .bindPopup('You are here').openPopup();
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
