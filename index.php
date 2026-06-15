<?php
$pageTitle = 'Kia India | Cars, SUVs & Electric Vehicles';
require_once __DIR__ . '/config.php';

$cars = [];
$res = $conn->query("SELECT id, name, slug, description, price_range, image FROM cars WHERE is_active = 1 ORDER BY display_order ASC, id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) $cars[] = $row;
}

// Hero slider content
$slides = [];
$resSlides = $conn->query("SELECT * FROM slides WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
if ($resSlides) {
    while ($row = $resSlides->fetch_assoc()) {
        $slides[] = $row;
    }
}

require_once ROOT_PATH . 'includes/header.php';
?>
	<div class="hero-section">
		<?php if (!empty($slides)): ?>
		<div class="hero-slider" data-slider>
			<?php foreach ($slides as $index => $slide):
				$isActive = $index === 0 ? 'is-active' : '';
				$mediaPath = htmlspecialchars($slide['media_file']);
				$baseFolder = $slide['media_type'] === 'image' ? 'images/' : 'media/';
				$fullPath = (strpos($mediaPath, 'http') === 0) ? $mediaPath : (BASE_URL . $baseFolder . $mediaPath);
			?>
			<div class="hero-slide <?php echo $isActive; ?>" data-slide>
				<?php if ($slide['media_type'] === 'video'): ?>
					<video class="hero-video" muted playsinline preload="metadata">
						<source src="<?php echo $fullPath; ?>" type="video/mp4">
					</video>
				<?php else: ?>
					<div class="hero-image" style="background-image:url('<?php echo $fullPath; ?>');"></div>
				<?php endif; ?>
				<div class="hero-overlay">
					<h1><?php echo htmlspecialchars($slide['title']); ?></h1>
					<?php if (!empty($slide['subtitle'])): ?>
						<p><?php echo htmlspecialchars($slide['subtitle']); ?></p>
					<?php endif; ?>
					<?php if (!empty($slide['button_label']) && !empty($slide['button_link'])): ?>
						<a href="<?php echo htmlspecialchars($slide['button_link']); ?>" class="btn btn-primary">
							<?php echo htmlspecialchars($slide['button_label']); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
			<?php endforeach; ?>
			<div class="hero-dots" data-slider-dots>
				<?php foreach ($slides as $index => $_): ?>
					<button class="hero-dot <?php echo $index === 0 ? 'is-active' : ''; ?>" data-slide-index="<?php echo $index; ?>"></button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php else: ?>
		<video class="hero-video" autoplay muted loop playsinline poster="">
			<source src="<?php echo BASE_URL; ?>media/carvideo.mp4" type="video/mp4">
		</video>
		<?php endif; ?>
	</div>

	<section class="reviews-section" style="background: #faf7f4; padding: 34px 0;">
		<div class="container" style="max-width: 700px; margin: 0 auto;">
			<h2 class="reviews-title" style="text-align:center; font-size: 1.3rem; margin-bottom:28px; letter-spacing:1px;">What Our Customers Say</h2>
			<div class="reviews-slider" style="display: flex; gap: 18px; overflow-x: auto; scroll-behavior: smooth;">
				<!-- Review 1 -->
				<div class="review-card" style="background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); padding: 18px 12px 16px; min-width: 180px; flex: 0 0 185px; display: flex; flex-direction: column; align-items: center;">
					<img src="https://randomuser.me/api/portraits/women/44.jpg" alt="User" style="width:42px; height:42px; border-radius:50%; object-fit:cover; margin-bottom:9px;">
					<h3 style="font-size:0.93rem; margin:0 0 2px;font-weight:600;">Samantha Lee</h3>
					<p style="color:#b29d7f; font-size:0.82rem; margin-bottom:8px;">Toyota Supra</p>
					<p style="color:#433; font-size:0.92rem; line-height:1.5; text-align:center; margin-bottom:9px;">
						“Love my new car and a great, easy process!”
					</p>
					<div class="review-stars" style="color:#f7c14b; font-size:1rem;">
						&#9733;&#9733;&#9733;&#9733;&#9733;
					</div>
				</div>
				<!-- Review 2 -->
				<div class="review-card" style="background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); padding: 18px 12px 16px; min-width: 180px; flex: 0 0 185px; display: flex; flex-direction: column; align-items: center;">
					<img src="https://randomuser.me/api/portraits/men/36.jpg" alt="User" style="width:42px; height:42px; border-radius:50%; object-fit:cover; margin-bottom:9px;">
					<h3 style="font-size:0.93rem; margin:0 0 2px;font-weight:600;">Jacob Martinez</h3>
					<p style="color:#b29d7f; font-size:0.82rem; margin-bottom:8px;">Ford Mustang</p>
					<p style="color:#433; font-size:0.92rem; line-height:1.5; text-align:center; margin-bottom:9px;">
						“Great deals and friendly staff. Highly recommend.”
					</p>
					<div class="review-stars" style="color:#f7c14b; font-size:1rem;">
						&#9733;&#9733;&#9733;&#9733;&#9733;
					</div>
				</div>
				<!-- Review 3 -->
				<div class="review-card" style="background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); padding: 18px 12px 16px; min-width: 180px; flex: 0 0 185px; display: flex; flex-direction: column; align-items: center;">
					<img src="https://randomuser.me/api/portraits/women/52.jpg" alt="User" style="width:42px; height:42px; border-radius:50%; object-fit:cover; margin-bottom:9px;">
					<h3 style="font-size:0.93rem; margin:0 0 2px;font-weight:600;">Priya Singh</h3>
					<p style="color:#b29d7f; font-size:0.82rem; margin-bottom:8px;">BMW 3 Series</p>
					<p style="color:#433; font-size:0.92rem; line-height:1.5; text-align:center; margin-bottom:9px;">
						“Simple process, confident purchase. Thank you!”
					</p>
					<div class="review-stars" style="color:#f7c14b; font-size:1rem;">
						&#9733;&#9733;&#9733;&#9733;&#9733;
					</div>
				</div>
			</div>
		</div>
	</section>

	<section class="section">
		<h1 class="section-title" id="cars">Our Cars</h1>
		<?php
		$alt = false;
		foreach ($cars as $car):
			$imgUrl = BASE_URL . 'images/' . htmlspecialchars($car['image']);
			$alt = !$alt;
			$detailUrl = BASE_URL . 'car.php?slug=' . urlencode($car['slug']);
		?>
		<div class="cars-row">
			<div class="car-image-wrap">
				<a href="<?php echo $detailUrl; ?>">
					<img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($car['name']); ?>">
				</a>
			</div>
			<div class="car-desc">
				<h2><a href="<?php echo $detailUrl; ?>"><?php echo htmlspecialchars($car['name']); ?></a></h2>
				<p class="price"><?php echo htmlspecialchars($car['price_range']); ?></p>
				<p><?php echo nl2br(htmlspecialchars($car['description'])); ?></p>
				<div class="car-actions">
					<a href="<?php echo $detailUrl; ?>" class="btn btn-primary">View Details</a>
					<a href="<?php echo BASE_URL; ?>cart.php?action=add&amp;car_id=<?php echo (int)$car['id']; ?>" class="btn btn-outline">Buy Now</a>
				</div>
			</div>
		</div>
		<?php endforeach; ?>

		<?php if (empty($cars)): ?>
		<p class="text-center">No cars available at the moment. Check back soon.</p>
		<?php endif; ?>
	</section>
	<section class="full-width-footer-image" style="width:100vw; position:relative; left:50%; right:50%; margin-left:-50vw; margin-right:-50vw; padding:0; border:0;">
		<img 
			src="<?php echo BASE_URL; ?>images/kia-carnival%20footer%20image.png" 
			alt="Kia Carnival Footer" 
			style="display:block; width:100vw; max-width:100%; height:auto; object-fit:cover; margin:0; padding:0; border:0;"
			loading="lazy"
		>
	</section>
	

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>
