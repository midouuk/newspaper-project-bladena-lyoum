<?php
$pageTitle = 'البحث';
$currentPage = 'search';
require_once 'includes/header.php';

$q = clean($_GET['q'] ?? '');
$results = [];

if ($q) {
    $stmt = $conn->prepare("
        SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM articles a JOIN categories c ON a.category_id = c.id
        WHERE (a.title LIKE ? OR a.content LIKE ? OR a.summary LIKE ?)
        AND a.status = 'published'
        ORDER BY a.published_at DESC LIMIT 20
    ");
    $like = "%$q%";
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<main class="container">
    <div class="search-page-header">
        <h1 class="page-title"><i class="fa-solid fa-magnifying-glass"></i> البحث في الأخبار</h1>
        <form action="search.php" method="GET" class="search-page-form">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="اكتب كلمة البحث..." autofocus>
            <button type="submit">بحث</button>
        </form>
    </div>

    <?php if ($q): ?>
    <div class="search-results-info">
        <p>نتائج البحث عن: <strong>"<?= htmlspecialchars($q) ?>"</strong> — <span class="results-count"><?= count($results) ?> نتيجة</span></p>
    </div>
    <?php endif; ?>

    <div class="news-grid">
        <?php foreach ($results as $article): ?>
        <article class="news-card">
            <a href="article.php?slug=<?= $article['slug'] ?>">
                <div class="card-image">
                    <?php if ($article['image']): ?>
                        <img src="<?= $article['image'] ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <div class="card-placeholder"><span><i class="fa-regular fa-file-lines"></i></span></div>
                    <?php endif; ?>
                    <span class="cat-badge"><?= htmlspecialchars($article['category_name']) ?></span>
                </div>
                <div class="card-body">
                    <h3><?= htmlspecialchars($article['title']) ?></h3>
                    <p><?= truncateText(htmlspecialchars($article['summary'] ?? ''), 100) ?></p>
                    <span class="read-more">اقرأ المزيد <i class="fa-solid fa-arrow-left"></i></span>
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
        <span class="no-results-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
        <h3>لا توجد نتائج</h3>
        <p>لم نجد نتائج مطابقة لبحثك. جرّب كلمات بحث مختلفة.</p>
    </div>
    <?php endif; ?>
</main>

<?php require_once 'includes/footer.php'; ?>
