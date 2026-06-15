<?php
$pageTitle = 'My Purchased Cars | Kia India';
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$uid = (int) $_SESSION['user_id'];
$orders = [];
$stmt = $conn->prepare("SELECT o.*, c.name AS car_name, c.image AS car_image FROM orders o JOIN cars c ON o.car_id = c.id WHERE o.user_id = ? ORDER BY o.created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $orders[] = $row;
}

require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <h1 class="section-title">My Purchased Cars</h1>
        <?php if (empty($orders)): ?>
            <p>You have not purchased any cars yet.</p>
            <p><a href="<?php echo BASE_URL; ?>index.php" class="btn btn-primary">Browse Cars</a></p>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order):
                    $image = $order['car_image'] ?: 'car_default.jpg';
                ?>
                <div class="order-card">
                    <div class="order-media">
                        <img src="<?php echo BASE_URL . 'images/' . htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($order['car_name']); ?>">
                    </div>
                    <div class="order-info">
                        <h2><?php echo htmlspecialchars($order['car_name']); ?></h2>
                        <p><strong>Order ID:</strong> #<?php echo (int)$order['id']; ?></p>
                        <p><strong>Status:</strong> <?php echo htmlspecialchars(ucfirst($order['status'])); ?></p>
                        <p><strong>Booked On:</strong> <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></p>
                        <p><strong>Delivery Pincode:</strong> <?php echo htmlspecialchars($order['shipping_pincode']); ?></p>
                        <p><strong>Payment Method:</strong> <?php echo htmlspecialchars(strtoupper($order['payment_method'])); ?></p>
                        <?php if (!empty($order['coupon_code'])): ?>
                            <p><strong>Coupon:</strong> <?php echo htmlspecialchars($order['coupon_code']); ?> (Discount: <?php echo number_format($order['discount_amount'], 2); ?>)</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

