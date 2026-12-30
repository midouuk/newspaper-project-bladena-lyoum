<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_role'])) {
    header('Location: ' . baseUrl('login.php'));
    exit;
}

$is_admin = $_SESSION['admin_role'] === 'admin';
