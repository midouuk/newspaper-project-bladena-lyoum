/**
 * LPOOZA GAMES — Releases & Deals Hub & Sidebar Mini Widget
 * Replaces weather.js with the same visual polish (gradient hero cards, store chips, smooth swapping).
 */

const STORE_META = {
    steam: { name: 'Steam', icon: 'fa-brands fa-steam', grad: 'linear-gradient(135deg, #1b2838 0%, #2a475e 100%)' },
    epic: { name: 'Epic Games', icon: 'fa-solid fa-bolt', grad: 'linear-gradient(135deg, #1f1c2c 0%, #3d346b 100%)' },
    gog: { name: 'GOG', icon: 'fa-solid fa-compact-disc', grad: 'linear-gradient(135deg, #4c1d95 0%, #7e22ce 100%)' },
    playstation: { name: 'PlayStation', icon: 'fa-brands fa-playstation', grad: 'linear-gradient(135deg, #003087 0%, #0070d1 100%)' },
    xbox: { name: 'Xbox', icon: 'fa-brands fa-xbox', grad: 'linear-gradient(135deg, #0e5a0e 0%, #107c10 100%)' },
    nintendo: { name: 'Nintendo', icon: 'fa-solid fa-gamepad', grad: 'linear-gradient(135deg, #99000d 0%, #e60012 100%)' },
    itch: { name: 'Itch.io', icon: 'fa-brands fa-itch-io', grad: 'linear-gradient(135deg, #a21d38 0%, #fa5c5c 100%)' },
};

const TYPE_LABELS = {
    free: { text: 'مجانية / هدية', icon: 'fa-solid fa-gift', cls: 'deal-badge-free' },
    deal: { text: 'عرض وتخفيض', icon: 'fa-solid fa-percent', cls: 'deal-badge-sale' },
    release: { text: 'إصدار بارز', icon: 'fa-solid fa-rocket', cls: 'deal-badge-release' },
};

function escapeDealsHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
}

function getStoreMeta(slug) {
    return STORE_META[slug] || { name: slug || 'Store', icon: 'fa-solid fa-gamepad', grad: 'linear-gradient(135deg, #2d1b69 0%, #5b3fd9 100%)' };
}

function buildDealsBaseUrl(path) {
    const base = (typeof window.LPOOZA_BASE_URL === 'string') ? window.LPOOZA_BASE_URL : '';
    return `${base}/${path.replace(/^\//, '')}`;
}

function renderFullDeals(container, items) {
    if (!items.length) {
        container.innerHTML = '<div class="deals-empty-state"><i class="fa-solid fa-gamepad"></i><p>لا توجد عروض أو إصدارات مطابقة لهذا الفلتر حالياً.</p></div>';
        return;
    }

    container.innerHTML = items.map(item => {
        const meta = getStoreMeta(item.store_slug);
        const typeInfo = TYPE_LABELS[item.item_type] || TYPE_LABELS.deal;
        const badgeRight = item.discount_pct === 100
            ? '<span class="deal-discount free" dir="ltr">FREE</span>'
            : (item.discount_pct > 0 ? `<span class="deal-discount" dir="ltr">-${item.discount_pct}%</span>` : '');
        const priceHtml = item.price_now
            ? `<div class="deal-price-row">
                    <span class="deal-price-now" dir="ltr">${escapeDealsHtml(item.price_now)}</span>
                    ${item.price_old ? `<span class="deal-price-old" dir="ltr">${escapeDealsHtml(item.price_old)}</span>` : ''}
               </div>`
            : '';
        const dateHtml = item.release_date
            ? `<span class="deal-date"><i class="fa-regular fa-calendar"></i> ${escapeDealsHtml(item.release_date)}</span>`
            : '';

        return `
        <article class="deal-card-full" style="--store-grad: ${meta.grad};">
            <div class="dcf-header" style="background: ${meta.grad};">
                <div class="dcf-store">
                    <i class="${meta.icon}"></i>
                    <span dir="ltr">${escapeDealsHtml(meta.name)}</span>
                </div>
                <div class="dcf-badges">
                    <span class="deal-type-pill ${typeInfo.cls}"><i class="${typeInfo.icon}"></i> ${typeInfo.text}</span>
                    ${badgeRight}
                </div>
            </div>
            <div class="dcf-body">
                <h3 class="dcf-title" dir="ltr">${escapeDealsHtml(item.title)}</h3>
                <p class="dcf-platform" dir="ltr"><i class="fa-solid fa-display"></i> ${escapeDealsHtml(item.platform)}</p>
                ${item.summary_ar ? `<p class="dcf-summary">${escapeDealsHtml(item.summary_ar)}</p>` : ''}
                <div class="dcf-meta">
                    ${priceHtml}
                    ${dateHtml}
                </div>
                <a href="${escapeDealsHtml(item.url)}" target="_blank" rel="noopener noreferrer" class="dcf-cta">
                    <span>افتح في <bdi dir="ltr">${escapeDealsHtml(meta.name)}</bdi></span>
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            </div>
        </article>`;
    }).join('');
}

