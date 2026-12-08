<?php
$btnText = $btn['text'];
$btnUrl = $btn['url'] ?? null;
$btnClasses = trim('btn ' . ($btn['variant'] ?? 'btn-rounded') . ' ' . ($btn['class'] ?? ''));
$btnIcon = $btn['icon'] ?? null;
$btnIconCircle = !empty($btn['iconCircle']);
$tag = $btnUrl !== null ? 'a' : 'button';
$attr = $btnUrl !== null
    ? 'href="' . htmlspecialchars($btnUrl, ENT_QUOTES, 'UTF-8') . '"'
    : 'type="' . htmlspecialchars($btn['type'] ?? 'button', ENT_QUOTES, 'UTF-8') . '"';
?>
<<?= $tag ?> <?= $attr ?> class="<?= htmlspecialchars($btnClasses, ENT_QUOTES, 'UTF-8') ?>">
    <span><?= htmlspecialchars($btnText, ENT_QUOTES, 'UTF-8') ?></span>
    <?php if ($btnIcon): ?>
        <?php if ($btnIconCircle): ?>
            <span class="btn-icon-circle" aria-hidden="true">
                <img src="<?= htmlspecialchars($btnIcon, ENT_QUOTES, 'UTF-8') ?>" alt="" width="16" height="16">
            </span>
        <?php else: ?>
            <img src="<?= htmlspecialchars($btnIcon, ENT_QUOTES, 'UTF-8') ?>" alt="" width="16" height="16" aria-hidden="true">
        <?php endif; ?>
    <?php endif; ?>
</<?= $tag ?>>
<?php unset($btn); ?>