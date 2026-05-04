<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);

// Fetch article
$stmt = $conn->prepare("SELECT * FROM articles WHERE id = ?"); // get the article from the database
$stmt->bind_param('i', $id); // bind the id parameter
$stmt->execute(); // execute the query
$article = $stmt->get_result()->fetch_assoc(); // fetch the article as an associative array

if (!$article) {
    header('Location: articles.php');
    exit;
}

// Authorization: only the original author or an admin can edit this article
if (!$is_admin && $article['admin_id'] != $_SESSION['admin_id']) {
    header('Location: articles.php?msg=denied');
    exit;
}

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // if the request method is POST
    $title = clean($_POST['title']); // clean the title
    $content = cleanHTML($_POST['content']); // clean the content we do cleanHTML because the content is HTML from Quill Editor which is not safe to display without sanitization
    $summary = clean($_POST['summary']); // clean the summary
    $category_id = (int) $_POST['category_id']; // cast the category id to integer
    $author = clean($_POST['author'] ?: 'المحرر'); // clean the author or set it to المحرر if it is empty
    $is_featured = isset($_POST['is_featured']) ? 1 : 0; // isset checks if the variable is set and is not null
    $is_breaking = isset($_POST['is_breaking']) ? 1 : 0;
    $status = in_array($_POST['status'], ['published', 'draft']) ? $_POST['status'] : 'draft'; // in_array checks if the value exists in the array

    $image = $article['image']; // if the image is not changed, keep the old image
    if (!empty($_FILES['image']['name'])) { // if the image is changed, upload the new image
        $newImage = uploadImage($_FILES['image']); // upload the new image
        if ($newImage) { // if the new image is uploaded successfully
            $image = $newImage; // set the new image
        } else {
            $msg = 'خطأ في رفع الصورة';
            $msgType = 'error';
        }
    }

    if ($msgType !== 'error' && $title && $content) {
        $stmt = $conn->prepare("
            UPDATE articles SET
                category_id = ?, title = ?, content = ?, summary = ?,
                image = ?, author = ?, is_featured = ?, is_breaking = ?, status = ?
            WHERE id = ?
        ");
        // bind_param type string: i=integer, s=string — maps 1:1 to the SQL placeholders above
        $stmt->bind_param('isssssiisi', $category_id, $title, $content, $summary, $image, $author, $is_featured, $is_breaking, $status, $id);

        if ($stmt->execute()) {
            $msg = 'تم تحديث المقال بنجاح!';
            $msgType = 'success';
            // Refetch article to update displayed values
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
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المقال | لوحة الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Quill Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/quill-emoji@0.2.0/dist/quill-emoji.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=12">
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
                <h1><i class="fa-solid fa-pen-to-square"></i> تعديل المقال</h1>
                <button class="admin-theme-toggle" id="admin-theme-toggle" title="تبديل الوضع"><i
                        class="fa-solid fa-moon"></i></button>
            </header>

            <?php if ($msg): ?>
                <div class="alert alert-<?= $msgType ?>">
                    <?= $msg ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="admin-form" id="article-form">
                <div class="form-grid">
                    <div class="form-main">
                        <div class="form-group">
                            <label for="title">عنوان المقال <span class="required">*</span></label>
                            <input type="text" name="title" id="title"
                                value="<?= htmlspecialchars($article['title']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="summary">الملخص</label>
                            <textarea name="summary" id="summary"
                                rows="3"><?= htmlspecialchars($article['summary']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="content">المحتوى الكامل <span class="required">*</span></label>
                            <!-- Quill editor container -->
                            <div id="editor-container" style="height: 400px;"></div>
                            <input type="hidden" name="content" id="content">
                        </div>
                    </div>

                    <div class="form-sidebar">
                        <div class="form-card">
                            <h3>إعدادات النشر</h3>
                            <div class="form-group">
                                <label for="category_id">التصنيف</label>
                                <select name="category_id" id="category_id" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $article['category_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="status">الحالة</label>
                                <select name="status" id="status">
                                    <option value="published" <?= $article['status'] === 'published' ? 'selected' : '' ?>>
                                        منشور</option>
                                    <option value="draft" <?= $article['status'] === 'draft' ? 'selected' : '' ?>>مسودة
                                    </option>
                                </select>
                            </div>
                            <div class="form-checks">
                                <label class="check-label">
                                    <input type="checkbox" name="is_featured" <?= $article['is_featured'] ? 'checked' : '' ?>>
                                    <span><i class="fa-solid fa-star" style="color:#f5a623;"></i> مقال مميز</span>
                                </label>
                                <label class="check-label">
                                    <input type="checkbox" name="is_breaking" <?= $article['is_breaking'] ? 'checked' : '' ?>>
                                    <span><i class="fa-solid fa-circle" style="color:#e74c3c;font-size:10px;"></i> خبر
                                        عاجل</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-card">
                            <h3>صورة المقال</h3>
                            <?php if ($article['image']): ?>
                                <div class="current-image">
                                    <img src="../<?= $article['image'] ?>" alt="صورة المقال">
                                    <small>الصورة الحالية</small>
                                </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <input type="file" name="image" accept="image/*">
                                <small>اختر صورة جديدة لاستبدال الحالية</small>
                            </div>
                        </div>

                        <button type="submit" class="btn-publish"><i class="fa-solid fa-floppy-disk"></i> حفظ
                            التعديلات</button>
                        <a href="articles.php" class="btn-cancel"><i class="fa-solid fa-arrow-rotate-left"></i>
                            العودة</a>
                    </div>
                </div>
            </form>
        </main>
    </div>
    <script src="../assets/js/admin.js?v=3"></script>
    <!-- Quill JS -->
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <!-- Quill Emoji JS -->
    <script src="https://cdn.jsdelivr.net/npm/quill-emoji@0.2.0/dist/quill-emoji.js"></script>
    <script>
        // Initialize Quill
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

        // json_encode converts the PHP HTML string into a safe JS string literal (escapes quotes and newlines)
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
    </script>
</body>

</html>