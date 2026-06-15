<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$conn->query("
CREATE TABLE IF NOT EXISTS blogs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    summary TEXT,
    content LONGTEXT NOT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    published_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$message = '';
$error = '';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM blogs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header('Location: ' . BASE_URL . 'admin/blogs.php?msg=' . urlencode('Blog deleted.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '') ?: preg_replace('/[^a-z0-9]+/i', '-', strtolower($title));
    $summary = trim($_POST['summary'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $cover_image = trim($_POST['cover_image'] ?? '');
    $is_published = isset($_POST['is_published']) ? 1 : 0;

    if ($title === '' || $content === '') {
        $error = 'Title and content are required.';
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE blogs SET title=?, slug=?, summary=?, content=?, cover_image=?, is_published=?, published_at=IF(?=1, NOW(), NULL) WHERE id=?");
            $stmt->bind_param("sssssiii", $title, $slug, $summary, $content, $cover_image, $is_published, $is_published, $id);
            if ($stmt->execute()) $message = 'Blog updated.';
            else $error = 'Could not update blog (slug may be duplicate).';
        } else {
            $stmt = $conn->prepare("INSERT INTO blogs (title, slug, summary, content, cover_image, is_published, published_at) VALUES (?, ?, ?, ?, ?, ?, IF(?=1, NOW(), NULL))");
            $stmt->bind_param("sssssii", $title, $slug, $summary, $content, $cover_image, $is_published, $is_published);
            if ($stmt->execute()) $message = 'Blog created.';
            else $error = 'Could not create blog (slug may be duplicate).';
        }
    }
}

if (isset($_GET['msg'])) $message = $_GET['msg'];

$blogs = [];
$res = $conn->query("SELECT * FROM blogs ORDER BY created_at DESC, id DESC");
if ($res) while ($row = $res->fetch_assoc()) $blogs[] = $row;

$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    foreach ($blogs as $b) {
        if ((int)$b['id'] === $eid) { $edit = $b; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blogs | Admin</title>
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
        <a href="<?php echo BASE_URL; ?>admin/blogs.php"><strong>Blogs</strong></a>
        <a href="<?php echo BASE_URL; ?>admin/coupons.php">Coupons</a>
        <a href="<?php echo BASE_URL; ?>admin/orders.php">Orders</a>
        <a href="<?php echo BASE_URL; ?>admin/users.php">Users</a>
        <a href="<?php echo BASE_URL; ?>admin/contacts.php">Contacts</a>
        <a href="<?php echo BASE_URL; ?>index.php">View Site</a>
        <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
    </aside>
    <main class="admin-main">
        <div class="admin-card">
            <h1><?php echo $edit ? 'Edit Blog' : 'Create Blog'; ?></h1>
            <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="post">
                <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo (int)$edit['id']; ?>"><?php endif; ?>
                <div class="form-group"><label>Title</label><input type="text" name="title" required value="<?php echo htmlspecialchars($edit['title'] ?? ''); ?>"></div>
                <div class="form-group"><label>Slug</label><input type="text" name="slug" value="<?php echo htmlspecialchars($edit['slug'] ?? ''); ?>" placeholder="auto-from-title"></div>
                <div class="form-group"><label>Summary</label><textarea name="summary" rows="2"><?php echo htmlspecialchars($edit['summary'] ?? ''); ?></textarea></div>
                <div class="form-group"><label>Content</label><textarea name="content" rows="8" required><?php echo htmlspecialchars($edit['content'] ?? ''); ?></textarea></div>
                <div class="form-group"><label>Cover image filename (in images/)</label><input type="text" name="cover_image" value="<?php echo htmlspecialchars($edit['cover_image'] ?? ''); ?>"></div>
                <div class="form-group"><label><input type="checkbox" name="is_published" <?php echo ($edit['is_published'] ?? 1) ? 'checked' : ''; ?>> Published</label></div>
                <button type="submit" class="btn btn-primary"><?php echo $edit ? 'Update Blog' : 'Create Blog'; ?></button>
                <?php if ($edit): ?><a class="btn btn-outline" href="<?php echo BASE_URL; ?>admin/blogs.php">Cancel</a><?php endif; ?>
            </form>
        </div>
        <div class="admin-card">
            <h2>All Blogs</h2>
            <table>
                <thead><tr><th>ID</th><th>Title</th><th>Slug</th><th>Published</th><th>Date</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($blogs as $b): ?>
                        <tr>
                            <td><?php echo (int)$b['id']; ?></td>
                            <td><?php echo htmlspecialchars($b['title']); ?></td>
                            <td><?php echo htmlspecialchars($b['slug']); ?></td>
                            <td><?php echo (int)$b['is_published'] ? 'Yes' : 'No'; ?></td>
                            <td><?php echo date('d M Y', strtotime($b['created_at'])); ?></td>
                            <td><a href="?edit=<?php echo (int)$b['id']; ?>">Edit</a> | <a href="?delete=<?php echo (int)$b['id']; ?>" onclick="return confirm('Delete this blog?')">Delete</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($blogs)): ?><tr><td colspan="6">No blogs found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>

