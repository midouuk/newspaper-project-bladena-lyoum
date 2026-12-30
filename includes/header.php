<?php
// Start a secure session if one isn't already active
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
        content="<?= isset($pageDescription) ? htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') : htmlspecialchars(SITE_DESCRIPTION, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . ' | ' : '' ?><?= SITE_NAME ?></title>

    <!-- Google Fonts: IBM Plex Sans Arabic + Noto Kufi Arabic + Space Grotesk for English brand/game titles -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Noto+Kufi+Arabic:wght@400;500;600;700;800;900&family=Space+Grotesk:wght@500;600;700&display=swap"
        rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Quill Core CSS for rendering rich-text article content -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.core.css" rel="stylesheet">

    <!-- Main stylesheet + responsive breakpoints -->
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css?v=30') ?>">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/responsive.css?v=10') ?>">

    <!-- Apply saved theme early to prevent flash -->
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
        window.LPOOZA_BASE_URL = <?= json_encode(BASE_URL) ?>;
        window.LPOOZA_CSRF = <?= json_encode($csrfToken) ?>;
    </script>
</head>

<body>

    <?php if (!empty($breakingNews)): ?>
        <div class="breaking-bar" id="breaking-bar">
            <span class="breaking-label">
                <span class="breaking-dot"></span>
                عاجل الألعاب
            </span>
            <div class="ticker-wrapper">
                <div class="ticker-content" id="ticker-content">
                    <?php foreach ($breakingNews as $news): ?>
                        <a href="<?= baseUrl('article.php?slug=' . urlencode($news['slug'])) ?>">
                            <?php if (!empty($news['game_title'])): ?>
                                <bdi class="ticker-game" dir="ltr"><?= htmlspecialchars($news['game_title']) ?></bdi>
                            <?php endif; ?>
                            <?= htmlspecialchars($news['title']) ?>
                        </a>
                        <span class="separator">◆</span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="site-header-wrap" id="site-header-wrap">
        <header class="site-header" id="site-header">
            <div class="container">
                <div class="header-top">
                    <div class="date-info">
                        <span class="date-icon"><i class="fa-regular fa-calendar-days"></i></span>
                        <span><?= formatDateAr(date('Y-m-d')) ?></span>
                    </div>

                    <a href="<?= baseUrl() ?>" class="logo">
                        <h1 class="brand-wordmark" dir="ltr">
                            <span class="brand-icon"><i class="fa-solid fa-gamepad"></i></span>
                            <span class="brand-primary">LPOOZA</span>
                            <span class="brand-accent">GAMES</span>
                        </h1>
                        <p class="logo-tagline"><?= SITE_TAGLINE ?></p>
                    </a>

                    <div class="header-actions">
                        <div class="header-socials">
                            <a href="https://store.steampowered.com/" aria-label="Steam" title="Steam" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-steam"></i></a>
                            <a href="https://store.playstation.com/" aria-label="PlayStation" title="PlayStation" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-playstation"></i></a>
                            <a href="https://www.xbox.com/" aria-label="Xbox" title="Xbox" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-xbox"></i></a>
                            <a href="https://www.youtube.com/gaming" aria-label="YouTube Gaming" title="YouTube Gaming" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-youtube"></i></a>
                        </div>

                        <button class="search-toggle" id="search-toggle" aria-label="بحث">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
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

                <div class="search-overlay" id="search-overlay">
                    <form action="<?= baseUrl('search.php') ?>" method="GET" class="search-form-overlay">
                        <input type="text" name="q" placeholder="ابحث عن لعبة، خبر، منصة أو مصدر..." autocomplete="off" id="search-input-overlay">
                        <button type="submit">بحث</button>
                        <button type="button" class="search-close" id="search-close" aria-label="إغلاق">✕</button>
                    </form>
                </div>
            </div>
        </header>

        <nav class="main-nav" id="main-nav">
            <div class="container">
                <ul class="nav-list" id="nav-list">
                    <li><a href="<?= baseUrl() ?>" class="nav-link<?= (!isset($currentPage) || $currentPage === 'home') ? ' active' : '' ?>">الرئيسية</a></li>

                    <?php foreach ($categories as $cat): ?>
                        <li><a href="<?= baseUrl('category.php?slug=' . urlencode($cat['slug'])) ?>"
                                class="nav-link<?= (isset($currentSlug) && $currentSlug === $cat['slug']) ? ' active' : '' ?>"><?= htmlspecialchars($cat['name']) ?></a>
                        </li>
                    <?php endforeach; ?>

                    <li><a href="<?= baseUrl('deals.php') ?>"
                            class="nav-link nav-link-deals<?= (isset($currentPage) && $currentPage === 'deals') ? ' active' : '' ?>">
                            <i class="fa-solid fa-tags"></i> إصدارات وعروض
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
