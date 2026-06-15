<?php
$pageTitle = 'Contact Us | Kia India';
require_once __DIR__ . '/config.php';

$success = '';
$error = '';
$locations = [];

// Ensure locations table exists before querying it.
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['firstname'] ?? '');
    $last_name = trim($_POST['lastname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = 'Please fill in first name, last name and email.';
    } else {
        $stmt = $conn->prepare("INSERT INTO contact_submissions (first_name, last_name, email, phone, topic, message) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone, $topic, $message);
        if ($stmt->execute()) {
            $success = 'Thank you! Your message has been sent. We will get back to you soon.';
            $_POST = [];
        } else {
            $error = 'Could not send message. Please try again.';
        }
    }
}

$resLoc = $conn->query("SELECT * FROM locations WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
if ($resLoc) while ($row = $resLoc->fetch_assoc()) $locations[] = $row;

require_once ROOT_PATH . 'includes/header.php';
?>
	<div class="page-hero">Contact Us</div>
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

	<div class="contact-page-wrapper">
		<div class="contact-info-card">
			<h2>We are here to help</h2>
			<p>
				Your satisfaction is our priority. If you have any question or comment about Kia,
				send a request and we will address it as quickly as possible.
			</p>
			<p style="margin-top:16px;">
				<strong>Call:</strong> 1800-108-5000<br>
				<strong>Email:</strong> kiacare@kiaindia.net
			</p>
			<p style="margin-top:8px;">
				For Corporate/Government/Fleet bulk orders:<br>
				institutionalsales@kiaindia.net
			</p>
		</div>

		<div class="contact-form-card">
			<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
			<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
			<form method="post" action="">
				<div class="form-group">
					<label for="fname">First Name</label>
					<input type="text" id="fname" name="firstname" required value="<?php echo htmlspecialchars($_POST['firstname'] ?? ''); ?>">
				</div>
				<div class="form-group">
					<label for="lname">Last Name</label>
					<input type="text" id="lname" name="lastname" required value="<?php echo htmlspecialchars($_POST['lastname'] ?? ''); ?>">
				</div>
				<div class="form-group">
					<label for="email">Email</label>
					<input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
				</div>
				<div class="form-group">
					<label for="phone">Mobile Number</label>
					<input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
				</div>
				<div class="form-group">
					<label for="topic">Topic</label>
					<select id="topic" name="topic">
						<option value="Ordering a Vehicle">Ordering a Vehicle</option>
						<option value="Vehicle Fleet orders">Vehicle Fleet orders</option>
						<option value="Product Support">Product Support</option>
						<option value="General Enquiry">General Enquiry</option>
					</select>
				</div>
				<div class="form-group">
					<label for="msg">Message</label>
					<textarea id="msg" name="message" rows="4"><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
				</div>
				<button type="submit" class="btn btn-primary">Submit</button>
			</form>
		</div>
	</div>

	<?php if (!empty($locations)): ?>
	<section class="section" style="padding-top:0;">
		<h2 class="section-title" style="margin-bottom:20px;">Visit Our Location</h2>
		<?php foreach ($locations as $loc): ?>
			<div class="container" style="max-width:1000px; margin-top:0; margin-bottom:22px;">
				<h3><?php echo htmlspecialchars($loc['title']); ?></h3>
				<p><?php echo nl2br(htmlspecialchars($loc['address'] ?? '')); ?></p>
				<?php if (!empty($loc['latitude']) && !empty($loc['longitude'])): ?>
					<div
						class="leaflet-contact-map"
						data-lat="<?php echo htmlspecialchars($loc['latitude']); ?>"
						data-lng="<?php echo htmlspecialchars($loc['longitude']); ?>"
						data-zoom="<?php echo (int)($loc['zoom_level'] ?? 14); ?>"
						style="height:360px; border-radius:10px; overflow:hidden;"></div>
				<?php elseif (!empty($loc['map_embed_url'])): ?>
					<iframe
						src="<?php echo htmlspecialchars($loc['map_embed_url']); ?>"
						width="100%"
						height="360"
						style="border:0; border-radius:10px;"
						allowfullscreen=""
						loading="lazy"
						referrerpolicy="no-referrer-when-downgrade"></iframe>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</section>
	<?php endif; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
	const maps = document.querySelectorAll('.leaflet-contact-map');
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
