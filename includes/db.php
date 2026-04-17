<?php

/**
الاتصال بقاعدة البيانات
Database Connection*/

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'newspaper_db');

// إنشاء الاتصال
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->query("SET time_zone = '+01:00'");

// التحقق من الاتصال
if ($conn->connect_error) {
    die("خطأ في الاتصال: " . $conn->connect_error);
}

// الترميز
$conn->set_charset('utf8mb4');


// المنطقة الزمنية
date_default_timezone_set('Africa/Algiers');