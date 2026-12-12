<?php
/** @var Review $review */
$avatarSrc = $review->avatar !== '' ? $review->avatar : $review->image;
?>
<article class="flex flex-col justify-between gap-5 p-6 bg-white border border-gray-200 rounded-2xl">
    <div class="flex flex-col gap-4">
        <?php if ($avatarSrc !== ''): ?>
            <img src="<?= e($avatarSrc) ?>"
                alt="<?= e($review->author) ?>"
                class="w-16 h-16 rounded-full object-cover block"
                width="64" height="64" loading="lazy" decoding="async">
        <?php endif; ?>

        <p class="m-0 leading-relaxed text-small">
            <?= e($review->getContentText()) ?>
        </p>
    </div>

    <div>
        <h3 class="m-0 mb-1 text-lg font-bold text-secondary">
            <?= e($review->author) ?>
        </h3>

        <p class="m-0 mb-3 text-small text-secondary">
            <?= e($review->customer_type) ?>
        </p>

        <div class="flex items-center gap-1" aria-label="<?= e($t('common.reviews.rating', ['rating' => $review->rating])) ?>">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <img src="<?= IMAGES_URL ?>/icons/star.svg"
                    alt=""
                    class="w-4 h-4 block <?= $i <= $review->rating ? '' : 'opacity-25 grayscale' ?>"
                    width="16" height="16" loading="lazy" aria-hidden="true">
            <?php endfor; ?>
        </div>
    </div>
</article>

