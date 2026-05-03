<?php
// Get the category slug from the URL
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

// Include database connection and helper functions
require_once 'includes/db.php';
require_once 'includes/functions.php';

$stmt = $conn->prepare("SELECT * FROM categories WHERE slug = ?");
$stmt->bind_param('s', $slug);
$stmt->execute();
$category = $stmt->get_result()->fetch_assoc();

// If the category doesn't exist, redirect to homepage
if (!$category) {
    header("Location: /newspaper/");
    exit;
}

// Set page metadata for header.php
$pageTitle = $category['name'];    // Category name as page title
$currentSlug = $slug;               // Used to highlight active nav link

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

// Count total published articles in this category
$countStmt = $conn->prepare("SELECT COUNT(*) FROM articles WHERE category_id = ? AND status = 'published'");
$countStmt->bind_param('i', $category['id']);
$countStmt->execute();
$totalArticles = $countStmt->get_result()->fetch_row()[0];
$totalPages = ceil($totalArticles / $perPage);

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

// Include the shared header
require_once 'includes/header.php';
?>

<main class="container">
    <!-- Breadcrumb navigation: Home > Category Name -->
    <nav class="breadcrumb">
        <a href="/newspaper/">الرئيسية</a>
        <span class="breadcrumb-sep">›</span>
        <span class="breadcrumb-current"><?= htmlspecialchars($category['name']) ?></span>
    </nav>

    <!-- Category header with name, description, and total article count -->
    <div class="category-header-block">
        <h1 class="page-title"><?= htmlspecialchars($category['name']) ?></h1>
        <?php if ($category['description']): ?>
            <p class="category-desc"><?= htmlspecialchars($category['description']) ?></p>
        <?php endif; ?>
        <span class="article-count"><?= $totalArticles ?> مقال</span>
    </div>

    <!-- Article cards grid (same component as homepage) -->
    <div class="news-grid">
        <?php foreach ($articles as $article): ?>
        <article class="news-card">
            <a href="article.php?slug=<?= $article['slug'] ?>">
                <div class="card-image">
                    <?php if ($article['image']): ?>
                        <img src="<?= $article['image'] ?>" alt="<?= htmlspecialchars($article['title']) ?>" loading="lazy">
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
                        <span><i class="fa-regular fa-eye"></i> <?= number_format($article['views']) ?></span>
                    </div>
                </div>
            </a>
        </article>
        <?php endforeach; ?>
    </div>

    <!-- Empty state: shown when no articles exist in this category -->
    <?php if (empty($articles)): ?>
        <div class="no-results-box">
            <span class="no-results-icon"><i class="fa-regular fa-folder-open"></i></span>
            <p>لا توجد مقالات في هذا التصنيف حالياً</p>
        </div>
    <?php endif; ?>

    <!-- Pagination links (same pattern as homepage) -->
    <?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="?slug=<?= $slug ?>&page=<?= $page - 1 ?>" class="page-link">« السابق</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?slug=<?= $slug ?>&page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?slug=<?= $slug ?>&page=<?= $page + 1 ?>" class="page-link">التالي »</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
</main>

<?php require_once 'includes/footer.php'; ?>
