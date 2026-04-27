<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_role'])) {
    header('Location: /newspaper/login.php');
    exit;
}
$is_admin = $_SESSION['admin_role'] === 'admin';
