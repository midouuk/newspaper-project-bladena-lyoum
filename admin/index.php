<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!$is_admin) {
    header('Location: articles.php');
    exit;
}

$stats = [
    'articles' => $conn->query("SELECT COUNT(*) FROM articles")->fetch_row()[0],
    'published' => $conn->query("SELECT COUNT(*) FROM articles WHERE status='published'")->fetch_row()[0],
    'links' => $conn->query("SELECT COUNT(*) FROM article_links")->fetch_row()[0],
    'deals' => $conn->query("SELECT COUNT(*) FROM game_deals")->fetch_row()[0],
    'comments' => $conn->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetch_row()[0],
    'views' => $conn->query("SELECT COALESCE(SUM(views),0) FROM articles")->fetch_row()[0],
];

$recentArticles = $conn->query("
    SELECT a.id, a.title, a.game_title, a.status, a.views, a.published_at, c.name AS category_name,
           (SELECT COUNT(*) FROM article_links l WHERE l.article_id = a.id) AS link_count
    FROM articles a JOIN categories c ON a.category_id = c.id
    ORDER BY a.published_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$recentComments = $conn->query("
    SELECT c.*, a.title AS article_title
    FROM comments c JOIN articles a ON c.article_id = a.id
    WHERE c.status = 'pending'
    ORDER BY c.created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$monthlyStats = $conn->query("
    SELECT DATE_FORMAT(published_at, '%Y-%m') AS month_key,
           DATE_FORMAT(published_at, '%m/%Y') AS month_label,
           COUNT(*) AS count
    FROM articles
    WHERE published_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month_key
    ORDER BY month_key ASC
")->fetch_all(MYSQLI_ASSOC);

$chartLabels = array_column($monthlyStats, 'month_label');
$chartData = array_column($monthlyStats, 'count');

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
    <title>لوحة الإدارة | <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>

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
                <h1><span class="greeting-emoji"><?= $icon ?></span> <?= $greeting ?>، <?= htmlspecialchars($_SESSION['admin_name']) ?></h1>
                <span class="header-date"><i class="fa-regular fa-calendar-days"></i> <?= formatDateAr(date('Y-m-d')) ?></span>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <div class="quick-actions">
                <a href="add-article.php" class="quick-action-btn quick-action-add">
                    <i class="fa-solid fa-plus"></i> خبر / مراجعة جديدة
                </a>
                <a href="deals.php" class="quick-action-btn quick-action-view">
                    <i class="fa-solid fa-tags"></i> إدارة العروض والإصدارات
                </a>
                <a href="../" target="_blank" class="quick-action-btn quick-action-view">
                    <i class="fa-solid fa-globe"></i> عرض الموقع
                </a>
            </div>

            <div class="stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon"><i class="fa-solid fa-gamepad"></i></div>
                    <div class="stat-info">
                        <span class="stat-num"><?= $stats['articles'] ?></span>
                        <span class="stat-label">إجمالي المقالات</span>
                    </div>
                </div>
                <div class="stat-card stat-success">
                    <div class="stat-icon"><i class="fa-solid fa-link"></i></div>
                    <div class="stat-info">
                        <span class="stat-num"><?= $stats['links'] ?></span>
                        <span class="stat-label">روابط المصادر</span>
                    </div>
                </div>
                <div class="stat-card stat-warning">
                    <div class="stat-icon"><i class="fa-solid fa-tags"></i></div>
                    <div class="stat-info">
                        <span class="stat-num"><?= $stats['deals'] ?></span>
                        <span class="stat-label">عروض وإصدارات</span>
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
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-regular fa-newspaper"></i> آخر مقالات الألعاب</h2>
                        <a href="articles.php" class="card-link">عرض الكل</a>
                    </div>
                    <div class="card-body">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>العنوان</th>
                                    <th>القسم</th>
                                    <th>المصادر</th>
                                    <th>المشاهدات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentArticles as $art): ?>
                                    <tr>
                                        <td>
                                            <a href="edit-article.php?id=<?= $art['id'] ?>"><?= truncateText($art['title'], 38) ?></a>
                                            <?php if (!empty($art['game_title'])): ?>
                                                <br><small style="color:var(--text-muted);" dir="ltr"><?= htmlspecialchars($art['game_title']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($art['category_name']) ?></td>
                                        <td><span class="view-badge"><?= (int) $art['link_count'] ?> <i class="fa-solid fa-link"></i></span></td>
                                        <td><?= number_format($art['views']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-regular fa-comments"></i> تعليقات بانتظار الموافقة (<?= $stats['comments'] ?>)</h2>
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
                                        <small>على: <?= truncateText($c['article_title'], 30) ?></small>
                                    </div>
                                    <p><?= truncateText($c['comment'], 80) ?></p>
                                    <div class="mini-comment-actions">
                                        <a href="comments.php?action=approve&id=<?= $c['id'] ?>" class="btn-sm btn-approve"><i class="fa-solid fa-circle-check"></i> قبول</a>
                                        <a href="comments.php?action=reject&id=<?= $c['id'] ?>" class="btn-sm btn-reject"><i class="fa-solid fa-circle-xmark"></i> رفض</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid" style="margin-top: 24px;">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-chart-bar"></i> المقالات المنشورة شهرياً</h2>
                    </div>
                    <div class="card-body" style="padding: 20px; position: relative; height: 350px; width: 100%;">
                        <canvas id="articlesChart"></canvas>
                    </div>
                </div>
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-chart-line"></i> المشاهدات الشهرية</h2>
                    </div>
                    <div class="card-body" style="padding: 20px; position: relative; height: 350px; width: 100%;">
                        <canvas id="viewsChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin.js?v=5"></script>
    <script>
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const chartFont = { family: 'IBM Plex Sans Arabic' };
        const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.08)';
        const tickColor = isDark ? '#a7a0c4' : '#5a5570';
        const legendColor = isDark ? '#f0eef9' : '#1f1d2e';

        const ctx1 = document.getElementById('articlesChart');
        if (ctx1) {
            new Chart(ctx1, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chartLabels) ?>,
                    datasets: [{
                        label: 'عدد المقالات',
                        data: <?= json_encode(array_map('intval', $chartData)) ?>,
                        backgroundColor: isDark ? 'rgba(124, 99, 240, 0.55)' : 'rgba(91, 63, 217, 0.65)',
                        borderColor: isDark ? '#9a86ff' : '#2d1b69',
                        borderWidth: 2,
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: legendColor, font: chartFont } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, color: tickColor }, grid: { color: gridColor } },
                        x: { ticks: { color: tickColor }, grid: { display: false } }
                    }
                }
            });
        }

        const ctx2 = document.getElementById('viewsChart');
        if (ctx2) {
            const gradient = ctx2.getContext('2d').createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, isDark ? 'rgba(245, 197, 24, 0.35)' : 'rgba(245, 197, 24, 0.25)');
            gradient.addColorStop(1, 'rgba(245, 197, 24, 0)');

            new Chart(ctx2, {
                type: 'line',
                data: {
                    labels: <?= json_encode($viewsLabels) ?>,
                    datasets: [{
                        label: 'إجمالي المشاهدات',
                        data: <?= json_encode(array_map('intval', $viewsData)) ?>,
                        borderColor: '#f5c518',
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#f5c518',
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.35,
                        fill: true,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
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
