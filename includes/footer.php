	<footer class="site-footer">
		<div class="footer-logo-bar">
			<img src="<?php echo BASE_URL; ?>images/carlogo1.jpg" alt="Kia">
		</div>
		<div class="footer-grid">
			<div class="footer-col">
				<h3>Quick Links</h3>
				<a href="<?php echo BASE_URL; ?>index.php">VR Showroom</a>
				<a href="<?php echo BASE_URL; ?>buy.php">Configure</a>
				<a href="<?php echo BASE_URL; ?>buy.php">Book Online</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Contact Us</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Find a Dealer</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Test Drive</a>
			</div>
			<div class="footer-col">
				<h3>Buy</h3>
				<a href="<?php echo BASE_URL; ?>buy.php">How It Works</a>
				<a href="<?php echo BASE_URL; ?>buy.php">Configure</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Find a Dealer</a>
				<a href="<?php echo BASE_URL; ?>kia_connect.php">Kia Connect</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Test Drive</a>
				<a href="<?php echo BASE_URL; ?>buy.php">EMI Calculator</a>
			</div>
			<div class="footer-col">
				<h3>Owners</h3>
				<a href="<?php echo BASE_URL; ?>services.php">Kia Services</a>
				<a href="<?php echo BASE_URL; ?>services.php">Service & Maintenance</a>
				<a href="<?php echo BASE_URL; ?>services.php">Service Offerings</a>
			</div>
			<div class="footer-col">
				<h3>Discover Kia</h3>
				<a href="<?php echo BASE_URL; ?>about.php">Our Story</a>
				<a href="<?php echo BASE_URL; ?>about.php">Kia in India</a>
				<a href="<?php echo BASE_URL; ?>features.php">Innovation</a>
			</div>
			<div class="footer-col">
				<h3>Legal</h3>
				<a href="<?php echo BASE_URL; ?>contact.php">Privacy Policy</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Terms of Use</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Contact</a>
			</div>
		</div>
		<div class="footer-bottom">
			For Assistance Call: 1800-108-5000 &nbsp;|&nbsp; Email: kiacare@kiaindia.net
		</div>
	</footer>

	<script>
	(function() {
		const slider = document.querySelector('[data-slider]');
		if (!slider) return;

		const slides = Array.from(slider.querySelectorAll('[data-slide]'));
		const dotsContainer = slider.querySelector('[data-slider-dots]');
		const dots = dotsContainer ? Array.from(dotsContainer.querySelectorAll('.hero-dot')) : [];
		if (!slides.length) return;

		let current = 0;
		let timerId = null;
		const INTERVAL = 8000;

		function showSlide(index) {
			slides.forEach((slide, i) => {
				slide.classList.toggle('is-active', i === index);
				const video = slide.querySelector('video');
				if (video) {
					if (i === index) {
						video.currentTime = 0;
						video.play().catch(() => {});
					} else {
						video.pause();
					}
				}
			});
			dots.forEach((dot, i) => {
				dot.classList.toggle('is-active', i === index);
			});
			current = index;
		}

		function nextSlide() {
			const next = (current + 1) % slides.length;
			showSlide(next);
		}

		function startTimer() {
			clearInterval(timerId);
			timerId = setInterval(nextSlide, INTERVAL);
		}

		if (dots.length) {
			dots.forEach((dot, index) => {
				dot.addEventListener('click', () => {
					showSlide(index);
					startTimer();
				});
			});
		}

		showSlide(0);
		startTimer();
	})();
	</script>
</body>
</html>
