<?php
$pageTitle = 'Payment & Delivery | Kia India';
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$user = getCurrentUser();
$cart = $_SESSION['cart'] ?? [];
$isFakePayPage = (isset($_GET['pay']) && $_GET['pay'] === 'fake' && isset($_SESSION['fake_payment_flow']));

if (empty($cart) && !$isFakePayPage) {
    header('Location: ' . BASE_URL . 'cart.php');
    exit;
}

$error = '';
$success = '';
$couponNotice = '';

function createRazorpayOrder($amountPaise, $receipt) {
    if (!function_exists('curl_init')) {
        return [false, null, 'cURL extension is not enabled in PHP.'];
    }

    $payload = json_encode([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => $receipt,
        'payment_capture' => 1
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);
        return [true, $data, ''];
    }

    if (!empty($curlError)) {
        return [false, null, 'cURL error: ' . $curlError];
    }

    $msg = 'Razorpay API error';
    $data = json_decode((string)$response, true);
    if (is_array($data) && isset($data['error']['description'])) {
        $msg = $data['error']['description'];
    } elseif (!empty($response)) {
        $msg = $response;
    }

    return [false, null, $msg];
}

// Helper: apply coupon
function applyCoupon($code, $subtotal, $conn) {
    $code = trim($code);
    if ($code === '') return [0, null];
    $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (valid_from IS NULL OR valid_from <= NOW()) AND (valid_to IS NULL OR valid_to >= NOW())");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc();
    if (!$c) return [0, null];
    if ($c['max_uses'] !== null && $c['used_count'] >= $c['max_uses']) return [0, null];

    $discount = 0;
    if ($c['discount_type'] === 'fixed') {
        $discount = min($subtotal, (float)$c['discount_value']);
    } else {
        $discount = $subtotal * ((float)$c['discount_value'] / 100.0);
    }
    return [$discount, $c];
}

// In this demo, we can't parse textual price_range safely into a number,
// so we use a symbolic base price of 1.00 for discount math and
// store the human-readable price_range alongside the order.
$basePriceText = $cart['price_range'] ?? '';

// Try to derive a numeric subtotal from text like "Rs 10.49 lakh - Rs 18.65 lakh"
// We use the first number as an estimated checkout amount.
function estimateAmountFromPriceText($text) {
    $text = strtolower((string)$text);
    if (preg_match('/(\d+(?:\.\d+)?)/', $text, $m)) {
        $amount = (float)$m[1];
        if (strpos($text, 'lakh') !== false) {
            $amount *= 100000;
        } elseif (strpos($text, 'crore') !== false) {
            $amount *= 10000000;
        }
        return max(1.0, $amount);
    }
    return 1.0;
}

