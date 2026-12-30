<?php
require_once 'auth-check.php';
if (!$is_admin) {
    header('Location: articles.php');
    exit;
}
require_once '../includes/db.php';
require_once '../includes/functions.php';

$msg = '';

if (isset($_GET['action'], $_GET['id'])) {
    $id = (int) $_GET['id'];
    $action = $_GET['action'];

    if ($id !== (int) $_SESSION['admin_id']) {
        if ($action === 'approve') {
            $stmt = $conn->prepare("UPDATE admins SET status = 'approved' WHERE id = ? AND role = 'writer'");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $msg = 'approved';
        } elseif ($action === 'reject') {
            $stmt = $conn->prepare("UPDATE admins SET status = 'rejected' WHERE id = ? AND role = 'writer'");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $msg = 'rejected';
        } elseif ($action === 'delete') {
            $adminId = (int) $_SESSION['admin_id'];
            $reStmt = $conn->prepare("UPDATE articles SET admin_id = ? WHERE admin_id = ?");
            $reStmt->bind_param('ii', $adminId, $id);
            $reStmt->execute();
            $delStmt = $conn->prepare("DELETE FROM admins WHERE id = ? AND role = 'writer'");
            $delStmt->bind_param('i', $id);
            $delStmt->execute();
            $msg = 'deleted';
        }
    }
    header("Location: writers.php?msg=$msg");
    exit;
}

$writers = $conn->query("
    SELECT a.*,
           (SELECT COUNT(*) FROM articles art WHERE art.admin_id = a.id) AS article_count,
           (SELECT COALESCE(SUM(views), 0) FROM articles art WHERE art.admin_id = a.id) AS total_views
    FROM admins a
    WHERE a.role = 'writer'
    ORDER BY a.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المحررين | <?= SITE_NAME ?></title>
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
                <h1><i class="fa-solid fa-users"></i> إدارة المحررين</h1>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <?php if (isset($_GET['msg']) && $_GET['msg'] !== ''): ?>
                <div class="alert alert-success">
                    <?php
                    if ($_GET['msg'] === 'approved') echo 'تمت الموافقة على طلب المحرر بنجاح.';
                    if ($_GET['msg'] === 'rejected') echo 'تم رفض طلب المحرر.';
                    if ($_GET['msg'] === 'deleted') echo 'تم حذف حساب المحرر.';
                    ?>
                </div>
            <?php endif; ?>

            <div class="admin-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>الاسم الكامل</th>
                                <th>اسم المستخدم</th>
                                <th>البريد الإلكتروني</th>
                                <th>تاريخ الانضمام</th>
                                <th>المقالات</th>
                                <th>المشاهدات</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($writers)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 20px;">لا يوجد محررون حالياً</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($writers as $writer): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($writer['full_name'] ?: '—') ?></strong></td>
                                        <td><span dir="ltr"><?= htmlspecialchars($writer['username']) ?></span></td>
                                        <td><?= htmlspecialchars($writer['email'] ?? '—') ?></td>
                                        <td><span class="date-badge" dir="ltr"><?= date('Y-m-d', strtotime($writer['created_at'])) ?></span></td>
                                        <td><span class="view-badge"><?= (int) $writer['article_count'] ?> مقال</span></td>
                                        <td><span class="view-badge"><?= number_format((int) $writer['total_views']) ?> <i class="fa-regular fa-eye"></i></span></td>
                                        <td>
                                            <?php if ($writer['status'] === 'pending'): ?>
                                                <span class="status-badge status-draft">قيد المراجعة</span>
                                            <?php elseif ($writer['status'] === 'approved'): ?>
                                                <span class="status-badge status-published">معتمد</span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background:var(--red);color:white;">مرفوض</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($writer['status'] === 'pending'): ?>
                                                    <a href="?action=approve&id=<?= $writer['id'] ?>" class="icon-action btn-edit" title="موافقة"><i class="fa-solid fa-check"></i></a>
                                                    <a href="?action=reject&id=<?= $writer['id'] ?>" class="icon-action btn-reject" title="رفض"><i class="fa-solid fa-xmark"></i></a>
                                                <?php else: ?>
                                                    <?php if ($writer['status'] === 'rejected'): ?>
                                                        <a href="?action=approve&id=<?= $writer['id'] ?>" class="icon-action btn-edit" title="موافقة"><i class="fa-solid fa-check"></i></a>
                                                    <?php endif; ?>
                                                    <a href="?action=delete&id=<?= $writer['id'] ?>" class="icon-action btn-delete" title="حذف الحساب"><i class="fa-regular fa-trash-can"></i></a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin.js?v=5"></script>
</body>

</html>
