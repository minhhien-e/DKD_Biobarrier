<?php

$css = [
    CSS_URL . '/components/header.css',
    CSS_URL . '/pages/home.css',
    CSS_URL . '/pages/product.css',
    CSS_URL . '/components/footer.css',
];

$js = [
    JS_URL . '/infinite-slider.js',
    JS_URL . '/user-layout.js',
];
?>

<?php require __DIR__ . '/header.php'; ?>

<main id="main-content" class="site-main"
    data-invalid-form-message="<?= e($t('common.error.invalid_form')) ?>"
    data-network-error-message="<?= e($t('common.error.network')) ?>">
    <?= $pageContent ?? '' ?>
</main>

<?php require __DIR__ . '/footer.php'; ?>
