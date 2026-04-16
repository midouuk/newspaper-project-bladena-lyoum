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
        const inputs = starsContainer.querySelectorAll('input[name="rating"]');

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

        inputs.forEach(input => {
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

    // ── تنقل إلى التعليقات عند النجاح ──
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        successAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => {
            successAlert.style.opacity = '0';
            successAlert.style.transition = 'opacity 0.5s ease';
            setTimeout(() => successAlert.remove(), 500);
        }, 5000);
    }
});
