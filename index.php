<?php
$pageTitle = 'الرئيسية';
$currentPage = 'home';
$loadDealsJS = true;
require_once 'includes/header.php';

$featured = $conn->query("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.is_featured = 1 AND a.status = 'published'
    ORDER BY a.published_at DESC LIMIT 1
")->fetch_assoc();

$trending = $conn->query("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.status = 'published'
    ORDER BY a.views DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$mostRead = getMostRead(5);

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

$featuredId = $featured ? (int) $featured['id'] : 0;
$countStmt = $conn->prepare("SELECT COUNT(*) FROM articles WHERE status = 'published' AND id != ?");
$countStmt->bind_param('i', $featuredId);
$countStmt->execute();
$totalArticles = $countStmt->get_result()->fetch_row()[0];
$totalPages = max(1, (int) ceil($totalArticles / $perPage));

$artStmt = $conn->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.status = 'published' AND a.id != ?
    ORDER BY a.published_at DESC
    LIMIT ? OFFSET ?
");
$artStmt->bind_param('iii', $featuredId, $perPage, $offset);
$artStmt->execute();
$articles = $artStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Batch-fetch multi-source link summaries to show source badges without N+1 queries
$allIds = array_column($articles, 'id');
if ($featured) $allIds[] = $featured['id'];
foreach ($trending as $t) $allIds[] = $t['id'];
$linksMap = getLinksSummaryByArticleIds($allIds);
?>

<main class="container main-content">

    <?php if ($featured): ?>
    <?php $featLinks = $linksMap[$featured['id']] ?? ['count' => 0, 'sources' => []]; ?>
    <section class="featured-section">
        <article class="featured-article">
            <a href="<?= baseUrl('article.php?slug=' . urlencode($featured['slug'])) ?>">
                <div class="featured-image">
                    <?php if (!empty($featured['image'])): ?>
                        <img src="<?= htmlspecialchars(mediaUrl($featured['image'])) ?>" alt="<?= htmlspecialchars($featured['title']) ?>" loading="eager">
                    <?php else: ?>
                        <div class="featured-placeholder">
                            <span><i class="fa-solid fa-gamepad"></i></span>
                        </div>
                    <?php endif; ?>
                    <div class="featured-overlay">
                        <div class="featured-badges">
                            <span class="cat-badge"><?= htmlspecialchars($featured['category_name']) ?></span>
                            <?php if (!empty($featured['game_title'])): ?>
                                <span class="game-pill" dir="ltr"><i class="fa-solid fa-gamepad"></i> <?= htmlspecialchars($featured['game_title']) ?></span>
                            <?php endif; ?>
                            <?php if ($featured['score'] !== null && $featured['score'] !== ''): ?>
                                <span class="score-pill" dir="ltr"><i class="fa-solid fa-star"></i> <?= number_format((float) $featured['score'], 1) ?>/10</span>
                            <?php endif; ?>
                        </div>
                        <h2><?= htmlspecialchars($featured['title']) ?></h2>
                        <p class="featured-summary"><?= htmlspecialchars($featured['summary'] ?? '') ?></p>
                        <div class="featured-meta">
                            <span><i class="fa-solid fa-pen-nib"></i> <?= htmlspecialchars($featured['author']) ?></span>
                            <span><i class="fa-regular fa-calendar-days"></i> <?= formatDateAr($featured['published_at']) ?></span>
                            <span><i class="fa-regular fa-eye"></i> <?= number_format($featured['views']) ?></span>
                            <?php if ($featLinks['count'] > 0): ?>
                                <span class="meta-sources"><i class="fa-solid fa-link"></i> <?= $featLinks['count'] ?> مصادر</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </a>
        </article>
    </section>
    <?php endif; ?>

    <?php if (!empty($trending)): ?>
    <section class="trending-section">
        <div class="section-header">
            <h2 class="section-title">
                <span class="title-icon"><i class="fa-solid fa-fire"></i></span>
                الأكثر رواجاً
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
                <?php $itemLinks = $linksMap[$item['id']] ?? ['count' => 0, 'sources' => []]; ?>
                <article class="carousel-slide" data-index="<?= $i ?>">
                    <a href="<?= baseUrl('article.php?slug=' . urlencode($item['slug'])) ?>" class="carousel-card">
                        <div class="carousel-image">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?= htmlspecialchars(mediaUrl($item['image'])) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="card-placeholder"><span><i class="fa-solid fa-gamepad"></i></span></div>
                            <?php endif; ?>
                            <span class="carousel-rank"><?= $i + 1 ?></span>
                            <span class="cat-badge"><?= htmlspecialchars($item['category_name']) ?></span>
                            <?php if ($item['score'] !== null && $item['score'] !== ''): ?>
                                <span class="card-score-badge" dir="ltr"><i class="fa-solid fa-star"></i> <?= number_format((float) $item['score'], 1) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="carousel-body">
                            <?php if (!empty($item['game_title'])): ?>
                                <span class="card-game-title" dir="ltr"><?= htmlspecialchars($item['game_title']) ?></span>
                            <?php endif; ?>
                            <h3><?= htmlspecialchars($item['title']) ?></h3>
                            <p><?= truncateText($item['summary'] ?? '', 120) ?></p>
                            <?php if (!empty($itemLinks['sources'])): ?>
                                <div class="card-sources-row">
                                    <?php foreach ($itemLinks['sources'] as $srcName): ?>
                                        <?php $meta = getSourceMeta($srcName); ?>
                                        <span class="source-chip-sm" dir="ltr"><i class="<?= $meta['icon'] ?>"></i> <?= htmlspecialchars($srcName) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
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
        <div class="content-main">
            <section class="section-block">
                <div class="section-header">
                    <h2 class="section-title">
                        <span class="title-icon"><i class="fa-solid fa-bolt"></i></span>
                        آخر أخبار الألعاب
                    </h2>
                    <div class="section-line"></div>
                </div>
                <div class="news-grid">
                    <?php foreach ($articles as $article): ?>
                    <?php $aLinks = $linksMap[$article['id']] ?? ['count' => 0, 'sources' => []]; ?>
                    <article class="news-card">
                        <a href="<?= baseUrl('article.php?slug=' . urlencode($article['slug'])) ?>">
                            <div class="card-image">
                                <?php if (!empty($article['image'])): ?>
                                    <img src="<?= htmlspecialchars(mediaUrl($article['image'])) ?>" alt="<?= htmlspecialchars($article['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="card-placeholder">
                                        <span><i class="fa-solid fa-gamepad"></i></span>
                                    </div>
                                <?php endif; ?>
                                <span class="cat-badge"><?= htmlspecialchars($article['category_name']) ?></span>
                                <?php if ($article['score'] !== null && $article['score'] !== ''): ?>
                                    <span class="card-score-badge" dir="ltr"><i class="fa-solid fa-star"></i> <?= number_format((float) $article['score'], 1) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($article['game_title'])): ?>
                                    <span class="card-game-title" dir="ltr"><?= htmlspecialchars($article['game_title']) ?></span>
                                <?php endif; ?>
                                <h3><?= htmlspecialchars($article['title']) ?></h3>
                                <p><?= truncateText($article['summary'] ?? '', 100) ?></p>
                                <?php if (!empty($aLinks['sources'])): ?>
                                    <div class="card-sources-row">
                                        <?php foreach ($aLinks['sources'] as $srcName): ?>
                                            <?php $meta = getSourceMeta($srcName); ?>
                                            <span class="source-chip-sm" dir="ltr"><i class="<?= $meta['icon'] ?>"></i> <?= htmlspecialchars($srcName) ?></span>
                                        <?php endforeach; ?>
                                        <?php if ($aLinks['count'] > count($aLinks['sources'])): ?>
                                            <span class="source-chip-sm source-chip-more">+<?= $aLinks['count'] - count($aLinks['sources']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <span class="read-more">اقرأ التفاصيل والروابط <i class="fa-solid fa-arrow-left"></i></span>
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

        <aside class="sidebar">
            <!-- Widget 1: Most Read -->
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
                            <a href="<?= baseUrl('article.php?slug=' . urlencode($item['slug'])) ?>"><?= htmlspecialchars($item['title']) ?></a>
                            <small>
                                <?php if (!empty($item['game_title'])): ?>
                                    <bdi dir="ltr"><?= htmlspecialchars($item['game_title']) ?></bdi> •
                                <?php endif; ?>
                                <?= number_format($item['views']) ?> مشاهدة
                            </small>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Widget 2: Releases & Deals Mini Hub (populated dynamically by deals.js) -->
            <div class="sidebar-widget deals-sidebar-widget">
                <div class="widget-title-row">
                    <h3 class="widget-title">
                        <span class="title-icon"><i class="fa-solid fa-tags"></i></span>
                        إصدارات وعروض
                    </h3>
                    <a href="<?= baseUrl('deals.php') ?>" class="widget-more-link">الكل ←</a>
                </div>
                <div id="deals-hub" class="deals-mini"></div>
            </div>

            <!-- Widget 3: Categories -->
            <div class="sidebar-widget">
                <h3 class="widget-title">
                    <span class="title-icon"><i class="fa-solid fa-layer-group"></i></span>
                    الأقسام
                </h3>
                <div class="category-tags">
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= baseUrl('category.php?slug=' . urlencode($cat['slug'])) ?>" class="category-tag"><?= htmlspecialchars($cat['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
