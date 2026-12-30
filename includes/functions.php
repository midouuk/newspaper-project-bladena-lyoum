<?php
require_once __DIR__ . '/config.php';

/**
 * Convert a title string into a URL-friendly "slug".
 * Supports both Arabic and English titles cleanly.
 */
function slugify($text)
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[\s]+/u', '-', $text);
    // Keep letters, digits, hyphens, and Arabic Unicode range
    $text = preg_replace('/[^\p{L}\p{N}\-\x{0600}-\x{06FF}]+/u', '', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

/**
 * Format a date string into an Arabic-readable format.
 * Example: "2026-12-15" → "15 ديسمبر 2026"
 */
function formatDateAr($date)
{
    $months = [
        'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
        'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'
    ];
    $d = new DateTime($date);
    return $d->format('d') . ' ' . $months[(int) $d->format('m') - 1] . ' ' . $d->format('Y');
}

/**
 * Human-readable relative time string in Arabic.
 */
function timeAgo($date)
{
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

/**
 * Strip HTML tags and trim whitespace from plain-text inputs.
 */
function sanitize($data)
{
    return strip_tags(trim((string) $data));
}

function clean($data)
{
    return sanitize($data);
}

/**
 * Validate an external or root-relative URL safely.
 * Returns empty string if the URL scheme is unsafe (e.g., javascript:).
 */
function safeUrl($url)
{
    $url = trim((string) $url);
    if ($url === '') return '';
    if (preg_match('/^https?:\/\//i', $url)) {
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }
    if (strpos($url, '/') === 0) {
        return $url;
    }
    return '';
}

/**
 * Fetch all categories from the database, ordered by ID.
 */
function getCategories()
{
    global $conn;
    $result = $conn->query("SELECT * FROM categories ORDER BY id");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * Increment the view counter once per session per article.
 */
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
    if (!in_array($id, $_SESSION['viewed_articles'], true)) {
        $stmt = $conn->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $_SESSION['viewed_articles'][] = $id;
    }
}

/**
 * Fetch the latest breaking news articles for the top ticker.
 */
function getBreakingNews()
{
    global $conn;
    $result = $conn->query("SELECT title, slug, game_title FROM articles WHERE is_breaking = 1 AND status = 'published' ORDER BY published_at DESC LIMIT 6");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * Fetch the most-read articles for the sidebar.
 */
function getMostRead($limit = 5)
{
    global $conn;
    $limit = max(1, (int) $limit);
    $stmt = $conn->prepare("
        SELECT a.title, a.slug, a.views, a.published_at, a.game_title, a.score, c.name AS category_name
        FROM articles a JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'published'
        ORDER BY a.views DESC LIMIT ?
    ");
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch all external source links attached to an article.
 */
function getArticleLinks($article_id)
{
    global $conn;
    $id = (int) $article_id;
    $stmt = $conn->prepare("
        SELECT * FROM article_links
        WHERE article_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Batch-fetch link counts and distinct source badges for a list of article IDs.
 * Avoids N+1 queries on homepage/category/search grids.
 */
function getLinksSummaryByArticleIds(array $articleIds)
{
    global $conn;
    $ids = array_values(array_unique(array_filter(array_map('intval', $articleIds))));
    if (empty($ids)) return [];

    $in = implode(',', $ids);
    $result = $conn->query("
        SELECT article_id, source_name, link_type
        FROM article_links
        WHERE article_id IN ($in)
        ORDER BY sort_order ASC, id ASC
    ");
    $map = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $aid = (int) $row['article_id'];
            if (!isset($map[$aid])) {
                $map[$aid] = ['count' => 0, 'sources' => []];
            }
            $map[$aid]['count']++;
            if (count($map[$aid]['sources']) < 3 && !in_array($row['source_name'], $map[$aid]['sources'], true)) {
                $map[$aid]['sources'][] = $row['source_name'];
            }
        }
    }
    return $map;
}

/**
 * Return metadata (icon class, CSS modifier, Arabic type label) for a gaming source name.
 */
function getSourceMeta($sourceName)
{
    $s = mb_strtolower(trim((string) $sourceName), 'UTF-8');
    if (strpos($s, 'steam') !== false) return ['icon' => 'fa-brands fa-steam', 'slug' => 'steam', 'color' => '#1b2838'];
    if (strpos($s, 'epic') !== false) return ['icon' => 'fa-solid fa-bolt', 'slug' => 'epic', 'color' => '#2b2d42'];
    if (strpos($s, 'gog') !== false) return ['icon' => 'fa-solid fa-compact-disc', 'slug' => 'gog', 'color' => '#6b21a8'];
    if (strpos($s, 'playstation') !== false || $s === 'ps5' || $s === 'psn') return ['icon' => 'fa-brands fa-playstation', 'slug' => 'playstation', 'color' => '#00439c'];
    if (strpos($s, 'xbox') !== false || strpos($s, 'game pass') !== false) return ['icon' => 'fa-brands fa-xbox', 'slug' => 'xbox', 'color' => '#107c10'];
    if (strpos($s, 'nintendo') !== false || strpos($s, 'eshop') !== false) return ['icon' => 'fa-solid fa-gamepad', 'slug' => 'nintendo', 'color' => '#e60012'];
    if (strpos($s, 'itch') !== false) return ['icon' => 'fa-brands fa-itch-io', 'slug' => 'itch', 'color' => '#fa5c5c'];
    if (strpos($s, 'youtube') !== false || strpos($s, 'trailer') !== false) return ['icon' => 'fa-brands fa-youtube', 'slug' => 'youtube', 'color' => '#ff0000'];
    if (strpos($s, 'twitch') !== false) return ['icon' => 'fa-brands fa-twitch', 'slug' => 'twitch', 'color' => '#9146ff'];
    if (strpos($s, 'metacritic') !== false) return ['icon' => 'fa-solid fa-star-half-stroke', 'slug' => 'metacritic', 'color' => '#c99700'];
    if (strpos($s, 'ign') !== false) return ['icon' => 'fa-solid fa-fire-flame-curved', 'slug' => 'ign', 'color' => '#bf1313'];
    if (strpos($s, 'gamespot') !== false) return ['icon' => 'fa-solid fa-newspaper', 'slug' => 'gamespot', 'color' => '#e5a00d'];
    if (strpos($s, 'pc gamer') !== false) return ['icon' => 'fa-solid fa-desktop', 'slug' => 'pcgamer', 'color' => '#c01c28'];
    if (strpos($s, 'eurogamer') !== false) return ['icon' => 'fa-solid fa-globe', 'slug' => 'eurogamer', 'color' => '#0072bc'];
    if (strpos($s, 'liquipedia') !== false) return ['icon' => 'fa-solid fa-trophy', 'slug' => 'esports', 'color' => '#2d1b69'];
    return ['icon' => 'fa-solid fa-arrow-up-right-from-square', 'slug' => 'official', 'color' => '#5b3fd9'];
}

/**
 * Arabic label for link_type enum.
 */
function getLinkTypeLabel($type)
{
    $labels = [
        'store' => 'متجر',
        'news' => 'خبر ومصدر',
        'trailer' => 'عرض رسمي',
        'wiki' => 'تقييم / موسوعة',
        'official' => 'موقع رسمي',
    ];
    return $labels[$type] ?? 'رابط';
}

/**
 * Official curated gaming store directory (used by Releases & Deals page and sidebar).
 */
function getOfficialStores()
{
    return [
        ['slug' => 'steam', 'name' => 'Steam', 'icon' => 'fa-brands fa-steam', 'url' => 'https://store.steampowered.com/specials/', 'desc' => 'أكبر متجر ألعاب PC وعروض أسبوعية'],
        ['slug' => 'epic', 'name' => 'Epic Games', 'icon' => 'fa-solid fa-bolt', 'url' => 'https://store.epicgames.com/en-US/free-games', 'desc' => 'ألعاب مجانية أسبوعياً وحصريات PC'],
        ['slug' => 'gog', 'name' => 'GOG', 'icon' => 'fa-solid fa-compact-disc', 'url' => 'https://www.gog.com/en/games?discounted=true', 'desc' => 'ألعاب بدون DRM وتخفيضات كلاسيكية'],
        ['slug' => 'playstation', 'name' => 'PlayStation', 'icon' => 'fa-brands fa-playstation', 'url' => 'https://store.playstation.com/pages/deals', 'desc' => 'تخفيضات PS5 وإصدارات Sony الرسمية'],
        ['slug' => 'xbox', 'name' => 'Xbox', 'icon' => 'fa-brands fa-xbox', 'url' => 'https://www.xbox.com/en-US/games/all-games', 'desc' => 'عروض Xbox Series وخدمة Game Pass'],
        ['slug' => 'nintendo', 'name' => 'Nintendo eShop', 'icon' => 'fa-solid fa-gamepad', 'url' => 'https://www.nintendo.com/us/store/sales-and-deals/', 'desc' => 'ألعاب وتخفيضات Switch وSwitch 2'],
    ];
}

/**
 * Handle image upload for article cover images.
 */
function uploadImage($file)
{
    $uploadDir = __DIR__ . '/../assets/uploads/articles/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return false;
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) return false;

    $filename = uniqid('game_') . '.' . $ext;
    $dest = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/uploads/articles/' . $filename;
    }
    return false;
}

/**
 * CSRF token generation and verification.
 */
function generateCSRF()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token)
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Truncate plain text safely for multibyte Arabic/English strings.
 */
function truncateText($text, $length = 150)
{
    $text = strip_tags((string) $text);
    if (mb_strlen($text, 'UTF-8') <= $length) return $text;
    return mb_substr($text, 0, $length, 'UTF-8') . '...';
}

/**
 * Whitelist-based HTML sanitizer for Quill editor rich-text content.
 */
function cleanHTML($html)
{
    $allowedTags = '<p><br><strong><b><em><i><u><s><h2><h3><h4><h5><h6><ul><ol><li><a><img><span><div><blockquote><hr><bdi>';
    $html = strip_tags((string) $html, $allowedTags);

    $html = preg_replace_callback('/<([a-z0-9]+)\s+[^>]*>/i', function ($matches) {
        $tag = strtolower($matches[1]);
        preg_match_all('/(\w+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $matches[0], $attrs);
        $cleanAttrs = [];

        foreach ($attrs[1] as $i => $attr) {
            $attr = strtolower($attr);
            $value = $attrs[2][$i] !== '' ? $attrs[2][$i] : ($attrs[3][$i] ?? '');

            if (in_array($attr, ['class', 'style', 'dir'], true)) {
                $cleanAttrs[] = $attr . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
                continue;
            }

            if ($tag === 'a') {
                if ($attr === 'href') {
                    if (preg_match('/^https?:\/\//i', $value) || strpos($value, '/') === 0 || strpos($value, '#') === 0) {
                        $cleanAttrs[] = 'href="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
                    }
                } elseif (in_array($attr, ['target', 'rel'], true)) {
                    $cleanAttrs[] = $attr . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
                }
            }

            if ($tag === 'img' && in_array($attr, ['src', 'alt', 'width', 'height'], true)) {
                if ($attr !== 'src' || preg_match('/^https?:\/\//i', $value) || (strpos($value, '/') === 0 && strpos($value, '//') !== 0) || strpos($value, 'assets/') === 0) {
                    $cleanAttrs[] = $attr . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
                }
            }
        }

        if (empty($cleanAttrs)) {
            return '<' . $tag . '>';
        }
        return '<' . $tag . ' ' . implode(' ', $cleanAttrs) . '>';
    }, $html);

    return $html;
}

/**
 * Resolve an article image path cleanly with BASE_URL.
 */
function mediaUrl($path)
{
    $path = trim((string) $path);
    if ($path === '') return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return baseUrl($path);
}
