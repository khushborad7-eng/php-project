<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$users = [];
$res = $conn->query("SELECT id, first_name, last_name, email, phone, created_at, IFNULL(role, 0) AS role FROM users ORDER BY created_at DESC");
if ($res) while ($row = $res->fetch_assoc()) $users[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users | Admin</title>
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
            <a href="<?php echo BASE_URL; ?>admin/orders.php">Orders</a>
            <a href="<?php echo BASE_URL; ?>admin/locations.php">Locations</a>
            <a href="<?php echo BASE_URL; ?>admin/users.php"><strong>Users</strong></a>
            <a href="<?php echo BASE_URL; ?>admin/contacts.php">Contacts</a>
            <a href="<?php echo BASE_URL; ?>index.php">View Site</a>
            <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
        </aside>
        <main class="admin-main">
        <div class="admin-card">
        <h1>Registered Users</h1>
        <table>
            <thead>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role (0=User,1=Admin)</th><th>Joined</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                    <td><?php echo (int)$u['role']; ?></td>
                    <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?><tr><td colspan="6">No users yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
        </main>
    </div>
</body>
</html>
