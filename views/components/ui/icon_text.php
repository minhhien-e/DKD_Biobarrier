<?php
$itUrl = $iconText['url'] ?? '';
$itClass = trim('inline-flex items-center gap-2 text-icon text-sm font-medium leading-normal no-underline ' . ($iconText['class'] ?? ''));
$tag = $itUrl !== '' ? 'a' : 'div';
$attr = $itUrl !== '' ? 'href="' . e($itUrl) . '"' : '';
?>
<<?= $tag ?> <?= $attr ?> class="<?= e($itClass) ?>">
    <img src="<?= e($iconText['icon']) ?>" alt=""
        class="w-[18px] h-[18px] object-contain shrink-0 block" width="18" height="18" aria-hidden="true">
    <span><?= e($iconText['text']) ?></span>
</<?= $tag ?>>
<?php unset($iconText); ?>
