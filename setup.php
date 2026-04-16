<?php
/**
 * سكريبت الإعداد الأولي
 * يُستخدم مرة واحدة لإنشاء كلمة المرور المشفرة للأدمن
 * بعد الاستخدام، احذف هذا الملف لأسباب أمنية
 */

require_once 'includes/db.php';

echo "<h1 style='font-family:sans-serif; direction:rtl;'>🗞️ إعداد جريدة الجزائر اليوم</h1>";
echo "<div style='font-family:sans-serif; direction:rtl; max-width:600px; margin:20px auto; padding:20px;'>";

// تحديث كلمة المرور
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = 'admin'");
$stmt->bind_param('s', $hash);

if ($stmt->execute()) {
    echo "<div style='background:#d4edda;padding:15px;border-radius:8px;margin:10px 0;'>";
    echo "✅ تم تحديث كلمة مرور الأدمن بنجاح!<br>";
    echo "<strong>اسم المستخدم:</strong> admin<br>";
    echo "<strong>كلمة المرور:</strong> admin123<br>";
    echo "</div>";
} else {
    echo "<div style='background:#f8d7da;padding:15px;border-radius:8px;margin:10px 0;'>";
    echo "❌ خطأ في تحديث كلمة المرور: " . $conn->error;
    echo "</div>";
}

// التحقق من الجداول
$tables = ['categories', 'articles', 'comments', 'admins', 'weather_cache'];
echo "<h2>📋 فحص قاعدة البيانات</h2>";
echo "<table style='width:100%;border-collapse:collapse;'>";
foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) as c FROM $table");
    $count = $result ? $result->fetch_assoc()['c'] : 'خطأ';
    $status = $result ? '✅' : '❌';
    echo "<tr style='border-bottom:1px solid #eee;'>";
    echo "<td style='padding:8px;'>$status</td>";
    echo "<td style='padding:8px;'><strong>$table</strong></td>";
    echo "<td style='padding:8px;'>$count سجل</td>";
    echo "</tr>";
}
echo "</table>";

echo "<div style='background:#fff3cd;padding:15px;border-radius:8px;margin:20px 0;'>";
echo "⚠️ <strong>مهم:</strong> احذف هذا الملف (setup.php) بعد الإعداد لأسباب أمنية!";
echo "</div>";

echo "<div style='margin-top:20px;'>";
echo "<a href='/newspaper/' style='background:#1a3a5c;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;margin-left:10px;'>🏠 الصفحة الرئيسية</a>";
echo "<a href='/newspaper/login.php' style='background:#27ae60;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;'>🔐 تسجيل الدخول</a>";
echo "</div>";

echo "</div>";
