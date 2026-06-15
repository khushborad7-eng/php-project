<?php
$pageTitle = 'Your Cart | Kia India';
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Simple cart: one car at a time for this flow
$action = $_GET['action'] ?? '';
if ($action === 'add' && isset($_GET['car_id'])) {
    $carId = (int) $_GET['car_id'];
    if ($carId > 0) {
        $stmt = $conn->prepare("SELECT id, name, price_range, image FROM cars WHERE id = ? AND is_active = 1");
        $stmt->bind_param("i", $carId);
        $stmt->execute();
        $car = $stmt->get_result()->fetch_assoc();
        if ($car) {
            $_SESSION['cart'] = [
                'car_id' => $car['id'],
                'name' => $car['name'],
                'price_range' => $car['price_range'],
                'image' => $car['image'],
                'qty' => 1,
            ];
            header('Location: ' . BASE_URL . 'cart.php');
            exit;
        }
    }
} elseif ($action === 'clear') {
    $_SESSION['cart'] = [];
    header('Location: ' . BASE_URL . 'cart.php');
    exit;
}

$cart = $_SESSION['cart'];

require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <h1 class="section-title">Your Cart</h1>

        <?php if (empty($cart)): ?>
            <p>Your cart is empty.</p>
            <p><a href="<?php echo BASE_URL; ?>index.php" class="btn btn-primary">Browse Cars</a></p>
        <?php else: ?>
            <div class="cart-item">
                <div class="cart-item-media">
                    <img src="<?php echo BASE_URL . 'images/' . htmlspecialchars($cart['image']); ?>" alt="<?php echo htmlspecialchars($cart['name']); ?>">
                </div>
                <div class="cart-item-info">
                    <h2><?php echo htmlspecialchars($cart['name']); ?></h2>
                    <p class="price"><?php echo htmlspecialchars($cart['price_range']); ?></p>
                    <p>Quantity: <?php echo (int) $cart['qty']; ?></p>
                    <div class="cart-actions">
                        <a href="<?php echo BASE_URL; ?>checkout.php" class="btn btn-primary">Proceed to Payment</a>
                        <a href="<?php echo BASE_URL; ?>cart.php?action=clear" class="btn btn-outline">Remove</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

