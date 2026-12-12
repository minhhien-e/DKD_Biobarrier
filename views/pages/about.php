<?php
/**
 * Trang Giới thiệu (/gioi-thieu).
 * @var ContentSection $banner
 * @var ContentSection $about
 */
?>
<section class="w-full overflow-hidden leading-none">
    <h1 class="sr-only"><?= e($t('about.title')) ?> - <?= e(APP_NAME) ?></h1>
    <img src="<?= e($banner->image) ?>"
        alt="<?= e($t('about.image', ['name' => APP_NAME])) ?>"
        class="w-full h-auto block object-cover object-center" width="1920" height="720" fetchpriority="high"
        decoding="async">
</section>

<section class="max-w-7xl mx-auto px-4">
    <?php require VIEWS_PATH . '/components/ui/breadcrumb.php'; ?>
    <?php require VIEWS_PATH . '/components/sections/about_section.php'; ?>
</section>

<?php require VIEWS_PATH . '/pages/about/journey.php'; ?>

<?php require VIEWS_PATH . '/pages/about/vision_mission.php'; ?>

<?php require VIEWS_PATH . '/pages/about/core_values.php'; ?>

<?php require VIEWS_PATH . '/pages/about/formulas.php'; ?>

<?php require VIEWS_PATH . '/components/sections/skin_care_section.php'; ?>

<?php require VIEWS_PATH . '/components/sections/patents_section.php'; ?>
