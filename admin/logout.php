<?php
require_once __DIR__ . '/../config.php';
unset($_SESSION['admin_id']);
header('Location: ' . BASE_URL . 'admin/login.php');
exit;
