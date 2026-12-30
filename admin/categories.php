<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!$is_admin) {
    header('Location: articles.php');
    exit;
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = clean($_POST['name'] ?? '');
    $slug = slugify(clean($_POST['slug'] ?? ''));
    $description = clean($_POST['description'] ?? '');

    if ($name && $slug) {
        $stmt = $conn->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $name, $slug, $description);
        $msg = $stmt->execute() ? 'success' : 'error';
    }
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $countStmt = $conn->prepare("SELECT COUNT(*) FROM articles WHERE category_id = ?");
    $countStmt->bind_param('i', $id);
    $countStmt->execute();
    $articleCount = $countStmt->get_result()->fetch_row()[0];
    if ($articleCount > 0) {
        $msg = 'has_articles';
    } else {
        $delStmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $delStmt->bind_param('i', $id);
        $delStmt->execute();
        header('Location: categories.php?msg=deleted');
        exit;
    }
}

$categories = $conn->query("
    SELECT c.*, COUNT(a.id) AS article_count
    FROM categories c LEFT JOIN articles a ON c.id = a.category_id
    GROUP BY c.id ORDER BY c.id
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأقسام | <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20">
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <h1><i class="fa-solid fa-layer-group"></i> إدارة الأقسام</h1>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <?php if ($msg === 'success'): ?>
                <div class="alert alert-success">تم إضافة القسم بنجاح</div>
            <?php elseif ($msg === 'error'): ?>
                <div class="alert alert-error">تعذر إضافة القسم (قد يكون الرابط مكرراً)</div>
            <?php elseif ($msg === 'has_articles'): ?>
                <div class="alert alert-error">لا يمكن حذف قسم يحتوي على مقالات</div>
            <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">تم حذف القسم بنجاح</div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-plus"></i> إضافة قسم جديد</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="admin-form compact-form">
                            <div class="form-group">
                                <label>اسم القسم *</label>
                                <input type="text" name="name" required placeholder="مثال: ألعاب الجوال">
                            </div>
                            <div class="form-group">
                                <label>الرابط (Slug) *</label>
                                <input type="text" name="slug" required placeholder="mobile" dir="ltr">
                            </div>
                            <div class="form-group">
                                <label>الوصف</label>
                                <textarea name="description" rows="2" placeholder="وصف قصير للقسم..."></textarea>
                            </div>
                            <button type="submit" name="add_category" class="btn-publish">إضافة القسم</button>
                        </form>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-clipboard-list"></i> الأقسام الحالية</h2>
                    </div>
                    <div class="card-body">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الاسم</th>
                                    <th>Slug</th>
                                    <th>المقالات</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td><?= $cat['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                                        <td dir="ltr"><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                                        <td><?= $cat['article_count'] ?></td>
                                        <td>
                                            <a href="categories.php?delete=<?= $cat['id'] ?>" class="btn-sm btn-delete"
                                                onclick="return confirm('هل أنت متأكد من حذف هذا القسم؟')"><i class="fa-solid fa-trash-can"></i> حذف</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin.js?v=5"></script>
</body>

</html>
