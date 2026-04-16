<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// معالجة الإجراءات
if (isset($_GET['action'], $_GET['id'])) {
    $id     = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        $conn->query("UPDATE comments SET status='approved' WHERE id=$id");
    } elseif ($action === 'reject') {
        $conn->query("UPDATE comments SET status='rejected' WHERE id=$id");
    } elseif ($action === 'delete') {
        $conn->query("DELETE FROM comments WHERE id=$id");
    }
    header('Location: comments.php');
    exit;
}

// فلترة
$filter = $_GET['status'] ?? 'pending';
$validFilters = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($filter, $validFilters)) $filter = 'pending';

$where = $filter === 'all' ? '1=1' : "c.status = '$filter'";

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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">🗞️</div>
                <span class="sidebar-title">الجزائر اليوم</span>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item"><span class="nav-icon">📊</span> لوحة التحكم</a>
                <a href="add-article.php" class="nav-item"><span class="nav-icon">➕</span> مقال جديد</a>
                <a href="articles.php" class="nav-item"><span class="nav-icon">📰</span> المقالات</a>
                <a href="categories.php" class="nav-item"><span class="nav-icon">🏷️</span> التصنيفات</a>
                <a href="comments.php" class="nav-item active"><span class="nav-icon">💬</span> التعليقات<?php if($pendingCount > 0): ?><span class="nav-badge"><?= $pendingCount ?></span><?php endif; ?></a>
                <div class="nav-divider"></div>
                <a href="../" class="nav-item" target="_blank"><span class="nav-icon">🌐</span> عرض الموقع</a>
                <a href="../logout.php" class="nav-item nav-logout"><span class="nav-icon">🚪</span> تسجيل خروج</a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <h1>💬 إدارة التعليقات</h1>
            </header>

            <!-- فلترة -->
            <div class="filter-bar">
                <a href="?status=pending" class="filter-btn <?= $filter === 'pending' ? 'active' : '' ?>">🕐 معلقة (<?= $pendingCount ?>)</a>
                <a href="?status=approved" class="filter-btn <?= $filter === 'approved' ? 'active' : '' ?>">✅ مقبولة</a>
                <a href="?status=rejected" class="filter-btn <?= $filter === 'rejected' ? 'active' : '' ?>">❌ مرفوضة</a>
                <a href="?status=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">📋 الكل</a>
            </div>

            <div class="comments-admin-list">
                <?php if (empty($comments)): ?>
                    <p class="empty-state">لا توجد تعليقات في هذا القسم ✨</p>
                <?php endif; ?>

                <?php foreach ($comments as $comment): ?>
                <div class="comment-admin-card status-<?= $comment['status'] ?>">
                    <div class="comment-admin-header">
                        <div class="commenter-info-admin">
                            <div class="commenter-avatar-admin"><?= mb_substr($comment['name'], 0, 1) ?></div>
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
                                    if ($comment['status'] === 'pending') echo '🕐 معلق';
                                    elseif ($comment['status'] === 'approved') echo '✅ مقبول';
                                    else echo '❌ مرفوض';
                                ?>
                            </span>
                            <small><?= timeAgo($comment['created_at']) ?></small>
                        </div>
                    </div>
                    
                    <div class="comment-admin-article">
                        على مقال: <a href="../article.php?slug=<?= $comment['article_slug'] ?>" target="_blank"><?= htmlspecialchars($comment['article_title']) ?></a>
                    </div>
                    
                    <p class="comment-admin-body"><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                    
                    <?php if ($comment['rating']): ?>
                        <div class="comment-rating">التقييم: <?= str_repeat('⭐', $comment['rating']) ?></div>
                    <?php endif; ?>

                    <div class="comment-admin-actions">
                        <?php if ($comment['status'] !== 'approved'): ?>
                            <a href="?action=approve&id=<?= $comment['id'] ?>" class="btn-sm btn-approve">✅ قبول</a>
                        <?php endif; ?>
                        <?php if ($comment['status'] !== 'rejected'): ?>
                            <a href="?action=reject&id=<?= $comment['id'] ?>" class="btn-sm btn-reject">❌ رفض</a>
                        <?php endif; ?>
                        <a href="?action=delete&id=<?= $comment['id'] ?>" class="btn-sm btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذا التعليق؟')">🗑️ حذف</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
