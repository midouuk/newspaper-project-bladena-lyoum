<?php
/**
 * Convert a title string into a URL-friendly "slug".
 * Example: "مقال عن الرياضة" → "مقال-عن-الرياضة"
 *
 * Steps:
 *   1. Convert to lowercase
 *   2. Replace whitespace with hyphens
 *   3. Remove non-word characters (except Arabic Unicode range)
 *
 * @param  string $text  The original title text
 * @return string        The URL-safe slug
 */
function slugify($text)
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[\s]+/', '-', $text);
    // \x{0600}-\x{06FF} is the Unicode range for Arabic characters; /u flag enables UTF-8 mode
    $text = preg_replace('/[^\w\-\x{0600}-\x{06FF}]+/u', '', $text);
    return $text;
}

/**
 * Format a date string into an Arabic-readable format.
 * Example: "2026-01-15" → "15 يناير 2026"
 *
 * @param  string $date  A date string (any format accepted by DateTime)
 * @return string        The formatted Arabic date
 */
function formatDateAr($date)
{
    // Array of Arabic month names (index 0 = January)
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
    // Format: "day month_name year" (e.g., "15 يناير 2026")
    return $d->format('d') . ' ' . $months[(int) $d->format('m') - 1] . ' ' . $d->format('Y');
}

/**
 * Calculate and return a human-readable "time ago" string in Arabic.
 * Example: If a date is 3 days ago → "منذ 3 يوم"
 *
 * Supported intervals: years, months, days, hours, minutes.
 * If less than a minute ago, returns "الآن" (meaning "just now").
 *
 * @param  string $date  The original date/time string
 * @return string        A relative time string in Arabic
 */
function timeAgo($date)
{
    $now = new DateTime();
    $ago = new DateTime($date);
    $diff = $now->diff($ago);

    if ($diff->y > 0)
        return 'منذ ' . $diff->y . ' سنة';   // X year(s) ago
    if ($diff->m > 0)
        return 'منذ ' . $diff->m . ' شهر';    // X month(s) ago
    if ($diff->d > 0)
        return 'منذ ' . $diff->d . ' يوم';    // X day(s) ago
    if ($diff->h > 0)
        return 'منذ ' . $diff->h . ' ساعة';   // X hour(s) ago
    if ($diff->i > 0)
        return 'منذ ' . $diff->i . ' دقيقة';  // X minute(s) ago
    return 'الآن'; // Just now
}

/**
 * Sanitize user input by removing HTML tags and trimming whitespace.
 * Used as a first layer of defense before inserting into the database.
 * Note: Always use prepared statements as well for SQL injection protection.
 *
 * @param  string $data  Raw user input
 * @return string        Cleaned/sanitized string
 */
function sanitize($data)
{
    return strip_tags(trim($data));
}

/**
 * Alias for sanitize() — kept for backward compatibility.
 * Older parts of the codebase call clean() instead of sanitize().
 *
 * @param  string $data  Raw user input
 * @return string        Cleaned/sanitized string
 */
function clean($data)
{
    return sanitize($data);
}

/**
 * Fetch all categories from the database, ordered by ID.
 * Used in the navigation bar, footer, sidebar, and admin forms.
 *
 * @return array  An associative array of all category records
 */
function getCategories()
{
    global $conn;
    $result = $conn->query("SELECT * FROM categories ORDER BY id");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * Increment the view counter for an article.
 * Uses PHP sessions to ensure each visitor only counts once per article,
 * preventing artificial inflation of view counts on page refresh.
 *
 * How it works:
 *   1. Start a session if not already active
 *   2. Check if this article ID is already in the session's "viewed" list
 *   3. If not, increment the views column in the database and record it
 *
 * @param  int $article_id  The ID of the article being viewed
 */
function incrementViews($article_id)
{
    global $conn;
    $id = (int) $article_id;

    // Ensure a session is active
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Initialize the viewed articles array in session if it doesn't exist
    if (!isset($_SESSION['viewed_articles'])) {
        $_SESSION['viewed_articles'] = [];
    }

    // Only increment if this article hasn't been viewed in this session
    if (!in_array($id, $_SESSION['viewed_articles'])) {
        $conn->query("UPDATE articles SET views = views + 1 WHERE id = $id");
        $_SESSION['viewed_articles'][] = $id;
    }
}

/**
 * Fetch the latest breaking news articles.
 * Breaking news are displayed in the scrolling ticker bar at the top of the page.
 * Limited to the 5 most recent published articles marked as "breaking".
 *
 * @return array  An array of breaking news articles (title + slug)
 */
function getBreakingNews()
{
    global $conn;
    $result = $conn->query("SELECT title, slug FROM articles WHERE is_breaking = 1 AND status = 'published' ORDER BY published_at DESC LIMIT 5");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * Fetch the most-read articles, ordered by view count (descending).
 * Used in the sidebar widget on the homepage.
 *
 * @param  int   $limit  Maximum number of articles to return (default: 5)
 * @return array          An array of the top-viewed articles
 */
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

/**
 * Handle image upload for article cover images.
 *
 * Validation rules:
 *   - Only allowed extensions: jpg, jpeg, png, webp, gif
 *   - Maximum file size: 5MB
 *
 * The uploaded file is saved to: assets/uploads/articles/
 * with a unique filename generated using uniqid() to prevent collisions.
 *
 * @param  array       $file  The $_FILES['image'] array from the upload form
 * @return string|false        The relative path to the saved image, or false on failure
 */
function uploadImage($file)
{
    // Define the upload directory (relative to this file's location)
    $uploadDir = __DIR__ . '/../assets/uploads/articles/';

    // Create the directory if it doesn't exist
    if (!is_dir($uploadDir))
        mkdir($uploadDir, 0755, true);

    // Validate file extension
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed))
        return false;

    // Validate file size (5MB maximum)
    if ($file['size'] > 5 * 1024 * 1024)
        return false;

    // Generate a unique filename to avoid overwriting existing files
    $filename = uniqid('img_') . '.' . $ext;
    $dest = $uploadDir . $filename;

    // Move the uploaded file from the temporary directory to the final destination
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/uploads/articles/' . $filename;
    }
    return false;
}

