<?php
$pageTitle = 'Login | Kia India';
require_once __DIR__ . '/config.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, first_name, password, IFNULL(role, 0) AS role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            if ((int)$user['role'] === 1) {
                $_SESSION['admin_id'] = $user['id'];
                header('Location: ' . BASE_URL . 'admin/index.php');
            } else {
                header('Location: ' . BASE_URL . 'index.php');
            }
            exit;
        }
        $error = 'Invalid email or password.';
    }
}

require_once ROOT_PATH . 'includes/header.php';
?>
<div class="section">
	<div class="container">
		<h1 class="section-title">Login</h1>
		<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
		<form method="post" action="">
			<div class="form-group">
				<label for="email">Email</label>
				<input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
			</div>
			<div class="form-group">
				<label for="password">Password</label>
				<input type="password" id="password" name="password" required>
			</div>
			<button type="submit" class="btn btn-primary">Login</button>
			<a href="<?php echo BASE_URL; ?>register.php" class="btn btn-outline mt-2" style="margin-left:12px;">Register</a>
			<div class="mt-2">
				<a href="<?php echo BASE_URL; ?>forgot_password.php">Forgot password?</a>
			</div>
		</form>
	</div>
</div>
<?php require_once ROOT_PATH . 'includes/footer.php'; ?>
