<?php
/** @var ContentSection|null $formulas */
if (!isset($formulas) || $formulas === null || !$formulas->isVisible) {
    return;
}
?>
<section class="max-w-7xl mx-auto px-4 py-8 lg:py-12">
    <div class="bg-brand-gradient rounded-2xl px-6 py-12 lg:px-14 lg:py-16 text-white">
        <h2 class="mb-10 lg:mb-12 text-center text-white uppercase"><?= e($t('about.formulas')) ?></h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 lg:gap-12">
            <?php foreach ($formulas->getMeta('items', []) as $formula): ?>
                <?php require VIEWS_PATH . '/components/cards/formula_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
