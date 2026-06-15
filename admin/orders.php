<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $orderId = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $valid = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($status, $valid, true)) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $orderId);
        if ($stmt->execute()) $message = 'Order status updated.';
    }
}

$orders = [];
$sql = "SELECT o.*, c.name AS car_name, u.first_name, u.last_name, u.email
        FROM orders o
        JOIN cars c ON c.id = o.car_id
        JOIN users u ON u.id = o.user_id
        ORDER BY o.created_at DESC";
$res = $conn->query($sql);
if ($res) while ($row = $res->fetch_assoc()) $orders[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Orders | Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <style>
        .admin-layout { display:grid; grid-template-columns:220px minmax(0,1fr); min-height:100vh; }
        .admin-sidebar { background:#111; color:#fff; padding:24px 18px; }
        .admin-sidebar h2 { font-size:1.1rem; margin-bottom:18px; }
        .admin-sidebar a { display:block; color:#ccc; padding:8px 10px; border-radius:6px; margin-bottom:4px; font-size:0.92rem; }
        .admin-sidebar a:hover { background:#1f1f1f; color:#fff; }
        .admin-main { padding:24px; background:#f4f4f4; }
        .admin-card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
        th, td { padding:10px 12px; border-bottom:1px solid #eee; text-align:left; font-size:0.9rem; vertical-align:top; }
        th { background:#111; color:#fff; }
    </style>
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Kia Admin</h2>
        <a href="<?php echo BASE_URL; ?>admin/index.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>admin/cars.php">Cars</a>
        <a href="<?php echo BASE_URL; ?>admin/slider.php">Slider</a>
        <a href="<?php echo BASE_URL; ?>admin/blogs.php">Blogs</a>
        <a href="<?php echo BASE_URL; ?>admin/coupons.php">Coupons</a>
        <a href="<?php echo BASE_URL; ?>admin/orders.php"><strong>Orders</strong></a>
        <a href="<?php echo BASE_URL; ?>admin/users.php">Users</a>
        <a href="<?php echo BASE_URL; ?>admin/contacts.php">Contacts</a>
        <a href="<?php echo BASE_URL; ?>index.php">View Site</a>
        <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
    </aside>
    <main class="admin-main">
        <div class="admin-card">
            <h1>Orders</h1>
            <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <table>
                <thead><tr><th>ID</th><th>Customer</th><th>Car</th><th>Amount</th><th>Address</th><th>Status</th><th>Update</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?php echo (int)$o['id']; ?></td>
                        <td><?php echo htmlspecialchars($o['first_name'] . ' ' . $o['last_name']); ?><br><small><?php echo htmlspecialchars($o['email']); ?></small></td>
                        <td><?php echo htmlspecialchars($o['car_name']); ?><br><small><?php echo date('d M Y H:i', strtotime($o['created_at'])); ?></small></td>
                        <td>Rs <?php echo number_format((float)$o['total_amount'], 2); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($o['shipping_address'])); ?><br><small><?php echo htmlspecialchars($o['shipping_pincode']); ?></small></td>
                        <td><strong><?php echo htmlspecialchars(ucfirst($o['status'])); ?></strong></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="order_id" value="<?php echo (int)$o['id']; ?>">
                                <select name="status">
                                    <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?>
                                        <option value="<?php echo $st; ?>" <?php echo $o['status'] === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary" style="padding:6px 10px; font-size:0.85rem;" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($orders)): ?><tr><td colspan="7">No orders found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>

