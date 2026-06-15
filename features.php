<?php
$pageTitle = 'Features | Kia India';
require_once __DIR__ . '/config.php';
require_once ROOT_PATH . 'includes/header.php';
$base = BASE_URL . 'images/';
?>
	<div class="features">
		<h1>Meet our Global Superstar</h1>
		<h1>EV6 Features</h1>
	</div>
	<div class="features-box">
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base; ?>a1.jpg" alt="Sustainable Material"></div>
			<div class="features-box3">
				<h1>Sustainable Material</h1>
				<p>The upholstery makes use of sustainable suede and vegan leather while the cabin uses abundant recycled and durable materials.</p>
			</div>
		</div>
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base; ?>a2.jpg" alt="Remote Folding Seats"></div>
			<div class="features-box3">
				<h1>Remote Folding 60:40 Split Rear Seats</h1>
				<p>Pull the conveniently located remote release lever on the wall of the cargo space to fold the rear seatback down, creating 1,300 l of storage capacity.</p>
			</div>
		</div>
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base; ?>a3.jpg" alt="Wide Electric Sunroof"></div>
			<div class="features-box3">
				<h1>Wide Electric Sunroof</h1>
				<p>The roomy dimensions of the Kia EV6 seem to expand with the wide sunroof.</p>
			</div>
		</div>
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base; ?>a4.jpg" alt="LED Tail Lamps"></div>
			<div class="features-box3">
				<h1>Connected LED Tail Lamps with Sequential Indicators</h1>
				<p>The dynamic curved shape full LED tail light lends sleek and futuristic look to the rear of EV6.</p>
			</div>
		</div>
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base; ?>a5.jpg" alt="Door Handles"></div>
			<div class="features-box3">
				<h1>Body Coloured Exterior Flush Door Handles - Automatic</h1>
				<p>The seamlessly designed auto-door handles are hidden inside the door and pop-out as you approach it with the smart key.</p>
			</div>
		</div>
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base; ?>a6.jpg" alt="Alloy Wheels"></div>
			<div class="features-box3">
				<h1>R19 – 48.74 cm (19") Crystal-Cut Alloy Wheels</h1>
				<p>The edgy alloy wheel design along with two color tone makes a statement and lends the EV6 a sporty and distinctive stance.</p>
			</div>
		</div>
	</div>
	<div class="features-boxer1"><img src="<?php echo $base; ?>b1.jpg" alt="Space Innovation"></div>
	<div class="features-boxer2">
		<h1>Space Innovation</h1>
		<h4>Driver and Passenger Relaxation Seats</h4>
		<p>Front seats recline at the press of a button to a zero-gravity position to give maximum relaxation to the occupant.</p>
	</div>
	<div class="features-boxer1"><img src="<?php echo $base; ?>b2.jpg" alt="Touchscreen"></div>
	<div class="features-boxer3">
		<h1>31.24 cm (12.3") Curved Touchscreen Navigation</h1>
		<p>The integrated curved display is not only beautiful but also offers a truly immersive experience along with maximum visibility and intuitiveness.</p>
	</div>
	<div class="features-boxer4"><img src="<?php echo $base; ?>b3.jpg" alt="AR HUD"></div>
	<div class="features-boxer3">
		<h1>Augmented Reality Head-Up Display</h1>
		<p>Key information such as speed and lane safety indication is projected in an intuitive manner on the windscreen.</p>
	</div>

	<div class="features1">
		<h1>Meet our Global Superstar</h1>
		<h1>Seltos Features</h1>
	</div>
	<div class="features-box">
		<?php
		$seltos = [
			['c1.jpg', 'Lets you enjoy the ease of driving with clutch-free and manual transmission even with diesel engine'],
			['c2.jpg', 'Paddle Shifters help in quick gear shift, while Drive Modes adapt to different driving conditions with perfection. Now standard in automatic variants.'],
			['c3.jpg', 'Gives you an added sense of superior safety with 6 airbags standard across all variants.'],
			['c4.jpg', 'All Wheel Disc Brakes let you stay in control in case of accidental braking. Standard across all variants.'],
			['c5.jpg', 'ESC, HAC, VSM and BA enhance the safety aspect by constantly monitoring your drive. Standard across all variants.'],
			['c6.jpg', 'The most futuristic connected car experience is here. With 58 smart features, it makes every drive future-ready.'],
		];
		foreach ($seltos as $s): ?>
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base . $s[0]; ?>" alt=""></div>
			<div class="features-box3"><p><?php echo htmlspecialchars($s[1]); ?></p></div>
		</div>
		<?php endforeach; ?>
	</div>

	<div class="features2"><h1>CARENS Features</h1></div>
	<div class="features-box5">
		<div class="features-box-1"><img src="<?php echo $base; ?>d1.jpg" alt="Carens Safety"></div>
		<div class="features-box-2">
			<h1>Robust 10 Hi-Safety Package</h1>
			<p>Kia Carens is built extraordinarily safe for you and your family with 10 robust safety features: 6 Airbags, ABS, ESC, HAC, VSM, DBC (Downhill Brake Control), BAS, All-Wheel Disc Brakes, TPMS Highline and Rear Parking Sensors available across ALL CARENS VARIANTS.</p>
		</div>
	</div>
	<div class="features-box5">
		<div class="features-box-2">
			<h1>Kia Connect</h1>
			<p>With 66 Smart Features, Kia Connect delivers an unmatched connected car experience. Its smart, secure and futuristic features ensure seamless advanced connectivity and complete peace of mind. By integrating your smartphone, car, and its infotainment system into a single unit, Kia Connect provides a secure, convenient, and joyful experience of owning a Kia.</p>
		</div>
		<div class="features-box-1"><img src="<?php echo $base; ?>d2.jpg" alt="Kia Connect"></div>
	</div>
	<div class="features-box5">
		<div class="features-box-1"><img src="<?php echo $base; ?>d3.jpg" alt="Your Own Space"></div>
		<div class="features-box-2">
			<h1>Your Own Space</h1>
			<p>Be it the spacious seating or the remarkably large boot space, the Kia Carens gives you all the space you will ever need for your family adventures.</p>
		</div>
	</div>

	<div class="features3"><h1>SONET X-LINE Features</h1></div>
	<div class="features-box">
		<?php
		$sonet = [
			['e1.jpg', 'Awe-inspiring exterior that will make the roads envy you'],
			['e2.jpg', 'A tantalising combination for your sense'],
			['e3.jpg', 'R16-40.64 cm (16") alloy wheels to give you the ultimate resolute stance'],
			['e4.jpg', 'Kia Signature Tiger Nose Grille now wilder than ever'],
			['e5.jpg', 'Add a distinct attraction to the front appeal'],
			['e6.jpg', 'Lends an aggressive look to the front end.'],
		];
		foreach ($sonet as $s): ?>
		<div class="features-box1">
			<div class="features-box2"><img src="<?php echo $base . $s[0]; ?>" alt=""></div>
			<div class="features-box3"><p><?php echo htmlspecialchars($s[1]); ?></p></div>
		</div>
		<?php endforeach; ?>
	</div>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>
