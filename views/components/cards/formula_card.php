<?php
/** @var array $formula ['icon', 'title', 'description'] */
?>
<article class="flex flex-col items-center text-center gap-4">
    <img src="<?= htmlspecialchars($formula['icon'], ENT_QUOTES, 'UTF-8') ?>"
        alt=""
        class="w-16 h-16 object-contain block brightness-0 invert"
        width="64" height="64" loading="lazy" aria-hidden="true">

    <h3 class="m-0 text-lg lg:text-xl font-bold text-white">
        <?= htmlspecialchars($formula['title'], ENT_QUOTES, 'UTF-8') ?>
    </h3>

    <p class="m-0 text-small text-white leading-relaxed max-w-xs">
        <?= htmlspecialchars($formula['description'], ENT_QUOTES, 'UTF-8') ?>
    </p>
</article>
<?php unset($formula); ?>
