<?php
require_once __DIR__ . '/../config.php';
if (!isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$message = '';
$error = '';

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_id'])) {
    $replyId = (int)$_POST['reply_id'];
    $replyText = trim($_POST['reply_message'] ?? '');
    if ($replyId <= 0 || $replyText === '') {
        $error = 'Please enter a reply message.';
    } else {
        $stmt = $conn->prepare("SELECT first_name, last_name, email, topic, message, created_at FROM contact_submissions WHERE id = ?");
        $stmt->bind_param("i", $replyId);
        $stmt->execute();
        $c = $stmt->get_result()->fetch_assoc();
        if (!$c) {
            $error = 'Contact submission not found.';
        } else {
            $to = $c['email'];
            $subject = 'Kia Support Reply - ' . ($c['topic'] ?: 'Your enquiry');
            $body  = "Dear " . $c['first_name'] . " " . $c['last_name'] . ",\n\n";
            $body .= "Thank you for contacting Kia.\n\n";
            $body .= "Your original message on " . date('d M Y H:i', strtotime($c['created_at'])) . ":\n";
            $body .= "--------------------------------------------------\n";
            $body .= ($c['message'] ?? '') . "\n";
            $body .= "--------------------------------------------------\n\n";
            $body .= "Our reply:\n";
            $body .= $replyText . "\n\n";
            $body .= "If you have any further questions, just reply to this email.\n\n";
            $body .= "Warm regards,\nKia India Support";

            kia_send_mail($to, $subject, $body);
            $message = 'Reply sent to ' . htmlspecialchars($to);
        }
    }
}

$contacts = [];
$res = $conn->query("SELECT * FROM contact_submissions ORDER BY created_at DESC");
if ($res) while ($row = $res->fetch_assoc()) $contacts[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Submissions | Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <style>
        .admin-layout { display:grid; grid-template-columns:220px minmax(0,1fr); min-height:100vh; }
        .admin-sidebar { background:#111; color:#fff; padding:24px 18px; }
        .admin-sidebar h2 { font-size:1.1rem; margin-bottom:18px; }
        .admin-sidebar a { display:block; color:#ccc; padding:8px 10px; border-radius:6px; margin-bottom:4px; font-size:0.92rem; }
        .admin-sidebar a:hover { background:#1f1f1f; color:#fff; }
        .admin-main { padding:24px; background:#f4f4f4; }
        .admin-card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #eee; font-size:0.9rem; vertical-align: top; }
        th { background: #111; color: #fff; }
        .reply-form textarea { width:100%; min-height:80px; margin-top:6px; margin-bottom:8px; }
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
        <a href="<?php echo BASE_URL; ?>admin/users.php">Users</a>
        <a href="<?php echo BASE_URL; ?>admin/contacts.php"><strong>Contacts</strong></a>
        <a href="<?php echo BASE_URL; ?>index.php">View Site</a>
        <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
    </aside>
    <main class="admin-main">
        <div class="admin-card">
            <h1>Contact Form Submissions</h1>
            <?php if ($message): ?><div class="alert alert-success" style="margin-top:12px;"><?php echo $message; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error" style="margin-top:12px;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        </div>
        <div class="admin-card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Topic / Message</th>
                        <th>Reply</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $c): ?>
                    <tr>
                        <td>#<?php echo (int)$c['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></strong><br>
                            <small><?php echo date('d M Y H:i', strtotime($c['created_at'])); ?></small>
                        </td>
                        <td>
                            <div><?php echo htmlspecialchars($c['email']); ?></div>
                            <div><?php echo htmlspecialchars($c['phone'] ?? '-'); ?></div>
                        </td>
                        <td>
                            <div><strong><?php echo htmlspecialchars($c['topic'] ?? '-'); ?></strong></div>
                            <div><?php echo nl2br(htmlspecialchars($c['message'] ?? '')); ?></div>
                        </td>
                        <td style="min-width:220px;">
                            <form method="post" class="reply-form">
                                <input type="hidden" name="reply_id" value="<?php echo (int)$c['id']; ?>">
                                <textarea name="reply_message" placeholder="Type your reply..."></textarea>
                                <button type="submit" class="btn btn-primary" style="padding:6px 12px; font-size:0.85rem;">Send Reply</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($contacts)): ?>
                    <tr><td colspan="5">No submissions yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
