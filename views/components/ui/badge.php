<?php
$badgeText = (string) ($badge ?? '');
if ($badgeText === '') {
    unset($badge);
    return;
}
?>
<span class="bg-secondary text-white text-xs font-semibold uppercase px-3 py-1 tracking-wide inline-block">
    <?= htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8') ?>
</span>
<?php unset($badge); ?>