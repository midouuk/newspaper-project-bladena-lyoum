<?php
$pageTitle = 'إصدارات وعروض الألعاب';
$pageDescription = 'تابع أحدث عروض وتخفيضات الألعاب والألعاب المجانية والإصدارات المرتقبة عبر Steam وEpic Games وGOG وPlayStation وXbox وNintendo eShop.';
$currentPage = 'deals';
$loadDealsJS = true;
require_once 'includes/header.php';

$officialStores = getOfficialStores();
?>

<main class="container">
    <!-- Hero section (keeps same structure & rhythm as original weather hero) -->
    <div class="deals-hero">
        <div class="deals-hero-bg"></div>
        <div class="deals-hero-content">
            <i class="fa-solid fa-tags deals-hero-icon"></i>
            <h1>إصدارات وعروض <bdi dir="ltr">LPOOZA GAMES</bdi></h1>
            <p>روابط مباشرة للألعاب المجانية، التخفيضات الكبرى، والإصدارات المرتقبة من المتاجر الرسمية</p>
        </div>
    </div>

    <!-- Official Stores Directory Strip -->
    <section class="stores-strip" aria-label="المتاجر الرسمية">
        <div class="stores-grid">
            <?php foreach ($officialStores as $st): ?>
                <a href="<?= htmlspecialchars($st['url']) ?>" target="_blank" rel="noopener noreferrer" class="store-dir-card store-bg-<?= htmlspecialchars($st['slug']) ?>">
                    <span class="sdc-icon"><i class="<?= $st['icon'] ?>"></i></span>
                    <div class="sdc-info">
                        <strong dir="ltr"><?= htmlspecialchars($st['name']) ?></strong>
                        <small><?= htmlspecialchars($st['desc']) ?></small>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square sdc-ext"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Interactive Type & Store Filter Controls -->
    <section class="deals-filters">
        <div class="filter-group" id="deals-type-filters">
            <button type="button" class="deals-filter-btn active" data-type="all">
                <i class="fa-solid fa-border-all"></i> الكل
            </button>
            <button type="button" class="deals-filter-btn" data-type="free">
                <i class="fa-solid fa-gift"></i> ألعاب مجانية
            </button>
            <button type="button" class="deals-filter-btn" data-type="deal">
                <i class="fa-solid fa-percent"></i> تخفيضات
            </button>
            <button type="button" class="deals-filter-btn" data-type="release">
                <i class="fa-solid fa-rocket"></i> إصدارات بارزة
            </button>
        </div>
        <div class="store-chips-filter" id="deals-store-filters">
            <button type="button" class="store-filter-chip active" data-store="all">جميع المتاجر</button>
            <button type="button" class="store-filter-chip" data-store="steam" dir="ltr"><i class="fa-brands fa-steam"></i> Steam</button>
            <button type="button" class="store-filter-chip" data-store="epic" dir="ltr"><i class="fa-solid fa-bolt"></i> Epic</button>
            <button type="button" class="store-filter-chip" data-store="gog" dir="ltr"><i class="fa-solid fa-compact-disc"></i> GOG</button>
            <button type="button" class="store-filter-chip" data-store="playstation" dir="ltr"><i class="fa-brands fa-playstation"></i> PlayStation</button>
            <button type="button" class="store-filter-chip" data-store="xbox" dir="ltr"><i class="fa-brands fa-xbox"></i> Xbox</button>
            <button type="button" class="store-filter-chip" data-store="nintendo" dir="ltr"><i class="fa-solid fa-gamepad"></i> Nintendo</button>
        </div>
    </section>

    <!-- Deals / Releases Cards Grid (populated dynamically by deals.js) -->
    <div id="deals-hub" class="deals-grid-full"></div>

    <!-- Loading spinner -->
    <div id="deals-loading" class="deals-loading">
        <div class="spinner"></div>
        <p>جاري تحميل الإصدارات والعروض...</p>
    </div>

    <!-- Transparency note -->
    <div class="deals-footer-info">
        <div class="deals-info-card">
            <i class="fa-solid fa-circle-info"></i>
            <p>جميع الروابط في هذه الصفحة تؤدي مباشرة إلى المتاجر الرسمية (<bdi dir="ltr">Steam, Epic Games, GOG, PlayStation, Xbox, Nintendo</bdi>). تتغير الأسعار والتخفيضات حسب المتجر والمنطقة الجغرافية؛ يرجى التحقق من السعر النهائي في صفحة المتجر.</p>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
