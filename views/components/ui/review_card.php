<?php
/** @var Review $review */
$avatarSrc = $review->avatar !== '' ? $review->avatar : $review->image;
?>
<article class="flex flex-col justify-between gap-5 p-6 bg-white border border-gray-200 rounded-2xl">
    <div class="flex flex-col gap-4">
        <img src="<?= htmlspecialchars($avatarSrc, ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars($review->author, ENT_QUOTES, 'UTF-8') ?>"
            class="w-16 h-16 rounded-full object-cover block"
            width="64" height="64" loading="lazy" decoding="async">

        <p class="m-0 leading-relaxed text-small">
            <?= htmlspecialchars($review->content, ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div>
        <h3 class="m-0 mb-1 text-lg font-bold text-secondary">
            <?= htmlspecialchars($review->author, ENT_QUOTES, 'UTF-8') ?>
        </h3>

        <p class="m-0 mb-3 text-small text-secondary">
            <?= htmlspecialchars($review->customer_type, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <div class="flex items-center gap-1" aria-label="Đánh giá <?= $review->rating ?> trên 5 sao">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <img src="<?= IMAGES_URL ?>/icons/star.svg"
                    alt=""
                    class="w-4 h-4 block <?= $i <= $review->rating ? '' : 'opacity-25 grayscale' ?>"
                    width="16" height="16" loading="lazy" aria-hidden="true">
            <?php endfor; ?>
        </div>
    </div>
</article>
