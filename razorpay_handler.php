<?php
/**
 * Razorpay Payment Verification Handler
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
$razorpay_signature = $_POST['razorpay_signature'] ?? '';
$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

if (!$razorpay_payment_id || !$razorpay_order_id || !$razorpay_signature || !$order_id) {
    echo json_encode(['success' => false, 'message' => 'Missing payment details']);
    exit;
}

$rzCheckout = $_SESSION['rz_checkout'] ?? null;
if (!$rzCheckout || (int)$rzCheckout['internal_order_id'] !== $order_id || $rzCheckout['razorpay_order_id'] !== $razorpay_order_id) {
    echo json_encode(['success' => false, 'message' => 'Session mismatch. Please retry payment.']);
    exit;
}

// Verify the order exists and belongs to the logged-in user
$stmt = $conn->prepare("SELECT id, user_id, total_amount, status FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order || $order['user_id'] != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Order not found or unauthorized']);
    exit;
}

// Verify Razorpay signature for security
$generated_signature = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, RAZORPAY_KEY_SECRET);

if ($generated_signature !== $razorpay_signature) {
    echo json_encode(['success' => false, 'message' => 'Payment signature verification failed']);
    exit;
}

// Signature is valid - update order status and clear cart
$stmt = $conn->prepare("UPDATE orders SET status = 'processing' WHERE id = ?");
$stmt->bind_param("i", $order_id);

if ($stmt->execute()) {
    $_SESSION['cart'] = [];
    unset($_SESSION['rz_checkout']);
    echo json_encode(['success' => true, 'message' => 'Payment verified successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update order status']);
}
?>
