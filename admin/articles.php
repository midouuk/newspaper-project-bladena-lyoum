<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';


// حذف مقال
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete']; // (int) is used to cast the variable to an integer to prevent sql injection and secure the website from hacking

    // Ownership check
    $can_delete = true;
    if (!$is_admin) {
        $check = $conn->query("SELECT admin_id FROM articles WHERE id = $id")->fetch_assoc(); // fetch_assoc() is used to fetch the result as an associative array
        if (!$check || $check['admin_id'] != $_SESSION['admin_id']) { // if the user is not an admin or the admin id is not the same as the user id cant delete
            $can_delete = false;
        }
    }

    if ($can_delete) {  // if the user is an admin or the admin id is the same as the user id can delete
        $conn->query("DELETE FROM comments WHERE article_id = $id"); // Delete child comments first to avoid FK constraint errors
        $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: articles.php?msg=deleted');
    } else {
        header('Location: articles.php?msg=denied');
    }
    exit;
}

// إجراءات جماعية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'], $_POST['selected'])) { // if the request method is post and the bulk action and selected are set
    if ($_POST['bulk_action'] === 'delete') { // if the bulk action is delete
        // array_map('intval', ...) converts all selected IDs to integers for safe SQL usage
        $ids = array_map('intval', $_POST['selected']);
        foreach ($ids as $id) { // loop through all the selected ids
            $can_delete = true; // set can_delete to true
            if (!$is_admin) {
                $check = $conn->query("SELECT admin_id FROM articles WHERE id = $id")->fetch_assoc();
                if (!$check || $check['admin_id'] != $_SESSION['admin_id'])
                    $can_delete = false;
            }
            if ($can_delete) {
                $conn->query("DELETE FROM comments WHERE article_id = $id");
                $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
            }
        }
    }
    header('Location: articles.php?msg=deleted');
    exit;
}

// Filter articles by status
$filter = $_GET['status'] ?? 'all';
// Ternary builds a dynamic WHERE clause; '1=1' is a trick that matches all rows
$where = $filter === 'all' ? '1=1' : "a.status = '$filter'";

// Role-based filtering
if (!$is_admin) {
    $where .= " AND a.admin_id = " . (int) $_SESSION['admin_id']; // if the user is not an admin add this condition to the where clause to show only his articles
}

$articles = $conn->query("
    SELECT a.*, c.name AS category_name
    FROM articles a LEFT JOIN categories c ON a.category_id = c.id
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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=12">
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <h1><i class="fa-regular fa-newspaper"></i> إدارة المقالات</h1>
                <a href="add-article.php" class="btn-add"><i class="fa-solid fa-plus"></i> مقال جديد</a>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i
                        class="fa-solid fa-moon"></i></button>
            </header>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">تم حذف المقال بنجاح</div>
            <?php endif; ?>

            <!-- فلترة -->
            <div class="filter-bar">
                <a href="?status=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">الكل
                    (<?= count($articles) ?>)</a>
                <a href="?status=published" class="filter-btn <?= $filter === 'published' ? 'active' : '' ?>">منشور</a>
                <a href="?status=draft" class="filter-btn <?= $filter === 'draft' ? 'active' : '' ?>">مسودة</a>
            </div>

            <!-- شريط الإجراءات الجماعية -->
            <form method="POST" id="bulk-form">
                <div class="bulk-bar" id="bulk-bar" style="display:none;">
                    <label class="bulk-select-all">
                        <input type="checkbox" id="select-all"> تحديد الكل
                    </label>
                    <span class="bulk-count" id="bulk-count">0 محدد</span>
                    <div class="bulk-actions">
                        <button type="submit" name="bulk_action" value="delete" class="btn-sm btn-delete"><i
                                class="fa-solid fa-trash-can"></i> حذف المحدد</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="width:30px;"><input type="checkbox" id="select-all-th" title="تحديد الكل">
                                </th>
                                <th>#</th>
                                <th class="title-col">العنوان</th>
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
                                    <td><input type="checkbox" name="selected[]" value="<?= $art['id'] ?>"
                                            class="bulk-checkbox"></td>
                                    <td><?= $art['id'] ?></td>
                                    <td>
                                        <div class="article-title-cell">
                                            <?php if ($art['is_featured']): ?><span class="badge-featured"><i
                                                        class="fa-solid fa-star"
                                                        style="color:#f5a623;"></i></span><?php endif; ?>
                                            <?php if ($art['is_breaking']): ?><span class="badge-breaking"><i
                                                        class="fa-solid fa-circle"
                                                        style="color:#e74c3c;font-size:10px;"></i></span><?php endif; ?>
                                            <?= truncateText(htmlspecialchars($art['title']), 50) ?>
                                            <!-- truncate text if too long, if the article is featured or breaking it will show a badge -->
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
                                    <!-- display views with commas, if the number is too large it will be formatted with commas-->
                                    <td><small><?= formatDateAr($art['published_at']) ?></small></td>
                                    <!-- date of the article-->
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-article.php?id=<?= $art['id'] ?>" class="btn-sm btn-edit"
                                                title="تعديل"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <a href="articles.php?delete=<?= $art['id'] ?>" class="btn-sm btn-delete"
                                                title="حذف"><i class="fa-solid fa-trash-can"></i></a>
                                            <a href="../article.php?slug=<?= $art['slug'] ?>" class="btn-sm btn-view"
                                                target="_blank" title="عرض"><i class="fa-regular fa-eye"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>

            <?php if (empty($articles)): ?>
                <p class="empty-state">لا توجد مقالات</p>
            <?php endif; ?>
        </main>
    </div>
    <script src="../assets/js/admin.js?v=3"></script>
</body>

</html>