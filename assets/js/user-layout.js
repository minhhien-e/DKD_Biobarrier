document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-slider]').forEach((slider) => {
        const track = slider.querySelector('[data-slider-track]');
        const prevBtn = slider.querySelector('[data-slider-prev]');
        const nextBtn = slider.querySelector('[data-slider-next]');

        if (!track) return;

        const originalItems = Array.from(track.children);
        if (originalItems.length < 2) return;

        // Nhân bản danh sách ở đầu và cuối để trượt vô tận 2 chiều mượt mà
        const prependFrag = document.createDocumentFragment();
        const appendFrag = document.createDocumentFragment();
        originalItems.forEach((item) => {
            const before = item.cloneNode(true);
            before.setAttribute('aria-hidden', 'true');
            prependFrag.appendChild(before);

            const after = item.cloneNode(true);
            after.setAttribute('aria-hidden', 'true');
            appendFrag.appendChild(after);
        });
        track.insertBefore(prependFrag, track.firstChild);
        track.appendChild(appendFrag);

        const getGap = () => {
            const style = window.getComputedStyle(track);
            return parseFloat(style.columnGap || style.gap || '20') || 20;
        };

        const getStep = () => {
            const card = track.firstElementChild;
            return card ? card.getBoundingClientRect().width + getGap() : 300;
        };

        const getSetWidth = () => getStep() * originalItems.length;

        const jumpWithoutAnimation = (left) => {
            const prevBehavior = track.style.scrollBehavior;
            track.style.scrollBehavior = 'auto';
            track.scrollLeft = left;
            track.style.scrollBehavior = prevBehavior;
        };

        // Đặt vị trí ban đầu vào nhóm gốc ở giữa
        requestAnimationFrame(() => {
            jumpWithoutAnimation(getSetWidth());
        });

        let scrollTimer = null;
        const normalizeLoop = () => {
            const setWidth = getSetWidth();
            if (setWidth <= 0) return;

            if (track.scrollLeft <= setWidth * 0.25) {
                jumpWithoutAnimation(track.scrollLeft + setWidth);
            } else if (track.scrollLeft >= setWidth * 1.75) {
                jumpWithoutAnimation(track.scrollLeft - setWidth);
            }
        };

        track.addEventListener('scroll', () => {
            clearTimeout(scrollTimer);
            scrollTimer = setTimeout(normalizeLoop, 120);
        }, { passive: true });

        prevBtn?.addEventListener('click', () => {
            track.scrollBy({ left: -getStep(), behavior: 'smooth' });
        });

        nextBtn?.addEventListener('click', () => {
            track.scrollBy({ left: getStep(), behavior: 'smooth' });
        });
    });
});


// Mobile & Tablet Header Drawer
document.addEventListener('DOMContentLoaded', () => {
    const openBtn = document.querySelector('[data-menu-open]');
    const closeBtn = document.querySelector('[data-menu-close]');
    const drawer = document.querySelector('[data-menu-drawer]');
    const overlay = document.querySelector('[data-menu-overlay]');

    if (!openBtn || !drawer || !overlay) return;

    const setOpen = (isOpen) => {
        drawer.classList.toggle('is-open', isOpen);
        overlay.classList.toggle('is-open', isOpen);
        openBtn.setAttribute('aria-expanded', String(isOpen));
        document.body.style.overflow = isOpen ? 'hidden' : '';
    };

    openBtn.addEventListener('click', () => setOpen(true));
    closeBtn?.addEventListener('click', () => setOpen(false));
    overlay.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
            setOpen(false);
        }
    });
});


// About Journey Timeline
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-timeline]').forEach((root) => {
        const items = JSON.parse(root.getAttribute('data-timeline-items') || '[]');
        if (!items.length) return;

        let current = 0;
        const yearEl = root.querySelector('[data-timeline-year]');
        const titleEl = root.querySelector('[data-timeline-title]');
        const paraWrap = root.querySelector('[data-timeline-paragraphs]');
        const imgEl = root.querySelector('[data-timeline-image]');
        const dots = Array.from(root.querySelectorAll('[data-timeline-dot]'));
        const prevBtn = root.querySelector('[data-timeline-prev]');
        const nextBtn = root.querySelector('[data-timeline-next]');

        const render = (index) => {
            current = (index + items.length) % items.length;
            const item = items[current];

            if (yearEl) yearEl.textContent = item.year || '';
            if (titleEl) titleEl.textContent = item.title || '';
            if (imgEl && item.image) {
                imgEl.src = item.image;
                imgEl.alt = item.title || 'Hành trình DKD';
            }
            if (paraWrap) {
                paraWrap.innerHTML = '';
                (item.paragraphs || []).forEach((text) => {
                    const p = document.createElement('p');
                    p.className = 'm-0 text-white leading-relaxed';
                    p.textContent = text;
                    paraWrap.appendChild(p);
                });
            }

            dots.forEach((dot, idx) => {
                const isActive = idx === current;
                dot.classList.toggle('opacity-100', isActive);
                dot.classList.toggle('font-bold', isActive);
                dot.classList.toggle('opacity-80', !isActive);
                dot.classList.toggle('font-medium', !isActive);

                const tick = dot.querySelector('[data-timeline-tick]');
                if (tick) {
                    tick.classList.toggle('w-1', isActive);
                    tick.classList.toggle('w-[1px]', !isActive);
                    tick.classList.toggle('opacity-75', !isActive);
                }
            });
        };

        dots.forEach((dot, idx) => dot.addEventListener('click', () => render(idx)));
        prevBtn?.addEventListener('click', () => render(current - 1));
        nextBtn?.addEventListener('click', () => render(current + 1));
    });
});


// Product Detail Gallery Switcher
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-product-gallery]').forEach((gallery) => {
        const mainImg = gallery.querySelector('[data-gallery-main]');
        const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
        if (!mainImg || !thumbs.length) return;

        thumbs.forEach((btn) => {
            btn.addEventListener('click', () => {
                const src = btn.getAttribute('data-gallery-thumb');
                if (src) mainImg.src = src;

                thumbs.forEach((t) => {
                    const isActive = t === btn;
                    t.classList.toggle('border-gray-900', isActive);
                    t.classList.toggle('ring-1', isActive);
                    t.classList.toggle('ring-gray-900', isActive);
                    t.classList.toggle('border-gray-300', !isActive);
                    t.classList.toggle('opacity-80', !isActive);
                });
            });
        });
    });
});


// Expandable Product Description (Xem thêm / Thu gọn)
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-expandable]').forEach((wrap) => {
        const btn = wrap.querySelector('[data-expandable-btn]');
        const label = wrap.querySelector('[data-expandable-label]');
        if (!btn) return;

        btn.addEventListener('click', () => {
            const expanded = wrap.classList.toggle('is-expanded');
            btn.setAttribute('aria-expanded', String(expanded));
            if (label) {
                label.textContent = expanded ? 'Thu gọn' : 'Xem thêm bài viết';
            }
        });
    });
});
