<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$categories = getCategories();
$breakingNews = getBreakingNews();
$csrfToken = generateCSRF();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="<?= isset($pageDescription) ? htmlspecialchars($pageDescription) : 'جريدة بلادنا اليوم — موقع إخباري يومي يغطي أهم الأحداث محلياً ودولياً' ?>">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>بلادنا اليوم</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Noto+Kufi+Arabic:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Quill Core CSS -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.core.css" rel="stylesheet">
    <link rel="stylesheet" href="/newspaper/assets/css/style.css?v=22">
    <link rel="stylesheet" href="/newspaper/assets/css/responsive.css?v=3">
</head>

<body>

    <!-- شريط الأخبار العاجلة -->
    <?php if (!empty($breakingNews)): ?>
        <div class="breaking-bar" id="breaking-bar">
            <span class="breaking-label">
                <span class="breaking-dot"></span>
                عاجل
            </span>
            <div class="ticker-wrapper">
                <div class="ticker-content" id="ticker-content">
                    <?php foreach ($breakingNews as $news): ?>
                        <a href="/newspaper/article.php?slug=<?= $news['slug'] ?>"><?= htmlspecialchars($news['title']) ?></a>
                        <span class="separator">◆</span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- الهيدر + التنقل -->
    <div class="site-header-wrap" id="site-header-wrap">
        <header class="site-header" id="site-header">
            <div class="container">
                <div class="header-top">
                    <div class="date-info">
                        <span class="date-icon"><i class="fa-regular fa-calendar-days"></i></span>
                        <span><?= formatDateAr(date('Y-m-d')) ?></span>
                    </div>
                    <a href="/newspaper/" class="logo">
                        <h1>بلادنا اليوم</h1>
                        <p class="logo-tagline">أخبار موثوقة — تحليل رصين</p>
                    </a>
                    <div class="header-actions">
                        <div class="header-socials">
                            <a href="https://www.facebook.com/EnnaharTv" aria-label="فيسبوك" target="_blank"
                                rel="noopener"><i class="fa-brands fa-facebook-f"></i></a>
                            <a href="https://x.com/ennaharonline" aria-label="إكس" target="_blank" rel="noopener"><i
                                    class="fa-brands fa-x-twitter"></i></a>
                            <a href="https://www.instagram.com/ennahar.tv/" aria-label="إنستغرام" target="_blank"
                                rel="noopener"><i class="fa-brands fa-instagram"></i></a>
                            <a href="https://www.youtube.com/@Ennahartvonline" aria-label="يوتيوب" target="_blank"
                                rel="noopener"><i class="fa-brands fa-youtube"></i></a>
                        </div>
                        <button class="search-toggle" id="search-toggle" aria-label="بحث">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                        </button>
                        <button class="theme-toggle" id="theme-toggle" aria-label="تبديل الوضع الليلي">
                            <i class="fa-solid fa-moon"></i>
                        </button>
                        <button class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="القائمة">
                            <span></span><span></span><span></span>
                        </button>
                    </div>
                </div>

                <!-- بحث منزلق -->
                <div class="search-overlay" id="search-overlay">
                    <form action="/newspaper/search.php" method="GET" class="search-form-overlay">
                        <input type="text" name="q" placeholder="ابحث في الأخبار..." autocomplete="off"
                            id="search-input-overlay">
                        <button type="submit">بحث</button>
                        <button type="button" class="search-close" id="search-close">✕</button>
                    </form>
                </div>
            </div>
        </header>

        <!-- شريط التنقل -->
        <nav class="main-nav" id="main-nav">
            <div class="container">
                <ul class="nav-list" id="nav-list">
                    <li><a href="/newspaper/"
                            class="nav-link<?= (!isset($currentPage) || $currentPage === 'home') ? ' active' : '' ?>">الرئيسية</a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                        <li><a href="/newspaper/category.php?slug=<?= $cat['slug'] ?>"
                                class="nav-link<?= (isset($currentSlug) && $currentSlug === $cat['slug']) ? ' active' : '' ?>"><?= htmlspecialchars($cat['name']) ?></a>
                        </li>
                    <?php endforeach; ?>
                    <li><a href="/newspaper/weather.php"
                            class="nav-link<?= (isset($currentPage) && $currentPage === 'weather') ? ' active' : '' ?>"><i
                                class="fa-solid fa-cloud-sun"></i> الطقس</a></li>
                </ul>
            </div>
        </nav>
    </div>