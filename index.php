<?php
$pageTitle = 'الرئيسية';
$currentPage = 'home';
$loadWeatherJS = true;
require_once 'includes/header.php';

// المقال المميز
$featured = $conn->query("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.is_featured = 1 AND a.status = 'published'
    ORDER BY a.published_at DESC LIMIT 1
")->fetch_assoc();

// الأكثر قراءة (للكاروسيل — أعلى 5)
$trending = $conn->query("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.status = 'published'
    ORDER BY a.views DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// الأكثر قراءة (للشريط الجانبي)
$mostRead = getMostRead(5);

// ترقيم الصفحات
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

$featuredId = $featured ? $featured['id'] : 0;
$totalArticles = $conn->query("
    SELECT COUNT(*) FROM articles
    WHERE status = 'published' AND id != $featuredId
")->fetch_row()[0];
$totalPages = ceil($totalArticles / $perPage);

$articles = $conn->query("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.status = 'published' AND a.id != $featuredId
    ORDER BY a.published_at DESC
    LIMIT $perPage OFFSET $offset
")->fetch_all(MYSQLI_ASSOC);
?>

<main class="container main-content">

    <!-- المقال المميز -->
    <?php if ($featured): ?>
    <section class="featured-section">
        <article class="featured-article">
            <a href="article.php?slug=<?= $featured['slug'] ?>">
                <div class="featured-image">
                    <?php if ($featured['image']): ?>
                        <img src="<?= $featured['image'] ?>" alt="<?= htmlspecialchars($featured['title']) ?>" loading="eager">
                    <?php else: ?>
                        <div class="featured-placeholder">
                            <span><i class="fa-regular fa-newspaper"></i></span>
                        </div>
                    <?php endif; ?>
                    <div class="featured-overlay">
                        <span class="cat-badge"><?= $featured['category_name'] ?></span>
                        <h2><?= htmlspecialchars($featured['title']) ?></h2>
                        <p class="featured-summary"><?= htmlspecialchars($featured['summary']) ?></p>
                        <div class="featured-meta">
                            <span><i class="fa-solid fa-pen-nib"></i> <?= htmlspecialchars($featured['author']) ?></span>
                            <span><i class="fa-regular fa-calendar-days"></i> <?= formatDateAr($featured['published_at']) ?></span>
                            <span><i class="fa-regular fa-eye"></i> <?= number_format($featured['views']) ?></span>
                        </div>
                    </div>
                </div>
            </a>
        </article>
    </section>
    <?php endif; ?>

    <!-- كاروسيل الأكثر مشاهدة -->
    <?php if (!empty($trending)): ?>
    <section class="trending-section">
        <div class="section-header">
            <h2 class="section-title">
                <span class="title-icon"><i class="fa-solid fa-fire"></i></span>
                الأكثر مشاهدة
            </h2>
            <div class="section-line"></div>
            <div class="carousel-controls">
                <button class="carousel-btn carousel-prev" id="trending-prev" aria-label="السابق"><i class="fa-solid fa-chevron-right"></i></button>
                <button class="carousel-btn carousel-next" id="trending-next" aria-label="التالي"><i class="fa-solid fa-chevron-left"></i></button>
            </div>
        </div>
        <div class="trending-carousel" id="trending-carousel">
            <div class="carousel-track" id="carousel-track">
                <?php foreach ($trending as $i => $item): ?>
                <article class="carousel-slide" data-index="<?= $i ?>">
                    <a href="article.php?slug=<?= $item['slug'] ?>" class="carousel-card">
                        <div class="carousel-image">
                            <?php if ($item['image']): ?>
                                <img src="<?= $item['image'] ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="card-placeholder"><span><i class="fa-regular fa-file-lines"></i></span></div>
                            <?php endif; ?>
                            <span class="carousel-rank"><?= $i + 1 ?></span>
                            <span class="cat-badge"><?= htmlspecialchars($item['category_name']) ?></span>
                        </div>
                        <div class="carousel-body">
                            <h3><?= htmlspecialchars($item['title']) ?></h3>
                            <p><?= truncateText(htmlspecialchars($item['summary'] ?? ''), 120) ?></p>
                            <div class="card-meta">
                                <span><i class="fa-solid fa-pen-nib"></i> <?= htmlspecialchars($item['author']) ?></span>
                                <span><i class="fa-regular fa-calendar-days"></i> <?= timeAgo($item['published_at']) ?></span>
                                <span><i class="fa-regular fa-eye"></i> <?= number_format($item['views']) ?></span>
                            </div>
                        </div>
                    </a>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="carousel-dots" id="carousel-dots">
            <?php foreach ($trending as $i => $item): ?>
                <button class="carousel-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" aria-label="الشريحة <?= $i + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="content-layout">
        <!-- المحتوى الرئيسي -->
        <div class="content-main">
            <section class="section-block">
                <div class="section-header">
                    <h2 class="section-title">
                        <span class="title-icon"><i class="fa-regular fa-newspaper"></i></span>
                        آخر الأخبار
                    </h2>
                    <div class="section-line"></div>
                </div>
                <div class="news-grid">
                    <?php foreach ($articles as $article): ?>
                    <article class="news-card">
                        <a href="article.php?slug=<?= $article['slug'] ?>">
                            <div class="card-image">
                                <?php if ($article['image']): ?>
                                    <img src="<?= $article['image'] ?>" alt="<?= htmlspecialchars($article['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="card-placeholder">
                                        <span><i class="fa-regular fa-file-lines"></i></span>
                                    </div>
                                <?php endif; ?>
                                <span class="cat-badge"><?= $article['category_name'] ?></span>
                            </div>
                            <div class="card-body">
                                <h3><?= htmlspecialchars($article['title']) ?></h3>
                                <p><?= truncateText(htmlspecialchars($article['summary'] ?? ''), 100) ?></p>
                                <span class="read-more">اقرأ المزيد <i class="fa-solid fa-arrow-left"></i></span>
                                <div class="card-meta">
                                    <span><i class="fa-solid fa-pen-nib"></i> <?= htmlspecialchars($article['author']) ?></span>
                                    <span><i class="fa-regular fa-calendar-days"></i> <?= timeAgo($article['published_at']) ?></span>
                                    <span><i class="fa-regular fa-eye"></i> <?= number_format($article['views']) ?></span>
                                </div>
                            </div>
                        </a>
                    </article>
                    <?php endforeach; ?>
                </div>

                <!-- ترقيم الصفحات -->
                <?php if ($totalPages > 1): ?>
                <nav class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>" class="page-link">« السابق</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>" class="page-link">التالي »</a>
                    <?php endif; ?>
                </nav>
                <?php endif; ?>
            </section>
        </div>

        <!-- الشريط الجانبي -->
        <aside class="sidebar">
            <!-- الأكثر قراءة -->
            <div class="sidebar-widget">
                <h3 class="widget-title">
                    <span class="title-icon"><i class="fa-solid fa-fire"></i></span>
                    الأكثر قراءة
                </h3>
                <ul class="most-read-list">
                    <?php foreach ($mostRead as $i => $item): ?>
                    <li class="most-read-item">
                        <span class="read-rank"><?= $i + 1 ?></span>
                        <div>
                            <a href="article.php?slug=<?= $item['slug'] ?>"><?= htmlspecialchars($item['title']) ?></a>
                            <small><?= number_format($item['views']) ?> مشاهدة</small>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- ويجيت الطقس -->
            <div class="sidebar-widget weather-sidebar-widget">
                <h3 class="widget-title">
                    <span class="title-icon"><i class="fa-solid fa-cloud-sun"></i></span>
                    حالة الطقس
                </h3>
                <div id="weather-cities" class="weather-mini"></div>
            </div>

            <!-- التصنيفات -->
            <div class="sidebar-widget">
                <h3 class="widget-title">
                    <span class="title-icon"><i class="fa-solid fa-tags"></i></span>
                    التصنيفات
                </h3>
                <div class="category-tags">
                    <?php foreach ($categories as $cat): ?>
                        <a href="category.php?slug=<?= $cat['slug'] ?>" class="category-tag"><?= htmlspecialchars($cat['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
