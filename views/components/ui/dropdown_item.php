<?php
$children = $children ?? [];
if (empty($children)) {
    return;
}
?>
<ul class="dropdown-menu">
    <?php foreach ($children as $child): ?>
        <li class="dropdown-item">
            <a href="<?= htmlspecialchars($child['url'] ?? '#', ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($child['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>