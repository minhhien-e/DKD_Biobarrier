<?php
/**
 * Trang Giới thiệu (/gioi-thieu).
 * @var ContentSection $banner
 * @var ContentSection $about
 */
?>
<section class="w-full overflow-hidden leading-none">
    <h1 class="sr-only">Giới thiệu - <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></h1>
    <img src="<?= htmlspecialchars($banner->image, ENT_QUOTES, 'UTF-8') ?>"
        alt="Giới thiệu <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>"
        class="w-full h-auto block object-cover object-center" width="1920" height="720" fetchpriority="high"
        decoding="async">
</section>

<section class="max-w-7xl mx-auto px-4">
    <?php require VIEWS_PATH . '/components/sections/about_section.php'; ?>
</section>

<?php require VIEWS_PATH . '/pages/about/journey.php'; ?>

<?php require VIEWS_PATH . '/pages/about/vision_mission.php'; ?>

<?php require VIEWS_PATH . '/pages/about/core_values.php'; ?>

<?php require VIEWS_PATH . '/pages/about/formulas.php'; ?>

<?php require VIEWS_PATH . '/components/sections/skin_care_section.php'; ?>

<?php require VIEWS_PATH . '/components/sections/patents_section.php'; ?>