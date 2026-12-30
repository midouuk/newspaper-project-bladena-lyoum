<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!$is_admin) {
    header('Location: articles.php');
    exit;
}

$msg = '';
$msgType = 'success';

$validStores = ['steam', 'epic', 'gog', 'playstation', 'xbox', 'nintendo', 'itch'];
$validTypes = ['deal', 'free', 'release'];

// Add deal / release
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_deal'])) {
    $title = clean($_POST['title'] ?? '');
    $platform = clean($_POST['platform'] ?? '');
    $store_slug = in_array($_POST['store_slug'] ?? 'steam', $validStores, true) ? $_POST['store_slug'] : 'steam';
    $item_type = in_array($_POST['item_type'] ?? 'deal', $validTypes, true) ? $_POST['item_type'] : 'deal';
    $discount_pct = max(0, min(100, (int) ($_POST['discount_pct'] ?? 0)));
    if ($item_type === 'free') $discount_pct = 100;
    $price_now = clean($_POST['price_now'] ?? '');
    $price_old = clean($_POST['price_old'] ?? '');
    $release_date = trim($_POST['release_date'] ?? '') ?: null;
    $summary_ar = clean($_POST['summary_ar'] ?? '');
    $url = safeUrl($_POST['url'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;

    if ($title && $platform && $url) {
        $stmt = $conn->prepare("
            INSERT INTO game_deals
                (title, platform, store_slug, item_type, discount_pct, price_now, price_old, release_date, summary_ar, url, is_featured)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            'ssssisssssi',
            $title, $platform, $store_slug, $item_type, $discount_pct,
            $price_now, $price_old, $release_date, $summary_ar, $url, $is_featured
        );
        if ($stmt->execute()) {
            $msg = 'تمت إضافة العنصر بنجاح إلى صفحة الإصدارات والعروض!';
            $msgType = 'success';
        } else {
            $msg = 'حدث خطأ أثناء الحفظ.';
            $msgType = 'error';
        }
    } else {
        $msg = 'يرجى إدخال اسم اللعبة، المنصة، ورابط متجر صحيح (http/https).';
        $msgType = 'error';
    }
}

// Delete deal
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $delStmt = $conn->prepare("DELETE FROM game_deals WHERE id = ?");
    $delStmt->bind_param('i', $id);
    $delStmt->execute();
    header('Location: deals.php?msg=deleted');
    exit;
}

// Toggle featured
if (isset($_GET['toggle_featured'])) {
    $id = (int) $_GET['toggle_featured'];
    $tStmt = $conn->prepare("UPDATE game_deals SET is_featured = IF(is_featured = 1, 0, 1) WHERE id = ?");
    $tStmt->bind_param('i', $id);
    $tStmt->execute();
    header('Location: deals.php');
    exit;
}

