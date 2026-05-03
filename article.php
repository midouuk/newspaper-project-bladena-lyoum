<?php
// Include database and helper functions
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Get and sanitize the article slug from the URL
$slug = clean($_GET['slug'] ?? '');

$stmt = $conn->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.slug = ? AND a.status = 'published'
");
// bind_param('s', ...) binds $slug as a string to the ? placeholder, preventing SQL injection
$stmt->bind_param('s', $slug);
$stmt->execute();
// Method chaining: get_result() returns the result set, fetch_assoc() gets the first row as an array
$article = $stmt->get_result()->fetch_assoc();

// If no article found, redirect to homepage
if (!$article) {
    header("Location: /newspaper/");
    exit;
}

// Increment the view counter (once per session per article)
incrementViews($article['id']);

// Set page metadata (used by header.php for <title> and <meta> tags)
$pageTitle = $article['title'];
$pageDescription = $article['summary'];
$loadCommentsJS = true; // Load the comments JavaScript file

$commentsStmt = $conn->prepare("
    SELECT * FROM comments
    WHERE article_id = ? AND status = 'approved'
    ORDER BY created_at DESC
");
$commentsStmt->bind_param('i', $article['id']);
$commentsStmt->execute();
$comments = $commentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$relatedStmt = $conn->prepare("
    SELECT a.title, a.slug, a.image, a.published_at, c.name AS category_name
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.category_id = ? AND a.id != ? AND a.status = 'published'
    ORDER BY a.published_at DESC LIMIT 3
");
$relatedStmt->bind_param('ii', $article['category_id'], $article['id']);
$relatedStmt->execute();
$related = $relatedStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$commentMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    // Ensure session is started for CSRF verification
    if (session_status() === PHP_SESSION_NONE)
        session_start();

    // Verify CSRF token to prevent cross-site request forgery
    if (!isset($_POST['csrf_token']) || !verifyCSRF($_POST['csrf_token'])) {
        $commentMsg = 'csrf_error';
    } else {
        // Sanitize form inputs
        $name = clean($_POST['name']);
        $email = clean($_POST['email']);
        $comment = clean($_POST['comment']);
        $rating = (int) ($_POST['rating'] ?? 0);

        // Validate rating range (1-5 stars, or null if not provided)
        if ($rating < 1 || $rating > 5)
            $rating = null;

        // Insert the comment if required fields are filled
        if ($name && $comment) {
            $stmt = $conn->prepare("INSERT INTO comments (article_id, name, email, comment, rating) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('isssi', $article['id'], $name, $email, $comment, $rating);
            $stmt->execute();
            $commentMsg = 'success';
        } else {
            $commentMsg = 'error';
        }
    }
}

// Include the header (outputs <html>, <head>, navbar, etc.)
require_once 'includes/header.php';
?>

<main class="container article-page">
    <!-- ── BREADCRUMB NAVIGATION ──
         Shows the path: Home > Category Name > Article Title
         Helps users navigate back and improves SEO -->
    <nav class="breadcrumb" aria-label="مسار التنقل">
        <a href="/newspaper/">الرئيسية</a>
        <span class="breadcrumb-sep">›</span>
        <a
            href="/newspaper/category.php?slug=<?= $article['category_slug'] ?>"><?= htmlspecialchars($article['category_name']) ?></a>
        <span class="breadcrumb-sep">›</span>
        <span class="breadcrumb-current"><?= htmlspecialchars($article['title']) ?></span>
    </nav>

    <div class="article-layout">
        <article class="article-main">
            <!-- Article header: category badge, title, author info, stats -->
            <div class="article-header">
                <a href="category.php?slug=<?= $article['category_slug'] ?>" class="cat-badge cat-badge-lg">
                    <?= htmlspecialchars($article['category_name']) ?>
                </a>
                <h1 class="article-title"><?= htmlspecialchars($article['title']) ?></h1>
                <div class="article-meta">
                    <!-- Author info with avatar (first letter of name) -->
                    <div class="meta-author">
                        <!-- mb_substr extracts the first character safely for multibyte Arabic names -->
                        <div class="author-avatar"><?= mb_substr($article['author'], 0, 1) ?></div>
                        <div>
                            <strong><?= htmlspecialchars($article['author']) ?></strong>
                            <time><?= formatDateAr($article['published_at']) ?></time>
                        </div>
                    </div>
                    <!-- Article statistics: views, comments, reading time -->
                    <div class="meta-stats">
                        <span><i class="fa-regular fa-eye"></i> <?= number_format($article['views']) ?> مشاهدة</span>
                        <span><i class="fa-regular fa-comments"></i> <?= count($comments) ?> تعليق</span>
                        <?php
                        // str_word_count with Arabic char range as 3rd param to count Arabic words correctly
                        $wordCount = str_word_count(strip_tags($article['content']), 0, 'أبتثجحخدذرزسشصضطظعغفقكلمنهويةءآإؤئ');
                        if ($wordCount < 50)
                            $wordCount = mb_strlen(strip_tags($article['content'])) / 5;
                        $readTime = max(1, ceil($wordCount / 200)); // Average 200 words per minute
                        ?>
                        <span class="reading-time"><i class="fa-regular fa-clock"></i> <?= $readTime ?> دقيقة
                            قراءة</span>
                    </div>
                </div>
            </div>

            <!-- Article cover image -->
            <?php if ($article['image']): ?>
                <figure class="article-figure">
                    <img src="<?= $article['image'] ?>" alt="<?= htmlspecialchars($article['title']) ?>"
                        class="article-image">
                </figure>
            <?php endif; ?>

            <!-- Article summary (displayed as a highlighted intro paragraph) -->
            <?php if ($article['summary']): ?>
                <div class="article-summary">
                    <p><?= htmlspecialchars($article['summary']) ?></p>
                </div>
            <?php endif; ?>

            <!-- Full article content (HTML from Quill.js editor) -->
            <!-- The ql-editor class ensures Quill's CSS styles are applied -->
            <div class="article-content ql-editor" style="padding: 0;">
                <?= $article['content'] ?>
            </div>

            <!-- ── SOCIAL SHARING BUTTONS ──
                 Allows readers to share the article on Facebook, X, and WhatsApp -->
            <div class="share-section">
                <h4>شارك هذا المقال</h4>
                <div class="share-buttons">
                    <!-- Facebook Share -->
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode('http://localhost/newspaper/article.php?slug=' . $article['slug']) ?>"
                        target="_blank" rel="noopener" class="share-btn share-facebook">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
                        </svg>
                        فيسبوك
                    </a>
                    <!-- X (Twitter) Share -->
                    <a href="https://x.com/intent/tweet?text=<?= urlencode($article['title']) ?>&url=<?= urlencode('http://localhost/newspaper/article.php?slug=' . $article['slug']) ?>"
                        target="_blank" rel="noopener" class="share-btn share-x">
                        <i class="fa-brands fa-x-twitter" style="font-size: 1.1em; line-height: 1;"></i>
                        إكس
                    </a>
                    <!-- WhatsApp Share -->
                    <a href="https://wa.me/?text=<?= urlencode($article['title'] . ' — ' . 'http://localhost/newspaper/article.php?slug=' . $article['slug']) ?>"
                        target="_blank" rel="noopener" class="share-btn share-whatsapp">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                            <path
                                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z" />
                            <path
                                d="M12 0C5.373 0 0 5.373 0 12c0 2.625.846 5.059 2.284 7.034L.789 23.492l4.625-1.464A11.932 11.932 0 0 0 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-2.07 0-4.046-.535-5.788-1.542l-.413-.246-4.292 1.36 1.404-4.178-.27-.432A9.936 9.936 0 0 1 2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z" />
                        </svg>
                        واتساب
                    </a>
                </div>
            </div>

            <!-- ── RELATED ARTICLES ──
                 Shows up to 3 articles from the same category -->
            <?php if (!empty($related)): ?>
                <section class="related-section">
                    <h3 class="section-heading"><i class="fa-regular fa-newspaper"></i> مقالات ذات صلة</h3>
                    <div class="related-grid">
                        <?php foreach ($related as $rel): ?>
                            <a href="article.php?slug=<?= $rel['slug'] ?>" class="related-card">
                                <div class="related-image">
                                    <?php if ($rel['image']): ?>
                                        <img src="<?= $rel['image'] ?>" alt="" loading="lazy">
                                    <?php else: ?>
                                        <div class="card-placeholder"><span><i class="fa-regular fa-file-lines"></i></span></div>
                                    <?php endif; ?>
                                </div>
                                <div class="related-body">
                                    <span class="cat-badge cat-badge-sm"><?= htmlspecialchars($rel['category_name']) ?></span>
                                    <h4><?= htmlspecialchars($rel['title']) ?></h4>
                                    <small><?= formatDateAr($rel['published_at']) ?></small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </article>

        <section class="comments-section" id="comments">
            <h3 class="section-heading">
                <i class="fa-regular fa-comments"></i> التعليقات والآراء
                <span class="comments-count">(<?= count($comments) ?>)</span>
            </h3>

            <!-- Flash messages for form submission results -->
            <?php if ($commentMsg === 'success'): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> تم إرسال تعليقك بنجاح وسيُنشر
                    بعد المراجعة</div>
            <?php elseif ($commentMsg === 'error'): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> يرجى ملء جميع الحقول المطلوبة
                </div>
            <?php elseif ($commentMsg === 'csrf_error'): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> طلب غير مصرح — يرجى إعادة
                    المحاولة</div>
            <?php endif; ?>

            <!-- ── COMMENT SUBMISSION FORM ──
                 Submitted via AJAX (comments.js) or as a fallback via POST.
                 Fields: name (required), email (optional), comment (required),
                 star rating (optional, 1-5 stars).
                 Hidden field: CSRF token for security. -->
            <form class="comment-form" method="POST" id="comment-form" data-article-id="<?= $article['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <h3><i class="fa-regular fa-comment-dots"></i> أضف رأيك</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="comment-name">الاسم *</label>
                        <input type="text" name="name" id="comment-name" placeholder="اسمك الكريم" required>
                    </div>
                    <div class="form-group">
                        <label for="comment-email">البريد الإلكتروني</label>
                        <input type="email" name="email" id="comment-email" placeholder="بريدك (اختياري)">
                    </div>
                </div>
                <div class="form-group">
                    <label for="comment-text">التعليق *</label>
                    <textarea name="comment" id="comment-text" placeholder="اكتب تعليقك هنا..." rows="4"
                        required></textarea>
                </div>
                <!-- Star rating input (5 to 1, reversed for RTL CSS trick) -->
                <div class="rating-select">
                    <label>تقييمك للمقال:</label>
                    <div class="stars-input" id="stars-input">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>">
                            <label for="star<?= $i ?>" class="star-label" data-value="<?= $i ?>">★</label>
                        <?php endfor; ?>
                    </div>
                </div>
                <button type="submit" name="submit_comment" class="btn-submit">إرسال التعليق</button>
            </form>

            <!-- ── COMMENTS LIST ──
                 Displays all approved comments, newest first.
                 Each comment shows: avatar (first letter), name, time ago,
                 star rating (if given), and the comment text. -->
            <div class="comments-list">
                <?php if (empty($comments)): ?>
                    <div class="no-comments">
                        <span class="no-comments-icon"><i class="fa-regular fa-comments"></i></span>
                        <p>لا توجد تعليقات بعد. كن أول من يعلّق!</p>
                    </div>
                <?php endif; ?>
                <?php foreach ($comments as $comment): ?>
                    <div class="comment-card">
                        <div class="comment-header">
                            <!-- Avatar showing first letter of commenter's name -->
                            <div class="commenter-avatar"><?= mb_substr($comment['name'], 0, 1) ?></div>
                            <div class="commenter-info">
                                <strong><?= htmlspecialchars($comment['name']) ?></strong>
                                <span class="comment-date"><?= timeAgo($comment['created_at']) ?></span>
                            </div>
                            <!-- Star rating display (if the commenter left a rating) -->
                            <?php if ($comment['rating']): ?>
                                <div class="comment-stars">
                                    <!-- str_repeat duplicates the star icon N times to render the rating visually -->
                                    <?= str_repeat('<i class="fa-solid fa-star" style="color:#f5a623;"></i>', $comment['rating']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <!-- nl2br converts newline characters to <br> tags so line breaks display in HTML -->
                        <p class="comment-body"><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
