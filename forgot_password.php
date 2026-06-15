<?php
$pageTitle = 'Forgot Password | Kia India';
require_once __DIR__ . '/config.php';

// Ensure password reset table exists.
$conn->query("CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    otp_code VARCHAR(10) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

$step = isset($_GET['step']) && $_GET['step'] === 'verify' ? 'verify' : 'request';
$error = '';
$success = '';

if ($step === 'request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($email === '') {
        $error = 'Please enter your email.';
    } else {
        $stmt = $conn->prepare("SELECT id, first_name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if (!$user) {
            $error = 'No account found with this email.';
        } else {
            $otp = random_int(100000, 999999);
            $expiresAt = (new DateTime('+10 minutes'))->format('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO password_resets (user_id, otp_code, expires_at) VALUES (?, ?, ?)");
            $uid = (int)$user['id'];
            $otpStr = (string)$otp;
            $stmt->bind_param("iss", $uid, $otpStr, $expiresAt);
            if ($stmt->execute()) {
                $subject = 'Kia Website – Password Reset OTP';
                $msg = "Dear " . $user['first_name'] . ",\n\n";
                $msg .= "Your OTP for resetting password is: " . $otp . "\n";
                $msg .= "This OTP will expire in 10 minutes.\n\n";
                $msg .= "If you did not request this, please ignore this email.\n\n";
                $msg .= "Regards,\nKia Admin";
                $mailSent = kia_send_mail($email, $subject, $msg);
                if (!$mailSent) {
                    // Local dev fallback: show OTP for testing.
                    $error = 'Could not send email (local SMTP not configured). Use OTP: ' . $otp;
                }

                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_otp'] = $otp;
                header('Location: ' . BASE_URL . 'forgot_password.php?step=verify');
                exit;
            } else {
                $error = 'Could not generate OTP. Please try again.';
            }
        }
    }
}

if ($step === 'verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_SESSION['reset_email'] ?? '';
    $otp = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($email === '') {
        $error = 'Session expired. Please request OTP again.';
        $step = 'request';
    } elseif ($otp === '' || $password === '' || $confirm === '') {
        $error = 'Please fill all fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if (!$user) {
            $error = 'Account not found for this email.';
            $step = 'request';
        } else {
            // For local test: support OTP from session when email cannot be sent.
            if (isset($_SESSION['reset_otp']) && $_SESSION['reset_otp'] === $otp) {
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $u = $stmt->get_result()->fetch_assoc();
                if ($u) {
                    $uid = (int)$u['id'];
                    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE user_id = ? AND otp_code = ? AND used_at IS NULL ORDER BY created_at DESC LIMIT 1");
                    $stmt->bind_param("is", $uid, $otp);
                    $stmt->execute();
                    $resetRow = $stmt->get_result()->fetch_assoc();
                } else {
                    $resetRow = null;
                }
            } else {
                $uid = (int)$user['id'];
                $stmt = $conn->prepare("SELECT * FROM password_resets WHERE user_id = ? AND otp_code = ? AND used_at IS NULL ORDER BY created_at DESC LIMIT 1");
                $stmt->bind_param("is", $uid, $otp);
                $stmt->execute();
                $resetRow = $stmt->get_result()->fetch_assoc();
            }
            if (!$resetRow) {
                $error = 'Invalid OTP.';
            } else {
                $now = new DateTime();
                $expires = new DateTime($resetRow['expires_at']);
                if ($now > $expires) {
                    $error = 'OTP has expired. Please request a new one.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->bind_param("si", $hash, $uid);
                    if ($stmt->execute()) {
                        $conn->query("UPDATE password_resets SET used_at = NOW() WHERE id = " . (int)$resetRow['id']);
                        unset($_SESSION['reset_email']);
                        $success = 'Password reset successful. You can now login.';
                        $step = 'done';
                    } else {
                        $error = 'Could not reset password. Please try again.';
                    }
                }
            }
        }
    }
}

require_once ROOT_PATH . 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <h1 class="section-title">Forgot Password</h1>

        <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <?php if ($step === 'request'): ?>
            <form method="post" action="">
                <div class="form-group">
                    <label for="email">Registered Email</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-primary">Send OTP</button>
            </form>
        <?php elseif ($step === 'verify' && !$success): ?>
            <p>An OTP has been sent to your registered email address.</p>
            <form method="post" action="?step=verify">
                <div class="form-group">
                    <label for="otp">OTP</label>
                    <input type="text" id="otp" name="otp" required value="<?php echo htmlspecialchars($_POST['otp'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        <?php elseif ($step === 'done'): ?>
            <p><a href="<?php echo BASE_URL; ?>login.php" class="btn btn-primary">Go to Login</a></p>
        <?php endif; ?>
    </div>
</section>

<?php require_once ROOT_PATH . 'includes/footer.php'; ?>

