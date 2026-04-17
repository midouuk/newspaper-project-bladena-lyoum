/**
 * لوحة الإدارة — Admin JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── تبديل الوضع الداكن / الفاتح ──
    const themeToggle = document.getElementById('admin-theme-toggle');
    if (themeToggle) {
        // Set initial icon
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const icon = themeToggle.querySelector('i');
        if (icon) {
            icon.className = currentTheme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        }

        themeToggle.addEventListener('click', () => {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const newTheme = isDark ? 'light' : 'dark';

            // Smooth transition
            document.body.classList.add('theme-transition');

            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);

            // Update icon
            if (icon) {
                icon.className = newTheme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            }

            // Remove transition class after animation completes
            setTimeout(() => document.body.classList.remove('theme-transition'), 500);
        });
    }

    // ── تبديل الشريط الجانبي ──
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('admin-sidebar');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });

        // إغلاق عند النقر خارج الشريط
        document.addEventListener('click', (e) => {
            if (sidebar.classList.contains('open') &&
                !sidebar.contains(e.target) &&
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // ── معاينة الصورة قبل الرفع ──
    const imageInput = document.getElementById('image-input');
    const imagePreview = document.getElementById('image-preview');

    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    imagePreview.innerHTML = `<img src="${e.target.result}" alt="معاينة الصورة">`;
                };
                reader.readAsDataURL(file);
            } else {
                imagePreview.innerHTML = '';
            }
        });
    }

    // ── تأكيد الحذف ──
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function (e) {
            if (!this.hasAttribute('onclick')) {
                if (!confirm('هل أنت متأكد من هذا الإجراء؟')) {
                    e.preventDefault();
                }
            }
        });
    });

    // ── تأثير على بطاقات الإحصائيات ──
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('mouseenter', function () {
            this.style.transform = 'translateY(-4px) scale(1.02)';
        });
        card.addEventListener('mouseleave', function () {
            this.style.transform = '';
        });
    });

    // ── إخفاء التنبيهات تلقائياً ──
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            alert.style.transition = 'all 0.4s ease';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });

    // ── عداد حروف في محرر المقال ──
    const contentTextarea = document.getElementById('content');
    if (contentTextarea) {
        const counter = document.createElement('small');
        counter.style.cssText = 'display:block;text-align:left;direction:ltr;color:#95a5a6;margin-top:4px;font-size:0.78rem;';
        contentTextarea.parentNode.insertBefore(counter, contentTextarea.nextSibling);
        
        function updateCounter() {
            const words = contentTextarea.value.trim().split(/\s+/).filter(Boolean).length;
            const chars = contentTextarea.value.length;
            counter.textContent = `${chars} حرف | ${words} كلمة`;
        }
        
        contentTextarea.addEventListener('input', updateCounter);
        updateCounter();
    }
});
