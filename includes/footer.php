<!-- الفوتر -->
<footer class="site-footer">
    <div class="footer-wave">
        <svg viewBox="0 0 1440 100" preserveAspectRatio="none">
            <path d="M0,40 C360,100 720,0 1080,60 C1260,90 1380,50 1440,40 L1440,100 L0,100 Z" fill="currentColor"/>
        </svg>
    </div>
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col footer-about">
                <h3 class="footer-logo">بلادنا اليوم</h3>
                <p>موقع إخباري يومي شامل يغطي أهم الأحداث والمستجدات محلياً ودولياً. نلتزم بالمصداقية والموضوعية في نقل الخبر.</p>
                <div class="footer-social">
                    <a href="#" aria-label="فيسبوك" class="social-link">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                    </a>
                    <a href="#" aria-label="تويتر" class="social-link">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M23 3a10.9 10.9 0 0 1-3.14 1.53 4.48 4.48 0 0 0-7.86 3v1A10.66 10.66 0 0 1 3 4s-4 9 5 13a11.64 11.64 0 0 1-7 2c9 5 20 0 20-11.5a4.5 4.5 0 0 0-.08-.83A7.72 7.72 0 0 0 23 3z"/></svg>
                    </a>
                    <a href="#" aria-label="يوتيوب" class="social-link">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19.1c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/></svg>
                    </a>
                </div>
            </div>
            <div class="footer-col">
                <h3>التصنيفات</h3>
                <ul class="footer-links">
                    <?php foreach ($categories as $cat): ?>
                        <li><a href="/newspaper/category.php?slug=<?= $cat['slug'] ?>"><?= htmlspecialchars($cat['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer-col">
                <h3>روابط سريعة</h3>
                <ul class="footer-links">
                    <li><a href="/newspaper/">الرئيسية</a></li>
                    <li><a href="/newspaper/weather.php">حالة الطقس</a></li>
                    <li><a href="/newspaper/search.php">البحث</a></li>
                    <li><a href="/newspaper/login.php">لوحة الإدارة</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>تواصل معنا</h3>
                <ul class="footer-contact">
                    <li><i class="fa-regular fa-envelope"></i> contact@newspaper.dz</li>
                    <li><i class="fa-solid fa-mobile-screen-button"></i> +213 555 123 456</li>
                    <li><i class="fa-solid fa-location-dot"></i> الجزائر العاصمة، حسين داي</li>
                    <li><i class="fa-regular fa-clock"></i> على مدار الساعة</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© <?= date('Y') ?> <strong>بلادنا اليوم</strong> — جميع الحقوق محفوظة | مشروع جامعي</p>
        </div>
    </div>
</footer>

<!-- JavaScript -->
<script src="/newspaper/assets/js/main.js"></script>
<?php if (isset($loadWeatherJS) && $loadWeatherJS): ?>
<script src="/newspaper/assets/js/weather.js"></script>
<?php endif; ?>
<?php if (isset($loadCommentsJS) && $loadCommentsJS): ?>
<script src="/newspaper/assets/js/comments.js"></script>
<?php endif; ?>
</body>
</html>
