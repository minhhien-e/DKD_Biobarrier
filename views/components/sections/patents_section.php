<?php
/** @var ContentSection|null $patents */
if (!isset($patents) || $patents === null || !$patents->isVisible) {
    return;
}
?>
<section class="max-w-7xl mx-auto px-4">
    <div class="py-10 lg:py-14">
        <h2 class="mb-8 uppercase"><?= e($t('home.patents')) ?></h2>

        <div class="infinite-slider" data-slider>
            <button type="button" class="infinite-slider-btn infinite-slider-prev" data-slider-prev aria-label="<?= e($t('common.previous')) ?>">
                <img src="<?= IMAGES_URL ?>/icons/arrow.svg" alt="" width="18" height="18" aria-hidden="true">
            </button>

            <div class="infinite-slider-track" data-slider-track>
                <?php foreach ($patents->getMeta('items', []) as $patent): ?>
                    <div class="patent-card">
                        <div class="w-full aspect-3/4 img-zoom">
                            <img src="<?= e($patent['image']) ?>"
                                alt="<?= e($patent['title']) ?>"
                                class="w-full h-full object-cover block"
                                width="300" height="400" loading="eager" decoding="async">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="infinite-slider-btn infinite-slider-next" data-slider-next aria-label="<?= e($t('common.next')) ?>">
                <img src="<?= IMAGES_URL ?>/icons/arrow.svg" alt="" width="18" height="18" aria-hidden="true">
            </button>
        </div>
    </div>
</section>
