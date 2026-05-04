<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!$is_admin) {
    header('Location: articles.php');
    exit;
}

// Handle single comment actions via URL parameters (e.g. ?action=approve&id=5)
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int) $_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') { // if the action is approve
        $stmt = $conn->prepare("UPDATE comments SET status='approved' WHERE id=?"); // update the comment status to approved
        $stmt->bind_param('i', $id); // bind the parameter
        $stmt->execute(); // execute the query
    } elseif ($action === 'reject') { // if the action is reject
        $stmt = $conn->prepare("UPDATE comments SET status='rejected' WHERE id=?"); // update the comment status to rejected
        $stmt->bind_param('i', $id); // bind the parameter
        $stmt->execute();
    } elseif ($action === 'delete') { // if the action is delete
        $stmt = $conn->prepare("DELETE FROM comments WHERE id=?"); // delete the comment from the database
        $stmt->bind_param('i', $id); // bind the parameters
        $stmt->execute(); // execute the query
    }
    header('Location: comments.php');
    exit;
}

// Bulk actions: process multiple comments at once using checkboxes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'], $_POST['selected'])) {
    $action = $_POST['bulk_action'];
    $ids = array_map('intval', $_POST['selected']);

    foreach ($ids as $id) {
        if ($action === 'approve') { // if the action is approve
            $stmt = $conn->prepare("UPDATE comments SET status='approved' WHERE id=?"); // update the comment status to approved
            $stmt->bind_param('i', $id); // bind the parameter
            $stmt->execute(); // execute the query
        } elseif ($action === 'reject') { // if the action is reject
            $stmt = $conn->prepare("UPDATE comments SET status='rejected' WHERE id=?"); // update the comment status to rejected
            $stmt->bind_param('i', $id);
            $stmt->execute();
        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM comments WHERE id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
    }
    header('Location: comments.php');
    exit;
}
// Filter comments by approval status
$filter = $_GET['status'] ?? 'pending'; // pending, approved, rejected, all
$validFilters = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($filter, $validFilters)) // if the filter is not in the valid filters
    $filter = 'pending'; // set the filter to pending

$where = $filter === 'all' ? '1=1' : "c.status = '$filter'"; // if the filter is all, set the where to 1=1, otherwise set the where to the filter

