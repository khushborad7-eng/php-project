<?php
$pageTitle = 'My Wishlist | Kia India';
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$uid = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($action === 'add' && isset($_GET['car_id'])) {
    $carId = (int) $_GET['car_id'];
    if ($carId > 0) {
        $stmt = $conn->prepare("INSERT IGNORE INTO wishlists (user_id, car_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $uid, $carId);
        $stmt->execute();
    }
    header('Location: ' . BASE_URL . 'wishlist.php');
    exit;
}

if ($action === 'remove' && isset($_GET['car_id'])) {
    $carId = (int) $_GET['car_id'];
    if ($carId > 0) {
        $stmt = $conn->prepare("DELETE FROM wishlists WHERE user_id = ? AND car_id = ?");
        $stmt->bind_param("ii", $uid, $carId);
        $stmt->execute();
    }
    header('Location: ' . BASE_URL . 'wishlist.php');
    exit;
}

$items = [];
$stmt = $conn->prepare("SELECT w.car_id, c.name, c.price_range, c.image FROM wishlists w JOIN cars c ON w.car_id = c.id WHERE w.user_id = ? ORDER BY w.created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $items[] = $row;
}

require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <h1 class="section-title">My Wishlist</h1>
        <?php if (empty($items)): ?>
            <p>You have no cars in your wishlist.</p>
            <p><a href="<?php echo BASE_URL; ?>index.php" class="btn btn-primary">Browse Cars</a></p>
        <?php else: ?>
            <div class="wishlist-list">
                <?php foreach ($items as $item):
                    $image = $item['image'] ?: 'car_default.jpg';
                ?>
                <div class="wishlist-card">
                    <div class="wishlist-media">
                        <img src="<?php echo BASE_URL . 'images/' . htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    </div>
                    <div class="wishlist-info">
                        <h2><?php echo htmlspecialchars($item['name']); ?></h2>
                        <p class="price"><?php echo htmlspecialchars($item['price_range']); ?></p>
                        <div class="wishlist-actions">
                            <a href="<?php echo BASE_URL; ?>cart.php?action=add&amp;car_id=<?php echo (int)$item['car_id']; ?>" class="btn btn-primary">Buy Now</a>
                            <a href="<?php echo BASE_URL; ?>wishlist.php?action=remove&amp;car_id=<?php echo (int)$item['car_id']; ?>" class="btn btn-outline">Remove</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

