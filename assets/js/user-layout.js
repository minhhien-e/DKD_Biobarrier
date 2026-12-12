document.addEventListener('DOMContentLoaded', () => {
    const activeLanguage = document.documentElement.lang;
    const formMessages = document.querySelector('#main-content')?.dataset;
    const searchToggle = document.querySelector('[data-search-toggle]');
    const searchForm = document.querySelector('[data-site-search]');
    const searchInput = document.querySelector('#site-search-input');
    searchToggle?.addEventListener('click', () => {
        const open = searchForm?.hasAttribute('hidden');
        if (!searchForm) return;
        searchForm.toggleAttribute('hidden', !open);
        searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) searchInput?.focus();
    });

    document.querySelectorAll('form[action*="/tu-van-san-pham"], form[action*="/dang-ky-nhan-tin"]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                const response = await fetch(form.action, {
                    method: form.method || 'POST',
                    body: new FormData(form),
                    headers: {
                        Accept: 'application/problem+json, text/html',
                        'Accept-Language': activeLanguage,
                    },
                });

                if (!response.ok) {
                    const problem = await response.json();
                    const error = form.querySelector('[data-form-error]') || document.createElement('p');
                    error.dataset.formError = 'true';
                    error.className = 'form-error';
                    error.textContent = problem.detail || formMessages?.invalidFormMessage || '';
                    form.prepend(error);
                    return;
                }

                window.location.assign(response.url);
            } catch (error) {
                const message = document.createElement('p');
                message.className = 'form-error';
                message.textContent = formMessages?.networkErrorMessage || '';
                form.prepend(message);
            }
        });
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.documentElement.classList.add('motion-ready');

    if (!reduceMotion && 'IntersectionObserver' in window) {
        const revealItems = document.querySelectorAll('main > section, .product-card');
        revealItems.forEach((item) => item.classList.add('motion-reveal'));

        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -32px' });

        revealItems.forEach((item) => revealObserver.observe(item));
    }
});

// Header elevation while scrolling.
document.addEventListener('scroll', () => {
    document.querySelector('.site-header')?.classList.toggle('is-scrolled', window.scrollY > 12);
}, { passive: true });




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

        const animatedEls = [yearEl, titleEl, paraWrap, imgEl].filter(Boolean);
        animatedEls.forEach((el) => {
            el.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
        });

        const applyContent = (item) => {
            if (yearEl) yearEl.textContent = item.year || '';
            if (titleEl) titleEl.textContent = item.title || '';
            if (imgEl && item.image) {
                imgEl.src = item.image;
                imgEl.alt = item.title || root.dataset.timelineImageLabel;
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

        let switchTimer = null;
        const render = (index, direction = 1) => {
            const nextIndex = (index + items.length) % items.length;
            const dir = direction >= 0 ? 1 : -1;
            current = nextIndex;
            const item = items[current];

            // Trượt nội dung cũ ra theo hướng chuyển (trái <-> phải)
            animatedEls.forEach((el) => {
                el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
                el.style.opacity = '0';
                el.style.transform = `translateX(${-dir * 32}px)`;
            });

            clearTimeout(switchTimer);
            switchTimer = setTimeout(() => {
                applyContent(item);

                // Đặt nội dung mới ở phía đối diện rồi trượt mượt vào giữa
                animatedEls.forEach((el) => {
                    el.style.transition = 'none';
                    el.style.transform = `translateX(${dir * 32}px)`;
                });

                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        animatedEls.forEach((el) => {
                            el.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
                            el.style.opacity = '1';
                            el.style.transform = 'translateX(0)';
                        });
                    });
                });
            }, 240);
        };

        let autoTimer = null;
        const startAuto = () => {
            clearInterval(autoTimer);
            autoTimer = setInterval(() => render(current + 1, 1), 4500);
        };
        const stopAuto = () => clearInterval(autoTimer);

        dots.forEach((dot, idx) => dot.addEventListener('click', () => {
            if (idx === current) return;
            render(idx, idx > current ? 1 : -1);
            startAuto();
        }));
        prevBtn?.addEventListener('click', () => {
            render(current - 1, -1);
            startAuto();
        });
        nextBtn?.addEventListener('click', () => {
            render(current + 1, 1);
            startAuto();
        });

        root.addEventListener('mouseenter', stopAuto);
        root.addEventListener('mouseleave', startAuto);

        startAuto();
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
                if (src && src !== mainImg.src) {
                    mainImg.classList.add('is-changing');
                    const showImage = () => {
                        mainImg.src = src;
                        mainImg.classList.remove('is-changing');
                    };
                    mainImg.addEventListener('transitionend', showImage, { once: true });
                    window.setTimeout(showImage, 220);
                }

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
                label.textContent = expanded ? btn.dataset.collapseLabel : btn.dataset.expandLabel;
            }
        });
    });
});
