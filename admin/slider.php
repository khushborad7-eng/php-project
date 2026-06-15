<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$conn->query("
CREATE TABLE IF NOT EXISTS slides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    subtitle VARCHAR(255) DEFAULT NULL,
    media_type ENUM('video','image') NOT NULL DEFAULT 'image',
    media_file VARCHAR(255) NOT NULL,
    button_label VARCHAR(100) DEFAULT NULL,
    button_link VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)
");

$message = '';

// Delete slide
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $conn->query("DELETE FROM slides WHERE id = $id");
    header('Location: ' . BASE_URL . 'admin/slider.php');
    exit;
}

// Add / Edit slide
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $title       = trim($_POST['title'] ?? '');
    $subtitle    = trim($_POST['subtitle'] ?? '');
    $media_type  = $_POST['media_type'] === 'image' ? 'image' : 'video';
    $media_file  = trim($_POST['media_file'] ?? '');
    $button_label = trim($_POST['button_label'] ?? '');
    $button_link  = trim($_POST['button_link'] ?? '');
    $sort_order   = (int)($_POST['sort_order'] ?? 0);
    $is_active    = isset($_POST['is_active']) ? 1 : 0;

    // Handle file upload if provided
    if (isset($_FILES['media_upload']) && $_FILES['media_upload']['error'] === UPLOAD_ERR_OK) {
        $uploadTmp  = $_FILES['media_upload']['tmp_name'];
        $uploadName = basename($_FILES['media_upload']['name']);
        $ext        = strtolower(pathinfo($uploadName, PATHINFO_EXTENSION));

        $allowedImg = ['jpg','jpeg','png','gif','webp'];
        $allowedVid = ['mp4','webm','ogg'];

        $targetDir = $media_type === 'image' ? dirname(__DIR__) . '/images/' : dirname(__DIR__) . '/media/';

        if (($media_type === 'image' && in_array($ext, $allowedImg, true)) ||
            ($media_type === 'video' && in_array($ext, $allowedVid, true))) {
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $uploadName);
            $targetPath = $targetDir . $safeName;
            if (move_uploaded_file($uploadTmp, $targetPath)) {
                $media_file = $safeName;
            } else {
                $message = 'Could not save uploaded file. Please try again.';
            }
        } else {
            $message = 'Invalid file type for selected media.';
        }
    }

    if ($title === '' || $media_file === '') {
        $message = 'Title and media file are required.';
    } else {
        if ($id) {
            $stmt = $conn->prepare("UPDATE slides SET title=?, subtitle=?, media_type=?, media_file=?, button_label=?, button_link=?, sort_order=?, is_active=? WHERE id=?");
            $stmt->bind_param("ssssssiii", $title, $subtitle, $media_type, $media_file, $button_label, $button_link, $sort_order, $is_active, $id);
            if ($stmt->execute()) $message = 'Slide updated.';
        } else {
            $stmt = $conn->prepare("INSERT INTO slides (title, subtitle, media_type, media_file, button_label, button_link, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssii", $title, $subtitle, $media_type, $media_file, $button_label, $button_link, $sort_order, $is_active);
            if ($stmt->execute()) $message = 'Slide added.';
        }
    }
}

$slides = [];
$res = $conn->query("SELECT * FROM slides ORDER BY sort_order ASC, id ASC");
if ($res) while ($row = $res->fetch_assoc()) $slides[] = $row;

$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    foreach ($slides as $s) if ($s['id'] == $eid) { $edit = $s; break; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hero Slider | Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <style>
        .admin-layout { display: grid; grid-template-columns: 220px minmax(0, 1fr); min-height: 100vh; }
        .admin-sidebar { background:#111; color:#fff; padding:24px 18px; }
        .admin-sidebar h2 { font-size:1.1rem; margin-bottom:18px; }
        .admin-sidebar a { display:block; color:#ccc; padding:8px 10px; border-radius:6px; margin-bottom:4px; font-size:0.92rem; }
        .admin-sidebar a:hover { background:#1f1f1f; color:#fff; }
        .admin-main { padding:24px; background:#f4f4f4; }
        .admin-card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
        th, td { padding:12px 14px; border-bottom:1px solid #eee; text-align:left; font-size:0.9rem; }
        th { background:#111; color:#fff; }
    </style>
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Kia Admin</h2>
        <a href="<?php echo BASE_URL; ?>admin/index.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>admin/cars.php">Cars</a>
        <a href="<?php echo BASE_URL; ?>admin/slider.php"><strong>Slider</strong></a>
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
            <h1>Hero Slider</h1>
            <?php if ($message): ?><div class="alert alert-success" style="margin-top:12px;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <form method="post" action="" enctype="multipart/form-data" style="margin-top:16px; max-width:600px;">
                <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo (int)$edit['id']; ?>"><?php endif; ?>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required value="<?php echo htmlspecialchars($edit['title'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Subtitle</label>
                    <textarea name="subtitle" rows="2"><?php echo htmlspecialchars($edit['subtitle'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Media Type</label>
                    <select name="media_type">
                        <?php $mt = $edit['media_type'] ?? 'video'; ?>
                        <option value="video" <?php echo $mt === 'video' ? 'selected' : ''; ?>>Video (media/ folder)</option>
                        <option value="image" <?php echo $mt === 'image' ? 'selected' : ''; ?>>Image (images/ folder)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Media File</label>
                    <input type="file" name="media_upload" accept="image/*,video/mp4,video/webm,video/ogg">
                    <?php if ($edit && !empty($edit['media_file'])): ?>
                        <p style="margin-top:6px; font-size:0.85rem; color:#555;">
                            Current: <?php echo htmlspecialchars($edit['media_file']); ?>
                        </p>
                    <?php endif; ?>
                    <input type="hidden" name="media_file" value="<?php echo htmlspecialchars($edit['media_file'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Button Label (optional)</label>
                    <input type="text" name="button_label" value="<?php echo htmlspecialchars($edit['button_label'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Button Link (optional, e.g. <?php echo BASE_URL; ?>buy.php)</label>
                    <input type="text" name="button_link" value="<?php echo htmlspecialchars($edit['button_link'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" value="<?php echo htmlspecialchars($edit['sort_order'] ?? 0); ?>">
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_active" <?php echo ($edit['is_active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo $edit ? 'Update Slide' : 'Add Slide'; ?></button>
                <?php if ($edit): ?>
                    <a href="<?php echo BASE_URL; ?>admin/slider.php" class="btn btn-outline" style="margin-left:8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-card">
            <h2>Existing Slides</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>File</th>
                        <th>Sort</th>
                        <th>Active</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slides as $s): ?>
                    <tr>
                        <td><?php echo (int)$s['id']; ?></td>
                        <td><?php echo htmlspecialchars($s['title']); ?></td>
                        <td><?php echo htmlspecialchars($s['media_type']); ?></td>
                        <td><?php echo htmlspecialchars($s['media_file']); ?></td>
                        <td><?php echo (int)$s['sort_order']; ?></td>
                        <td><?php echo $s['is_active'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a href="?edit=<?php echo (int)$s['id']; ?>">Edit</a> |
                            <a href="?delete=<?php echo (int)$s['id']; ?>" onclick="return confirm('Delete this slide?');">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($slides)): ?>
                    <tr><td colspan="7">No slides yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>

