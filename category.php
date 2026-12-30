<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$slug = clean($_GET['slug'] ?? '');

$stmt = $conn->prepare("SELECT * FROM categories WHERE slug = ?");
$stmt->bind_param('s', $slug);
$stmt->execute();
$category = $stmt->get_result()->fetch_assoc();

if (!$category) {
    header('Location: ' . baseUrl());
    exit;
}

$pageTitle = $category['name'];
$pageDescription = $category['description'] ?: $category['name'] . ' — ' . SITE_NAME;
$currentSlug = $slug;
$currentPage = 'category';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

$countStmt = $conn->prepare("SELECT COUNT(*) FROM articles WHERE category_id = ? AND status = 'published'");
$countStmt->bind_param('i', $category['id']);
$countStmt->execute();
$totalArticles = $countStmt->get_result()->fetch_row()[0];
$totalPages = max(1, (int) ceil($totalArticles / $perPage));

$artStmt = $conn->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.category_id = ? AND a.status = 'published'
    ORDER BY a.published_at DESC
    LIMIT ? OFFSET ?
");
$artStmt->bind_param('iii', $category['id'], $perPage, $offset);
$artStmt->execute();
$articles = $artStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$linksMap = getLinksSummaryByArticleIds(array_column($articles, 'id'));

require_once 'includes/header.php';
?>

<main class="container">
    <nav class="breadcrumb">
        <a href="<?= baseUrl() ?>">الرئيسية</a>
        <span class="breadcrumb-sep">›</span>
        <span class="breadcrumb-current"><?= htmlspecialchars($category['name']) ?></span>
    </nav>

    <div class="category-header-block">
        <h1 class="page-title"><?= htmlspecialchars($category['name']) ?></h1>
        <?php if (!empty($category['description'])): ?>
            <p class="category-desc"><?= htmlspecialchars($category['description']) ?></p>
        <?php endif; ?>
        <span class="article-count"><?= $totalArticles ?> مقال</span>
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
                        <div class="card-placeholder"><span><i class="fa-solid fa-gamepad"></i></span></div>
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

    <?php if (empty($articles)): ?>
        <div class="no-results-box">
            <span class="no-results-icon"><i class="fa-regular fa-folder-open"></i></span>
            <p>لا توجد مقالات في هذا القسم حالياً</p>
        </div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="?slug=<?= urlencode($slug) ?>&page=<?= $page - 1 ?>" class="page-link">« السابق</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?slug=<?= urlencode($slug) ?>&page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?slug=<?= urlencode($slug) ?>&page=<?= $page + 1 ?>" class="page-link">التالي »</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
</main>

<?php require_once 'includes/footer.php'; ?>
