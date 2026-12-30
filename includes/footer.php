<footer class="site-footer">
    <!-- Decorative wave SVG divider between content and footer -->
    <div class="footer-wave">
        <svg viewBox="0 0 1440 100" preserveAspectRatio="none">
            <path d="M0,40 C360,100 720,0 1080,60 C1260,90 1380,50 1440,40 L1440,100 L0,100 Z" fill="currentColor" />
        </svg>
    </div>

    <div class="container">
        <div class="footer-grid">
            <!-- COLUMN 1: About LPOOZA GAMES -->
            <div class="footer-col footer-about">
                <h3 class="footer-logo" dir="ltr"><i class="fa-solid fa-gamepad"></i> LPOOZA <span>GAMES</span></h3>
                <p>مدونة أخبار ألعاب الفيديو باللغة العربية — تغطية يومية، مراجعات وتقييمات، وروابط مباشرة للألعاب من مختلف المتاجر والمصادر العالمية في مكان واحد.</p>
                <div class="footer-social">
                    <a href="https://store.steampowered.com/" aria-label="Steam" title="Steam" class="social-link" target="_blank" rel="noopener noreferrer">
                        <i class="fa-brands fa-steam"></i>
                    </a>
                    <a href="https://store.epicgames.com/" aria-label="Epic Games" title="Epic Games" class="social-link" target="_blank" rel="noopener noreferrer">
                        <i class="fa-solid fa-bolt"></i>
                    </a>
                    <a href="https://store.playstation.com/" aria-label="PlayStation" title="PlayStation" class="social-link" target="_blank" rel="noopener noreferrer">
                        <i class="fa-brands fa-playstation"></i>
                    </a>
                    <a href="https://www.xbox.com/" aria-label="Xbox" title="Xbox" class="social-link" target="_blank" rel="noopener noreferrer">
                        <i class="fa-brands fa-xbox"></i>
                    </a>
                    <a href="https://www.youtube.com/gaming" aria-label="YouTube Gaming" title="YouTube Gaming" class="social-link social-youtube" target="_blank" rel="noopener noreferrer">
                        <i class="fa-brands fa-youtube"></i>
                    </a>
                </div>
            </div>

            <!-- COLUMN 2: Gaming Categories -->
            <div class="footer-col">
                <h3>الأقسام</h3>
                <ul class="footer-links">
                    <?php foreach ($categories as $cat): ?>
                        <li><a href="<?= baseUrl('category.php?slug=' . urlencode($cat['slug'])) ?>"><?= htmlspecialchars($cat['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- COLUMN 3: Quick Links -->
            <div class="footer-col">
                <h3>روابط سريعة</h3>
                <ul class="footer-links">
                    <li><a href="<?= baseUrl() ?>">الرئيسية</a></li>
                    <li><a href="<?= baseUrl('deals.php') ?>">إصدارات وعروض</a></li>
                    <li><a href="<?= baseUrl('search.php') ?>">البحث في الألعاب</a></li>
                    <li><a href="<?= baseUrl('login.php') ?>">لوحة الإدارة</a></li>
                </ul>
            </div>

            <!-- COLUMN 4: Trusted External Game Stores & Sources -->
            <div class="footer-col">
                <h3>مصادر ومتاجر</h3>
                <ul class="footer-contact">
                    <li><i class="fa-brands fa-steam"></i> <a href="https://store.steampowered.com/" target="_blank" rel="noopener noreferrer"><bdi dir="ltr">Steam Store</bdi></a></li>
                    <li><i class="fa-solid fa-bolt"></i> <a href="https://store.epicgames.com/" target="_blank" rel="noopener noreferrer"><bdi dir="ltr">Epic Games Store</bdi></a></li>
                    <li><i class="fa-solid fa-compact-disc"></i> <a href="https://www.gog.com/" target="_blank" rel="noopener noreferrer"><bdi dir="ltr">GOG.com</bdi></a></li>
                    <li><i class="fa-brands fa-playstation"></i> <a href="https://store.playstation.com/" target="_blank" rel="noopener noreferrer"><bdi dir="ltr">PlayStation Store</bdi></a></li>
                    <li><i class="fa-brands fa-xbox"></i> <a href="https://www.xbox.com/" target="_blank" rel="noopener noreferrer"><bdi dir="ltr">Xbox Store</bdi></a></li>
                    <li><i class="fa-solid fa-gamepad"></i> <a href="https://www.nintendo.com/us/store/" target="_blank" rel="noopener noreferrer"><bdi dir="ltr">Nintendo eShop</bdi></a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© <?= date('Y') ?> <strong dir="ltr">LPOOZA GAMES</strong> — جميع الحقوق محفوظة | أخبار الألعاب ومصادرها في مكان واحد</p>
        </div>
    </div>
</footer>

<div class="reading-progress" id="reading-progress" style="width: 0%;"></div>

<button class="back-to-top" id="back-to-top" aria-label="العودة للأعلى">
    <i class="fa-solid fa-chevron-up"></i>
</button>

<script src="<?= baseUrl('assets/js/main.js?v=5') ?>"></script>

<?php if (isset($loadDealsJS) && $loadDealsJS): ?>
    <script src="<?= baseUrl('assets/js/deals.js?v=1') ?>"></script>
<?php endif; ?>

<?php if (isset($loadCommentsJS) && $loadCommentsJS): ?>
    <script src="<?= baseUrl('assets/js/comments.js?v=2') ?>"></script>
<?php endif; ?>
</body>

</html>
