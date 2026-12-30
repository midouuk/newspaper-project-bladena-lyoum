// Public pages share this file; each feature checks for its own DOM nodes before running.
document.addEventListener('DOMContentLoaded', function () {

        const themeToggle = document.getElementById('theme-toggle');
    const root = document.documentElement;
    const currentTheme = localStorage.getItem('theme') || 'light';

    // Apply saved theme on page load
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

            // Add a CSS class for smooth color transition
            document.body.classList.add('theme-transition');

            // Apply the new theme
            root.setAttribute('data-theme', targetTheme);
            // Keep the visitor's theme choice consistent while moving between pages.
            localStorage.setItem('theme', targetTheme);

            // Remove the transition class after animation completes
            setTimeout(() => {
                document.body.classList.remove('theme-transition');
            }, 400);

            // Match the icon to the theme that will be applied after this click.
            themeToggle.innerHTML = targetTheme === 'dark' ? '<i class="fa-solid fa-sun"></i>' : '<i class="fa-solid fa-moon"></i>';
        });
    }

        const searchToggle = document.getElementById('search-toggle');
    const searchOverlay = document.getElementById('search-overlay');
    const searchClose = document.getElementById('search-close');
    const searchInput = document.getElementById('search-input-overlay');

    if (searchToggle && searchOverlay) {
        // Toggle search overlay visibility
        searchToggle.addEventListener('click', () => {
            searchOverlay.classList.toggle('active');
            // Auto-focus the search input when opened
            if (searchOverlay.classList.contains('active') && searchInput) {
                setTimeout(() => searchInput.focus(), 100);
            }
        });

        // Close button handler
        if (searchClose) {
            searchClose.addEventListener('click', () => {
                searchOverlay.classList.remove('active');
            });
        }

        // Close with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                searchOverlay.classList.remove('active');
            }
        });
    }

        const menuToggle = document.getElementById('mobile-menu-toggle');
    const mainNav = document.getElementById('main-nav');

    if (menuToggle && mainNav) {
        // responsive.css styles this overlay once it is inserted beside the drawer.
        const overlay = document.createElement('div');
        overlay.className = 'nav-overlay';
        document.body.appendChild(overlay);

        // Toggle the menu and overlay on button click
        menuToggle.addEventListener('click', () => {
            mainNav.classList.toggle('open');
            overlay.classList.toggle('active');
            // Prevent body scrolling when menu is open
            document.body.style.overflow = mainNav.classList.contains('open') ? 'hidden' : '';
        });

        // Close the menu when clicking the overlay
        overlay.addEventListener('click', () => {
            mainNav.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }

        const headerWrap = document.getElementById('site-header-wrap');
    const backToTop = document.getElementById('back-to-top');
    const progressBar = document.getElementById('reading-progress');

    if (headerWrap || backToTop || progressBar) {
        window.addEventListener('scroll', () => {
            const scrollY = window.pageYOffset;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;

            // Header: add/remove shadow class based on scroll position
            if (headerWrap) {
                if (scrollY > 50) {
                    headerWrap.classList.add('scrolled');
                } else {
                    headerWrap.classList.remove('scrolled');
                }
            }

            // Back-to-top: show/hide based on scroll position
            if (backToTop) {
                if (scrollY > 400) {
                    backToTop.classList.add('visible');
                } else {
                    backToTop.classList.remove('visible');
                }
            }

            // Progress bar: update width based on scroll percentage
            if (progressBar && docHeight > 0) {
                const progress = (scrollY / docHeight) * 100;
                progressBar.style.width = Math.min(progress, 100) + '%';
            }
        }, { passive: true }); // passive: true for better scroll performance
    }

    // Back-to-top button: smooth scroll to top when clicked
    if (backToTop) {
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

        // Uses the Intersection Observer API for performant scroll animations.
    // This is much better for performance than listening to the 'scroll' event
    // because it runs asynchronously and avoids layout thrashing.
    const cards = document.querySelectorAll('.news-card, .weather-card, .sidebar-widget');
    if ('IntersectionObserver' in window && cards.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    // Stagger the animation for each card
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 50);
                    // Stop observing once animated
                    observer.unobserve(entry.target);
                }
            });
        // threshold: 0.1 means the callback fires when 10% of the element is visible
        // rootMargin: '30px' triggers slightly before the element enters the viewport
        }, { threshold: 0.1, rootMargin: '30px' });

        // Set initial hidden state and start observing each card
        cards.forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(card);
        });
    }

        const ticker = document.getElementById('ticker-content');
    if (ticker) {
        ticker.addEventListener('mouseenter', () => {
            ticker.style.animationPlayState = 'paused';
        });
        ticker.addEventListener('mouseleave', () => {
            ticker.style.animationPlayState = 'running';
        });
    }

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

        /**
         * Navigate to a specific slide by index.
         * Handles wrapping: going past the last slide returns to the first.
         * @param {number} index - The target slide index
         */
        function goToSlide(index) {
            if (index < 0) index = totalSlides - 1;  // Wrap to last slide
            if (index >= totalSlides) index = 0;       // Wrap to first slide
            currentSlide = index;

            // Move the carousel track using CSS transform (positive direction for RTL)
            const track = document.getElementById('carousel-track');
            track.style.transform = `translateX(${currentSlide * 100}%)`;

            // Update dot indicators (highlight the active one)
            dots.forEach((dot, i) => {
                dot.classList.toggle('active', i === currentSlide);
            });
        }

        // Previous/Next button click handlers
        prevBtn.addEventListener('click', () => goToSlide(currentSlide - 1));
        nextBtn.addEventListener('click', () => goToSlide(currentSlide + 1));

        // Dot click handlers
        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                goToSlide(parseInt(dot.dataset.index));
            });
        });

        // Keyboard navigation (arrow keys)
        // Note: directions are swapped for RTL layout
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') goToSlide(currentSlide - 1);
            if (e.key === 'ArrowLeft') goToSlide(currentSlide + 1);
        });

        // Touch/Swipe support for mobile devices
        let touchStartX = 0;
        // Store the starting X position so touchend can decide whether a swipe occurred.
        carousel.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true }); // passive: true tells the browser this handler won't call preventDefault()
        carousel.addEventListener('touchend', (e) => {
            const diff = touchStartX - e.changedTouches[0].screenX;
            // Only trigger if swipe distance is more than 50px
            if (Math.abs(diff) > 50) {
                goToSlide(diff > 0 ? currentSlide + 1 : currentSlide - 1);
            }
        }, { passive: true });

        // Auto-play: advance every 6 seconds, pause on hover
        let autoPlay = setInterval(() => goToSlide(currentSlide + 1), 6000);
        carousel.addEventListener('mouseenter', () => clearInterval(autoPlay));
        carousel.addEventListener('mouseleave', () => {
            autoPlay = setInterval(() => goToSlide(currentSlide + 1), 6000);
        });
    }
});
