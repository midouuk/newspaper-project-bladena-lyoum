<?php
// Determine the current page filename for active link highlighting
$current_page = basename($_SERVER['PHP_SELF']);

// Query the count of pending comments (for the notification badge)
$pending_query = $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'");
$pending_count = $pending_query ? $pending_query->fetch_row()[0] : 0;

// Query the count of pending writer registrations (for the notification badge)
$pending_writers_query = $conn->query("SELECT COUNT(*) FROM admins WHERE role='writer' AND status='pending'");
$pending_writers_count = $pending_writers_query ? $pending_writers_query->fetch_row()[0] : 0;

// Check if the logged-in user is an admin (vs. a writer)
$is_admin = isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin';
?>

<!-- Shared admin sidebar; admin.js toggles the .open class for the mobile drawer. -->
<aside class="admin-sidebar" id="admin-sidebar">
    <!-- Branding stays inside the drawer so the mobile admin menu has context when opened. -->
    <div class="sidebar-header">
        <div class="sidebar-logo"><i class="fa-regular fa-newspaper"></i></div>
        <span class="sidebar-title">بلادنا اليوم</span>
    </div>

    <!-- Active states depend on $current_page, so keep href filenames aligned with the checks below. -->
    <nav class="sidebar-nav">

        <!-- Dashboard link (admin only) -->
        <?php if ($is_admin): ?>
            <a href="index.php" class="nav-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-chart-column"></i></span> لوحة التحكم
            </a>
        <?php endif; ?>

        <!-- New Article link (both admins and writers) -->
        <a href="add-article.php" class="nav-item <?= $current_page == 'add-article.php' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-plus"></i></span> مقال جديد
        </a>

        <!-- Articles management link (both admins and writers) -->
        <a href="articles.php" class="nav-item <?= $current_page == 'articles.php' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-regular fa-newspaper"></i></span> المقالات
        </a>

        <!-- Admin-only navigation links -->
        <?php if ($is_admin): ?>
            <!-- Categories management -->
            <a href="categories.php" class="nav-item <?= $current_page == 'categories.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-solid fa-tags"></i></span> التصنيفات
            </a>

            <!-- Comments moderation (with pending count badge) -->
            <a href="comments.php" class="nav-item <?= $current_page == 'comments.php' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fa-regular fa-comments"></i></span> التعليقات
                <?php if ($pending_count > 0): ?>
                    <span class="nav-badge"><?= $pending_count ?></span>
                <?php endif; ?>
            </a>

            <!-- Writers management (with pending registration count badge) -->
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

        <!-- Utility links are shared by admins and writers after the role-specific tools. -->
        <a href="../" class="nav-item" target="_blank">
            <span class="nav-icon"><i class="fa-solid fa-globe"></i></span> عرض الموقع
        </a>

        <!-- Logout link (destroys session and redirects to login) -->
        <a href="../logout.php" class="nav-item nav-logout">
            <span class="nav-icon"><i class="fa-solid fa-right-from-bracket"></i></span> تسجيل خروج
        </a>
    </nav>
</aside>
