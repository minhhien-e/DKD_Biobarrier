<?php
/** @var Category $category */
?>
<article class="relative overflow-hidden bg-white">
    <a href="<?= e(SlugController::url($category)) ?>" class="block no-underline text-inherit">
        <div class="w-full aspect-4/5 img-zoom">
            <img src="<?= e($category->image) ?>"
                alt="<?= e($category->name) ?>" width="400" height="500"
                loading="lazy" decoding="async">
        </div>

        <div class="absolute left-0 bottom-0 w-[82%] bg-white pt-5 pr-6 pb-2">
            <h3 class="mb-2.5 text-base lg:text-xl uppercase text-primary">
                <?= e($category->name) ?></h3>
            <p class="m-0 leading-relaxed"><?= e($category->description) ?></p>
        </div>
    </a>
</article>