function renderMiniDeals(container, items) {
    if (!items.length) {
        container.innerHTML = '<p class="deals-empty"><i class="fa-solid fa-gamepad"></i> لا تتوفر عروض حالياً</p>';
        return;
    }

    // Group first available item per store for interactive store chips
    const featured = items[0];
    const byStore = new Map();
    items.forEach(it => {
        if (!byStore.has(it.store_slug)) byStore.set(it.store_slug, it);
    });
    const chipsList = Array.from(byStore.values()).slice(0, 6);

    function mainCardContent(it) {
        const meta = getStoreMeta(it.store_slug);
        const typeInfo = TYPE_LABELS[it.item_type] || TYPE_LABELS.deal;
        const badge = it.discount_pct === 100
            ? '<span class="mini-deal-badge free" dir="ltr">FREE</span>'
            : (it.discount_pct > 0 ? `<span class="mini-deal-badge" dir="ltr">-${it.discount_pct}%</span>` : `<span class="mini-deal-badge">${typeInfo.text}</span>`);

        return {
            grad: meta.grad,
            html: `
                <div class="mini-main-top">
                    <div class="mini-icon-wrap"><i class="${meta.icon}"></i></div>
                    <div class="mini-store-wrap">
                        <span class="mini-store-name" dir="ltr">${escapeDealsHtml(meta.name)}</span>
                        <small class="mini-type-label">${typeInfo.text}</small>
                    </div>
                    ${badge}
                </div>
                <h4 class="mini-game-title" dir="ltr">${escapeDealsHtml(it.title)}</h4>
                ${it.summary_ar ? `<p class="mini-desc">${escapeDealsHtml(it.summary_ar)}</p>` : ''}
                <div class="mini-deal-footer">
                    <span class="mini-price" dir="ltr">${escapeDealsHtml(it.price_now || (it.release_date || ''))}</span>
                    <a href="${escapeDealsHtml(it.url)}" target="_blank" rel="noopener noreferrer" class="mini-open-btn">
                        فتح الرابط <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
            `,
        };
    }

    const first = mainCardContent(featured);
    const chipsHTML = chipsList.map(it => {
        const meta = getStoreMeta(it.store_slug);
        const encoded = escapeDealsHtml(JSON.stringify(it));
        return `
        <button type="button" class="city-chip store-mini-chip${it.id === featured.id ? ' active' : ''}" data-deal="${encoded}">
            <div class="chip-bg" style="background: ${meta.grad};"></div>
            <i class="${meta.icon} chip-icon"></i>
            <span class="chip-name" dir="ltr">${escapeDealsHtml(meta.name)}</span>
            <span class="chip-temp" dir="ltr">${it.discount_pct === 100 ? 'FREE' : (it.discount_pct > 0 ? `-${it.discount_pct}%` : 'NEW')}</span>
        </button>`;
    }).join('');

    container.innerHTML = `
        <div class="mini-main-card glass-card" style="background: ${first.grad};" id="mini-deal-card">
            ${first.html}
        </div>
        <div class="city-chips-scroll">${chipsHTML}</div>
    `;

    container.querySelectorAll('.store-mini-chip').forEach(chip => {
        chip.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.deal);
            const mainCard = document.getElementById('mini-deal-card');
            if (!mainCard) return;

            container.querySelectorAll('.store-mini-chip').forEach(c => c.classList.remove('active'));
            this.classList.add('active');

            const next = mainCardContent(data);
            mainCard.classList.add('card-switching-out');
            setTimeout(() => {
                mainCard.style.background = next.grad;
                mainCard.innerHTML = next.html;
                mainCard.classList.remove('card-switching-out');
                mainCard.classList.add('card-switching-in');
                setTimeout(() => mainCard.classList.remove('card-switching-in'), 400);
            }, 180);
        });
    });
}

async function fetchDeals(type = 'all', store = 'all') {
    const params = new URLSearchParams({ type, store });
    const response = await fetch(buildDealsBaseUrl(`api/deals.php?${params.toString()}`));
    if (!response.ok) throw new Error('HTTP ' + response.status);
    return response.json();
}

async function loadDealsHub() {
    const container = document.getElementById('deals-hub');
    if (!container) return;

    const loadingEl = document.getElementById('deals-loading');
    const isFullPage = container.classList.contains('deals-grid-full');
    const isMini = container.classList.contains('deals-mini');

    let activeType = 'all';
    let activeStore = 'all';

    async function refresh() {
        if (loadingEl) loadingEl.style.display = 'block';
        try {
            const data = await fetchDeals(activeType, activeStore);
            if (loadingEl) loadingEl.style.display = 'none';
            const items = Array.isArray(data.items) ? data.items : [];
            if (isFullPage) renderFullDeals(container, items);
            else if (isMini) renderMiniDeals(container, items);
        } catch (err) {
            console.error('Error loading deals:', err);
            if (loadingEl) {
                loadingEl.innerHTML = '<p class="deals-error"><i class="fa-solid fa-triangle-exclamation"></i> تعذر تحميل الإصدارات والعروض</p>';
            } else {
                container.innerHTML = '<p class="deals-error"><i class="fa-solid fa-triangle-exclamation"></i> خطأ في التحميل</p>';
            }
        }
    }

    if (isFullPage) {
        const typeBtns = document.querySelectorAll('#deals-type-filters .deals-filter-btn');
        const storeBtns = document.querySelectorAll('#deals-store-filters .store-filter-chip');

        typeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                typeBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeType = btn.dataset.type || 'all';
                refresh();
            });
        });

        storeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                storeBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeStore = btn.dataset.store || 'all';
                refresh();
            });
        });
    }

    refresh();
}

document.addEventListener('DOMContentLoaded', loadDealsHub);
