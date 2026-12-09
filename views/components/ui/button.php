<?php
$btnText = $btn['text'];
$btnUrl = $btn['url'] ?? null;
$btnClasses = trim('btn ' . ($btn['variant'] ?? 'btn-rounded') . ' ' . ($btn['class'] ?? ''));
$btnIcon = $btn['icon'] ?? null;
$btnIconCircle = !empty($btn['iconCircle']);
$tag = $btnUrl !== null ? 'a' : 'button';
$attr = $btnUrl !== null
    ? 'href="' . e($btnUrl) . '"'
    : 'type="' . e($btn['type'] ?? 'button') . '"';
?>
<<?= $tag ?> <?= $attr ?> class="<?= e($btnClasses) ?>">
    <span><?= e($btnText) ?></span>
    <?php if ($btnIcon): ?>
        <?php if ($btnIconCircle): ?>
            <span class="btn-icon-circle" aria-hidden="true">
                <img src="<?= e($btnIcon) ?>" alt="" width="16" height="16">
            </span>
        <?php else: ?>
            <img src="<?= e($btnIcon) ?>" alt="" width="16" height="16" aria-hidden="true">
        <?php endif; ?>
    <?php endif; ?>
</<?= $tag ?>>
<?php unset($btn); ?>
