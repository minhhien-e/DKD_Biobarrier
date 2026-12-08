<?php
/** @var array $item ['icon', 'title'] */
?>
<div class="group flex flex-col items-center text-center gap-5">
    <div
        class="relative w-40 h-44 flex items-center justify-center transition-transform duration-200 group-hover:-translate-y-1">
        <img src="<?= IMAGES_URL ?>/icons/hexagon.svg" alt="" class="w-full h-full object-contain block" width="160"
            height="180" loading="lazy" decoding="async" aria-hidden="true">
        <img src="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>"
            class="absolute w-14 h-14 object-contain block" width="56" height="56" loading="lazy" decoding="async">
    </div>

    <h3 class="m-0 text-base lg:text-lg font-bold leading-snug uppercase text-secondary">
        <?= nl2br(htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8')) ?>
    </h3>
</div>