<?php
/** @var array $formula ['icon', 'title', 'description'] */
?>
<article class="flex flex-col items-center text-center gap-4">
    <img src="<?= e($formula['icon']) ?>"
        alt=""
        class="w-16 h-16 object-contain block brightness-0 invert"
        width="64" height="64" loading="lazy" aria-hidden="true">

    <h3 class="m-0 text-lg lg:text-xl font-bold text-white">
        <?= e($formula['title']) ?>
    </h3>

    <p class="m-0 text-small text-white leading-relaxed max-w-xs">
        <?= e($formula['description']) ?>
    </p>
</article>
<?php unset($formula); ?>

