<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: /newspaper/login.php');
exit;
