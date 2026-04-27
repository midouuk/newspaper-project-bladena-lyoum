/**
 * بلادنا اليوم — JavaScript الرئيسي
 * Main Frontend JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // ── Dark Mode Toggle ──
    const themeToggle = document.getElementById('theme-toggle');
    const root = document.documentElement;
    const currentTheme = localStorage.getItem('theme') || 'light';

    if (currentTheme === 'dark') {
        root.setAttribute('data-theme', 'dark');
        if (themeToggle) themeToggle.innerHTML = '<i class="fa-solid fa-sun"></i>';
    }

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            let targetTheme = 'light';
            if (root.getAttribute('data-theme') !== 'dark') {
                targetTheme = 'dark';
            }

            // Apply transition class
            document.body.classList.add('theme-transition');

            root.setAttribute('data-theme', targetTheme);
            localStorage.setItem('theme', targetTheme);

            // Remove transition class after animation resolves
            setTimeout(() => {
                document.body.classList.remove('theme-transition');
            }, 400);
            themeToggle.innerHTML = targetTheme === 'dark' ? '<i class="fa-solid fa-sun"></i>' : '<i class="fa-solid fa-moon"></i>';
        });
    }

    // ── شريط البحث ──
    const searchToggle = document.getElementById('search-toggle');
    const searchOverlay = document.getElementById('search-overlay');
    const searchClose = document.getElementById('search-close');
    const searchInput = document.getElementById('search-input-overlay');

    if (searchToggle && searchOverlay) {
        searchToggle.addEventListener('click', () => {
            searchOverlay.classList.toggle('active');
            if (searchOverlay.classList.contains('active') && searchInput) {
                setTimeout(() => searchInput.focus(), 100);
            }
        });

        if (searchClose) {
            searchClose.addEventListener('click', () => {
                searchOverlay.classList.remove('active');
            });
        }

        // إغلاق بالضغط على Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                searchOverlay.classList.remove('active');
            }
        });
    }

    // ── القائمة الجانبية للموبايل ──
    const menuToggle = document.getElementById('mobile-menu-toggle');
    const mainNav = document.getElementById('main-nav');

    if (menuToggle && mainNav) {
        // إنشاء overlay
        const overlay = document.createElement('div');
        overlay.className = 'nav-overlay';
        document.body.appendChild(overlay);

        menuToggle.addEventListener('click', () => {
            mainNav.classList.toggle('open');
            overlay.classList.toggle('active');
            document.body.style.overflow = mainNav.classList.contains('open') ? 'hidden' : '';
        });

        overlay.addEventListener('click', () => {
            mainNav.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }

    // ── تأثير التمرير على الهيدر ──
    const headerWrap = document.getElementById('site-header-wrap');
    const backToTop = document.getElementById('back-to-top');
    const progressBar = document.getElementById('reading-progress');

    if (headerWrap || backToTop || progressBar) {
        window.addEventListener('scroll', () => {
            const scrollY = window.pageYOffset;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;

            // Header shadow
            if (headerWrap) {
                if (scrollY > 50) {
                    headerWrap.classList.add('scrolled');
                } else {
                    headerWrap.classList.remove('scrolled');
                }
            }

            // Back to top button
            if (backToTop) {
                if (scrollY > 400) {
                    backToTop.classList.add('visible');
                } else {
                    backToTop.classList.remove('visible');
                }
            }

            // Reading progress bar
            if (progressBar && docHeight > 0) {
                const progress = (scrollY / docHeight) * 100;
                progressBar.style.width = Math.min(progress, 100) + '%';
            }
        }, { passive: true });
    }

    // Back to top click
    if (backToTop) {
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // ── تأثير ظهور البطاقات ──
    const cards = document.querySelectorAll('.news-card, .weather-card, .sidebar-widget');
    if ('IntersectionObserver' in window && cards.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 50);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '30px' });

        cards.forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(card);
        });
    }

    // ── شريط الأخبار العاجلة — إيقاف عند التمرير ──
    const ticker = document.getElementById('ticker-content');
    if (ticker) {
        ticker.addEventListener('mouseenter', () => {
            ticker.style.animationPlayState = 'paused';
        });
        ticker.addEventListener('mouseleave', () => {
            ticker.style.animationPlayState = 'running';
        });
    }

    // ── تنقل سلس للروابط الداخلية ──
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    const carousel = document.getElementById('trending-carousel');
    const prevBtn = document.getElementById('trending-prev');
    const nextBtn = document.getElementById('trending-next');
    const dotsContainer = document.getElementById('carousel-dots');

    if (carousel && prevBtn && nextBtn && dotsContainer) {
        const slides = carousel.querySelectorAll('.carousel-slide');
        const dots = dotsContainer.querySelectorAll('.carousel-dot');
        let currentSlide = 0;
        const totalSlides = slides.length;


        function goToSlide(index) {
            if (index < 0) index = totalSlides - 1;
            if (index >= totalSlides) index = 0;
            currentSlide = index;

            // Use CSS transform on the track, not scrollLeft
            const track = document.getElementById('carousel-track');
            track.style.transform = `translateX(${currentSlide * 100}%)`;

            dots.forEach((dot, i) => {
                dot.classList.toggle('active', i === currentSlide);
            });
        }

        prevBtn.addEventListener('click', () => goToSlide(currentSlide - 1));
        nextBtn.addEventListener('click', () => goToSlide(currentSlide + 1));

        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                goToSlide(parseInt(dot.dataset.index));
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') goToSlide(currentSlide - 1);
            if (e.key === 'ArrowLeft') goToSlide(currentSlide + 1);
        });

        let touchStartX = 0;
        carousel.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });
        carousel.addEventListener('touchend', (e) => {
            const diff = touchStartX - e.changedTouches[0].screenX;
            if (Math.abs(diff) > 50) {
                goToSlide(diff > 0 ? currentSlide + 1 : currentSlide - 1);
            }
        }, { passive: true });

        let autoPlay = setInterval(() => goToSlide(currentSlide + 1), 6000);
        carousel.addEventListener('mouseenter', () => clearInterval(autoPlay));
        carousel.addEventListener('mouseleave', () => {
            autoPlay = setInterval(() => goToSlide(currentSlide + 1), 6000);
        });
    }
});
