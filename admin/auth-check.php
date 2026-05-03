<?php
// Ensure a session is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if the user is not authenticated
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_role'])) {
    header('Location: /newspaper/login.php');
    exit;
}

// Set a convenience flag: true if user is an admin, false if they're a writer
$is_admin = $_SESSION['admin_role'] === 'admin';
