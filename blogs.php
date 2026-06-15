<?php
$pageTitle = 'Blogs | Kia India';
require_once __DIR__ . '/config.php';

$blogs = [];
$res = $conn->query("SELECT id, title, slug, summary, cover_image, COALESCE(published_at, created_at) AS pub_date FROM blogs WHERE is_published = 1 ORDER BY COALESCE(published_at, created_at) DESC, id DESC");
if ($res) while ($row = $res->fetch_assoc()) $blogs[] = $row;

require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <h1 class="section-title">Kia Blogs</h1>
    <?php if (empty($blogs)): ?>
        <div class="container"><p>No blogs available yet.</p></div>
    <?php else: ?>
        <div class="features-box">
            <?php foreach ($blogs as $b): ?>
                <article class="features-box1">
                    <?php if (!empty($b['cover_image'])): ?>
                        <div class="features-box2">
                            <img src="<?php echo BASE_URL . 'images/' . htmlspecialchars($b['cover_image']); ?>" alt="<?php echo htmlspecialchars($b['title']); ?>">
                        </div>
                    <?php endif; ?>
                    <div class="features-box3">
                        <small><?php echo date('d M Y', strtotime($b['pub_date'])); ?></small>
                        <h1 style="margin-top:6px;"><?php echo htmlspecialchars($b['title']); ?></h1>
                        <p><?php echo htmlspecialchars($b['summary'] ?? ''); ?></p>
                        <a class="btn btn-outline" href="<?php echo BASE_URL; ?>blog.php?slug=<?php echo urlencode($b['slug']); ?>">Read More</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

