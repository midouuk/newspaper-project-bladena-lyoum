<?php
/**
 * الدوال المساعدة
 * Helper Functions
 */

// تحويل العنوان إلى slug
function slugify($text)
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[\s]+/', '-', $text);
    $text = preg_replace('/[^\w\-\x{0600}-\x{06FF}]+/u', '', $text);
    return $text;
}

// تنسيق التاريخ بالعربي
function formatDateAr($date)
{
    $months = [
        'يناير',
        'فبراير',
        'مارس',
        'أبريل',
        'مايو',
        'يونيو',
        'يوليو',
        'أغسطس',
        'سبتمبر',
        'أكتوبر',
        'نوفمبر',
        'ديسمبر'
    ];
    $d = new DateTime($date);
    return $d->format('d') . ' ' . $months[(int) $d->format('m') - 1] . ' ' . $d->format('Y');
}

// الوقت النسبي بالعربي
function timeAgo($date)
{
    $now = new DateTime();
    $ago = new DateTime($date);
    $diff = $now->diff($ago);

    if ($diff->y > 0)
        return 'منذ ' . $diff->y . ' سنة';
    if ($diff->m > 0)
        return 'منذ ' . $diff->m . ' شهر';
    if ($diff->d > 0)
        return 'منذ ' . $diff->d . ' يوم';
    if ($diff->h > 0)
        return 'منذ ' . $diff->h . ' ساعة';
    if ($diff->i > 0)
        return 'منذ ' . $diff->i . ' دقيقة';
    return 'الآن';
}

// تنظيف المدخلات (للاستخدام قبل الإدراج في قاعدة البيانات مع prepared statements)
function sanitize($data)
{
    return strip_tags(trim($data));
}

// دالة التوافق — للحفاظ على عمل الكود القديم
function clean($data)
{
    return sanitize($data);
}

// جلب التصنيفات
function getCategories()
{
    global $conn;
    $result = $conn->query("SELECT * FROM categories ORDER BY id");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// زيادة عداد المشاهدات (مرة واحدة لكل زائر لكل مقال)
function incrementViews($article_id)
{
    global $conn;
    $id = (int) $article_id;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['viewed_articles'])) {
        $_SESSION['viewed_articles'] = [];
    }

    if (!in_array($id, $_SESSION['viewed_articles'])) {
        $conn->query("UPDATE articles SET views = views + 1 WHERE id = $id");
        $_SESSION['viewed_articles'][] = $id;
    }
}

// جلب الأخبار العاجلة
function getBreakingNews()
{
    global $conn;
    $result = $conn->query("SELECT title, slug FROM articles WHERE is_breaking = 1 AND status = 'published' ORDER BY published_at DESC LIMIT 5");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// جلب المقالات الأكثر قراءة
function getMostRead($limit = 5)
{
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
function uploadImage($file)
{
    $uploadDir = __DIR__ . '/../assets/uploads/articles/';
    if (!is_dir($uploadDir))
        mkdir($uploadDir, 0755, true);

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed))
        return false;
    if ($file['size'] > 5 * 1024 * 1024)
        return false; // 5MB max

    $filename = uniqid('img_') . '.' . $ext;
    $dest = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/uploads/articles/' . $filename;
    }
    return false;
}

// إنشاء رمز CSRF
function generateCSRF()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// التحقق من CSRF
function verifyCSRF($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// تقصير النص (with HTML stripping)
function truncateText($text, $length = 150)
{
    $text = strip_tags($text); // Remove HTML before measuring
    if (mb_strlen($text) <= $length)
        return $text;
    return mb_substr($text, 0, $length) . '...';
}

// تنظيف HTML — يسمح بوسوم آمنة فقط
function cleanHTML($html)
{
    // أضفنا وسوم Quill الشائعة
    $allowedTags = '<p><br><strong><b><em><i><u><s><h2><h3><h4><h5><h6><ul><ol><li><a><img><span><div><blockquote><hr>';
    $html = strip_tags($html, $allowedTags);

    // Keep only safe attributes for formatting and links/images
    $html = preg_replace_callback('/<([a-z0-9]+)\s+[^>]*>/i', function ($matches) {
        $tag = strtolower($matches[1]);
        // Regex to capture attribute name and value (supports double or single quotes)
        preg_match_all('/(\w+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $matches[0], $attrs);
        $cleanAttrs = [];
        
        foreach ($attrs[1] as $i => $attr) {
            $attr = strtolower($attr);
            // Value is in group 2 (double quotes) or group 3 (single quotes)
            $value = !empty($attrs[2][$i]) ? $attrs[2][$i] : (isset($attrs[3][$i]) ? $attrs[3][$i] : '');
            
            // Allow Quill formatting classes and styles on any tag
            if (in_array($attr, ['class', 'style'])) {
                $cleanAttrs[] = $attr . '="' . htmlspecialchars($value) . '"';
                continue;
            }

            if ($tag === 'a') {
                if ($attr === 'href') {
                    if (preg_match('/^https?:\/\//i', $value) || strpos($value, '/') === 0 || strpos($value, '#') === 0) {
                        $cleanAttrs[] = 'href="' . htmlspecialchars($value) . '"';
                    }
                } elseif (in_array($attr, ['target', 'rel'])) {
                    $cleanAttrs[] = $attr . '="' . htmlspecialchars($value) . '"';
                }
            }
            if ($tag === 'img' && in_array($attr, ['src', 'alt', 'width', 'height'])) {
                $cleanAttrs[] = $attr . '="' . htmlspecialchars($value) . '"';
            }
        }
        
        if (empty($cleanAttrs)) {
            return '<' . $tag . '>';
        }
        return '<' . $tag . ' ' . implode(' ', $cleanAttrs) . '>';
    }, $html);

    return $html;
}