<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$stats = [
    'users' => $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'],
    'cars' => $conn->query("SELECT COUNT(*) as c FROM cars WHERE is_active = 1")->fetch_assoc()['c'],
    'contacts' => $conn->query("SELECT COUNT(*) as c FROM contact_submissions")->fetch_assoc()['c'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard | Kia</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <style>
        .admin-layout { display: grid; grid-template-columns: 220px minmax(0, 1fr); min-height: 100vh; }
        .admin-sidebar { background:#111; color:#fff; padding:24px 18px; }
        .admin-sidebar h2 { font-size:1.1rem; margin-bottom:18px; }
        .admin-sidebar a { display:block; color:#ccc; padding:8px 10px; border-radius:6px; margin-bottom:4px; font-size:0.92rem; }
        .admin-sidebar a:hover { background:#1f1f1f; color:#fff; }
        .admin-main { padding:24px; background:#f4f4f4; }
        .dashboard-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-top:20px; }
        .dash-card { background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,0.1); }
        .dash-card h3 { font-size: 0.9rem; color: #666; margin-bottom: 8px; }
        .dash-card .num { font-size: 2rem; font-weight: 700; color: #c41e3a; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2>Kia Admin</h2>
            <a href="<?php echo BASE_URL; ?>admin/index.php"><strong>Dashboard</strong></a>
            <a href="<?php echo BASE_URL; ?>admin/cars.php">Cars</a>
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
            <h1>Admin Dashboard</h1>
            <div class="dashboard-cards">
                <div class="dash-card">
                    <h3>Registered Users</h3>
                    <div class="num"><?php echo (int) $stats['users']; ?></div>
                </div>
                <div class="dash-card">
                    <h3>Active Cars</h3>
                    <div class="num"><?php echo (int) $stats['cars']; ?></div>
                </div>
                <div class="dash-card">
                    <h3>Contact Submissions</h3>
                    <div class="num"><?php echo (int) $stats['contacts']; ?></div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
