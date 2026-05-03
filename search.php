<?php
// Page configuration
$pageTitle = 'البحث';
$currentPage = 'search';
require_once 'includes/header.php';

// Get and sanitize the search query from the URL
$q = clean($_GET['q'] ?? '');
$results = [];
$totalResults = 0;
$totalPages = 0;

// Pagination setup
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

// Only perform search if a query was provided
if ($q) {
        $countStmt = $conn->prepare("
        SELECT COUNT(*) FROM articles a
        WHERE (a.title LIKE ? OR a.content LIKE ? OR a.summary LIKE ?)
        AND a.status = 'published'
    ");
    $like = "%$q%"; // Wrap query in % wildcards for partial matching
    $countStmt->bind_param('sss', $like, $like, $like);
    $countStmt->execute();
    $totalResults = $countStmt->get_result()->fetch_row()[0];
    $totalPages = ceil($totalResults / $perPage);

        $stmt = $conn->prepare("
        SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM articles a JOIN categories c ON a.category_id = c.id
        WHERE (a.title LIKE ? OR a.content LIKE ? OR a.summary LIKE ?)
        AND a.status = 'published'
        ORDER BY a.published_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param('sssii', $like, $like, $like, $perPage, $offset);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<main class="container">
    <!-- Search page header with search form -->
    <div class="search-page-header">
        <h1 class="page-title"><i class="fa-solid fa-magnifying-glass"></i> البحث في الأخبار</h1>
        <form action="search.php" method="GET" class="search-page-form">
            <!-- Search input (pre-filled with current query, auto-focused) -->
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="اكتب كلمة البحث..." autofocus>
            <button type="submit">بحث</button>
        </form>
    </div>

    <!-- Display search results summary (only if a query was made) -->
    <?php if ($q): ?>
    <div class="search-results-info">
        <p>نتائج البحث عن: <strong>"<?= htmlspecialchars($q) ?>"</strong> — <span class="results-count"><?= $totalResults ?> نتيجة</span></p>
    </div>
    <?php endif; ?>

    <!-- Search results displayed as news cards (same component as homepage) -->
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

    <!-- "No results" message when search returns empty -->
    <?php if ($q && empty($results)): ?>
    <div class="no-results-box">
        <span class="no-results-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
        <h3>لا توجد نتائج</h3>
        <p>لم نجد نتائج مطابقة لبحثك. جرّب كلمات بحث مختلفة.</p>
    </div>
    <?php endif; ?>

    <!-- Pagination links for search results -->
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
