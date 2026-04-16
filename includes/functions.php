<?php
/**
 * الدوال المساعدة
 * Helper Functions
 */

// تحويل العنوان إلى slug
function slugify($text) {
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[\s]+/', '-', $text);
    $text = preg_replace('/[^\w\-\x{0600}-\x{06FF}]+/u', '', $text);
    return $text;
}

// تنسيق التاريخ بالعربي
function formatDateAr($date) {
    $months = ['يناير','فبراير','مارس','أبريل','مايو','يونيو',
               'يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
    $d = new DateTime($date);
    return $d->format('d') . ' ' . $months[(int)$d->format('m') - 1] . ' ' . $d->format('Y');
}

// الوقت النسبي بالعربي
function timeAgo($date) {
    $now = new DateTime();
    $ago = new DateTime($date);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return 'منذ ' . $diff->y . ' سنة';
    if ($diff->m > 0) return 'منذ ' . $diff->m . ' شهر';
    if ($diff->d > 0) return 'منذ ' . $diff->d . ' يوم';
    if ($diff->h > 0) return 'منذ ' . $diff->h . ' ساعة';
    if ($diff->i > 0) return 'منذ ' . $diff->i . ' دقيقة';
    return 'الآن';
}

// تنظيف المدخلات من XSS
function clean($data) {
    global $conn;
    return htmlspecialchars(strip_tags($conn->real_escape_string(trim($data))));
}

// جلب التصنيفات
function getCategories() {
    global $conn;
    $result = $conn->query("SELECT * FROM categories ORDER BY id");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// زيادة عداد المشاهدات
function incrementViews($article_id) {
    global $conn;
    $id = (int)$article_id;
    $conn->query("UPDATE articles SET views = views + 1 WHERE id = $id");
}

// جلب الأخبار العاجلة
function getBreakingNews() {
    global $conn;
    $result = $conn->query("SELECT title, slug FROM articles WHERE is_breaking = 1 AND status = 'published' ORDER BY published_at DESC LIMIT 5");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// جلب المقالات الأكثر قراءة
function getMostRead($limit = 5) {
    global $conn;
    $result = $conn->query("
        SELECT a.title, a.slug, a.views, a.published_at, c.name AS category_name
        FROM articles a JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'published'
        ORDER BY a.views DESC LIMIT $limit
    ");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// رفع الصورة
function uploadImage($file) {
    $uploadDir = __DIR__ . '/../assets/uploads/articles/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false; // 5MB max

    $filename = uniqid('img_') . '.' . $ext;
    $dest = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/uploads/articles/' . $filename;
    }
    return false;
}

// إنشاء رمز CSRF
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// التحقق من CSRF
function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// تقصير النص
function truncateText($text, $length = 150) {
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . '...';
}