$subtotal = estimateAmountFromPriceText($basePriceText);
$couponCodeInput = trim($_POST['coupon_code'] ?? '');
$appliedDiscount = 0.0;
$appliedCoupon = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Apply coupon preview action (without placing order)
    if (isset($_POST['apply_coupon'])) {
        if ($couponCodeInput === '') {
            $couponNotice = 'Please enter a coupon code.';
        } else {
            [$previewDiscount, $previewCoupon] = applyCoupon($couponCodeInput, $subtotal, $conn);
            if (!$previewCoupon) {
                $couponNotice = 'Invalid or expired coupon.';
            } else {
                $appliedDiscount = $previewDiscount;
                $appliedCoupon = $previewCoupon;
                $couponNotice = 'Coupon applied successfully.';
            }
        }
    }

    // Place order action
    if (isset($_POST['place_order'])) {
    $shipping_name = trim($_POST['shipping_name'] ?? '');
    $shipping_phone = trim($_POST['shipping_phone'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $shipping_pincode = trim($_POST['shipping_pincode'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cod';
    $coupon_code = trim($_POST['coupon_code'] ?? '');

    if ($shipping_name === '' || $shipping_phone === '' || $shipping_address === '' || $shipping_pincode === '') {
        $error = 'Please fill all delivery details.';
    } else {
        [$discount, $couponRow] = applyCoupon($coupon_code, $subtotal, $conn);
        $total = max(0, $subtotal - $discount);

        $stmt = $conn->prepare("INSERT INTO orders (user_id, car_id, quantity, base_price, total_amount, status, shipping_name, shipping_phone, shipping_address, shipping_pincode, payment_method, coupon_code, discount_amount) VALUES (?, ?, 1, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?)");
        $uid = (int)$_SESSION['user_id'];
        $carId = (int)$cart['car_id'];
        $payment_method = in_array($payment_method, ['cod','card','upi','netbanking','razorpay'], true) ? $payment_method : 'cod';
        $stmt->bind_param(
            "iisdssssssd",
            $uid,
            $carId,
            $basePriceText,
            $total,
            $shipping_name,
            $shipping_phone,
            $shipping_address,
            $shipping_pincode,
            $payment_method,
            $coupon_code,
            $discount
        );
        if ($stmt->execute()) {
            $orderId = $stmt->insert_id;
            if (!empty($couponRow)) {
                $conn->query("UPDATE coupons SET used_count = used_count + 1 WHERE id = " . (int)$couponRow['id']);
            }
            
            // Handle payment based on method
            if ($payment_method === 'razorpay') {
                // Demo/fake payment flow (no Razorpay account/login required)
                $_SESSION['cart'] = [];
                $_SESSION['fake_payment_flow'] = [
                    'internal_order_id' => $orderId,
                    'amount' => $total
                ];
                header('Location: ' . BASE_URL . 'checkout.php?pay=fake');
                exit;
            } else {
                $_SESSION['cart'] = [];
                $success = 'Order placed successfully! You can see it in your Purchased Cars page.';
            }
        } else {
            $error = 'Could not place order. Please try again.';
        }
    }
    }
}

require_once ROOT_PATH . 'includes/header.php';
$rzCheckout = $_SESSION['rz_checkout'] ?? null;
$fakePaymentFlow = $_SESSION['fake_payment_flow'] ?? null;
if ($fakePaymentFlow && isset($_GET['pay']) && $_GET['pay'] === 'fake') {
    unset($_SESSION['fake_payment_flow']);
}
?>
<section class="section">
    <div class="container">
        <h1 class="section-title">Payment & Delivery</h1>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <p><a href="<?php echo BASE_URL; ?>orders.php" class="btn btn-primary">View Purchased Cars</a></p>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <div class="checkout-summary">
                <h2>Car Summary</h2>
                <p><strong><?php echo htmlspecialchars($cart['name'] ?? ''); ?></strong></p>
                <p>Listed Price: <?php echo htmlspecialchars($basePriceText); ?></p>
                <p>Estimated Amount: Rs <?php echo number_format($subtotal, 2); ?></p>
                <?php
                    if ($appliedCoupon === null && $couponCodeInput !== '') {
                        [$tmpDiscount, $tmpCoupon] = applyCoupon($couponCodeInput, $subtotal, $conn);
                        if ($tmpCoupon) {
                            $appliedCoupon = $tmpCoupon;
                            $appliedDiscount = $tmpDiscount;
                        }
                    }
                    $finalAmount = max(0, $subtotal - $appliedDiscount);
                ?>
                <?php if ($appliedCoupon): ?>
                    <p style="color:#0a7a2f;">Coupon (<?php echo htmlspecialchars($appliedCoupon['code']); ?>): - Rs <?php echo number_format($appliedDiscount, 2); ?></p>
                    <p><strong>Payable Total: Rs <?php echo number_format($finalAmount, 2); ?></strong></p>
                <?php endif; ?>
            </div>

            <form method="post" action="">
                <h2>Delivery Details</h2>
                <div class="form-group">
                    <label for="shipping_name">Full Name</label>
                    <input type="text" id="shipping_name" name="shipping_name" required value="<?php echo htmlspecialchars($_POST['shipping_name'] ?? ($user['first_name'] . ' ' . $user['last_name'])); ?>">
                </div>
                <div class="form-group">
                    <label for="shipping_phone">Mobile Number</label>
                    <input type="text" id="shipping_phone" name="shipping_phone" required value="<?php echo htmlspecialchars($_POST['shipping_phone'] ?? ($user['phone'] ?? '')); ?>">
                </div>
                <div class="form-group">
                    <label for="shipping_address">Delivery Address</label>
                    <textarea id="shipping_address" name="shipping_address" rows="3" required><?php echo htmlspecialchars($_POST['shipping_address'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="shipping_pincode">Pincode</label>
                    <input type="text" id="shipping_pincode" name="shipping_pincode" required value="<?php echo htmlspecialchars($_POST['shipping_pincode'] ?? ''); ?>">
                </div>

                <h2>Payment</h2>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" id="payment_method">
                        <option value="cod" <?php echo (($_POST['payment_method'] ?? '') === 'cod') ? 'selected' : ''; ?>>Cash on Delivery</option>
                        <option value="razorpay" <?php echo (($_POST['payment_method'] ?? '') === 'razorpay') ? 'selected' : ''; ?>>Razorpay Demo Payment</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="coupon_code">Discount Coupon</label>
                    <input type="text" id="coupon_code" name="coupon_code" value="<?php echo htmlspecialchars($_POST['coupon_code'] ?? ''); ?>" placeholder="Enter coupon code (optional)">
                    <?php if ($couponNotice): ?>
                        <div style="margin-top:8px; color:<?php echo $appliedCoupon ? '#0a7a2f' : '#b00020'; ?>; font-size:0.9rem;">
                            <?php echo htmlspecialchars($couponNotice); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="submit" name="apply_coupon" value="1" class="btn btn-outline" style="margin-right:10px;">Apply Coupon</button>

                <button type="submit" name="place_order" value="1" class="btn btn-primary" id="submit_btn">Place Order</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<style>
.rz-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 9999;
    display: none; align-items: center; justify-content: center; padding: 16px;
}
.rz-box {
    width: 100%; max-width: 420px; background: #fff; border-radius: 14px; padding: 22px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.25); text-align: center;
}
.rz-title { font-size: 1.2rem; font-weight: 700; margin-bottom: 8px; }
.rz-sub { color: #555; margin-bottom: 16px; }
.rz-actions { display: flex; gap: 10px; justify-content: center; margin-top: 10px; }
.rz-spinner {
    width: 62px; height: 62px; border: 6px solid #eee; border-top-color: #c41e3a;
    border-radius: 50%; margin: 10px auto 12px; animation: rzspin 1s linear infinite;
}
.rz-check {
    width: 68px; height: 68px; border-radius: 50%; margin: 8px auto 12px;
    background: #1faa59; color: #fff; display: flex; align-items: center; justify-content: center;
    font-size: 2rem; animation: pop 0.35s ease;
}
.rz-glow {
    position: absolute;
    inset: -40% -20% auto -20%;
    height: 180px;
    background: radial-gradient(circle, rgba(196,30,58,0.22) 0%, rgba(196,30,58,0) 70%);
    pointer-events: none;
}
.rz-stepper {
    margin: 6px auto 12px;
    width: 92%;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}
.rz-step {
    height: 7px;
    border-radius: 999px;
    background: #ececec;
    overflow: hidden;
}
.rz-step > span {
    display: block;
    width: 0%;
    height: 100%;
    background: linear-gradient(90deg, #c41e3a, #ff6a7f);
}
.rz-step.active > span { animation: fill 0.8s linear forwards; }
.rz-step.done > span { width: 100%; }
.rz-processing-note {
    font-size: 0.92rem;
    color: #666;
}
.rz-success-burst {
    width: 90px;
    height: 90px;
    margin: 4px auto 8px;
    border-radius: 50%;
    position: relative;
    background: radial-gradient(circle, #42c879 35%, #1faa59 100%);
    animation: pop 0.4s ease;
}
.rz-success-burst:before,
.rz-success-burst:after {
    content: "";
    position: absolute;
    inset: -10px;
    border: 2px solid rgba(31,170,89,0.35);
    border-radius: 50%;
    animation: ripple 1.1s ease-out infinite;
}
.rz-success-burst:after {
    animation-delay: 0.35s;
}
.rz-check-icon {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 2.2rem;
    font-weight: 700;
}
@keyframes rzspin { to { transform: rotate(360deg); } }
@keyframes pop { 0% { transform: scale(0.6); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
@keyframes fill { from { width: 0%; } to { width: 100%; } }
@keyframes ripple {
    0% { transform: scale(0.85); opacity: 0.8; }
    100% { transform: scale(1.25); opacity: 0; }
}
</style>

<?php if ($rzCheckout): ?>
<div id="rzConfirmOverlay" class="rz-overlay">
    <div class="rz-box">
        <div class="rz-title">Confirm Razorpay Payment</div>
        <div class="rz-sub">You are about to pay <strong>Rs <?php echo number_format($rzCheckout['amount_paise'] / 100, 2); ?></strong>.</div>
        <div class="rz-actions">
            <button type="button" class="btn btn-outline" id="rzCancelBtn">Cancel</button>
            <button type="button" class="btn btn-primary" id="rzConfirmBtn">Confirm & Pay</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($fakePaymentFlow && isset($_GET['pay']) && $_GET['pay'] === 'fake'): ?>
<div id="fakeConfirmOverlay" class="rz-overlay">
    <div class="rz-box">
        <div class="rz-title">Confirm Demo Payment</div>
        <div class="rz-sub">You are about to pay <strong>Rs <?php echo number_format((float)$fakePaymentFlow['amount'], 2); ?></strong>.</div>
        <div class="rz-actions">
            <button type="button" class="btn btn-outline" id="fakeCancelBtn">Cancel</button>
            <button type="button" class="btn btn-primary" id="fakeConfirmBtn">Confirm Payment</button>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="rzProcessingOverlay" class="rz-overlay">
    <div class="rz-box" style="position:relative; overflow:hidden;">
        <div class="rz-glow"></div>
        <div class="rz-spinner"></div>
        <div class="rz-title">Processing Payment...</div>
        <div class="rz-sub">Please wait. Do not close this page.</div>
        <div class="rz-stepper">
            <div class="rz-step" id="rzStep1"><span></span></div>
            <div class="rz-step" id="rzStep2"><span></span></div>
            <div class="rz-step" id="rzStep3"><span></span></div>
        </div>
        <div class="rz-processing-note" id="rzProcessingNote">Securing transaction...</div>
    </div>
</div>

<div id="rzSuccessOverlay" class="rz-overlay">
    <div class="rz-box">
        <div class="rz-success-burst">
            <div class="rz-check-icon">✓</div>
        </div>
        <div class="rz-title">Payment Complete</div>
        <div class="rz-sub">Order placed successfully. Redirecting...</div>
    </div>
</div>

<script>
function showOverlay(id) { var el = document.getElementById(id); if (el) el.style.display = 'flex'; }
function hideOverlay(id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; }
function runProcessingStages() {
    var notes = ['Securing transaction...', 'Verifying payment...', 'Finalizing order...'];
    var stepEls = [document.getElementById('rzStep1'), document.getElementById('rzStep2'), document.getElementById('rzStep3')];
    var noteEl = document.getElementById('rzProcessingNote');
    stepEls.forEach(function (el) { if (el) { el.classList.remove('active'); el.classList.remove('done'); } });
    var idx = 0;
    function next() {
        if (idx > 0 && stepEls[idx - 1]) {
            stepEls[idx - 1].classList.remove('active');
            stepEls[idx - 1].classList.add('done');
        }
        if (idx < stepEls.length && stepEls[idx]) {
            stepEls[idx].classList.add('active');
            if (noteEl) noteEl.textContent = notes[idx] || 'Processing...';
            idx += 1;
            setTimeout(next, 850);
        }
    }
    next();
}

<?php if ($rzCheckout && isset($_GET['pay']) && $_GET['pay'] === 'razorpay'): ?>
(function setupRazorpayConfirm() {
    showOverlay('rzConfirmOverlay');
    document.getElementById('rzCancelBtn').addEventListener('click', function () {
        hideOverlay('rzConfirmOverlay');
        window.location.href = '<?php echo BASE_URL; ?>checkout.php';
    });
    document.getElementById('rzConfirmBtn').addEventListener('click', function () {
        hideOverlay('rzConfirmOverlay');
        initiateRazorpay();
    });
})();

function initiateRazorpay() {
    var options = {
        "key": "<?php echo RAZORPAY_KEY_ID; ?>",
        "amount": "<?php echo (int)$rzCheckout['amount_paise']; ?>",
        "currency": "INR",
        "name": "Kia Cars",
        "description": "Car Order Payment",
        "order_id": "<?php echo htmlspecialchars($rzCheckout['razorpay_order_id']); ?>",
        "handler": function (response) {
            // Payment successful, now verify and save
            showOverlay('rzProcessingOverlay');
            verifyRazorpayPayment(response);
        },
        "prefill": {
            "name": "<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>",
            "email": "<?php echo htmlspecialchars($user['email'] ?? ''); ?>",
            "contact": "<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
        },
        "theme": {
            "color": "#3399cc"
        },
        "modal": {
            "ondismiss": function() {
                window.location.href = '<?php echo BASE_URL; ?>checkout.php';
            }
        }
    };
    
    var rzp1 = new Razorpay(options);
    rzp1.open();
}
<?php endif; ?>

function verifyRazorpayPayment(response) {
    // Send payment details to server for verification
    fetch('<?php echo BASE_URL; ?>razorpay_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'razorpay_payment_id=' + response.razorpay_payment_id + 
              '&razorpay_order_id=' + response.razorpay_order_id + 
              '&razorpay_signature=' + response.razorpay_signature +
              '&order_id=' + <?php echo $rzCheckout ? (int)$rzCheckout['internal_order_id'] : 'null'; ?>
    })
    .then(response => response.json())
    .then(data => {
        hideOverlay('rzProcessingOverlay');
        if (data.success) {
            showOverlay('rzSuccessOverlay');
            setTimeout(function () {
                window.location.href = '<?php echo BASE_URL; ?>orders.php';
            }, 1700);
        } else {
            alert('Payment verification failed: ' + data.message);
            window.location.href = '<?php echo BASE_URL; ?>checkout.php';
        }
    })
    .catch(error => {
        hideOverlay('rzProcessingOverlay');
        console.error('Error:', error);
        alert('An error occurred during payment verification.');
        window.location.href = '<?php echo BASE_URL; ?>checkout.php';
    });
}

<?php if ($fakePaymentFlow && isset($_GET['pay']) && $_GET['pay'] === 'fake'): ?>
(function setupFakePaymentFlow() {
    showOverlay('fakeConfirmOverlay');
    document.getElementById('fakeCancelBtn').addEventListener('click', function () {
        hideOverlay('fakeConfirmOverlay');
        window.location.href = '<?php echo BASE_URL; ?>checkout.php';
    });
    document.getElementById('fakeConfirmBtn').addEventListener('click', function () {
        hideOverlay('fakeConfirmOverlay');
        showOverlay('rzProcessingOverlay');
        runProcessingStages();
        setTimeout(function () {
            hideOverlay('rzProcessingOverlay');
            showOverlay('rzSuccessOverlay');
            setTimeout(function () {
                window.location.href = '<?php echo BASE_URL; ?>orders.php';
            }, 1500);
        }, 1800);
    });
})();
<?php endif; ?>
</script>

