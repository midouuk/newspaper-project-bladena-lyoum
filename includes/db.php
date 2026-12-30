<?php
require_once __DIR__ . '/config.php';

// Create a new MySQLi connection object
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check if the connection was successful; terminate gracefully with setup hint if it failed
if ($conn->connect_error) {
    die(
        '<div style="font-family: sans-serif; direction: rtl; max-width: 640px; margin: 40px auto; padding: 24px; border: 1px solid #e0dceb; border-radius: 12px; background: #fff;">'
        . '<h2 style="color:#2d1b69; margin-top:0;">تعذر الاتصال بقاعدة البيانات</h2>'
        . '<p>تأكد من تشغيل MySQL واستيراد الملف <code>database/lpooza_games_db.sql</code> في قاعدة البيانات <code>' . htmlspecialchars(DB_NAME) . '</code>.</p>'
        . '<small style="color:#666;">' . htmlspecialchars($conn->connect_error) . '</small>'
        . '</div>'
    );
}

// Set UTF-8 encoding to support Arabic UI and English game titles/symbols
$conn->set_charset('utf8mb4');
