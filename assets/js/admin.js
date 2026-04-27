/**
 * لوحة الإدارة — Admin JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── تبديل الوضع الداكن / الفاتح ──
    const themeToggle = document.getElementById('admin-theme-toggle');
    if (themeToggle) {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const icon = themeToggle.querySelector('i');
        if (icon) {
            icon.className = currentTheme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        }

        themeToggle.addEventListener('click', () => {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const newTheme = isDark ? 'light' : 'dark';
            document.body.classList.add('theme-transition');
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            if (icon) {
                icon.className = newTheme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            }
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

    // ── مودال تأكيد مخصّص (يدعم نص زر مختلف) ──
    function showCustomConfirmModal(message, onConfirm, confirmText = 'تأكيد الحذف') {
        const overlay = document.createElement('div');
        overlay.className = 'custom-modal-overlay';
        const box = document.createElement('div');
        box.className = 'custom-modal-box';

        box.innerHTML = `
            <div class="custom-modal-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
            <div class="custom-modal-text">${message}</div>
            <div class="custom-modal-actions">
                <button class="custom-modal-btn custom-modal-cancel">إلغاء</button>
                <button class="custom-modal-btn custom-modal-confirm">${confirmText}</button>
            </div>
        `;

        overlay.appendChild(box);
        document.body.appendChild(overlay);
        requestAnimationFrame(() => overlay.classList.add('show'));

        const close = () => {
            overlay.classList.remove('show');
            setTimeout(() => overlay.remove(), 300);
        };

        box.querySelector('.custom-modal-cancel').addEventListener('click', close);
        box.querySelector('.custom-modal-confirm').addEventListener('click', () => {
            close();
            onConfirm();
        });
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) close();
        });
    }

    // ── تأكيد الحذف ──
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function (e) {
            if (!this.hasAttribute('onclick')) {
                e.preventDefault();
                showCustomConfirmModal(
                    'هل أنت متأكد أنك تريد الاستمرار في عملية الحذف؟ لا يمكن التراجع عن هذا الإجراء.',
                    () => {
                        if (this.tagName === 'A') {
                            window.location.href = this.href;
                        } else if (this.tagName === 'BUTTON') {
                            const form = this.closest('form');
                            if (form) {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = this.name || 'bulk_action';
                                input.value = this.value || 'delete';
                                form.appendChild(input);
                                form.submit();
                            }
                        }
                    }
                );
            }
        });
    });

    // ── تأكيد الرفض (رسالة مخصّصة) ──
    document.querySelectorAll('.btn-reject').forEach(btn => {
        btn.addEventListener('click', function (e) {
            if (!this.hasAttribute('onclick')) {
                e.preventDefault();
                showCustomConfirmModal(
                    'سيتم رفض طلب الكاتب ولن يتمكن من الوصول إلى لوحة التحكم. هل تريد الاستمرار؟',
                    () => {
                        if (this.tagName === 'A') {
                            window.location.href = this.href;
                        } else if (this.tagName === 'BUTTON') {
                            const form = this.closest('form');
                            if (form) {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = this.name || 'action';
                                input.value = this.value || 'reject';
                                form.appendChild(input);
                                form.submit();
                            }
                        }
                    },
                    'تأكيد الرفض'   // زر التأكيد يقول "تأكيد الرفض" بدلاً من "تأكيد الحذف"
                );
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

    // ── الإجراءات الجماعية ──
    const bulkBar = document.getElementById('bulk-bar');
    const bulkCount = document.getElementById('bulk-count');
    const selectAll = document.getElementById('select-all');
    const selectAllTh = document.getElementById('select-all-th');
    const checkboxes = document.querySelectorAll('.bulk-checkbox');

    if (bulkBar && checkboxes.length > 0) {
        function updateBulkUI() {
            const checked = document.querySelectorAll('.bulk-checkbox:checked');
            const count = checked.length;
            bulkBar.style.display = count > 0 ? 'flex' : 'none';
            if (bulkCount) bulkCount.textContent = `${count} محدد`;
            const allChecked = count === checkboxes.length;
            if (selectAll) selectAll.checked = allChecked;
            if (selectAllTh) selectAllTh.checked = allChecked;
        }

        checkboxes.forEach(cb => cb.addEventListener('change', updateBulkUI));

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = this.checked);
                if (selectAllTh) selectAllTh.checked = this.checked;
                updateBulkUI();
            });
        }

        if (selectAllTh) {
            selectAllTh.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = this.checked);
                if (selectAll) selectAll.checked = this.checked;
                updateBulkUI();
            });
        }
    }
});