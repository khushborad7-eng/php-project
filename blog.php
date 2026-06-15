<?php
require_once __DIR__ . '/config.php';
$slug = trim($_GET['slug'] ?? '');
$blog = null;
if ($slug !== '') {
    $stmt = $conn->prepare("SELECT * FROM blogs WHERE slug = ? AND is_published = 1 LIMIT 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $blog = $stmt->get_result()->fetch_assoc();
}
$pageTitle = $blog ? ($blog['title'] . ' | Kia Blog') : 'Blog Not Found';
require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <div class="container" style="max-width:900px;">
        <?php if (!$blog): ?>
            <h1 class="section-title">Blog not found</h1>
            <p><a class="btn btn-primary" href="<?php echo BASE_URL; ?>blogs.php">Back to Blogs</a></p>
        <?php else: ?>
            <h1 class="section-title" style="text-align:left;"><?php echo htmlspecialchars($blog['title']); ?></h1>
            <p style="color:#666; margin-bottom:14px;"><?php echo date('d M Y', strtotime($blog['published_at'] ?: $blog['created_at'])); ?></p>
            <?php if (!empty($blog['cover_image'])): ?>
                <img style="border-radius:10px; margin-bottom:18px;" src="<?php echo BASE_URL . 'images/' . htmlspecialchars($blog['cover_image']); ?>" alt="<?php echo htmlspecialchars($blog['title']); ?>">
            <?php endif; ?>
            <?php if (!empty($blog['summary'])): ?><p style="margin-bottom:14px;"><strong><?php echo htmlspecialchars($blog['summary']); ?></strong></p><?php endif; ?>
            <div><?php echo nl2br(htmlspecialchars($blog['content'])); ?></div>
        <?php endif; ?>
    </div>
</section>
<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

