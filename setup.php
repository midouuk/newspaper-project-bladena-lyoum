<?php
/**
 * LPOOZA GAMES — Initial Setup Script
 * Run once after importing database/lpooza_games_db.sql to set the admin password hash.
 * Delete this file after setup for security reasons.
 */

require_once 'includes/db.php';

echo "<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css'>";
echo "<h1 style='font-family:sans-serif; direction:rtl; color:#2d1b69; text-align:center;'><i class='fa-solid fa-gamepad'></i> إعداد <span dir='ltr'>LPOOZA GAMES</span></h1>";
echo "<div style='font-family:sans-serif; direction:rtl; max-width:620px; margin:20px auto; padding:24px; background:#fff; border-radius:12px; border:1px solid #e0dceb;'>";

$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = 'admin'");
$stmt->bind_param('s', $hash);

if ($stmt->execute()) {
    echo "<div style='background:#ecfdf5;padding:15px;border-radius:8px;margin:10px 0;color:#065f46;'>";
    echo "<i class='fa-solid fa-circle-check'></i> تم تحديث كلمة مرور الأدمن بنجاح!<br>";
    echo "<strong>اسم المستخدم:</strong> admin<br>";
    echo "<strong>كلمة المرور:</strong> admin123<br>";
    echo "</div>";
} else {
    echo "<div style='background:#fef2f2;padding:15px;border-radius:8px;margin:10px 0;color:#991b1b;'>";
    echo "<i class='fa-solid fa-circle-xmark'></i> خطأ في تحديث كلمة المرور: " . htmlspecialchars($conn->error);
    echo "</div>";
}

$tables = ['categories', 'articles', 'article_links', 'comments', 'admins', 'game_deals'];
echo "<h2 style='color:#2d1b69;'><i class='fa-solid fa-clipboard-list'></i> فحص قاعدة البيانات (" . htmlspecialchars(DB_NAME) . ")</h2>";
echo "<table style='width:100%;border-collapse:collapse;'>";
foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) as c FROM `$table`");
    $count = $result ? $result->fetch_assoc()['c'] : 'خطأ';
    $status = $result ? '<i class="fa-solid fa-circle-check" style="color:#10b981;"></i>' : '<i class="fa-solid fa-circle-xmark" style="color:#e11d48;"></i>';
    echo "<tr style='border-bottom:1px solid #eeebf5;'>";
    echo "<td style='padding:8px;'>$status</td>";
    echo "<td style='padding:8px;'><strong>$table</strong></td>";
    echo "<td style='padding:8px;'>$count سجل</td>";
    echo "</tr>";
}
echo "</table>";

echo "<div style='background:#fffbeb;padding:15px;border-radius:8px;margin:20px 0;color:#92400e;'>";
echo "<i class='fa-solid fa-triangle-exclamation'></i> <strong>مهم:</strong> احذف هذا الملف (setup.php) بعد الإعداد وغيّر كلمة مرور الأدمن لأسباب أمنية!";
echo "</div>";

echo "<div style='margin-top:20px; display:flex; gap:10px;'>";
echo "<a href='" . htmlspecialchars(baseUrl()) . "' style='background:#2d1b69;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;'><i class='fa-solid fa-house'></i> الصفحة الرئيسية</a>";
echo "<a href='" . htmlspecialchars(baseUrl('login.php')) . "' style='background:#10b981;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;'><i class='fa-solid fa-lock'></i> تسجيل الدخول</a>";
echo "</div>";

echo "</div>";
