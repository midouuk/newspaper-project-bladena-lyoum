<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!$is_admin) {
    header('Location: articles.php');
    exit;
}

// Dashboard statistics — each query uses COUNT(*) or SUM() aggregate functions
$stats = [
    'articles' => $conn->query("SELECT COUNT(*) FROM articles")->fetch_row()[0],
    'published' => $conn->query("SELECT COUNT(*) FROM articles WHERE status='published'")->fetch_row()[0],
    'drafts' => $conn->query("SELECT COUNT(*) FROM articles WHERE status='draft'")->fetch_row()[0],
    'comments' => $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetch_row()[0],
    // COALESCE returns 0 instead of NULL when no rows exist, preventing display errors
    'views' => $conn->query("SELECT COALESCE(SUM(views),0) FROM articles")->fetch_row()[0],
    'categories' => $conn->query("SELECT COUNT(*) FROM categories")->fetch_row()[0],
];

// آخر 5 مقالات
$recentArticles = $conn->query("
    SELECT a.id, a.title, a.status, a.views, a.published_at, c.name AS category_name
    FROM articles a JOIN categories c ON a.category_id = c.id
    ORDER BY a.published_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// آخر 5 تعليقات معلقة
$recentComments = $conn->query("
    SELECT c.*, a.title AS article_title
    FROM comments c JOIN articles a ON c.article_id = a.id
    WHERE c.status = 'pending'
    ORDER BY c.created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Monthly publishing stats for Chart.js — DATE_FORMAT groups articles by year-month
$monthlyStats = $conn->query("
    SELECT DATE_FORMAT(published_at, '%Y-%m') AS month_key,
           DATE_FORMAT(published_at, '%m/%Y') AS month_label,
           COUNT(*) AS count
    FROM articles
    WHERE published_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month_key
    ORDER BY month_key ASC
")->fetch_all(MYSQLI_ASSOC);

// array_column extracts a single column from a 2D array into a flat array
$chartLabels = array_column($monthlyStats, 'month_label');
$chartData = array_column($monthlyStats, 'count');

// إحصائيات المشاهدات الشهرية
$monthlyViews = $conn->query("
    SELECT DATE_FORMAT(published_at, '%Y-%m') AS month_key,
           DATE_FORMAT(published_at, '%m/%Y') AS month_label,
           SUM(views) AS total_views
    FROM articles
    WHERE published_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month_key
    ORDER BY month_key ASC
")->fetch_all(MYSQLI_ASSOC);

$viewsLabels = array_column($monthlyViews, 'month_label');
$viewsData = array_column($monthlyViews, 'total_views');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الإدارة | بلادنا اليوم</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <!-- Apply dark theme immediately before page renders to prevent white flash (FOUC) -->
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body>
    <div class="admin-layout">
        <!-- الشريط الجانبي -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- المحتوى الرئيسي -->
        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <?php
                $hour = (int) date('H');
                if ($hour < 12) {
                    $greeting = 'صباح الخير';
                    $icon = '<i class="fa-solid fa-sun"></i>';
                } elseif ($hour < 18) {
                    $greeting = 'مساء الخير';
                    $icon = '<i class="fa-solid fa-cloud-sun"></i>';
                } else {
                    $greeting = 'مساء النور';
                    $icon = '<i class="fa-solid fa-moon"></i>';
                }
                ?>
                <h1><span class="greeting-emoji"><?= $icon ?></span> <?= $greeting ?>،
                    <?= htmlspecialchars($_SESSION['admin_name']) ?>
                </h1>
                <span class="header-date"><i class="fa-regular fa-calendar-days"></i>
                    <?= formatDateAr(date('Y-m-d')) ?></span>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i
                        class="fa-solid fa-moon"></i></button>

            </header>

            <!-- إجراءات سريعة -->
            <div class="quick-actions">
                <a href="add-article.php" class="quick-action-btn quick-action-add">
                    <i class="fa-solid fa-plus"></i> إنشاء مقال جديد
                </a>
                <a href="../" target="_blank" class="quick-action-btn quick-action-view">
                    <i class="fa-solid fa-globe"></i> عرض الموقع
                </a>
            </div>

            <!-- بطاقات الإحصائيات -->
            <div class="stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon"><i class="fa-regular fa-newspaper"></i></div>
                    <div class="stat-info">
                        <span class="stat-num"><?= $stats['articles'] ?></span>
                        <span class="stat-label">إجمالي المقالات</span>
                    </div>
                </div>
                <div class="stat-card stat-success">
                    <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                    <div class="stat-info">
                        <span class="stat-num"><?= $stats['published'] ?></span>
                        <span class="stat-label">منشورة</span>
                    </div>
                </div>
                <div class="stat-card stat-warning">
                    <div class="stat-icon"><i class="fa-regular fa-comments"></i></div>
                    <div class="stat-info">
                        <span class="stat-num"><?= $stats['comments'] ?></span>
                        <span class="stat-label">تعليقات معلقة</span>
                    </div>
                </div>
                <div class="stat-card stat-info">
                    <div class="stat-icon"><i class="fa-regular fa-eye"></i></div>
                    <div class="stat-info">
                        <span class="stat-num"><?= number_format($stats['views']) ?></span>
                        <span class="stat-label">إجمالي المشاهدات</span>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- آخر المقالات -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-regular fa-newspaper"></i> آخر المقالات</h2>
                        <a href="articles.php" class="card-link">عرض الكل</a>
                    </div>
                    <div class="card-body">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>العنوان</th>
                                    <th>التصنيف</th>
                                    <th>الحالة</th>
                                    <th>المشاهدات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentArticles as $art): ?>
                                    <tr>
                                        <td><a
                                                href="edit-article.php?id=<?= $art['id'] ?>"><?= truncateText(htmlspecialchars($art['title']), 40) ?></a>
                                        </td>
                                        <td><?= htmlspecialchars($art['category_name']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= $art['status'] ?>">
                                                <?= $art['status'] === 'published' ? 'منشور' : 'مسودة' ?>
                                            </span>
                                        </td>
                                        <td><?= number_format($art['views']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- آخر التعليقات المعلقة -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-regular fa-comments"></i> تعليقات بانتظار الموافقة</h2>
                        <a href="comments.php" class="card-link">عرض الكل</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentComments)): ?>
                            <p class="empty-state">لا توجد تعليقات معلقة</p>
                        <?php else: ?>
                            <?php foreach ($recentComments as $c): ?>
                                <div class="mini-comment">
                                    <div class="mini-comment-header">
                                        <strong><?= htmlspecialchars($c['name']) ?></strong>
                                        <small>على: <?= truncateText(htmlspecialchars($c['article_title']), 30) ?></small>
                                    </div>
                                    <p><?= truncateText(htmlspecialchars($c['comment']), 80) ?></p>
                                    <div class="mini-comment-actions">
                                        <a href="comments.php?action=approve&id=<?= $c['id'] ?>" class="btn-sm btn-approve"><i
                                                class="fa-solid fa-circle-check"></i> قبول</a>
                                        <a href="comments.php?action=reject&id=<?= $c['id'] ?>" class="btn-sm btn-reject"><i
                                                class="fa-solid fa-circle-xmark"></i> رفض</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- الرسوم البيانية -->
            <div class="dashboard-grid" style="margin-top: 24px;">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-chart-bar"></i> المقالات المنشورة شهرياً</h2>
                    </div>
                    <div class="card-body" style="padding: 20px;">
                        <canvas id="articlesChart" height="200"></canvas>
                    </div>
                </div>
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-chart-line"></i> المشاهدات الشهرية</h2>
                    </div>
                    <div class="card-body" style="padding: 20px;">
                        <canvas id="viewsChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin.js"></script>
    <script>
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const chartFont = { family: 'IBM Plex Sans Arabic' };
        const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.08)';
        const tickColor = isDark ? '#94a3b8' : '#666';
        const legendColor = isDark ? '#e2e8f0' : '#333';

        // ── مخطط المقالات المنشورة ──
        const ctx1 = document.getElementById('articlesChart');
        if (ctx1) {
            new Chart(ctx1, {
                type: 'bar',
                data: {
                    // json_encode converts PHP arrays to JavaScript arrays inline
                    labels: <?= json_encode($chartLabels) ?>,
                    datasets: [{
                        label: 'عدد المقالات',
                        data: <?= json_encode(array_map('intval', $chartData)) ?>,
                        backgroundColor: isDark ? 'rgba(74, 140, 199, 0.5)' : 'rgba(26, 58, 92, 0.6)',
                        borderColor: isDark ? '#4a8cc7' : '#1a3a5c',
                        borderWidth: 2,
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { labels: { color: legendColor, font: chartFont } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, color: tickColor }, grid: { color: gridColor } },
                        x: { ticks: { color: tickColor }, grid: { display: false } }
                    }
                }
            });
        }

        // ── مخطط المشاهدات الشهرية ──
        const ctx2 = document.getElementById('viewsChart');
        if (ctx2) {
            // createLinearGradient creates a vertical fade effect for the area chart fill
            const gradient = ctx2.getContext('2d').createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, isDark ? 'rgba(212, 160, 23, 0.35)' : 'rgba(212, 160, 23, 0.25)');
            gradient.addColorStop(1, 'rgba(212, 160, 23, 0)');

            new Chart(ctx2, {
                type: 'line',
                data: {
                    labels: <?= json_encode($viewsLabels) ?>,
                    datasets: [{
                        label: 'إجمالي المشاهدات',
                        data: <?= json_encode(array_map('intval', $viewsData)) ?>,
                        borderColor: '#d4a017',
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#d4a017',
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.35,
                        fill: true,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { labels: { color: legendColor, font: chartFont } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { color: tickColor }, grid: { color: gridColor } },
                        x: { ticks: { color: tickColor }, grid: { display: false } }
                    }
                }
            });
        }
    </script>
</body>

</html>