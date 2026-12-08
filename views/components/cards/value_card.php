<?php
/** @var array $value ['icon', 'title', 'description'] */
?>
<article class="relative pl-6 py-2 border-l border-gray-200 flex flex-col gap-3">
    <span class="absolute top-6 w-[3px] h-14 bg-secondary" style="left: -2px;" aria-hidden="true"></span>

    <img src="<?= htmlspecialchars($value['icon'], ENT_QUOTES, 'UTF-8') ?>"
        alt=""
        class="w-9 h-9 object-contain block"
        width="36" height="36" loading="lazy" aria-hidden="true">

    <h3 class="m-0 text-lg font-bold text-secondary">
        <?= htmlspecialchars($value['title'], ENT_QUOTES, 'UTF-8') ?>
    </h3>

    <p class="m-0 text-small leading-relaxed">
        <?= htmlspecialchars($value['description'], ENT_QUOTES, 'UTF-8') ?>
    </p>
</article>
<?php unset($value); ?>
