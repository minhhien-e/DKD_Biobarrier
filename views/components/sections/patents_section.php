<?php
/** @var ContentSection $patents */
?>
<section class="max-w-7xl mx-auto px-4">
    <div class="py-10 lg:py-14">
        <h2 class="mb-8 uppercase">Bằng sáng chế</h2>

        <div class="patent-slider-wrap" data-slider>
            <button type="button" class="patent-nav-btn patent-nav-prev" data-slider-prev aria-label="Trước">
                <img src="<?= IMAGES_URL ?>/icons/arrow.svg" alt="" width="18" height="18" aria-hidden="true">
            </button>

            <div class="patent-track" data-slider-track>
                <?php foreach ($patents->getMeta('items', []) as $patent): ?>
                    <div class="patent-card">
                        <div class="w-full aspect-3/4 img-zoom">
                            <img src="<?= htmlspecialchars($patent['image'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($patent['title'], ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full h-full object-cover block"
                                width="300" height="400" loading="lazy" decoding="async">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="patent-nav-btn patent-nav-next" data-slider-next aria-label="Tiếp">
                <img src="<?= IMAGES_URL ?>/icons/arrow.svg" alt="" width="18" height="18" aria-hidden="true">
            </button>
        </div>
    </div>
</section>
