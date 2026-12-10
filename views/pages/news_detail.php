<article class="max-w-3xl mx-auto px-4 pb-16">
    <?php require VIEWS_PATH . '/components/ui/breadcrumb.php'; ?>

    <h1 class="mb-4 text-3xl font-bold text-secondary"><?= e($newsArticle->title) ?></h1>
    <?php if ($newsArticle->publishedAt !== ''): ?>
        <?php $publishedDate = $newsArticle->getPublishedDate(); ?>
        <p class="mb-4 text-paragraph">
            <?php if ($publishedDate === null): ?>
                <?= e($newsArticle->publishedAt) ?>
            <?php else: ?>
                <time datetime="<?= e($publishedDate) ?>"><?= e($newsArticle->publishedAt) ?></time>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <?php if ($newsArticle->image !== ''): ?>
        <img class="w-full mb-6 rounded-lg" src="<?= e($newsArticle->image) ?>" alt="<?= e($newsArticle->title) ?>">
    <?php endif; ?>
    <div class="rich-text-content"><?= RichText::sanitize($newsArticle->content) ?></div>
</article>
