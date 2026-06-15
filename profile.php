<?php
$pageTitle = 'My Profile | Kia India';
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$user = getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');

    if ($first_name === '' || $last_name === '') {
        $error = 'First name and last name are required.';
    } else {
        $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?");
        $id = (int)$user['id'];
        $stmt->bind_param("sssi", $first_name, $last_name, $phone, $id);
        if ($stmt->execute()) {
            $success = 'Profile updated successfully.';
            $user = getCurrentUser();
        } else {
            $error = 'Could not update profile. Please try again.';
        }
    }
}

require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <h1 class="section-title">My Profile</h1>
        <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" required value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" required value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email (cannot change)</label>
                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?php echo BASE_URL; ?>orders.php" class="btn btn-outline" style="margin-left:10px;">View Purchased Cars</a>
        </form>
    </div>
</section>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

