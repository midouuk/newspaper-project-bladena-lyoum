<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!$is_admin) {
    header('Location: articles.php');
    exit;
}
$msg = '';

// إضافة تصنيف جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = clean($_POST['name']);
    $slug = clean($_POST['slug']);
    $description = clean($_POST['description']);

    if ($name && $slug) {
        $stmt = $conn->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $name, $slug, $description);
        if ($stmt->execute()) {
            $msg = 'success';
        } else {
            $msg = 'error';
        }
    }
}

// حذف تصنيف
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

// LEFT JOIN with COUNT: gets all categories even those with 0 articles
// GROUP BY is needed because COUNT is an aggregate function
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
    <title>إدارة التصنيفات | لوحة الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <h1><i class="fa-solid fa-tags"></i> إدارة التصنيفات</h1>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i
                        class="fa-solid fa-moon"></i></button>
            </header>

            <?php if ($msg === 'success'): ?>
                <div class="alert alert-success">تم إضافة التصنيف بنجاح</div>
            <?php elseif ($msg === 'has_articles'): ?>
                <div class="alert alert-error">لا يمكن حذف تصنيف يحتوي على مقالات</div>
            <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">تم حذف التصنيف بنجاح</div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <!-- نموذج إضافة تصنيف -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-plus"></i> إضافة تصنيف جديد</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="admin-form compact-form">
                            <div class="form-group">
                                <label>اسم التصنيف *</label>
                                <input type="text" name="name" required placeholder="مثال: أخبار محلية">
                            </div>
                            <div class="form-group">
                                <label>الرابط (Slug) *</label>
                                <input type="text" name="slug" required placeholder="مثال: local" dir="ltr">
                            </div>
                            <div class="form-group">
                                <label>الوصف</label>
                                <textarea name="description" rows="2" placeholder="وصف قصير للتصنيف..."></textarea>
                            </div>
                            <button type="submit" name="add_category" class="btn-publish">إضافة التصنيف</button>
                        </form>
                    </div>
                </div>

                <!-- قائمة التصنيفات -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-clipboard-list"></i> التصنيفات الحالية</h2>
                    </div>
                    <div class="card-body">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الاسم</th>
                                    <th>Slug</th>
                                    <th>عدد المقالات</th>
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
                                                onclick="return confirm('هل أنت متأكد من حذف هذا التصنيف؟')"><i
                                                    class="fa-solid fa-trash-can"></i> حذف</a>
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
    <script src="../assets/js/admin.js"></script>
</body>

</html>