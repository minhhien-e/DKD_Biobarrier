<?php
$url = $item['url'] ?? '#';
$name = $item['name'] ?? '';
$children = $item['children'] ?? [];
$isParent = !empty($item['isParent']) || !empty($children);
?>
<li class="<?= $isParent ? 'has-dropdown' : '' ?>">
    <a href="<?= e(public_menu_url($url)) ?>">
        <?= e($name) ?>
    </a>
    <?php if ($isParent): ?>
        <img src="<?= IMAGES_URL ?>/icons/menu_arrow.svg" alt="" class="menu-arrow" width="12" height="12" aria-hidden="true" />
    <?php endif; ?>
    <?php if (!empty($children)): ?>
        <?php require __DIR__ . '/dropdown_item.php'; ?>
    <?php endif; ?>
</li>
