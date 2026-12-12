<?php
/** @var Review[] $reviews */
$sectionTitle = $reviewsTitle ?? $t('common.reviews.title');
?>
<section class="max-w-7xl mx-auto px-4">
    <div class="py-12 lg:py-16">
        <h2 class="mb-8 uppercase"><?= e($sectionTitle) ?></h2>
        <?php if (isset($reviewsSummary)): ?>
            <p class="mb-4">
                <?= e(number_format($reviewsSummary['ratingValue'], 2, ',', '.')) ?>/5 ·
                <?= e($t('common.reviews.count', ['count' => (int) $reviewsSummary['reviewCount']])) ?>
            </p>
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 <?= ($reviewsSingleRow ?? true) ? 'single-row-4' : '' ?>">
            <?php foreach ($reviews as $review): ?>
                <?php require VIEWS_PATH . '/components/ui/review_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

