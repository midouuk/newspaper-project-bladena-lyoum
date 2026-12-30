<?php
$pageTitle = 'البحث';
$currentPage = 'search';
require_once 'includes/header.php';

$q = clean($_GET['q'] ?? '');
$results = [];
$totalResults = 0;
$totalPages = 0;

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

if ($q) {
    $like = "%$q%";
    $countStmt = $conn->prepare("
        SELECT COUNT(*) FROM articles a
        WHERE (a.title LIKE ? OR a.content LIKE ? OR a.summary LIKE ? OR a.game_title LIKE ? OR a.platform LIKE ? OR a.source_name LIKE ?)
        AND a.status = 'published'
    ");
    $countStmt->bind_param('ssssss', $like, $like, $like, $like, $like, $like);
    $countStmt->execute();
    $totalResults = $countStmt->get_result()->fetch_row()[0];
    $totalPages = max(1, (int) ceil($totalResults / $perPage));

    $stmt = $conn->prepare("
        SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM articles a JOIN categories c ON a.category_id = c.id
        WHERE (a.title LIKE ? OR a.content LIKE ? OR a.summary LIKE ? OR a.game_title LIKE ? OR a.platform LIKE ? OR a.source_name LIKE ?)
        AND a.status = 'published'
        ORDER BY a.published_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param('ssssssii', $like, $like, $like, $like, $like, $like, $perPage, $offset);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$linksMap = getLinksSummaryByArticleIds(array_column($results, 'id'));
?>

<main class="container">
    <div class="search-page-header">
        <h1 class="page-title"><i class="fa-solid fa-magnifying-glass"></i> البحث في أخبار الألعاب</h1>
        <form action="<?= baseUrl('search.php') ?>" method="GET" class="search-page-form">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="ابحث باسم اللعبة بالإنجليزية أو العربية، المنصة، أو المصدر..." autofocus>
            <button type="submit">بحث</button>
        </form>
    </div>

    <?php if ($q): ?>
    <div class="search-results-info">
        <p>نتائج البحث عن: <strong>"<?= htmlspecialchars($q) ?>"</strong> — <span class="results-count"><?= $totalResults ?> نتيجة</span></p>
    </div>
    <?php endif; ?>

    <div class="news-grid">
        <?php foreach ($results as $article): ?>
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
                    </div>
                </div>
            </a>
        </article>
        <?php endforeach; ?>
    </div>

    <?php if ($q && empty($results)): ?>
    <div class="no-results-box">
        <span class="no-results-icon"><i class="fa-solid fa-gamepad"></i></span>
        <h3>لا توجد نتائج</h3>
        <p>لم نجد ألعاباً أو أخباراً مطابقة لبحثك. جرّب كلمات مثل <bdi dir="ltr">GTA VI</bdi> أو <bdi dir="ltr">Steam</bdi> أو <bdi dir="ltr">Silksong</bdi>.</p>
    </div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="?q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>" class="page-link">« السابق</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?q=<?= urlencode($q) ?>&page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>" class="page-link">التالي »</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
</main>

<?php require_once 'includes/footer.php'; ?>
