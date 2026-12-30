<?php
session_start();
require_once 'includes/config.php';
$_SESSION = [];
session_destroy();
header('Location: ' . baseUrl('login.php'));
exit;
