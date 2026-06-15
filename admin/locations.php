<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$conn->query("
CREATE TABLE IF NOT EXISTS locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    address TEXT,
    map_embed_url TEXT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    zoom_level INT NOT NULL DEFAULT 14,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$conn->query("ALTER TABLE locations ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,7) NULL");
$conn->query("ALTER TABLE locations ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) NULL");
$conn->query("ALTER TABLE locations ADD COLUMN IF NOT EXISTS zoom_level INT NOT NULL DEFAULT 14");

$message = '';
$error = '';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM locations WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header('Location: ' . BASE_URL . 'admin/locations.php?msg=' . urlencode('Location deleted.'));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $map_embed_url = trim($_POST['map_embed_url'] ?? '');
    $latitude = trim($_POST['latitude'] ?? '');
    $longitude = trim($_POST['longitude'] ?? '');
    $zoom_level = (int)($_POST['zoom_level'] ?? 14);
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $latVal = $latitude === '' ? null : (float)$latitude;
    $lngVal = $longitude === '' ? null : (float)$longitude;

    if ($title === '') {
        $error = 'Title is required.';
    } elseif (($latVal === null || $lngVal === null) && $map_embed_url === '') {
        $error = 'Please set map pin (lat/lng) or provide map embed URL.';
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE locations SET title=?, address=?, map_embed_url=?, latitude=?, longitude=?, zoom_level=?, sort_order=?, is_active=? WHERE id=?");
            $stmt->bind_param("sssddiiii", $title, $address, $map_embed_url, $latVal, $lngVal, $zoom_level, $sort_order, $is_active, $id);
            if ($stmt->execute()) $message = 'Location updated.';
            else $error = 'Could not update location.';
        } else {
            $stmt = $conn->prepare("INSERT INTO locations (title, address, map_embed_url, latitude, longitude, zoom_level, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssddiii", $title, $address, $map_embed_url, $latVal, $lngVal, $zoom_level, $sort_order, $is_active);
            if ($stmt->execute()) $message = 'Location added.';
            else $error = 'Could not create location.';
        }
    }
}

if (isset($_GET['msg'])) $message = $_GET['msg'];

$locations = [];
$res = $conn->query("SELECT * FROM locations ORDER BY sort_order ASC, id ASC");
if ($res) while ($row = $res->fetch_assoc()) $locations[] = $row;