$comments = $conn->query("
    SELECT c.*, a.title AS article_title, a.slug AS article_slug
    FROM comments c JOIN articles a ON c.article_id = a.id
    WHERE $where
    ORDER BY c.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

$pendingCount = $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة التعليقات | لوحة الإدارة</title>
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
                <h1><i class="fa-regular fa-comments"></i> إدارة التعليقات</h1>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i
                        class="fa-solid fa-moon"></i></button>
            </header>

            <!-- فلترة -->
            <div class="filter-bar">
                <a href="?status=pending" class="filter-btn <?= $filter === 'pending' ? 'active' : '' ?>"><i
                        class="fa-regular fa-clock"></i> معلقة (<?= $pendingCount ?>)</a>
                <a href="?status=approved" class="filter-btn <?= $filter === 'approved' ? 'active' : '' ?>"><i
                        class="fa-solid fa-circle-check"></i> مقبولة</a>
                <a href="?status=rejected" class="filter-btn <?= $filter === 'rejected' ? 'active' : '' ?>"><i
                        class="fa-solid fa-circle-xmark"></i> مرفوضة</a>
                <a href="?status=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>"><i
                        class="fa-solid fa-clipboard-list"></i> الكل</a>
            </div>

            <!-- شريط الإجراءات الجماعية -->
            <form method="POST" id="bulk-form">
                <div class="bulk-bar" id="bulk-bar" style="display:none;">
                    <label class="bulk-select-all">
                        <input type="checkbox" id="select-all"> تحديد الكل
                    </label>
                    <span class="bulk-count" id="bulk-count">0 محدد</span>
                    <div class="bulk-actions">
                        <button type="submit" name="bulk_action" value="approve" class="btn-sm btn-approve"><i
                                class="fa-solid fa-circle-check"></i> قبول</button>
                        <button type="submit" name="bulk_action" value="reject" class="btn-sm btn-reject"><i
                                class="fa-solid fa-circle-xmark"></i> رفض</button>
                        <button type="submit" name="bulk_action" value="delete" class="btn-sm btn-delete"
                            onclick="return confirm('هل أنت متأكد من حذف التعليقات المحددة؟')"><i
                                class="fa-solid fa-trash-can"></i> حذف</button>
                    </div>
                </div>

                <div class="comments-admin-list">
                    <?php if (empty($comments)): ?>
                        <p class="empty-state">لا توجد تعليقات في هذا القسم</p>
                    <?php endif; ?>

                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-admin-card status-<?= $comment['status'] ?>">
                            <div class="comment-admin-header">
                                <div class="commenter-info-admin" style="display:flex;align-items:center;gap:10px;">
                                    <input type="checkbox" name="selected[]" value="<?= $comment['id'] ?>"
                                        class="bulk-checkbox">
                                    <div class="commenter-avatar-admin"><?= mb_substr($comment['name'], 0, 1) ?></div>
                                    <!-- get the first letter of the name -->
                                    <div>
                                        <strong><?= htmlspecialchars($comment['name']) ?></strong>
                                        <?php if ($comment['email']): ?>
                                            <small><?= htmlspecialchars($comment['email']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="comment-meta-admin">
                                    <span class="status-badge status-<?= $comment['status'] ?>">
                                        <?php
                                        if ($comment['status'] === 'pending')
                                            echo '<i class="fa-regular fa-clock"></i> معلق';
                                        elseif ($comment['status'] === 'approved')
                                            echo '<i class="fa-solid fa-circle-check"></i> مقبول';
                                        else
                                            echo '<i class="fa-solid fa-circle-xmark"></i> مرفوض';
                                        ?>
                                    </span>
                                    <small><?= timeAgo($comment['created_at']) ?></small>
                                    <!-- get the time ago of the comment -->
                                </div>
                            </div>

                            <div class="comment-admin-article">
                                على مقال: <a href="../article.php?slug=<?= $comment['article_slug'] ?>"
                                    target="_blank"><?= htmlspecialchars($comment['article_title']) ?></a>
                            </div>

                            <p class="comment-admin-body"><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                            <!-- nl2br() converts newlines to <br> tags which allows the comment to be displayed in a new line -->

                            <?php if ($comment['rating']): ?>
                                <div class="comment-rating">التقييم:
                                    <?= str_repeat('<i class="fa-solid fa-star" style="color:#f5a623;"></i>', $comment['rating']) ?>
                                    <!-- str_repeat() repeats the star icon for the number of ratings -->
                                </div>
                            <?php endif; ?>

                            <div class="comment-admin-actions">
                                <?php if ($comment['status'] !== 'approved'): ?>
                                    <a href="?action=approve&id=<?= $comment['id'] ?>" class="btn-sm btn-approve"><i
                                            class="fa-solid fa-circle-check"></i> قبول</a>
                                <?php endif; ?>
                                <?php if ($comment['status'] !== 'rejected'): ?>
                                    <a href="?action=reject&id=<?= $comment['id'] ?>" class="btn-sm btn-reject"><i
                                            class="fa-solid fa-circle-xmark"></i> رفض</a>
                                <?php endif; ?>
                                <a href="?action=delete&id=<?= $comment['id'] ?>" class="btn-sm btn-delete"
                                    onclick="return confirm('هل أنت متأكد من حذف هذا التعليق؟')"><i
                                        class="fa-solid fa-trash-can"></i> حذف</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </form>
        </main>
    </div>
    <script src="../assets/js/admin.js"></script>
</body>

</html>