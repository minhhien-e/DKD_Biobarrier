<?php
/** @var ContentSection|null $coreValues */
if (!isset($coreValues) || $coreValues === null || !$coreValues->isVisible) {
    return;
}
?>
<section class="max-w-7xl mx-auto px-4 py-12 lg:py-16">
    <h2 class="mb-10 text-center uppercase"><?= e($t('about.core_values')) ?></h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <?php foreach ($coreValues->getMeta('items', []) as $value): ?>
            <?php require VIEWS_PATH . '/components/cards/value_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