$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    foreach ($locations as $loc) {
        if ((int)$loc['id'] === $eid) { $edit = $loc; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Locations | Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        .admin-layout { display:grid; grid-template-columns:220px minmax(0,1fr); min-height:100vh; }
        .admin-sidebar { background:#111; color:#fff; padding:24px 18px; }
        .admin-sidebar h2 { font-size:1.1rem; margin-bottom:18px; }
        .admin-sidebar a { display:block; color:#ccc; padding:8px 10px; border-radius:6px; margin-bottom:4px; font-size:0.92rem; }
        .admin-sidebar a:hover { background:#1f1f1f; color:#fff; }
        .admin-main { padding:24px; background:#f4f4f4; }
        .admin-card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
        th, td { padding:10px 12px; border-bottom:1px solid #eee; text-align:left; font-size:0.9rem; vertical-align:top; }
        th { background:#111; color:#fff; }
        #mapPicker { height: 360px; border-radius: 10px; margin-top: 8px; }
    </style>
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Kia Admin</h2>
        <a href="<?php echo BASE_URL; ?>admin/index.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>admin/cars.php">Cars</a>
        <a href="<?php echo BASE_URL; ?>admin/slider.php">Slider</a>
        <a href="<?php echo BASE_URL; ?>admin/blogs.php">Blogs</a>
        <a href="<?php echo BASE_URL; ?>admin/coupons.php">Coupons</a>
        <a href="<?php echo BASE_URL; ?>admin/orders.php">Orders</a>
        <a href="<?php echo BASE_URL; ?>admin/locations.php"><strong>Locations</strong></a>
        <a href="<?php echo BASE_URL; ?>admin/users.php">Users</a>
        <a href="<?php echo BASE_URL; ?>admin/contacts.php">Contacts</a>
        <a href="<?php echo BASE_URL; ?>index.php">View Site</a>
        <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
    </aside>
    <main class="admin-main">
        <div class="admin-card">
            <h1><?php echo $edit ? 'Edit Location' : 'Add Location'; ?></h1>
            <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="post" style="max-width:760px;">
                <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo (int)$edit['id']; ?>"><?php endif; ?>
                <div class="form-group"><label>Title</label><input type="text" name="title" required value="<?php echo htmlspecialchars($edit['title'] ?? ''); ?>"></div>
                <div class="form-group"><label>Address</label><textarea name="address" rows="3"><?php echo htmlspecialchars($edit['address'] ?? ''); ?></textarea></div>
                <div class="form-group">
                    <label>Map Pin (Click map to set exact location)</label>
                    <div id="mapPicker"></div>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; margin-top:10px;">
                        <input type="text" id="latitude" name="latitude" placeholder="Latitude" value="<?php echo htmlspecialchars($edit['latitude'] ?? '28.6139000'); ?>">
                        <input type="text" id="longitude" name="longitude" placeholder="Longitude" value="<?php echo htmlspecialchars($edit['longitude'] ?? '77.2090000'); ?>">
                        <input type="number" id="zoom_level" name="zoom_level" min="1" max="20" value="<?php echo htmlspecialchars($edit['zoom_level'] ?? '14'); ?>">
                    </div>
                    <small>Tip: Click anywhere on map to move pin.</small>
                </div>
                <div class="form-group">
                    <label>Map Embed URL (optional fallback)</label>
                    <input type="text" name="map_embed_url" value="<?php echo htmlspecialchars($edit['map_embed_url'] ?? ''); ?>" placeholder="https://www.google.com/maps/embed?...">
                </div>
                <div class="form-group"><label>Sort Order</label><input type="number" name="sort_order" value="<?php echo htmlspecialchars($edit['sort_order'] ?? 0); ?>"></div>
                <div class="form-group"><label><input type="checkbox" name="is_active" <?php echo ($edit['is_active'] ?? 1) ? 'checked' : ''; ?>> Active</label></div>
                <button type="submit" class="btn btn-primary"><?php echo $edit ? 'Update Location' : 'Add Location'; ?></button>
                <?php if ($edit): ?><a class="btn btn-outline" href="<?php echo BASE_URL; ?>admin/locations.php">Cancel</a><?php endif; ?>
            </form>
        </div>

        <div class="admin-card">
            <h2>All Locations</h2>
            <table>
                <thead><tr><th>ID</th><th>Title</th><th>Address</th><th>Pin</th><th>Active</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($locations as $loc): ?>
                        <tr>
                            <td><?php echo (int)$loc['id']; ?></td>
                            <td><?php echo htmlspecialchars($loc['title']); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($loc['address'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars(($loc['latitude'] ?? '-') . ', ' . ($loc['longitude'] ?? '-')); ?></td>
                            <td><?php echo (int)$loc['is_active'] ? 'Yes' : 'No'; ?></td>
                            <td>
                                <a href="?edit=<?php echo (int)$loc['id']; ?>">Edit</a> |
                                <a href="?delete=<?php echo (int)$loc['id']; ?>" onclick="return confirm('Delete this location?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($locations)): ?><tr><td colspan="6">No locations found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    var latInput = document.getElementById('latitude');
    var lngInput = document.getElementById('longitude');
    var zoomInput = document.getElementById('zoom_level');
    var startLat = parseFloat(latInput.value || '28.6139');
    var startLng = parseFloat(lngInput.value || '77.2090');
    var startZoom = parseInt(zoomInput.value || '14', 10);

    var map = L.map('mapPicker').setView([startLat, startLng], startZoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var marker = L.marker([startLat, startLng], {draggable: true}).addTo(map);

    function updateInputs(latlng) {
        latInput.value = latlng.lat.toFixed(7);
        lngInput.value = latlng.lng.toFixed(7);
        zoomInput.value = map.getZoom();
    }

    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        updateInputs(e.latlng);
    });

    marker.on('dragend', function () {
        updateInputs(marker.getLatLng());
    });

    map.on('zoomend', function () {
        zoomInput.value = map.getZoom();
    });
})();
</script>
</body>
</html>

