<?php
$children = $children ?? [];
if (empty($children)) {
    return;
}
?>
<ul class="dropdown-menu">
    <?php foreach ($children as $child): ?>
        <li class="dropdown-item">
            <a href="<?= e(public_menu_url($child['url'] ?? '#')) ?>">
                <?= e($child['name'] ?? '') ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
