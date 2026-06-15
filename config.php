<?php
/**
 * Database & app config for Kia Website
 * XAMPP: use localhost, root, '' for MySQL
 */
require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'kia_website');
define('DB_USER', 'root');
define('DB_PASS', '');
define('ROOT_PATH', dirname(__FILE__) . '/');
define('BASE_URL', '/kia-website/'); // Change if site is in different folder in htdocs (e.g. C:\xampp\htdocs\kia-website)

// Razorpay Configuration
define('RAZORPAY_KEY_ID', 'rzp_test_SZLRkZ7obChcUt'); // Replace with your Razorpay Key ID
define('RAZORPAY_KEY_SECRET', '8VyiNh2i9hD2TWmrgE3IXfKP'); // Replace with your Razorpay Secret Key

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

/**
 * Check if user is logged in (customer)
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Get current user info
 */
function getCurrentUser() {
    global $conn;
    if (!isLoggedIn()) return null;
    $id = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, first_name, last_name, email, phone, IFNULL(role, 0) AS role FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
/**
 * Simple mail helper – uses Gmail SMTP via PHPMailer
 */
if (!function_exists('kia_send_mail')) {
    function kia_send_mail($to, $subject, $message) {
        $mail = new PHPMailer(true);

        try {
            // SMTP config (Gmail)
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'khushborad7@gmail.com';    
            $mail->Password   = 'hbpxeapakqkeibyl';        
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // From / To
            $mail->setFrom('khushborad7@gmail.com', 'Kia Admin');
            $mail->addAddress($to);

            // Content
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body    = $message;

            return $mail->send();
        } catch (Exception $e) {
            return false;
        }
    }
}