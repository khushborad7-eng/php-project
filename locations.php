<?php
$pageTitle = 'Dealer Locations | Kia India';
require_once __DIR__ . '/config.php';

$locations = [];
$res = $conn->query("SELECT * FROM locations WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
if ($res) while ($row = $res->fetch_assoc()) $locations[] = $row;

require_once ROOT_PATH . 'includes/header.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<section class="section">
    <h1 class="section-title">Our Locations</h1>
    <?php if (empty($locations)): ?>
        <div class="container"><p>No location added yet.</p></div>
    <?php else: ?>
        <div class="wishlist-list">
            <?php foreach ($locations as $loc): ?>
                <div class="wishlist-card">
                    <div class="wishlist-info">
                        <h2><?php echo htmlspecialchars($loc['title']); ?></h2>
                        <p><?php echo nl2br(htmlspecialchars($loc['address'] ?? '')); ?></p>
                        <div style="margin-top:14px; border-radius:10px; overflow:hidden;">
                            <?php if (!empty($loc['latitude']) && !empty($loc['longitude'])): ?>
                                <div
                                    class="leaflet-location-map"
                                    data-lat="<?php echo htmlspecialchars($loc['latitude']); ?>"
                                    data-lng="<?php echo htmlspecialchars($loc['longitude']); ?>"
                                    data-zoom="<?php echo (int)($loc['zoom_level'] ?? 14); ?>"
                                    style="height:360px;"></div>
                            <?php elseif (!empty($loc['map_embed_url'])): ?>
                                <iframe
                                    src="<?php echo htmlspecialchars($loc['map_embed_url']); ?>"
                                    width="100%"
                                    height="360"
                                    style="border:0;"
                                    allowfullscreen=""
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"></iframe>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    const maps = document.querySelectorAll('.leaflet-location-map');
    if (!maps.length || typeof L === 'undefined') return;
    maps.forEach(function (el) {
        const lat = parseFloat(el.getAttribute('data-lat'));
        const lng = parseFloat(el.getAttribute('data-lng'));
        const zoom = parseInt(el.getAttribute('data-zoom') || '14', 10);
        if (Number.isNaN(lat) || Number.isNaN(lng)) return;
        const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        L.marker([lat, lng]).addTo(map);
    });
})();
</script>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