$deals = $conn->query("
    SELECT * FROM game_deals
    ORDER BY is_featured DESC, FIELD(item_type, 'free', 'deal', 'release'), id DESC
")->fetch_all(MYSQLI_ASSOC);

$typeLabels = ['free' => 'مجانية', 'deal' => 'تخفيض', 'release' => 'إصدار'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الإصدارات والعروض | <?= SITE_NAME ?></title>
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
                <h1><i class="fa-solid fa-tags"></i> إدارة الإصدارات والعروض</h1>
                <a href="../deals.php" target="_blank" class="btn-add"><i class="fa-solid fa-store"></i> عرض الصفحة</a>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <?php if ($msg): ?>
                <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
            <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">تم حذف العنصر بنجاح</div>
            <?php endif; ?>

            <div class="dashboard-grid deals-admin-grid">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-plus"></i> إضافة عرض أو إصدار</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="admin-form compact-form">
                            <div class="form-group">
                                <label>اسم اللعبة (بالإنجليزية) *</label>
                                <input type="text" name="title" dir="ltr" required placeholder="e.g. Cyberpunk 2077">
                            </div>
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>المتجر *</label>
                                    <select name="store_slug" required>
                                        <option value="steam">Steam</option>
                                        <option value="epic">Epic Games</option>
                                        <option value="gog">GOG</option>
                                        <option value="playstation">PlayStation</option>
                                        <option value="xbox">Xbox</option>
                                        <option value="nintendo">Nintendo eShop</option>
                                        <option value="itch">Itch.io</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>النوع *</label>
                                    <select name="item_type" required>
                                        <option value="deal">تخفيض</option>
                                        <option value="free">مجانية / هدية</option>
                                        <option value="release">إصدار بارز</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>المنصات *</label>
                                <input type="text" name="platform" dir="ltr" required placeholder="PC, PS5, Xbox">
                            </div>
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>السعر الحالي / الحالة</label>
                                    <input type="text" name="price_now" dir="ltr" placeholder="Free / $19.99 / Live">
                                </div>
                                <div class="form-group">
                                    <label>السعر السابق (اختياري)</label>
                                    <input type="text" name="price_old" dir="ltr" placeholder="$59.99">
                                </div>
                            </div>
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>نسبة الخصم (%)</label>
                                    <input type="number" name="discount_pct" min="0" max="100" value="0" dir="ltr">
                                </div>
                                <div class="form-group">
                                    <label>تاريخ الإصدار (اختياري)</label>
                                    <input type="date" name="release_date" dir="ltr">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>رابط المتجر الرسمي *</label>
                                <input type="url" name="url" dir="ltr" required placeholder="https://store.steampowered.com/...">
                            </div>
                            <div class="form-group">
                                <label>وصف مختصر بالعربية</label>
                                <textarea name="summary_ar" rows="2" placeholder="نبذة سريعة عن العرض أو الإصدار..."></textarea>
                            </div>
                            <label class="check-label" style="margin-bottom:14px;">
                                <input type="checkbox" name="is_featured">
                                <span><i class="fa-solid fa-star" style="color:var(--accent);"></i> تمييز في القائمة الجانبية</span>
                            </label>
                            <button type="submit" name="add_deal" class="btn-publish">إضافة إلى الصفحة</button>
                        </form>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-list"></i> القائمة الحالية (<?= count($deals) ?>)</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>اللعبة</th>
                                        <th>المتجر</th>
                                        <th>النوع</th>
                                        <th>الخصم / السعر</th>
                                        <th>إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($deals as $d): ?>
                                        <tr>
                                            <td>
                                                <strong dir="ltr"><?= htmlspecialchars($d['title']) ?></strong>
                                                <?php if ($d['is_featured']): ?><i class="fa-solid fa-star" style="color:var(--accent); font-size:0.75rem; margin-right:4px;" title="مميز"></i><?php endif; ?>
                                                <br><small style="color:var(--text-muted);" dir="ltr"><?= htmlspecialchars($d['platform']) ?></small>
                                            </td>
                                            <td dir="ltr"><code><?= htmlspecialchars($d['store_slug']) ?></code></td>
                                            <td><span class="status-badge status-published"><?= $typeLabels[$d['item_type']] ?? $d['item_type'] ?></span></td>
                                            <td dir="ltr">
                                                <?= $d['discount_pct'] > 0 ? "-{$d['discount_pct']}% " : '' ?>
                                                <small><?= htmlspecialchars($d['price_now'] ?: '') ?></small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="deals.php?toggle_featured=<?= $d['id'] ?>" class="btn-sm btn-edit" title="تمييز / إلغاء"><i class="fa-solid fa-star"></i></a>
                                                    <a href="<?= htmlspecialchars(safeUrl($d['url'])) ?>" target="_blank" rel="noopener noreferrer" class="btn-sm btn-view" title="فتح الرابط"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                                    <a href="deals.php?delete=<?= $d['id'] ?>" class="btn-sm btn-delete" title="حذف"><i class="fa-solid fa-trash-can"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin.js?v=5"></script>
</body>

</html>
