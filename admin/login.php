<?php
require_once __DIR__ . '/../config.php';

// Single login page: redirect to main login form
header('Location: ' . BASE_URL . 'login.php');
exit;
