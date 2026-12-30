<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$article = $stmt->get_result()->fetch_assoc();

if (!$article) {
    header('Location: articles.php');
    exit;
}

if (!$is_admin && (int) $article['admin_id'] !== (int) $_SESSION['admin_id']) {
    header('Location: articles.php?msg=denied');
    exit;
}

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean($_POST['title'] ?? '');
    $content = cleanHTML($_POST['content'] ?? '');
    $summary = clean($_POST['summary'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? $article['category_id']);
    $author = clean($_POST['author'] ?? $article['author']) ?: $article['author'];

    $game_title = clean($_POST['game_title'] ?? '');
    $platform = clean($_POST['platform'] ?? '');
    $score_raw = trim($_POST['score'] ?? '');
    $score = ($score_raw !== '' && is_numeric($score_raw)) ? max(0, min(10, (float) $score_raw)) : null;
    $source_name = clean($_POST['source_name'] ?? '');
    $source_url = safeUrl($_POST['source_url'] ?? '');

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_breaking = isset($_POST['is_breaking']) ? 1 : 0;
    $status = in_array($_POST['status'] ?? 'draft', ['published', 'draft'], true) ? $_POST['status'] : 'draft';

    $image = $article['image'];
    if (!empty($_FILES['image']['name'])) {
        $newImage = uploadImage($_FILES['image']);
        if ($newImage) {
            $image = $newImage;
        } else {
            $msg = 'خطأ في رفع الصورة';
            $msgType = 'error';
        }
    }

    if ($msgType !== 'error' && $title && $content) {
        $uStmt = $conn->prepare("
            UPDATE articles SET
                category_id = ?, title = ?, content = ?, summary = ?,
                image = ?, author = ?, game_title = ?, platform = ?, score = ?,
                source_name = ?, source_url = ?, is_featured = ?, is_breaking = ?, status = ?
            WHERE id = ?
        ");
        $uStmt->bind_param(
            'isssssssdssiisi',
            $category_id, $title, $content, $summary,
            $image, $author, $game_title, $platform, $score,
            $source_name, $source_url, $is_featured, $is_breaking, $status, $id
        );

        if ($uStmt->execute()) {
            // Sync multi-source links (replace strategy inside transaction)
            $conn->begin_transaction();
            try {
                $delLinks = $conn->prepare("DELETE FROM article_links WHERE article_id = ?");
                $delLinks->bind_param('i', $id);
                $delLinks->execute();

                $linkSources = $_POST['link_source'] ?? [];
                $linkUrls = $_POST['link_url'] ?? [];
                $linkTypes = $_POST['link_type'] ?? [];
                $linkPrices = $_POST['link_price'] ?? [];
                $validTypes = ['store', 'news', 'trailer', 'wiki', 'official'];

                $insLink = $conn->prepare("
                    INSERT INTO article_links (article_id, source_name, url, link_type, price_label, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                foreach ($linkSources as $idx => $src) {
                    $srcName = clean($src);
                    $url = safeUrl($linkUrls[$idx] ?? '');
                    $lType = in_array($linkTypes[$idx] ?? 'store', $validTypes, true) ? $linkTypes[$idx] : 'store';
                    $price = clean($linkPrices[$idx] ?? '');
                    if ($srcName && $url) {
                        $order = (int) $idx;
                        $insLink->bind_param('issssi', $id, $srcName, $url, $lType, $price, $order);
                        $insLink->execute();
                    }
                }
                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
            }

            $msg = 'تم تحديث المقال وروابط المصادر بنجاح!';
            $msgType = 'success';

            $stmtR = $conn->prepare("SELECT * FROM articles WHERE id = ?");
            $stmtR->bind_param('i', $id);
            $stmtR->execute();
            $article = $stmtR->get_result()->fetch_assoc();
        } else {
            $msg = 'حدث خطأ أثناء التحديث';
            $msgType = 'error';
        }
    }
}

$categories = getCategories();
$existingLinks = getArticleLinks($id);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المقال | <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/quill-emoji@0.2.0/dist/quill-emoji.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20">
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <h1><i class="fa-solid fa-pen-to-square"></i> تعديل المقال</h1>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i class="fa-solid fa-moon"></i></button>
            </header>

            <?php if ($msg): ?>
                <div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="admin-form" id="article-form">
                <div class="form-grid">
                    <div class="form-main">
                        <div class="form-group">
                            <label for="title">عنوان المقال <span class="required">*</span></label>
                            <input type="text" name="title" id="title" value="<?= htmlspecialchars($article['title']) ?>" required>
                        </div>
                        <div class="form-row-2">
                            <div class="form-group">
                                <label for="game_title">اسم اللعبة بالإنجليزية</label>
                                <input type="text" name="game_title" id="game_title" dir="ltr" value="<?= htmlspecialchars($article['game_title'] ?? '') ?>" placeholder="e.g. Hollow Knight: Silksong">
                            </div>
                            <div class="form-group">
                                <label for="platform">المنصات</label>
                                <input type="text" name="platform" id="platform" dir="ltr" value="<?= htmlspecialchars($article['platform'] ?? '') ?>" placeholder="PC, PS5, Xbox, Switch 2">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="summary">الملخص</label>
                            <textarea name="summary" id="summary" rows="3"><?= htmlspecialchars($article['summary'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="content">المحتوى الكامل <span class="required">*</span></label>
                            <div id="editor-container" style="height: 380px;"></div>
                            <input type="hidden" name="content" id="content">
                        </div>

                        <!-- Multi-Source Links Repeater -->
                        <div class="form-card links-manager-card">
                            <div class="links-manager-header">
                                <h3><i class="fa-solid fa-link"></i> روابط اللعبة والمصادر المتعددة</h3>
                                <button type="button" class="btn-add-link" id="add-link-row">
                                    <i class="fa-solid fa-plus"></i> إضافة رابط
                                </button>
                            </div>
                            <p class="links-hint">عدّل أو أضف روابط اللعبة من متاجر ومصادر الأخبار المختلفة.</p>
                            <div id="links-repeater" class="links-repeater">
                                <?php if (empty($existingLinks)): ?>
                                    <div class="link-row">
                                        <input type="text" name="link_source[]" dir="ltr" placeholder="المصدر (Steam, IGN...)" list="source-suggestions">
                                        <input type="url" name="link_url[]" dir="ltr" placeholder="https://...">
                                        <select name="link_type[]">
                                            <option value="store">متجر</option>
                                            <option value="news">خبر ومصدر</option>
                                            <option value="trailer">عرض رسمي</option>
                                            <option value="wiki">تقييم / موسوعة</option>
                                            <option value="official">موقع رسمي</option>
                                        </select>
                                        <input type="text" name="link_price[]" dir="ltr" placeholder="السعر/الوسم (اختياري)">
                                        <button type="button" class="btn-remove-link" title="حذف الرابط"><i class="fa-solid fa-xmark"></i></button>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($existingLinks as $lnk): ?>
                                        <div class="link-row">
                                            <input type="text" name="link_source[]" dir="ltr" value="<?= htmlspecialchars($lnk['source_name']) ?>" list="source-suggestions">
                                            <input type="url" name="link_url[]" dir="ltr" value="<?= htmlspecialchars($lnk['url']) ?>">
                                            <select name="link_type[]">
                                                <option value="store" <?= $lnk['link_type'] === 'store' ? 'selected' : '' ?>>متجر</option>
                                                <option value="news" <?= $lnk['link_type'] === 'news' ? 'selected' : '' ?>>خبر ومصدر</option>
                                                <option value="trailer" <?= $lnk['link_type'] === 'trailer' ? 'selected' : '' ?>>عرض رسمي</option>
                                                <option value="wiki" <?= $lnk['link_type'] === 'wiki' ? 'selected' : '' ?>>تقييم / موسوعة</option>
                                                <option value="official" <?= $lnk['link_type'] === 'official' ? 'selected' : '' ?>>موقع رسمي</option>
                                            </select>
                                            <input type="text" name="link_price[]" dir="ltr" value="<?= htmlspecialchars($lnk['price_label'] ?? '') ?>" placeholder="السعر/الوسم">
                                            <button type="button" class="btn-remove-link" title="حذف الرابط"><i class="fa-solid fa-xmark"></i></button>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <datalist id="source-suggestions">
                                <option value="Steam">
                                <option value="Epic Games">
                                <option value="GOG">
                                <option value="PlayStation Store">
                                <option value="Xbox Store">
                                <option value="Nintendo eShop">
                                <option value="Itch.io">
                                <option value="IGN">
                                <option value="GameSpot">
                                <option value="PC Gamer">
                                <option value="Eurogamer">
                                <option value="Metacritic">
                                <option value="YouTube Trailer">
                                <option value="Liquipedia">
                                <option value="Official Site">
                            </datalist>
                        </div>
                    </div>

                    <div class="form-sidebar">
                        <div class="form-card">
                            <h3>إعدادات النشر</h3>
                            <div class="form-group">
                                <label for="category_id">القسم</label>
                                <select name="category_id" id="category_id" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $article['category_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="author">الكاتب / المحرر</label>
                                <input type="text" name="author" id="author" value="<?= htmlspecialchars($article['author'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="status">الحالة</label>
                                <select name="status" id="status">
                                    <option value="published" <?= $article['status'] === 'published' ? 'selected' : '' ?>>منشور</option>
                                    <option value="draft" <?= $article['status'] === 'draft' ? 'selected' : '' ?>>مسودة</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="score">التقييم (0 إلى 10)</label>
                                <input type="number" name="score" id="score" step="0.1" min="0" max="10" dir="ltr" value="<?= htmlspecialchars($article['score'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="source_name">المصدر الأساسي</label>
                                <input type="text" name="source_name" id="source_name" dir="ltr" value="<?= htmlspecialchars($article['source_name'] ?? '') ?>" list="source-suggestions">
                            </div>
                            <div class="form-group">
                                <label for="source_url">رابط المصدر الأساسي</label>
                                <input type="url" name="source_url" id="source_url" dir="ltr" value="<?= htmlspecialchars($article['source_url'] ?? '') ?>">
                            </div>
                            <div class="form-checks">
                                <label class="check-label">
                                    <input type="checkbox" name="is_featured" <?= $article['is_featured'] ? 'checked' : '' ?>>
                                    <span><i class="fa-solid fa-star" style="color:var(--accent);"></i> مقال مميز</span>
                                </label>
                                <label class="check-label">
                                    <input type="checkbox" name="is_breaking" <?= $article['is_breaking'] ? 'checked' : '' ?>>
                                    <span><i class="fa-solid fa-bolt" style="color:#d81b60;"></i> شريط الأخبار العاجلة</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-card">
                            <h3>غلاف المقال</h3>
                            <?php if (!empty($article['image'])): ?>
                                <div class="current-image">
                                    <img src="../<?= htmlspecialchars($article['image']) ?>" alt="صورة المقال">
                                    <small>الصورة الحالية</small>
                                </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <input type="file" name="image" accept="image/*">
                                <small>اختر صورة جديدة لاستبدال الحالية</small>
                            </div>
                        </div>

                        <button type="submit" class="btn-publish"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                        <a href="articles.php" class="btn-cancel"><i class="fa-solid fa-arrow-rotate-left"></i> العودة</a>
                    </div>
                </div>
            </form>
        </main>
    </div>
    <script src="../assets/js/admin.js?v=5"></script>
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/quill-emoji@0.2.0/dist/quill-emoji.js"></script>
    <script>
        const quill = new Quill('#editor-container', {
            theme: 'snow',
            placeholder: 'اكتب محتوى المقال هنا...',
            direction: 'rtl',
            modules: {
                'emoji-toolbar': true,
                'emoji-textarea': false,
                'emoji-shortname': true,
                toolbar: [
                    [{ 'header': [2, 3, 4, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    [{ 'align': [] }, { 'direction': 'rtl' }],
                    ['link', 'image'],
                    ['emoji'],
                    ['clean']
                ]
            }
        });

        quill.root.innerHTML = <?= json_encode($article['content']) ?>;

        const form = document.getElementById('article-form');
        form.addEventListener('submit', function (e) {
            const contentText = quill.root.innerText.trim();
            if (!contentText) {
                e.preventDefault();
                alert('يرجى كتابة محتوى المقال');
                return false;
            }
            document.getElementById('content').value = quill.root.innerHTML;
        });

        const repeater = document.getElementById('links-repeater');
        const addBtn = document.getElementById('add-link-row');
        if (addBtn && repeater) {
            addBtn.addEventListener('click', () => {
                const row = document.createElement('div');
                row.className = 'link-row';
                row.innerHTML = `
                    <input type="text" name="link_source[]" dir="ltr" placeholder="المصدر (Steam, IGN...)" list="source-suggestions">
                    <input type="url" name="link_url[]" dir="ltr" placeholder="https://...">
                    <select name="link_type[]">
                        <option value="store">متجر</option>
                        <option value="news">خبر ومصدر</option>
                        <option value="trailer">عرض رسمي</option>
                        <option value="wiki">تقييم / موسوعة</option>
                        <option value="official">موقع رسمي</option>
                    </select>
                    <input type="text" name="link_price[]" dir="ltr" placeholder="السعر/الوسم (اختياري)">
                    <button type="button" class="btn-remove-link" title="حذف الرابط"><i class="fa-solid fa-xmark"></i></button>
                `;
                repeater.appendChild(row);
            });
            repeater.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-remove-link');
                if (btn) {
                    const rows = repeater.querySelectorAll('.link-row');
                    if (rows.length > 1) btn.closest('.link-row').remove();
                    else btn.closest('.link-row').querySelectorAll('input').forEach(i => i.value = '');
                }
            });
        }
    </script>
</body>

</html>
