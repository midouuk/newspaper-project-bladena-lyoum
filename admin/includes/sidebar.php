<?php
$current_page = basename($_SERVER['PHP_SELF']);

$pending_query = $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'");
$pending_count = $pending_query ? $pending_query->fetch_row()[0] : 0;

$pending_writers_query = $conn->query("SELECT COUNT(*) FROM admins WHERE role='writer' AND status='pending'");
$pending_writers_count = $pending_writers_query ? $pending_writers_query->fetch_row()[0] : 0;

$is_admin = isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin';
?>

<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo"><i class="fa-solid fa-gamepad"></i></div>
        <span class="sidebar-title" dir="ltr">LPOOZA <span>GAMES</span></span>
    </div>

    <nav class="sidebar-nav">
        <?php if ($is_admin): ?>
            <a href="index.php" class="nav-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-chart-column"></i></span> لوحة التحكم
            </a>
        <?php endif; ?>

        <a href="add-article.php" class="nav-item <?= $current_page == 'add-article.php' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-plus"></i></span> خبر / مراجعة جديدة
        </a>

        <a href="articles.php" class="nav-item <?= $current_page == 'articles.php' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-regular fa-newspaper"></i></span> المقالات والروابط
        </a>

        <?php if ($is_admin): ?>
            <a href="deals.php" class="nav-item <?= $current_page == 'deals.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-tags"></i></span> الإصدارات والعروض
            </a>

            <a href="categories.php" class="nav-item <?= $current_page == 'categories.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-layer-group"></i></span> الأقسام
            </a>

            <a href="comments.php" class="nav-item <?= $current_page == 'comments.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-regular fa-comments"></i></span> التعليقات
                <?php if ($pending_count > 0): ?>
                    <span class="nav-badge"><?= $pending_count ?></span>
                <?php endif; ?>
            </a>

            <a href="writers.php" class="nav-item <?= $current_page == 'writers.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-users"></i></span> المحررون
                <?php if ($pending_writers_count > 0): ?>
                    <span class="nav-badge"><?= $pending_writers_count ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <div class="nav-divider"></div>

        <a href="../" class="nav-item" target="_blank">
            <span class="nav-icon"><i class="fa-solid fa-globe"></i></span> عرض الموقع
        </a>

        <a href="../deals.php" class="nav-item" target="_blank">
            <span class="nav-icon"><i class="fa-solid fa-store"></i></span> صفحة العروض
        </a>

        <a href="../logout.php" class="nav-item nav-logout">
            <span class="nav-icon"><i class="fa-solid fa-right-from-bracket"></i></span> تسجيل خروج
        </a>
    </nav>
</aside>
