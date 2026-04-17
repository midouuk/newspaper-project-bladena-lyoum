<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$pendingComments = $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetch_row()[0];

// حذف مقال
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM articles WHERE id = $id");
    header('Location: articles.php?msg=deleted');
    exit;
}

// فلترة
$filter = $_GET['status'] ?? 'all';
$where = "1=1";
if ($filter === 'published') $where = "a.status = 'published'";
elseif ($filter === 'draft') $where = "a.status = 'draft'";

$articles = $conn->query("
    SELECT a.*, c.name AS category_name
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE $where
    ORDER BY a.published_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المقالات | لوحة الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script>if(localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo"><i class="fa-regular fa-newspaper"></i></div>
                <span class="sidebar-title">الجزائر اليوم</span>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-chart-column"></i></span> لوحة التحكم</a>
                <a href="add-article.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-plus"></i></span> مقال جديد</a>
                <a href="articles.php" class="nav-item active"><span class="nav-icon"><i class="fa-regular fa-newspaper"></i></span> المقالات</a>
                <a href="categories.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-tags"></i></span> التصنيفات</a>
                <a href="comments.php" class="nav-item"><span class="nav-icon"><i class="fa-regular fa-comments"></i></span> التعليقات<?php if($pendingComments > 0): ?><span class="nav-badge"><?= $pendingComments ?></span><?php endif; ?></a>
                <div class="nav-divider"></div>
                <a href="../" class="nav-item" target="_blank"><span class="nav-icon"><i class="fa-solid fa-globe"></i></span> عرض الموقع</a>
                <a href="../logout.php" class="nav-item nav-logout"><span class="nav-icon"><i class="fa-solid fa-right-from-bracket"></i></span> تسجيل خروج</a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <h1><i class="fa-regular fa-newspaper"></i> إدارة المقالات</h1>
                <a href="add-article.php" class="btn-add"><i class="fa-solid fa-plus"></i> مقال جديد</a>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">تم حذف المقال بنجاح</div>
            <?php endif; ?>

            <!-- فلترة -->
            <div class="filter-bar">
                <a href="?status=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">الكل (<?= count($articles) ?>)</a>
                <a href="?status=published" class="filter-btn <?= $filter === 'published' ? 'active' : '' ?>">منشور</a>
                <a href="?status=draft" class="filter-btn <?= $filter === 'draft' ? 'active' : '' ?>">مسودة</a>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>العنوان</th>
                            <th>التصنيف</th>
                            <th>المحرر</th>
                            <th>الحالة</th>
                            <th>المشاهدات</th>
                            <th>التاريخ</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($articles as $art): ?>
                        <tr>
                            <td><?= $art['id'] ?></td>
                            <td>
                                <div class="article-title-cell">
                                    <?php if ($art['is_featured']): ?><span class="badge-featured"><i class="fa-solid fa-star" style="color:#f5a623;"></i></span><?php endif; ?>
                                    <?php if ($art['is_breaking']): ?><span class="badge-breaking"><i class="fa-solid fa-circle" style="color:#e74c3c;font-size:10px;"></i></span><?php endif; ?>
                                    <?= truncateText(htmlspecialchars($art['title']), 50) ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($art['category_name']) ?></td>
                            <td><?= htmlspecialchars($art['author']) ?></td>
                            <td>
                                <span class="status-badge status-<?= $art['status'] ?>">
                                    <?= $art['status'] === 'published' ? 'منشور' : 'مسودة' ?>
                                </span>
                            </td>
                            <td><?= number_format($art['views']) ?></td>
                            <td><small><?= formatDateAr($art['published_at']) ?></small></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit-article.php?id=<?= $art['id'] ?>" class="btn-sm btn-edit" title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <a href="articles.php?delete=<?= $art['id'] ?>" class="btn-sm btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذا المقال؟')" title="حذف"><i class="fa-solid fa-trash-can"></i></a>
                                    <a href="../article.php?slug=<?= $art['slug'] ?>" class="btn-sm btn-view" target="_blank" title="عرض"><i class="fa-regular fa-eye"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($articles)): ?>
                <p class="empty-state">لا توجد مقالات</p>
            <?php endif; ?>
        </main>
    </div>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
