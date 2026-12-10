<?php
/** @var News $newsItem */
?>
<article>
    <a href="<?= e(SlugController::url($newsItem)) ?>"
        class="group flex items-start gap-4 no-underline">
        <div class="w-20 h-20 rounded-xl overflow-hidden shrink-0 bg-surface img-zoom">
            <img src="<?= e($newsItem->image) ?>"
                alt="<?= e($newsItem->title) ?>"
                class="w-full h-full object-cover block" width="80" height="80" loading="lazy" decoding="async">
        </div>

        <h4
            class="m-0 text-sm lg:text-base font-semibold leading-snug text-dark group-hover:text-secondary transition-colors line-clamp-3">
            <?= e($newsItem->title) ?>
        </h4>
    </a>
</article>
<?php unset($newsItem); ?>
