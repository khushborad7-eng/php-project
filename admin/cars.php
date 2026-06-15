<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$message = '';
$BASE_URL = BASE_URL;
$ROOT_PATH = ROOT_PATH;

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    // If car is used in orders, do soft delete by disabling it.
    $chk = $conn->prepare("SELECT COUNT(*) AS c FROM orders WHERE car_id = ?");
    $chk->bind_param("i", $id);
    $chk->execute();
    $usedCount = (int)($chk->get_result()->fetch_assoc()['c'] ?? 0);

    if ($usedCount > 0) {
        $stmt = $conn->prepare("UPDATE cars SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $message = 'Car has existing orders, so it was archived (inactive) instead of deleted.';
    } else {
        $stmt = $conn->prepare("DELETE FROM cars WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $message = 'Car deleted.';
    }
    header('Location: ' . BASE_URL . 'admin/cars.php?msg=' . urlencode($message));
    exit;
}

// Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '') ?: preg_replace('/[^a-z0-9]+/', '-', strtolower($name));
    $description = trim($_POST['description'] ?? '');
    $price_range = trim($_POST['price_range'] ?? '');
    $image = trim($_POST['image'] ?? 'car_default.jpg');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if (empty($name)) {
        $message = 'Name is required.';
    } elseif ($id) {
        $stmt = $conn->prepare("UPDATE cars SET name=?, slug=?, description=?, price_range=?, image=?, is_active=? WHERE id=?");
        $stmt->bind_param("sssssii", $name, $slug, $description, $price_range, $image, $is_active, $id);
        if ($stmt->execute()) { $message = 'Car updated.'; }
    } else {
        $stmt = $conn->prepare("INSERT INTO cars (name, slug, description, price_range, image, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $name, $slug, $description, $price_range, $image, $is_active);
        if ($stmt->execute()) { $message = 'Car added.'; }
    }
}

if (isset($_GET['msg'])) $message = $_GET['msg'];

$cars = [];
$res = $conn->query("SELECT * FROM cars ORDER BY display_order ASC, id ASC");
if ($res) while ($row = $res->fetch_assoc()) $cars[] = $row;

$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    foreach ($cars as $c) if ($c['id'] == $eid) { $edit = $c; break; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Cars | Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <style>
        .admin-layout { display:grid; grid-template-columns:220px minmax(0,1fr); min-height:100vh; }
        .admin-sidebar { background:#111; color:#fff; padding:24px 18px; }
        .admin-sidebar h2 { font-size:1.1rem; margin-bottom:18px; }
        .admin-sidebar a { display:block; color:#ccc; padding:8px 10px; border-radius:6px; margin-bottom:4px; font-size:0.92rem; }
        .admin-sidebar a:hover { background:#1f1f1f; color:#fff; }
        .admin-main { padding:24px; background:#f4f4f4; }
        .admin-card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px; }
        table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,0.08); border-radius: 8px; overflow: hidden; }
        th, td { padding: 12px 16px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #1a1a1a; color: #fff; }
        .form-inline { max-width: 600px; margin-bottom: 24px; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2>Kia Admin</h2>
            <a href="<?php echo BASE_URL; ?>admin/index.php">Dashboard</a>
            <a href="<?php echo BASE_URL; ?>admin/cars.php"><strong>Cars</strong></a>
            <a href="<?php echo BASE_URL; ?>admin/slider.php">Slider</a>
            <a href="<?php echo BASE_URL; ?>admin/blogs.php">Blogs</a>
            <a href="<?php echo BASE_URL; ?>admin/coupons.php">Coupons</a>
            <a href="<?php echo BASE_URL; ?>admin/orders.php">Orders</a>
            <a href="<?php echo BASE_URL; ?>admin/locations.php">Locations</a>
            <a href="<?php echo BASE_URL; ?>admin/users.php">Users</a>
            <a href="<?php echo BASE_URL; ?>admin/contacts.php">Contacts</a>
            <a href="<?php echo BASE_URL; ?>index.php">View Site</a>
            <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
        </aside>
        <main class="admin-main">
        <div class="admin-card">
        <h1>Manage Cars</h1>
        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <div class="form-inline">
            <form method="post" action="">
                <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo $edit['id']; ?>"><?php endif; ?>
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" required value="<?php echo htmlspecialchars($edit['name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Slug</label>
                    <input type="text" name="slug" value="<?php echo htmlspecialchars($edit['slug'] ?? ''); ?>" placeholder="auto from name">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"><?php echo htmlspecialchars($edit['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Price range</label>
                    <input type="text" name="price_range" value="<?php echo htmlspecialchars($edit['price_range'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Image (filename in images/)</label>
                    <input type="text" name="image" value="<?php echo htmlspecialchars($edit['image'] ?? 'car1.jpg'); ?>">
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_active" <?php echo ($edit['is_active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo $edit ? 'Update' : 'Add'; ?> Car</button>
                <?php if ($edit): ?><a href="<?php echo $BASE_URL; ?>admin/cars.php" class="btn btn-outline">Cancel</a><?php endif; ?>
            </form>
        </div>

        <table>
            <thead>
                <tr><th>ID</th><th>Name</th><th>Price range</th><th>Image</th><th>Active</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($cars as $c): ?>
                <tr>
                    <td><?php echo $c['id']; ?></td>
                    <td><?php echo htmlspecialchars($c['name']); ?></td>
                    <td><?php echo htmlspecialchars($c['price_range']); ?></td>
                    <td><?php echo htmlspecialchars($c['image']); ?></td>
                    <td><?php echo $c['is_active'] ? 'Yes' : 'No'; ?></td>
                    <td>
                        <a href="?edit=<?php echo $c['id']; ?>">Edit</a>
                        <a href="?delete=<?php echo $c['id']; ?>" onclick="return confirm('Delete this car?');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </main>
    </div>
</body>
</html>