/**
 * Generate a CSRF (Cross-Site Request Forgery) protection token.
 * This token is stored in the user's session and embedded in forms
 * as a hidden field. When the form is submitted, the token is verified
 * to ensure the request originated from our website.
 *
 * @return string  A 64-character hexadecimal token
 */
function generateCSRF()
{
    if (empty($_SESSION['csrf_token'])) {
        // bin2hex(random_bytes(32)) generates a cryptographically secure 64-char hex token
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify that a submitted CSRF token matches the one stored in the session.
 * Uses hash_equals() for timing-safe comparison to prevent timing attacks.
 *
 * @param  string $token  The token submitted with the form
 * @return bool           True if the token is valid, false otherwise
 */
function verifyCSRF($token)
{
    // hash_equals uses constant-time comparison to prevent timing attacks on token guessing
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Truncate a text string to a specified length, adding "..." at the end.
 * HTML tags are stripped before measuring length to ensure accurate truncation.
 * Uses mb_strlen/mb_substr for proper Arabic (multibyte) character support.
 *
 * @param  string $text    The text to truncate
 * @param  int    $length  Maximum character length (default: 150)
 * @return string          The truncated text
 */
function truncateText($text, $length = 150)
{
    $text = strip_tags($text); // Remove HTML before measuring
    if (mb_strlen($text) <= $length)
        return $text;
    return mb_substr($text, 0, $length) . '...';
}

/**
 * Sanitize HTML content from the Quill rich-text editor.
 * This function provides a whitelist-based HTML sanitizer that:
 *   1. Strips all tags except a safe whitelist (paragraphs, bold, links, images, etc.)
 *   2. Removes dangerous attributes while keeping safe ones (href, src, class, style)
 *   3. Validates URLs to only allow http://, https://, or relative paths
 *
 * This prevents XSS (Cross-Site Scripting) attacks while preserving
 * the formatting created by the Quill editor.
 *
 * @param  string $html  Raw HTML from the Quill editor
 * @return string        Sanitized HTML safe for database storage and display
 */
function cleanHTML($html)
{
    // Whitelist of allowed HTML tags (common Quill editor output)
    $allowedTags = '<p><br><strong><b><em><i><u><s><h2><h3><h4><h5><h6><ul><ol><li><a><img><span><div><blockquote><hr>';
    $html = strip_tags($html, $allowedTags);

    // preg_replace_callback finds every opening HTML tag and lets us inspect/rebuild its attributes
    $html = preg_replace_callback('/<([a-z0-9]+)\s+[^>]*>/i', function ($matches) {
        $tag = strtolower($matches[1]);

        // Extract all attribute name-value pairs from the tag
        preg_match_all('/(\w+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $matches[0], $attrs);
        $cleanAttrs = [];
        
        foreach ($attrs[1] as $i => $attr) {
            $attr = strtolower($attr);
            // Value is in group 2 (double quotes) or group 3 (single quotes)
            $value = !empty($attrs[2][$i]) ? $attrs[2][$i] : (isset($attrs[3][$i]) ? $attrs[3][$i] : '');
            
            // Allow Quill formatting classes and inline styles on any tag
            if (in_array($attr, ['class', 'style'])) {
                $cleanAttrs[] = $attr . '="' . htmlspecialchars($value) . '"';
                continue;
            }

            // For <a> tags: only allow safe href values (http/https/relative)
            if ($tag === 'a') {
                if ($attr === 'href') {
                    if (preg_match('/^https?:\/\//i', $value) || strpos($value, '/') === 0 || strpos($value, '#') === 0) {
                        $cleanAttrs[] = 'href="' . htmlspecialchars($value) . '"';
                    }
                } elseif (in_array($attr, ['target', 'rel'])) {
                    $cleanAttrs[] = $attr . '="' . htmlspecialchars($value) . '"';
                }
            }

            // For <img> tags: only allow src, alt, width, height
            if ($tag === 'img' && in_array($attr, ['src', 'alt', 'width', 'height'])) {
                $cleanAttrs[] = $attr . '="' . htmlspecialchars($value) . '"';
            }
        }
        
        // Rebuild the tag with only the safe attributes
        if (empty($cleanAttrs)) {
            return '<' . $tag . '>';
        }
        return '<' . $tag . ' ' . implode(' ', $cleanAttrs) . '>';
    }, $html);

    return $html;
}
