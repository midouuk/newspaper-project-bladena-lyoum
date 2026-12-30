<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Delete single article (ownership checked)
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $can_delete = true;
    if (!$is_admin) {
        $chk = $conn->prepare("SELECT admin_id FROM articles WHERE id = ?");
        $chk->bind_param('i', $id);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        if (!$row || (int) $row['admin_id'] !== (int) $_SESSION['admin_id']) {
            $can_delete = false;
        }
    }

    if ($can_delete) {
        $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: articles.php?msg=deleted');
    } else {
        header('Location: articles.php?msg=denied');
    }
    exit;
}

// Bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'], $_POST['selected']) && $_POST['bulk_action'] === 'delete') {
    $ids = array_map('intval', $_POST['selected']);
    foreach ($ids as $id) {
        $can_delete = true;
        if (!$is_admin) {
            $chk = $conn->prepare("SELECT admin_id FROM articles WHERE id = ?");
            $chk->bind_param('i', $id);
            $chk->execute();
            $row = $chk->get_result()->fetch_assoc();
            if (!$row || (int) $row['admin_id'] !== (int) $_SESSION['admin_id']) {
                $can_delete = false;
            }
        }
        if ($can_delete) {
            $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
    }
    header('Location: articles.php?msg=deleted');
    exit;
}

// Filter with allowlist (fixes SQL injection from original code)
$filter = $_GET['status'] ?? 'all';
$validFilters = ['all', 'published', 'draft'];
if (!in_array($filter, $validFilters, true)) $filter = 'all';

$conditions = [];
$params = [];
$types = '';

if ($filter !== 'all') {
    $conditions[] = 'a.status = ?';
    $params[] = $filter;
    $types .= 's';
}
if (!$is_admin) {
    $conditions[] = 'a.admin_id = ?';
    $params[] = (int) $_SESSION['admin_id'];
    $types .= 'i';
}

$where = empty($conditions) ? '1=1' : implode(' AND ', $conditions);
$sql = "
    SELECT a.*, c.name AS category_name,
           (SELECT COUNT(*) FROM article_links l WHERE l.article_id = a.id) AS link_count
    FROM articles a LEFT JOIN categories c ON a.category_id = c.id
    WHERE $where
    ORDER BY a.published_at DESC
";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المقالات | <?= SITE_NAME ?></title>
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
                <h1><i class="fa-regular fa-newspaper"></i> إدارة المقالات والروابط</h1>
                <a href="add-article.php" class="btn-add"><i class="fa-solid fa-plus"></i> مقال جديد</a>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">تم حذف المقال بنجاح</div>
            <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'denied'): ?>
                <div class="alert alert-error">غير مصرح لك بتعديل أو حذف هذا المقال</div>
            <?php endif; ?>

            <div class="filter-bar">
                <a href="?status=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">الكل (<?= count($articles) ?>)</a>
                <a href="?status=published" class="filter-btn <?= $filter === 'published' ? 'active' : '' ?>">منشور</a>
                <a href="?status=draft" class="filter-btn <?= $filter === 'draft' ? 'active' : '' ?>">مسودة</a>
            </div>

            <form method="POST" id="bulk-form">
                <div class="bulk-bar" id="bulk-bar" style="display:none;">
                    <label class="bulk-select-all">
                        <input type="checkbox" id="select-all"> تحديد الكل
                    </label>
                    <span class="bulk-count" id="bulk-count">0 محدد</span>
                    <div class="bulk-actions">
                        <button type="submit" name="bulk_action" value="delete" class="btn-sm btn-delete"><i class="fa-solid fa-trash-can"></i> حذف المحدد</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="width:30px;"><input type="checkbox" id="select-all-th" title="تحديد الكل"></th>
                                <th>#</th>
                                <th class="title-col">العنوان / اللعبة</th>
                                <th>القسم</th>
                                <th>المصادر</th>
                                <th>الحالة</th>
                                <th>المشاهدات</th>
                                <th>التاريخ</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $art): ?>
                                <tr>
                                    <td><input type="checkbox" name="selected[]" value="<?= $art['id'] ?>" class="bulk-checkbox"></td>
                                    <td><?= $art['id'] ?></td>
                                    <td>
                                        <div class="article-title-cell">
                                            <?php if ($art['is_featured']): ?><span class="badge-featured"><i class="fa-solid fa-star" style="color:var(--accent);"></i></span><?php endif; ?>
                                            <?php if ($art['is_breaking']): ?><span class="badge-breaking"><i class="fa-solid fa-bolt" style="color:#d81b60;"></i></span><?php endif; ?>
                                            <div>
                                                <?= truncateText($art['title'], 46) ?>
                                                <?php if (!empty($art['game_title'])): ?>
                                                    <br><small style="color:var(--text-muted);" dir="ltr"><?= htmlspecialchars($art['game_title']) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($art['category_name'] ?? '—') ?></td>
                                    <td><span class="view-badge"><?= (int) $art['link_count'] ?> <i class="fa-solid fa-link"></i></span></td>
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
                                            <a href="articles.php?delete=<?= $art['id'] ?>" class="btn-sm btn-delete" title="حذف"><i class="fa-solid fa-trash-can"></i></a>
                                            <a href="../article.php?slug=<?= urlencode($art['slug']) ?>" class="btn-sm btn-view" target="_blank" title="عرض"><i class="fa-regular fa-eye"></i></a>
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
    <script src="../assets/js/admin.js?v=5"></script>
</body>

</html>
