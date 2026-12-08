<?php
/**
 * Cây danh sách "Tin tức mới nhất" cho trang sản phẩm.
 * @var News[] $latestNews
 */
$sidebarTitle = $latestNewsTitle ?? 'Tin tức mới nhất';
?>
<aside aria-label="<?= htmlspecialchars($sidebarTitle, ENT_QUOTES, 'UTF-8') ?>">
    <?php
    $headingText = $sidebarTitle;
    $dividerWidth = 'w-1/2';
    require VIEWS_PATH . '/components/ui/underline_heading.php';
    ?>

    <div class="flex flex-col gap-5">
        <?php foreach ($latestNews as $newsItem): ?>
            <?php require __DIR__ . '/news_sidebar_item.php'; ?>
        <?php endforeach; ?>
    </div>
</aside>