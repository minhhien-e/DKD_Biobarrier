/**
 * Reusable Infinite Horizontal Slider
 *
 * Usage:
 * <div class="infinite-slider" data-slider data-slider-step="1" data-slider-autoplay="0">
 *     <button type="button" class="infinite-slider-btn infinite-slider-prev" data-slider-prev>...</button>
 *     <div class="infinite-slider-track" data-slider-track>
 *         <!-- Any card items -->
 *     </div>
 *     <button type="button" class="infinite-slider-btn infinite-slider-next" data-slider-next>...</button>
 * </div>
 */
(function () {
    const cleanReveal = (el) => {
        el.classList.remove('motion-reveal');
        el.classList.add('is-visible');
        el.querySelectorAll('.motion-reveal').forEach((child) => {
            child.classList.remove('motion-reveal');
            child.classList.add('is-visible');
        });
    };

    const initInfiniteSlider = (slider) => {
        if (!slider || slider.dataset.sliderInit === 'true') return;

        const track = slider.querySelector('[data-slider-track]');
        if (!track) return;

        const originalItems = Array.from(track.children);
        if (originalItems.length < 2) return;

        slider.dataset.sliderInit = 'true';

        const prevBtn = slider.querySelector('[data-slider-prev]');
        const nextBtn = slider.querySelector('[data-slider-next]');
        const stepCount = Math.max(1, parseInt(slider.dataset.sliderStep || '1', 10) || 1);
        const autoplayMs = parseInt(slider.dataset.sliderAutoplay || '0', 10) || 0;

        // Ensure original items and clones are never stuck hidden by scroll-reveal
        originalItems.forEach(cleanReveal);

        const prependFrag = document.createDocumentFragment();
        const appendFrag = document.createDocumentFragment();
        originalItems.forEach((item) => {
            const before = item.cloneNode(true);
            before.setAttribute('aria-hidden', 'true');
            cleanReveal(before);
            prependFrag.appendChild(before);

            const after = item.cloneNode(true);
            after.setAttribute('aria-hidden', 'true');
            cleanReveal(after);
            appendFrag.appendChild(after);
        });

        track.insertBefore(prependFrag, track.firstChild);
        track.appendChild(appendFrag);

        const getGap = () => {
            const style = window.getComputedStyle(track);
            return parseFloat(style.columnGap || style.gap || '0') || 0;
        };

        const getStep = () => {
            const card = track.firstElementChild;
            return card ? card.getBoundingClientRect().width + getGap() : 300;
        };

        const getSetWidth = () => getStep() * originalItems.length;

        let isJumping = false;
        const jumpWithoutAnimation = (left) => {
            isJumping = true;
            track.style.scrollBehavior = 'auto';
            track.style.scrollSnapType = 'none';
            track.scrollLeft = left;
            requestAnimationFrame(() => {
                track.style.scrollBehavior = '';
                track.style.scrollSnapType = '';
                isJumping = false;
            });
        };

        const normalizeLoop = () => {
            if (isJumping) return;
            const setWidth = getSetWidth();
            if (setWidth <= 0) return;

            if (track.scrollLeft <= setWidth * 0.25) {
                jumpWithoutAnimation(track.scrollLeft + setWidth);
            } else if (track.scrollLeft >= setWidth * 1.75) {
                jumpWithoutAnimation(track.scrollLeft - setWidth);
            }
        };

        const slideBy = (direction) => {
            const setWidth = getSetWidth();
            if (setWidth <= 0) return;

            // Pre-normalize before smooth scroll if user clicks rapidly near edges
            if (direction < 0 && track.scrollLeft <= setWidth * 0.35) {
                jumpWithoutAnimation(track.scrollLeft + setWidth);
            } else if (direction > 0 && track.scrollLeft >= setWidth * 1.65) {
                jumpWithoutAnimation(track.scrollLeft - setWidth);
            }

            requestAnimationFrame(() => {
                track.scrollBy({
                    left: direction * getStep() * stepCount,
                    behavior: 'smooth',
                });
            });
        };

        // Start centered on the original set
        requestAnimationFrame(() => {
            jumpWithoutAnimation(getSetWidth());
        });

        let scrollTimer = null;
        track.addEventListener('scroll', () => {
            if (isJumping) return;
            window.clearTimeout(scrollTimer);
            scrollTimer = window.setTimeout(normalizeLoop, 120);
        }, { passive: true });

        track.addEventListener('scrollend', normalizeLoop, { passive: true });

        prevBtn?.addEventListener('click', () => slideBy(-1));
        nextBtn?.addEventListener('click', () => slideBy(1));

        let resizeTimer = null;
        window.addEventListener('resize', () => {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(normalizeLoop, 150);
        }, { passive: true });

        // Optional autoplay
        if (autoplayMs > 0) {
            let autoplayTimer = null;
            const startAutoplay = () => {
                stopAutoplay();
                autoplayTimer = window.setInterval(() => slideBy(1), autoplayMs);
            };
            const stopAutoplay = () => {
                if (autoplayTimer) {
                    window.clearInterval(autoplayTimer);
                    autoplayTimer = null;
                }
            };

            slider.addEventListener('mouseenter', stopAutoplay);
            slider.addEventListener('mouseleave', startAutoplay);
            slider.addEventListener('focusin', stopAutoplay);
            slider.addEventListener('focusout', startAutoplay);
            slider.addEventListener('touchstart', stopAutoplay, { passive: true });
            startAutoplay();
        }
    };

    window.initInfiniteSlider = initInfiniteSlider;

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-slider]').forEach(initInfiniteSlider);
    });
})();
