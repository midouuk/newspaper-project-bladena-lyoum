<?php
// admin/includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);

// Query pending comments for the badge
$pending_query = $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'");
$pending_count = $pending_query ? $pending_query->fetch_row()[0] : 0;

// Query pending writers for the badge
$pending_writers_query = $conn->query("SELECT COUNT(*) FROM admins WHERE role='writer' AND status='pending'");
$pending_writers_count = $pending_writers_query ? $pending_writers_query->fetch_row()[0] : 0;

// Role check
$is_admin = isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin';
?>
<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo"><i class="fa-regular fa-newspaper"></i></div>
        <span class="sidebar-title">الجزائر اليوم</span>
    </div>
    <nav class="sidebar-nav">

        <?php if ($is_admin): ?>
            <a href="index.php" class="nav-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-chart-column"></i></span> لوحة التحكم
            </a>
        <?php endif; ?>

        <a href="add-article.php" class="nav-item <?= $current_page == 'add-article.php' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-plus"></i></span> مقال جديد
        </a>

        <a href="articles.php" class="nav-item <?= $current_page == 'articles.php' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-regular fa-newspaper"></i></span> المقالات
        </a>

        <?php if ($is_admin): ?>
            <a href="categories.php" class="nav-item <?= $current_page == 'categories.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-tags"></i></span> التصنيفات
            </a>

            <a href="comments.php" class="nav-item <?= $current_page == 'comments.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-regular fa-comments"></i></span> التعليقات
                <?php if ($pending_count > 0): ?>
                    <span class="nav-badge"><?= $pending_count ?></span>
                <?php endif; ?>
            </a>

            <a href="writers.php" class="nav-item <?= $current_page == 'writers.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-users"></i></span> الكتاب
                <?php if ($pending_writers_count > 0): ?>
                    <span class="nav-badge">
                        <?= $pending_writers_count ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <div class="nav-divider"></div>
        <a href="../" class="nav-item" target="_blank">
            <span class="nav-icon"><i class="fa-solid fa-globe"></i></span> عرض الموقع
        </a>
        <a href="../logout.php" class="nav-item nav-logout">
            <span class="nav-icon"><i class="fa-solid fa-right-from-bracket"></i></span> تسجيل خروج
        </a>
    </nav>
</aside>