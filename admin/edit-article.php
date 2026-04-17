<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$pendingComments = $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetch_row()[0];

// جلب المقال
$stmt = $conn->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$article = $stmt->get_result()->fetch_assoc();

if (!$article) {
    header('Location: articles.php');
    exit;
}

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = clean($_POST['title']);
    $content     = $conn->real_escape_string(strip_tags(trim($_POST['content'])));
    $summary     = clean($_POST['summary']);
    $category_id = (int)$_POST['category_id'];
    $author      = clean($_POST['author'] ?: 'المحرر');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_breaking = isset($_POST['is_breaking']) ? 1 : 0;
    $status      = in_array($_POST['status'], ['published', 'draft']) ? $_POST['status'] : 'draft';

    $image = $article['image'];
    if (!empty($_FILES['image']['name'])) {
        $newImage = uploadImage($_FILES['image']);
        if ($newImage) {
            $image = $newImage;
        } else {
            $msg = 'خطأ في رفع الصورة';
            $msgType = 'error';
        }
    }

    if ($msgType !== 'error' && $title && $content) {
        $stmt = $conn->prepare("
            UPDATE articles SET
                category_id = ?, title = ?, content = ?, summary = ?,
                image = ?, author = ?, is_featured = ?, is_breaking = ?, status = ?
            WHERE id = ?
        ");
        $stmt->bind_param('isssssiisi', $category_id, $title, $content, $summary, $image, $author, $is_featured, $is_breaking, $status, $id);
        
        if ($stmt->execute()) {
            $msg = 'تم تحديث المقال بنجاح!';
            $msgType = 'success';
            // إعادة جلب المقال بعد التحديث
            $stmtR = $conn->prepare("SELECT * FROM articles WHERE id = ?");
            $stmtR->bind_param('i', $id);
            $stmtR->execute();
            $article = $stmtR->get_result()->fetch_assoc();
        } else {
            $msg = 'حدث خطأ أثناء التحديث';
            $msgType = 'error';
        }
    }
}

$categories = getCategories();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المقال | لوحة الإدارة</title>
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
                <h1><i class="fa-solid fa-pen-to-square"></i> تعديل المقال</h1>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <?php if ($msg): ?>
                <div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="admin-form">
                <div class="form-grid">
                    <div class="form-main">
                        <div class="form-group">
                            <label for="title">عنوان المقال <span class="required">*</span></label>
                            <input type="text" name="title" id="title" value="<?= htmlspecialchars($article['title']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="summary">الملخص</label>
                            <textarea name="summary" id="summary" rows="3"><?= htmlspecialchars($article['summary']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="content">المحتوى الكامل <span class="required">*</span></label>
                            <textarea name="content" id="content" rows="15" required><?= htmlspecialchars($article['content']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-sidebar">
                        <div class="form-card">
                            <h3>إعدادات النشر</h3>
                            <div class="form-group">
                                <label for="category_id">التصنيف</label>
                                <select name="category_id" id="category_id" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $article['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="author">اسم المحرر</label>
                                <input type="text" name="author" id="author" value="<?= htmlspecialchars($article['author']) ?>">
                            </div>
                            <div class="form-group">
                                <label for="status">الحالة</label>
                                <select name="status" id="status">
                                    <option value="published" <?= $article['status'] === 'published' ? 'selected' : '' ?>>منشور</option>
                                    <option value="draft" <?= $article['status'] === 'draft' ? 'selected' : '' ?>>مسودة</option>
                                </select>
                            </div>
                            <div class="form-checks">
                                <label class="check-label">
                                    <input type="checkbox" name="is_featured" <?= $article['is_featured'] ? 'checked' : '' ?>>
                                    <span><i class="fa-solid fa-star" style="color:#f5a623;"></i> مقال مميز</span>
                                </label>
                                <label class="check-label">
                                    <input type="checkbox" name="is_breaking" <?= $article['is_breaking'] ? 'checked' : '' ?>>
                                    <span><i class="fa-solid fa-circle" style="color:#e74c3c;font-size:10px;"></i> خبر عاجل</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-card">
                            <h3>صورة المقال</h3>
                            <?php if ($article['image']): ?>
                                <div class="current-image">
                                    <img src="../<?= $article['image'] ?>" alt="صورة المقال">
                                    <small>الصورة الحالية</small>
                                </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <input type="file" name="image" accept="image/*">
                                <small>اختر صورة جديدة لاستبدال الحالية</small>
                            </div>
                        </div>

                        <button type="submit" class="btn-publish"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                        <a href="articles.php" class="btn-cancel"><i class="fa-solid fa-arrow-rotate-left"></i> العودة</a>
                    </div>
                </div>
            </form>
        </main>
    </div>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
