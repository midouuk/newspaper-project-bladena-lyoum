<footer class="site-footer">
    <!-- Decorative wave SVG divider between content and footer -->
    <div class="footer-wave">
        <svg viewBox="0 0 1440 100" preserveAspectRatio="none">
            <path d="M0,40 C360,100 720,0 1080,60 C1260,90 1380,50 1440,40 L1440,100 L0,100 Z" fill="currentColor" />
        </svg>
    </div>

    <div class="container">
        <!-- Footer content organized in a 4-column CSS grid layout -->
        <div class="footer-grid">

            <!-- COLUMN 1: About the website + social media links -->
            <div class="footer-col footer-about">
                <h3 class="footer-logo">بلادنا اليوم</h3>
                <p>موقع إخباري يومي شامل يغطي أهم الأحداث والمستجدات محلياً ودولياً. نلتزم بالمصداقية والموضوعية في نقل
                    الخبر.</p>
                <!-- Social media icon links -->
                <div class="footer-social">
                    <a href="https://www.facebook.com/EnnaharTv" aria-label="فيسبوك" class="social-link" target="_blank"
                        rel="noopener">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
                        </svg>
                    </a>
                    <a href="https://x.com/ennaharonline" aria-label="إكس" class="social-link"
                        style="display: flex; align-items: center; justify-content: center;" target="_blank"
                        rel="noopener">
                        <i class="fa-brands fa-x-twitter" style="font-size: 1.1em; line-height: 1;"></i>
                    </a>
                    <a href="https://www.instagram.com/ennahar.tv/" aria-label="إنستغرام" class="social-link"
                        target="_blank" rel="noopener">
                        <i class="fa-brands fa-instagram" style="font-size: 1.15em;"></i>
                    </a>
                    <a href="https://www.youtube.com/EnnaharTvlive" aria-label="يوتيوب"
                        class="social-link social-youtube" target="_blank" rel="noopener">
                        <i class="fa-brands fa-youtube"></i>
                    </a>
                </div>
            </div>

            <!-- COLUMN 2: Category links (dynamically generated from database) -->
            <div class="footer-col">
                <h3>التصنيفات</h3>
                <ul class="footer-links">
                    <?php foreach ($categories as $cat): ?>
                        <li><a
                                href="/newspaper/category.php?slug=<?= $cat['slug'] ?>"><?= htmlspecialchars($cat['name']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- COLUMN 3: Quick navigation links -->
            <div class="footer-col">
                <h3>روابط سريعة</h3>
                <ul class="footer-links">
                    <li><a href="/newspaper/">الرئيسية</a></li>
                    <li><a href="/newspaper/weather.php">حالة الطقس</a></li>
                    <li><a href="/newspaper/search.php">البحث</a></li>
                    <li><a href="/newspaper/login.php">لوحة الإدارة</a></li>
                </ul>
            </div>

            <!-- COLUMN 4: Contact information -->
            <div class="footer-col">
                <h3>تواصل معنا</h3>
                <ul class="footer-contact">
                    <!-- Team email addresses -->
                    <li><i class="fa-regular fa-envelope"></i> nazimdz2019@gmail.com</li>
                    <li><i class="fa-regular fa-envelope"></i> yahiabara91@gmail.com</li>
                    <li><i class="fa-regular fa-envelope"></i> midoukhalla50@gmail.com</li>
                    <li><i class="fa-regular fa-envelope"></i> abdenourounas@gmail.com</li>
                    <!-- Phone numbers wrapped in <bdi> to fix RTL display issues -->
                    <li><i class="fa-solid fa-mobile-screen-button"></i> <bdi>+213 782 258 693</bdi></li>
                    <li><i class="fa-solid fa-mobile-screen-button"></i> <bdi>+213 559 444 027</bdi></li>
                    <!-- Physical location -->
                    <li><i class="fa-solid fa-location-dot"></i> قالمة، الجزائر </li>
                    <!-- Availability -->
                    <li><i class="fa-regular fa-clock"></i> على مدار الساعة</li>
                </ul>
            </div>
        </div>

        <!-- Copyright bar at the bottom -->
        <div class="footer-bottom">
            <p>© <?= date('Y') ?> <strong>بلادنا اليوم</strong> — جميع الحقوق محفوظة | مشروع جامعي</p>
        </div>
    </div>
</footer>

<div class="reading-progress" id="reading-progress" style="width: 0%;"></div>

<button class="back-to-top" id="back-to-top" aria-label="العودة للأعلى">
    <i class="fa-solid fa-chevron-up"></i>
</button>

<script src="/newspaper/assets/js/main.js?v=3"></script>

<?php if (isset($loadWeatherJS) && $loadWeatherJS): ?>
    <!-- Weather widget JavaScript (fetches data from api/weather.php) -->
    <script src="/newspaper/assets/js/weather.js?v=2"></script>
<?php endif; ?>

<?php if (isset($loadCommentsJS) && $loadCommentsJS): ?>
    <!-- Comments system JavaScript (AJAX comment submission) -->
    <script src="/newspaper/assets/js/comments.js"></script>
<?php endif; ?>
</body>

</html>
