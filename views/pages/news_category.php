<section class="max-w-3xl mx-auto px-4 pb-16">
    <?php require VIEWS_PATH . '/components/ui/breadcrumb.php'; ?>
    <h1 class="mb-4 text-3xl font-bold text-secondary"><?= e($newsCategory->name) ?></h1>
    <?php if ($newsCategory->description !== ''): ?>
        <p class="mb-6 text-paragraph"><?= e($newsCategory->description) ?></p>
    <?php endif; ?>

    <div class="flex flex-col gap-6">
        <?php foreach ($articles as $newsItem): ?>
            <?php require VIEWS_PATH . '/pages/product/news_sidebar_item.php'; ?>
        <?php endforeach; ?>
        <?php if ($articles === []): ?>
            <p class="text-paragraph"><?= e($t('product.news_empty')) ?></p>
        <?php endif; ?>
    </div>
</section>
