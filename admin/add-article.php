<?php
require_once 'auth-check.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean($_POST['title']);
    $content = cleanHTML($_POST['content']); // sanitises Quill's HTML output against XSS and cleanHTML removes HTML tags and attributes from the content
    $summary = clean($_POST['summary']); // clean removes HTML tags and attributes from the summary
    $category_id = (int) $_POST['category_id'];
    if ($is_admin) {
        $author = 'admin';
    } else {
        $author = $_SESSION['admin_full_name'] ?? 'كاتب';
    }
    $is_featured = isset($_POST['is_featured']) ? 1 : 0; //isset checks if the variable is set and is not null
    $is_breaking = isset($_POST['is_breaking']) ? 1 : 0;
    $status = in_array($_POST['status'], ['published', 'draft']) ? $_POST['status'] : 'draft'; //in_array checks if the value exists in the array and return true or false
    // Append Unix timestamp to slug to guarantee uniqueness even if titles repeat
    $slug = slugify($title) . '-' . time(); //slugify converts the title to a slug and appends a Unix timestamp to guarantee uniqueness even if titles repeat

    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $image = uploadImage($_FILES['image']); // uploadImage returns the name of the uploaded file or false if the upload fails
        if (!$image) {
            $msg = 'خطأ في رفع الصورة. تأكد من أن الصيغة (jpg, png, webp) والحجم أقل من 5MB';
            $msgType = 'error';
        }
    }

    if ($msgType !== 'error' && $title && $content) {
        $stmt = $conn->prepare("
            INSERT INTO articles (category_id, title, slug, content, summary, image, author, is_featured, is_breaking, status, admin_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $admin_id = $_SESSION['admin_id'];
        // bind_param type string: i=integer, s=string — must match the column order in the query
        $stmt->bind_param('issssssiisi', $category_id, $title, $slug, $content, $summary, $image, $author, $is_featured, $is_breaking, $status, $admin_id); //bind_param is used to bind parameters to a prepared statement

        if ($stmt->execute()) {
            $msg = 'تم نشر المقال بنجاح!';
            $msgType = 'success';
        } else {
            $msg = 'حدث خطأ أثناء الحفظ';
            $msgType = 'error';
        }
    } elseif ($msgType !== 'error') {
        $msg = 'يرجى ملء جميع الحقول المطلوبة';
        $msgType = 'error';
    }
}

$categories = getCategories();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة مقال | لوحة الإدارة</title>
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
                <h1><i class="fa-solid fa-plus"></i> إضافة مقال جديد</h1>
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
                            <input type="text" name="title" id="title" placeholder="أدخل عنوان المقال" required>
                        </div>
                        <div class="form-group">
                            <label for="summary">الملخص</label>
                            <textarea name="summary" id="summary" rows="3"
                                placeholder="اكتب ملخصاً قصيراً للمقال..."></textarea>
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
                                <label for="category_id">التصنيف <span class="required">*</span></label>
                                <select name="category_id" id="category_id" required>
                                    <option value="">اختر تصنيفاً</option>
                                    <?php foreach ($categories as $cat): ?> <!-- foreach is used to iterate over the categories array -->
                                        <option value="<?= $cat['id'] ?>"> <!-- value attribute is set to the category id -->
                                            <?= htmlspecialchars($cat['name']) ?> <!-- htmlspecialchars is used to prevent cross-site scripting (XSS) attacks by converting special characters to HTML entities -->
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="status">الحالة</label>
                                <select name="status" id="status">
                                    <option value="published">منشور</option>
                                    <option value="draft">مسودة</option>
                                </select>
                            </div>
                            <div class="form-checks">
                                <label class="check-label">
                                    <input type="checkbox" name="is_featured">
                                    <span><i class="fa-solid fa-star" style="color:#f5a623;"></i> مقال مميز</span>
                                </label>
                                <label class="check-label">
                                    <input type="checkbox" name="is_breaking">
                                    <span><i class="fa-solid fa-circle" style="color:#e74c3c;font-size:10px;"></i> خبر
                                        عاجل</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-card">
                            <h3>صورة المقال</h3>
                            <div class="form-group">
                                <div class="image-upload" id="image-upload">
                                    <input type="file" name="image" id="image-input" accept="image/*" hidden>
                                    <label for="image-input" class="upload-label">
                                        <span class="upload-icon"><i class="fa-solid fa-camera"></i></span>
                                        <span>اضغط لاختيار صورة</span>
                                        <small>JPG, PNG, WEBP — حتى 5MB</small>
                                    </label>
                                    <div class="image-preview" id="image-preview"></div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn-publish"><i class="fa-solid fa-paper-plane"></i> نشر
                            المقال</button>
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
        // Initialize Quill WYSIWYG rich-text editor with RTL support and emoji plugin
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

        const form = document.getElementById('article-form'); //document.getElementById is used to get the element with the specified id
        form.addEventListener('submit', function (e) {
            const contentText = quill.root.innerText.trim(); //quill.root.innerText is used to get the text content of the quill editor
            if (!contentText) {
                e.preventDefault();
                alert('يرجى كتابة محتوى المقال');
                return false;
            }
            // Copy Quill's rendered HTML into the hidden input so it's included in the POST data
            document.getElementById('content').value = quill.root.innerHTML; //quill.root.innerHTML is used to get the html content of the quill editor
        });
    </script>
</body>

</html>