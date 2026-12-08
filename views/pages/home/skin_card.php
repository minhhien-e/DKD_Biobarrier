<?php
/** @var Category $category */
?>
<article class="relative overflow-hidden bg-white">
    <a href="<?= htmlspecialchars($category->getUrl(), ENT_QUOTES, 'UTF-8') ?>" class="block no-underline text-inherit">
        <div class="w-full aspect-4/5 img-zoom">
            <img src="<?= htmlspecialchars($category->image, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($category->name, ENT_QUOTES, 'UTF-8') ?>" width="400" height="500"
                loading="lazy" decoding="async">
        </div>

        <div class="absolute left-0 bottom-0 w-[82%] bg-white pt-5 pr-6 pb-2">
            <h3 class="mb-2.5 text-base lg:text-xl uppercase text-primary">
                <?= htmlspecialchars($category->name, ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="m-0 leading-relaxed"><?= htmlspecialchars($category->description, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </a>
</article>