<?php
$pageTitle = 'Car Details | Kia India';
require_once __DIR__ . '/config.php';

$slug = trim($_GET['slug'] ?? '');
$car = null;
if ($slug !== '') {
    $stmt = $conn->prepare("SELECT * FROM cars WHERE slug = ? AND is_active = 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $car = $stmt->get_result()->fetch_assoc();
}

if (!$car) {
    http_response_code(404);
    $pageTitle = 'Car Not Found';
}

require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <?php if (!$car): ?>
        <div class="container">
            <h1 class="section-title">Car not found</h1>
            <p><a href="<?php echo BASE_URL; ?>index.php" class="btn btn-primary">Back to Cars</a></p>
        </div>
    <?php else:
        $imgUrl = BASE_URL . 'images/' . htmlspecialchars($car['image']);
        $cartAddUrl = BASE_URL . 'cart.php?action=add&amp;car_id=' . (int)$car['id'];
        $wishlistUrl = BASE_URL . 'wishlist.php?action=add&amp;car_id=' . (int)$car['id'];
    ?>
    <div class="car-detail">
        <div class="car-detail-media">
            <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($car['name']); ?>">
        </div>
        <div class="car-detail-info">
            <h1><?php echo htmlspecialchars($car['name']); ?></h1>
            <p class="price"><?php echo htmlspecialchars($car['price_range']); ?></p>
            <p><?php echo nl2br(htmlspecialchars($car['description'])); ?></p>
            <div class="car-detail-actions">
                <a href="<?php echo $cartAddUrl; ?>" class="btn btn-primary">Buy Now</a>
                <a href="<?php echo BASE_URL; ?>test_drive.php?car_id=<?php echo (int)$car['id']; ?>" class="btn btn-outline">Book Test Drive</a>
                <a href="<?php echo $wishlistUrl; ?>" class="btn btn-outline">Add to Wishlist</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</section>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

