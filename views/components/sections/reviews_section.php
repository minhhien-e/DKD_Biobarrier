<?php
/** @var Review[] $reviews */
$sectionTitle = $reviewsTitle ?? 'Khách hàng nói gì về chúng tôi';
?>
<section class="max-w-7xl mx-auto px-4">
    <div class="py-12 lg:py-16">
        <h2 class="mb-8 uppercase"><?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?></h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 single-row-4">
            <?php foreach ($reviews as $review): ?>
                <?php require VIEWS_PATH . '/components/ui/review_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
