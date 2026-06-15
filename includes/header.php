<?php
if (!defined('ROOT_PATH')) require_once __DIR__ . '/../config.php';
$pageTitle = $pageTitle ?? 'Kia India | Cars, SUVs & Electric Vehicles';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo htmlspecialchars($pageTitle); ?></title>
	<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
	<header class="site-header">
		<div class="header-inner">
			<nav class="nav-left">
				<a href="<?php echo BASE_URL; ?>index.php">Cars</a>
				<a href="<?php echo BASE_URL; ?>services.php">Services</a>
				<a href="<?php echo BASE_URL; ?>features.php">Features</a>
				<a href="<?php echo BASE_URL; ?>buy.php">Buy</a>
				<a href="<?php echo BASE_URL; ?>blogs.php">Blogs</a>
			</nav>
			<a href="<?php echo BASE_URL; ?>index.php" class="header-logo">
				<img src="<?php echo BASE_URL; ?>images/carlogo.png" alt="Kia">
			</a>
			<nav class="nav-right">
				<a href="<?php echo BASE_URL; ?>kia_connect.php">Kia Connect</a>
				<a href="<?php echo BASE_URL; ?>locations.php">Locations</a>
				<a href="<?php echo BASE_URL; ?>about.php">About Us</a>
				<a href="<?php echo BASE_URL; ?>contact.php">Contact Us</a>
				<a href="<?php echo BASE_URL; ?>wishlist.php">Wishlist</a>
				<a href="<?php echo BASE_URL; ?>orders.php">Purchased</a>
				<?php if (isLoggedIn()): $user = getCurrentUser(); ?>
					<a href="<?php echo BASE_URL; ?>profile.php" style="opacity:0.8;"><?php echo htmlspecialchars($user['first_name']); ?></a>
					<a href="<?php echo BASE_URL; ?>logout.php">Logout</a>
				<?php else: ?>
					<a href="<?php echo BASE_URL; ?>login.php">Login</a>
					<a href="<?php echo BASE_URL; ?>register.php">Register</a>
				<?php endif; ?>
			</nav>
		</div>
	</header>
