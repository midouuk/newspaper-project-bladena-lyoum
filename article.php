<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$slug = clean($_GET['slug'] ?? '');

$stmt = $conn->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.slug = ? AND a.status = 'published'
");
$stmt->bind_param('s', $slug);
$stmt->execute();
$article = $stmt->get_result()->fetch_assoc();

if (!$article) {
    header('Location: ' . baseUrl());
    exit;
}

incrementViews($article['id']);

$pageTitle = ($article['game_title'] ? $article['game_title'] . ' — ' : '') . $article['title'];
$pageDescription = $article['summary'];
$loadCommentsJS = true;

// Fetch multi-source links for this article
$articleLinks = getArticleLinks($article['id']);

// Approved comments
$commentsStmt = $conn->prepare("
    SELECT * FROM comments
    WHERE article_id = ? AND status = 'approved'
    ORDER BY created_at DESC
");
$commentsStmt->bind_param('i', $article['id']);
$commentsStmt->execute();
$comments = $commentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Related articles
$relatedStmt = $conn->prepare("
    SELECT a.title, a.slug, a.image, a.published_at, a.game_title, a.score, c.name AS category_name
    FROM articles a JOIN categories c ON a.category_id = c.id
    WHERE a.category_id = ? AND a.id != ? AND a.status = 'published'
    ORDER BY a.published_at DESC LIMIT 3
");
$relatedStmt->bind_param('ii', $article['category_id'], $article['id']);
$relatedStmt->execute();
$related = $relatedStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Non-JS fallback comment POST handler
$commentMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (!isset($_POST['csrf_token']) || !verifyCSRF($_POST['csrf_token'])) {
        $commentMsg = 'csrf_error';
    } else {
        $name = clean($_POST['name'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $comment = clean($_POST['comment'] ?? '');
        $rating = (int) ($_POST['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) $rating = null;

        if ($name && $comment) {
            $cStmt = $conn->prepare("INSERT INTO comments (article_id, name, email, comment, rating) VALUES (?, ?, ?, ?, ?)");
            $cStmt->bind_param('isssi', $article['id'], $name, $email, $comment, $rating);
            $cStmt->execute();
            $commentMsg = 'success';
        } else {
            $commentMsg = 'error';
        }
    }
}

$articleUrl = fullUrl('article.php?slug=' . urlencode($article['slug']));
$primarySourceUrl = safeUrl($article['source_url'] ?? '');

require_once 'includes/header.php';
?>

<main class="container article-page">
    <nav class="breadcrumb" aria-label="مسار التنقل">
        <a href="<?= baseUrl() ?>">الرئيسية</a>
        <span class="breadcrumb-sep">›</span>
        <a href="<?= baseUrl('category.php?slug=' . urlencode($article['category_slug'])) ?>"><?= htmlspecialchars($article['category_name']) ?></a>
        <span class="breadcrumb-sep">›</span>
        <span class="breadcrumb-current"><?= htmlspecialchars($article['title']) ?></span>
    </nav>

    <div class="article-layout">
        <article class="article-main">
            <div class="article-header">
                <div class="featured-badges">
                    <a href="<?= baseUrl('category.php?slug=' . urlencode($article['category_slug'])) ?>" class="cat-badge cat-badge-lg">
                        <?= htmlspecialchars($article['category_name']) ?>
                    </a>
                    <?php if (!empty($article['game_title'])): ?>
                        <span class="game-pill game-pill-lg" dir="ltr"><i class="fa-solid fa-gamepad"></i> <?= htmlspecialchars($article['game_title']) ?></span>
                    <?php endif; ?>
                </div>
                <h1 class="article-title"><?= htmlspecialchars($article['title']) ?></h1>
                <div class="article-meta">
                    <div class="meta-author">
                        <div class="author-avatar"><?= htmlspecialchars(mb_substr($article['author'], 0, 1, 'UTF-8')) ?></div>
                        <div>
                            <strong><?= htmlspecialchars($article['author']) ?></strong>
                            <time><?= formatDateAr($article['published_at']) ?></time>
                        </div>
                    </div>
                    <div class="meta-stats">
                        <span><i class="fa-regular fa-eye"></i> <?= number_format($article['views']) ?> مشاهدة</span>
                        <span><i class="fa-regular fa-comments"></i> <?= count($comments) ?> تعليق</span>
                        <?php
                        $plainText = strip_tags($article['content']);
                        $wordCount = str_word_count($plainText, 0, 'أبتثجحخدذرزسشصضطظعغفقكلمنهويةءآإؤئ');
                        if ($wordCount < 50) $wordCount = mb_strlen($plainText, 'UTF-8') / 5;
                        $readTime = max(1, (int) ceil($wordCount / 200));
                        ?>
                        <span class="reading-time"><i class="fa-regular fa-clock"></i> <?= $readTime ?> دقيقة قراءة</span>
                    </div>
                </div>
            </div>

            <?php if (!empty($article['image'])): ?>
                <figure class="article-figure">
                    <img src="<?= htmlspecialchars(mediaUrl($article['image'])) ?>" alt="<?= htmlspecialchars($article['title']) ?>" class="article-image">
                </figure>
            <?php endif; ?>

            <!-- Bilingual Game Info Card -->
            <?php if (!empty($article['game_title']) || !empty($article['platform']) || ($article['score'] !== null && $article['score'] !== '') || !empty($article['source_name'])): ?>
                <div class="game-info-card">
                    <div class="game-info-details">
                        <?php if (!empty($article['game_title'])): ?>
                            <div class="game-info-item">
                                <span class="gi-label"><i class="fa-solid fa-gamepad"></i> اللعبة</span>
                                <strong class="gi-val" dir="ltr"><?= htmlspecialchars($article['game_title']) ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($article['platform'])): ?>
                            <div class="game-info-item">
                                <span class="gi-label"><i class="fa-solid fa-display"></i> المنصات</span>
                                <strong class="gi-val" dir="ltr"><?= htmlspecialchars($article['platform']) ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($article['source_name'])): ?>
                            <div class="game-info-item">
                                <span class="gi-label"><i class="fa-solid fa-newspaper"></i> المصدر الأساسي</span>
                                <?php if ($primarySourceUrl): ?>
                                    <a href="<?= htmlspecialchars($primarySourceUrl) ?>" target="_blank" rel="noopener noreferrer" class="gi-source-link" dir="ltr">
                                        <?= htmlspecialchars($article['source_name']) ?> <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                <?php else: ?>
                                    <strong class="gi-val" dir="ltr"><?= htmlspecialchars($article['source_name']) ?></strong>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($article['score'] !== null && $article['score'] !== ''): ?>
                        <div class="game-score-box" dir="ltr">
                            <span class="gs-value"><?= number_format((float) $article['score'], 1) ?></span>
                            <span class="gs-out">/ 10</span>
                            <span class="gs-label">LPOOZA</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($article['summary'])): ?>
                <div class="article-summary">
                    <p><?= htmlspecialchars($article['summary']) ?></p>
                </div>
            <?php endif; ?>

            <div class="article-content ql-editor" style="padding: 0;">
                <?= $article['content'] ?>
            </div>

            <!-- Multi-Source Game Links Box -->
            <?php if (!empty($articleLinks)): ?>
                <section class="game-sources-section" id="sources">
                    <h3 class="section-heading"><i class="fa-solid fa-link"></i> روابط اللعبة والمصادر المتعددة</h3>
                    <p class="sources-intro">اكتشف اللعبة أو تابع الخبر من المتاجر والمصادر الرسمية الموثوقة:</p>
                    <div class="game-sources-grid">
                        <?php foreach ($articleLinks as $lnk): ?>
                            <?php
                            $href = safeUrl($lnk['url']);
                            if (!$href) continue;
                            $meta = getSourceMeta($lnk['source_name']);
                            ?>
                            <a href="<?= htmlspecialchars($href) ?>" target="_blank" rel="noopener noreferrer" class="source-link-card source-<?= $meta['slug'] ?>">
                                <span class="slc-icon"><i class="<?= $meta['icon'] ?>"></i></span>
                                <span class="slc-body">
                                    <strong class="slc-name" dir="ltr"><?= htmlspecialchars($lnk['source_name']) ?></strong>
                                    <span class="slc-type"><?= htmlspecialchars(getLinkTypeLabel($lnk['link_type'])) ?></span>
                                </span>
                                <?php if (!empty($lnk['price_label'])): ?>
                                    <span class="slc-price" dir="ltr"><?= htmlspecialchars($lnk['price_label']) ?></span>
                                <?php endif; ?>
                                <i class="fa-solid fa-arrow-up-right-from-square slc-arrow"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Social Share Buttons -->
            <div class="share-section">
                <h4>شارك هذا المقال</h4>
                <div class="share-buttons">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($articleUrl) ?>" target="_blank" rel="noopener noreferrer" class="share-btn share-facebook">
                        <i class="fa-brands fa-facebook-f"></i>
                        فيسبوك
                    </a>
                    <a href="https://x.com/intent/tweet?text=<?= urlencode($article['title']) ?>&url=<?= urlencode($articleUrl) ?>" target="_blank" rel="noopener noreferrer" class="share-btn share-x">
                        <i class="fa-brands fa-x-twitter"></i>
                        إكس
                    </a>
                    <a href="https://wa.me/?text=<?= urlencode($article['title'] . ' — ' . $articleUrl) ?>" target="_blank" rel="noopener noreferrer" class="share-btn share-whatsapp">
                        <i class="fa-brands fa-whatsapp"></i>
                        واتساب
                    </a>
                </div>
            </div>

            <!-- Related Articles -->
            <?php if (!empty($related)): ?>
                <section class="related-section">
                    <h3 class="section-heading"><i class="fa-solid fa-gamepad"></i> مقالات ألعاب ذات صلة</h3>
                    <div class="related-grid">
                        <?php foreach ($related as $rel): ?>
                            <a href="<?= baseUrl('article.php?slug=' . urlencode($rel['slug'])) ?>" class="related-card">
                                <div class="related-image">
                                    <?php if (!empty($rel['image'])): ?>
                                        <img src="<?= htmlspecialchars(mediaUrl($rel['image'])) ?>" alt="<?= htmlspecialchars($rel['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="card-placeholder"><span><i class="fa-solid fa-gamepad"></i></span></div>
                                    <?php endif; ?>
                                    <?php if ($rel['score'] !== null && $rel['score'] !== ''): ?>
                                        <span class="card-score-badge card-score-sm" dir="ltr"><i class="fa-solid fa-star"></i> <?= number_format((float) $rel['score'], 1) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="related-body">
                                    <span class="cat-badge cat-badge-sm"><?= htmlspecialchars($rel['category_name']) ?></span>
                                    <?php if (!empty($rel['game_title'])): ?>
                                        <span class="related-game-title" dir="ltr"><?= htmlspecialchars($rel['game_title']) ?></span>
                                    <?php endif; ?>
                                    <h4><?= htmlspecialchars($rel['title']) ?></h4>
                                    <small><?= formatDateAr($rel['published_at']) ?></small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </article>

        <!-- Comments Section -->
        <section class="comments-section" id="comments">
            <h3 class="section-heading">
                <i class="fa-regular fa-comments"></i> تعليقات اللاعبين
                <span class="comments-count">(<?= count($comments) ?>)</span>
            </h3>

            <?php if ($commentMsg === 'success'): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> تم إرسال تعليقك بنجاح وسيُنشر بعد المراجعة</div>
            <?php elseif ($commentMsg === 'error'): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> يرجى ملء جميع الحقول المطلوبة</div>
            <?php elseif ($commentMsg === 'csrf_error'): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> طلب غير مصرح — يرجى إعادة المحاولة</div>
            <?php endif; ?>

            <form class="comment-form" method="POST" id="comment-form" data-article-id="<?= $article['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <h3><i class="fa-regular fa-comment-dots"></i> شاركنا رأيك في اللعبة</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="comment-name">الاسم *</label>
                        <input type="text" name="name" id="comment-name" placeholder="اسمك أو لقبك في اللعب" required>
                    </div>
                    <div class="form-group">
                        <label for="comment-email">البريد الإلكتروني</label>
                        <input type="email" name="email" id="comment-email" placeholder="بريدك (اختياري)">
                    </div>
                </div>
                <div class="form-group">
                    <label for="comment-text">التعليق *</label>
                    <textarea name="comment" id="comment-text" placeholder="ما رأيك في هذا الخبر أو اللعبة؟" rows="4" required></textarea>
                </div>
                <div class="rating-select">
                    <label>تقييمك:</label>
                    <div class="stars-input" id="stars-input">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>">
                            <label for="star<?= $i ?>" class="star-label" data-value="<?= $i ?>">★</label>
                        <?php endfor; ?>
                    </div>
                </div>
                <button type="submit" name="submit_comment" class="btn-submit">إرسال التعليق</button>
            </form>

            <div class="comments-list">
                <?php if (empty($comments)): ?>
                    <div class="no-comments">
                        <span class="no-comments-icon"><i class="fa-regular fa-comments"></i></span>
                        <p>لا توجد تعليقات بعد. كن أول لاعب يشارك رأيه!</p>
                    </div>
                <?php endif; ?>
                <?php foreach ($comments as $comment): ?>
                    <div class="comment-card">
                        <div class="comment-header">
                            <div class="commenter-avatar"><?= htmlspecialchars(mb_substr($comment['name'], 0, 1, 'UTF-8')) ?></div>
                            <div class="commenter-info">
                                <strong><?= htmlspecialchars($comment['name']) ?></strong>
                                <span class="comment-date"><?= timeAgo($comment['created_at']) ?></span>
                            </div>
                            <?php if ($comment['rating']): ?>
                                <div class="comment-stars">
                                    <?= str_repeat('<i class="fa-solid fa-star" style="color: var(--accent);"></i>', (int) $comment['rating']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <p class="comment-body"><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
