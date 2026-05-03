<?php
session_start();
$_SESSION = [];       // Clear all session data
session_destroy();    // Destroy the session on the server
header('Location: /newspaper/login.php');  // Redirect to login
exit;
