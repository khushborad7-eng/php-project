<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$message = '';
$error = '';

// Ensure table exists (safe fallback)
$conn->query("
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    discount_type ENUM('fixed','percent') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    max_uses INT NULL,
    used_count INT NOT NULL DEFAULT 0,
    valid_from DATETIME NULL,
    valid_to DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM coupons WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header('Location: ' . BASE_URL . 'admin/coupons.php?msg=' . urlencode('Coupon deleted.'));
        exit;
    }
}

// Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $description = trim($_POST['description'] ?? '');
    $discount_type = ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
    $discount_value = (float)($_POST['discount_value'] ?? 0);
    $max_uses = trim($_POST['max_uses'] ?? '');
    $valid_from = trim($_POST['valid_from'] ?? '');
    $valid_to = trim($_POST['valid_to'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $maxUsesVal = $max_uses === '' ? null : (int)$max_uses;
    $validFromVal = $valid_from === '' ? null : $valid_from;
    $validToVal = $valid_to === '' ? null : $valid_to;

    if ($code === '' || $discount_value <= 0) {
        $error = 'Coupon code and discount value are required.';
    } elseif ($validFromVal && $validToVal && strtotime($validFromVal) > strtotime($validToVal)) {
        $error = 'Valid To must be after Valid From.';
    } else {
        // Prevent duplicate code before insert/update
        $dupStmt = $conn->prepare("SELECT id FROM coupons WHERE code = ? AND id <> ?");
        $dupStmt->bind_param("si", $code, $id);
        $dupStmt->execute();
        $dupExists = $dupStmt->get_result()->num_rows > 0;

        if ($dupExists) {
            $error = 'Coupon code already exists. Please use a unique code.';
        } else {
            if ($id > 0) {
                $stmt = $conn->prepare("UPDATE coupons SET code=?, description=?, discount_type=?, discount_value=?, max_uses=?, valid_from=?, valid_to=?, is_active=? WHERE id=?");
                $stmt->bind_param("sssdissii", $code, $description, $discount_type, $discount_value, $maxUsesVal, $validFromVal, $validToVal, $is_active, $id);
                try {
                    if ($stmt->execute()) {
                        $message = 'Coupon updated successfully.';
                    }
                } catch (mysqli_sql_exception $e) {
                    $error = 'Could not update coupon. ' . $e->getMessage();
                }
            } else {
                $stmt = $conn->prepare("INSERT INTO coupons (code, description, discount_type, discount_value, max_uses, valid_from, valid_to, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssdissi", $code, $description, $discount_type, $discount_value, $maxUsesVal, $validFromVal, $validToVal, $is_active);
                try {
                    if ($stmt->execute()) {
                        $message = 'Coupon created successfully.';
                    }
                } catch (mysqli_sql_exception $e) {
                    $error = 'Could not create coupon. ' . $e->getMessage();
                }
            }
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] !== '') {
    $message = $_GET['msg'];
}

$coupons = [];
$res = $conn->query("SELECT * FROM coupons ORDER BY created_at DESC, id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $coupons[] = $row;
    }
}

$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    foreach ($coupons as $coupon) {
        if ((int)$coupon['id'] === $editId) {
            $edit = $coupon;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Coupons | Admin</title>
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
        <a href="<?php echo BASE_URL; ?>admin/coupons.php"><strong>Coupons</strong></a>
        <a href="<?php echo BASE_URL; ?>admin/orders.php">Orders</a>
        <a href="<?php echo BASE_URL; ?>admin/locations.php">Locations</a>
        <a href="<?php echo BASE_URL; ?>admin/users.php">Users</a>
        <a href="<?php echo BASE_URL; ?>admin/contacts.php">Contacts</a>
        <a href="<?php echo BASE_URL; ?>index.php">View Site</a>
        <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
    </aside>

    <main class="admin-main">
        <div class="admin-card">
            <h1><?php echo $edit ? 'Edit Coupon' : 'Create Coupon'; ?></h1>
            <?php if ($message): ?><div class="alert alert-success" style="margin-top:12px;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error" style="margin-top:12px;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <form method="post" action="" style="margin-top:16px; max-width:720px;">
                <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo (int)$edit['id']; ?>"><?php endif; ?>
                <div class="form-group">
                    <label>Coupon Code</label>
                    <input type="text" name="code" required value="<?php echo htmlspecialchars($edit['code'] ?? ''); ?>" placeholder="e.g. NEWCAR10">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" value="<?php echo htmlspecialchars($edit['description'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Discount Type</label>
                    <?php $dt = $edit['discount_type'] ?? 'percent'; ?>
                    <select name="discount_type">
                        <option value="percent" <?php echo $dt === 'percent' ? 'selected' : ''; ?>>Percent (%)</option>
                        <option value="fixed" <?php echo $dt === 'fixed' ? 'selected' : ''; ?>>Fixed Amount</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Discount Value</label>
                    <input type="number" step="0.01" min="0.01" name="discount_value" required value="<?php echo htmlspecialchars($edit['discount_value'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Max Uses (optional)</label>
                    <input type="number" min="1" name="max_uses" value="<?php echo htmlspecialchars($edit['max_uses'] ?? ''); ?>" placeholder="Leave blank for unlimited">
                </div>
                <div class="form-group">
                    <label>Valid From (optional)</label>
                    <input type="datetime-local" name="valid_from" value="<?php echo !empty($edit['valid_from']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($edit['valid_from']))) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Valid To (optional)</label>
                    <input type="datetime-local" name="valid_to" value="<?php echo !empty($edit['valid_to']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($edit['valid_to']))) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_active" <?php echo ($edit['is_active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo $edit ? 'Update Coupon' : 'Create Coupon'; ?></button>
                <?php if ($edit): ?>
                    <a href="<?php echo BASE_URL; ?>admin/coupons.php" class="btn btn-outline" style="margin-left:8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-card">
            <h2>All Coupons</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Usage</th>
                        <th>Validity</th>
                        <th>Active</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td><?php echo (int)$coupon['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($coupon['code']); ?></strong><br><small><?php echo htmlspecialchars($coupon['description'] ?? ''); ?></small></td>
                        <td><?php echo htmlspecialchars($coupon['discount_type']); ?></td>
                        <td><?php echo htmlspecialchars($coupon['discount_value']); ?></td>
                        <td><?php echo (int)$coupon['used_count']; ?> / <?php echo $coupon['max_uses'] === null ? 'Unlimited' : (int)$coupon['max_uses']; ?></td>
                        <td>
                            <small>
                                <?php echo $coupon['valid_from'] ? date('d M Y H:i', strtotime($coupon['valid_from'])) : '-'; ?><br>
                                to<br>
                                <?php echo $coupon['valid_to'] ? date('d M Y H:i', strtotime($coupon['valid_to'])) : '-'; ?>
                            </small>
                        </td>
                        <td><?php echo (int)$coupon['is_active'] === 1 ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a href="?edit=<?php echo (int)$coupon['id']; ?>">Edit</a> |
                            <a href="?delete=<?php echo (int)$coupon['id']; ?>" onclick="return confirm('Delete this coupon?');">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($coupons)): ?>
                        <tr><td colspan="8">No coupons found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>

