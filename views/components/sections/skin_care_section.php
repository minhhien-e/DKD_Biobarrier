<?php
/** @var ContentSection|null $skinCare */
if (!isset($skinCare) || $skinCare === null || !$skinCare->isVisible) {
    return;
}
?>
<section class="max-w-7xl mx-auto px-4">
    <div class="py-14">
        <h2 class="mb-10 text-center uppercase"><?= e($t('home.skin_care')) ?></h2>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($skinCare->getMeta('items', []) as $item): ?>
                <?php require VIEWS_PATH . '/pages/home/care_item.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

