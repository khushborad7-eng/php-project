<?php
$pageTitle = 'Kia Connect | Kia India';
require_once __DIR__ . '/config.php';
require_once ROOT_PATH . 'includes/header.php';
$base = BASE_URL;
?>
	<div class="kiaconnect">
		<video class="hero-video" autoplay muted loop playsinline>
			<source src="<?php echo $base; ?>media/kiaconnect.mp4" type="video/mp4">
		</video>
	</div>
	<div class="kiaconnect-box1">
		<div class="kiaconnect-left">
			<img src="<?php echo $base; ?>images/connect1.jpg" alt="Smart">
			<h1>Smart</h1>
			<h4>Accelerate The Driving Experience</h4>
			<h4>Live Traffic Notification</h4>
			<h4>3D Maps For Enhanced User Experience</h4>
			<h4>Send Destination Route To Car</h4>
		</div>
		<div class="kiaconnect-middle">
			<img src="<?php echo $base; ?>images/connect2.jpg" alt="Secure">
			<h1>Secure</h1>
			<h4>Enjoy The Drive With Complete Peace Of Mind</h4>
			<h4>24X7 Emergency Assistance</h4>
			<h4>Auto-Collision Notification</h4>
		</div>
		<div class="kiaconnect-right">
			<img src="<?php echo $base; ?>images/connect3.jpg" alt="Futuristic">
			<h1>Futuristic</h1>
			<h4>Experience Seamless advanced connectivity</h4>
			<h4>Remote Vehicle Control</h4>
			<h4>AI-Based Voice Assistance</h4>
		</div>
	</div>
	<div class="kiaconnect-box2"><h1>Kia Connect Features</h1></div>

	<div class="kiaconnect-box-1">
		<?php
		$features = [
			['k1.jpg', 'Remote Engine Start/Stop', 'Start/stop the vehicle engine remotely with Kia Connect app.'],
			['k2.jpg', 'Remote AC Control', 'Remotely set the desired AC temperature inside the car before stepping into it.'],
			['k3.jpg', 'Remote Smart Pure Air ON', 'Remotely purify the air inside the car, before even stepping in.'],
			['k4.jpg', 'Send destination route to the car', 'Search for your destination on the Kia Connect app and send link to the car.'],
			['k5.jpg', 'Live traffic information', 'Avoid getting stuck in traffic, with real-time traffic updates. Note: Available in select states only.'],
			['k6.jpg', 'Desired destination search', 'Search desired destination (restaurant, fuel station, multiplex and other local search).'],
			['k7.jpg', 'OTA map and System updates', 'Update latest maps and system in vehicle conveniently on the go through over the air update technology.'],
			['k8.jpg', 'Smart watch connectivity', 'Seamlessly connect with your car with the help of smartwatch.'],
			['k9.jpg', 'Smart Pure Air-In car AQI monitoring', 'Check the Air Quality Index inside the car remotely from the Kia Connect App.'],
		];
		foreach ($features as $f): ?>
		<div class="kiaconnect-box-2">
			<div class="kiaconnect-box-3"><img src="<?php echo $base; ?>images/<?php echo $f[0]; ?>" alt="<?php echo htmlspecialchars($f[1]); ?>"></div>
			<div class="kiaconnect-box-4">
				<h1><?php echo htmlspecialchars($f[1]); ?></h1>
				<p><?php echo htmlspecialchars($f[2]); ?></p>
			</div>
		</div>
		<?php endforeach; ?>
	</div>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>
