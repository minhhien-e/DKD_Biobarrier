<?php
$itUrl = $iconText['url'] ?? '';
$itClass = trim('inline-flex items-center gap-2 text-icon text-sm font-medium leading-normal no-underline ' . ($iconText['class'] ?? ''));
$tag = $itUrl !== '' ? 'a' : 'div';
$attr = $itUrl !== '' ? 'href="' . htmlspecialchars($itUrl, ENT_QUOTES, 'UTF-8') . '"' : '';
?>
<<?= $tag ?> <?= $attr ?> class="<?= htmlspecialchars($itClass, ENT_QUOTES, 'UTF-8') ?>">
    <img src="<?= htmlspecialchars($iconText['icon'], ENT_QUOTES, 'UTF-8') ?>" alt=""
        class="w-[18px] h-[18px] object-contain shrink-0 block" width="18" height="18" aria-hidden="true">
    <span><?= htmlspecialchars($iconText['text'], ENT_QUOTES, 'UTF-8') ?></span>
</<?= $tag ?>>
<?php unset($iconText); ?>