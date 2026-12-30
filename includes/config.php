<?php
/**
 * LPOOZA GAMES — Central Configuration
 * Auto-detects the base URL so the app works from `/`, `/newspaper/`, `/lpooza-games/`, etc.
 */

if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'LPOOZA GAMES');
    define('SITE_TAGLINE', 'أخبار الألعاب — مراجعات ومصادر متعددة');
    define('SITE_DESCRIPTION', 'LPOOZA GAMES — مدونة أخبار ألعاب الفيديو باللغة العربية مع مراجعات وتقييمات وروابط مباشرة للألعاب من مختلف المتاجر والمصادر العالمية.');
}

// Database settings
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'lpooza_games_db');
}

// Auto-detect base URL path relative to DOCUMENT_ROOT (handles Windows backslashes too)
if (!defined('BASE_URL')) {
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';

    $basePath = '';
    if ($docRoot && strpos($appRoot, $docRoot) === 0) {
        $basePath = substr($appRoot, strlen($docRoot));
    }
    $basePath = rtrim($basePath, '/');
    define('BASE_URL', $basePath);
}

/**
 * Build a root-relative URL respecting the detected installation folder.
 * Example: baseUrl('article.php?slug=gta-vi') => '/lpooza-games/article.php?slug=gta-vi' or '/article.php?slug=gta-vi'
 */
function baseUrl($path = '')
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $path;
}

/**
 * Build a full absolute URL for sharing buttons and Open Graph tags.
 */
function fullUrl($path = '')
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . baseUrl($path);
}
