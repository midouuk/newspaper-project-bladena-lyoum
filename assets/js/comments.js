/**
 * نظام التعليقات — Comments JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.comment-form');
    if (!form) return;

    // ── نظام التقييم بالنجوم ──
    const starsContainer = document.getElementById('stars-input');
    if (starsContainer) {
        const labels = starsContainer.querySelectorAll('.star-label');
        const starInputs = starsContainer.querySelectorAll('input[name="rating"]');

        labels.forEach(label => {
            label.addEventListener('mouseenter', function () {
                const val = parseInt(this.dataset.value);
                labels.forEach(l => {
                    const v = parseInt(l.dataset.value);
                    l.style.color = v <= val ? '#d4a017' : '#ddd';
                    l.style.transform = v <= val ? 'scale(1.2)' : 'scale(1)';
                });
            });
        });

        starsContainer.addEventListener('mouseleave', function () {
            const checked = starsContainer.querySelector('input:checked');
            const checkedVal = checked ? parseInt(checked.value) : 0;
            labels.forEach(l => {
                const v = parseInt(l.dataset.value);
                l.style.color = v <= checkedVal ? '#d4a017' : '#ddd';
                l.style.transform = 'scale(1)';
            });
        });

        starInputs.forEach(input => {
            input.addEventListener('change', function () {
                const val = parseInt(this.value);
                labels.forEach(l => {
                    const v = parseInt(l.dataset.value);
                    l.style.color = v <= val ? '#d4a017' : '#ddd';
                });
            });
        });
    }

    // ── عداد حروف التعليق ──
    const textarea = form.querySelector('textarea[name="comment"]');
    if (textarea) {
        const counter = document.createElement('small');
        counter.className = 'char-counter';
        counter.style.color = '#95a5a6';
        textarea.parentNode.insertBefore(counter, textarea.nextSibling);

        textarea.addEventListener('input', function () {
            const len = this.value.length;
            counter.textContent = `${len} حرف`;
            if (len > 500) {
                counter.style.color = '#e74c3c';
            } else if (len > 300) {
                counter.style.color = '#f39c12';
            } else {
                counter.style.color = '#95a5a6';
            }
        });
    }

    // ── تأثير التركيز على الحقول ──
    const inputs = form.querySelectorAll('input, textarea');
    inputs.forEach(input => {
        input.addEventListener('focus', function () {
            this.parentElement.classList.add('focused');
        });
        input.addEventListener('blur', function () {
            this.parentElement.classList.remove('focused');
        });
    });

    // ── إرسال التعليق عبر AJAX ──
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const articleId = form.dataset.articleId;
        const name = form.querySelector('[name="name"]').value.trim();
        const email = form.querySelector('[name="email"]').value.trim();
        const comment = form.querySelector('[name="comment"]').value.trim();
        const ratingInput = form.querySelector('[name="rating"]:checked');
        const rating = ratingInput ? parseInt(ratingInput.value) : 0;
        const submitBtn = form.querySelector('.btn-submit');

        if (!name || !comment) {
            showAlert('يرجى ملء جميع الحقول المطلوبة', 'error');
            return;
        }

        // Disable button during request
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري الإرسال...';

        fetch('/newspaper/api/comments.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ article_id: articleId, name, email, comment, rating })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                appendComment(name, comment, rating);
                form.reset();
                // Reset stars UI
                if (starsContainer) {
                    starsContainer.querySelectorAll('.star-label').forEach(l => {
                        l.style.color = '#ddd';
                    });
                }
                // Update comment count
                const countEl = document.querySelector('.comments-count');
                if (countEl) {
                    const current = parseInt(countEl.textContent.replace(/[()]/g, '')) || 0;
                    countEl.textContent = `(${current + 1})`;
                }
            } else {
                showAlert(data.message, 'error');
            }
        })
        .catch(() => {
            showAlert('حدث خطأ في الاتصال، يرجى المحاولة لاحقاً', 'error');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'إرسال التعليق';
        });
    });

    // ── دوال مساعدة ──
    function showAlert(message, type) {
        // Remove existing alerts
        document.querySelectorAll('.comment-ajax-alert').forEach(el => el.remove());

        const alert = document.createElement('div');
        alert.className = `alert alert-${type} comment-ajax-alert`;
        alert.innerHTML = `<i class="fa-solid fa-${type === 'success' ? 'circle-check' : 'circle-xmark'}"></i> ${message}`;
        alert.style.animation = 'fadeIn 0.3s ease';
        form.parentNode.insertBefore(alert, form);

        if (type === 'success') {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        }
    }

    function appendComment(name, comment, rating) {
        const list = document.querySelector('.comments-list');
        if (!list) return;

        // Remove "no comments" placeholder if present
        const noComments = list.querySelector('.no-comments');
        if (noComments) noComments.remove();

        const initial = name.charAt(0);
        const starsHtml = rating > 0 
            ? `<div class="comment-stars">${'<i class="fa-solid fa-star" style="color:#f5a623;"></i>'.repeat(rating)}</div>` 
            : '';

        const card = document.createElement('div');
        card.className = 'comment-card';
        card.style.animation = 'fadeIn 0.4s ease';
        card.innerHTML = `
            <div class="comment-header">
                <div class="commenter-avatar">${initial}</div>
                <div class="commenter-info">
                    <strong>${escapeHtml(name)}</strong>
                    <span class="comment-date">الآن</span>
                </div>
                ${starsHtml}
            </div>
            <p class="comment-body">${escapeHtml(comment)}</p>
            <small style="color: var(--text-muted); font-size: 0.8rem;"><i class="fa-regular fa-clock"></i> بانتظار المراجعة</small>
        `;

        // Insert at the top of the list
        list.insertBefore(card, list.firstChild);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
