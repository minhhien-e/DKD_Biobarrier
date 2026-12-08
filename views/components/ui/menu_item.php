<?php
$url = $item['url'] ?? '#';
$name = $item['name'] ?? '';
$children = $item['children'] ?? [];
$isParent = !empty($item['isParent']) || !empty($children);
?>
<li class="<?= $isParent ? 'has-dropdown' : '' ?>">
    <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
    </a>
    <?php if ($isParent): ?>
        <img src="<?= IMAGES_URL ?>/icons/menu_arrow.svg" alt="" class="menu-arrow" width="12" height="12" aria-hidden="true" />
    <?php endif; ?>
    <?php if (!empty($children)): ?>
        <?php require __DIR__ . '/dropdown_item.php'; ?>
    <?php endif; ?>
</li>