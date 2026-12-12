<?php
/**
 * Cây danh sách "Tin tức mới nhất" cho trang sản phẩm.
 * @var News[] $latestNews
 */
$sidebarTitle = $latestNewsTitle ?? $t('product.latest_news');
?>
<aside aria-label="<?= e($sidebarTitle) ?>">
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
