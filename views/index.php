<?php
$pageTitle = $pageTitle ?? APP_NAME;
$metaDescription = $metaDescription ?? '';
$metaRobots = $metaRobots ?? '';
$canonicalUrl = $canonicalUrl ?? '';
$ogTitle = $ogTitle ?? $pageTitle;
$ogDescription = $ogDescription ?? $metaDescription;
$ogImage = seo_absolute_url($ogImage ?? '');
$css = $css ?? [];
$js = $js ?? [];
$content = $content ?? '';
?>
<!DOCTYPE html>
<html lang="<?= e($htmlLanguage ?? 'vi') ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title><?= e($pageTitle) ?></title>
    <?php if ($canonicalUrl !== ''): ?>
        <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <?php endif; ?>
    <?php if (count($translationUrls ?? []) > 1): ?>
        <?php foreach ($translationUrls as $code => $translationUrl): ?>
            <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e($translationUrl) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($metaRobots !== ''): ?>
        <meta name="robots" content="<?= e($metaRobots) ?>">
    <?php endif; ?>
    <?php if ($metaDescription !== ''): ?>
        <meta name="description" content="<?= e($metaDescription) ?>">
    <?php endif; ?>

    <!-- Open Graph -->
    <meta property="og:title" content="<?= e($ogTitle) ?>">
    <?php if ($ogDescription !== ''): ?>
        <meta property="og:description" content="<?= e($ogDescription) ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
    <?php if ($canonicalUrl !== ''): ?>
        <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <?php endif; ?>
    <?php if ($ogImage !== null): ?>
        <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <?php if (isset($jsonLdForHead)): ?>
        <script type="application/ld+json"><?= $jsonLdForHead ?></script>
    <?php endif; ?>

    <!-- CSS chung toàn bộ web -->
    <link rel="stylesheet" href="<?= CSS_URL ?>/styles.css">

    <!-- CSS riêng từ layout -->
    <?php foreach ($css as $file): ?>
        <link rel="stylesheet" href="<?= e($file) ?>">
    <?php endforeach; ?>

    <!-- CSS Responsive -->
    <link rel="stylesheet" href="<?= CSS_URL ?>/responsive/tablet.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>/responsive/mobile.css">
</head>

<body>
    <?= $content ?>

    <!-- JS riêng từ layout -->
    <?php foreach ($js as $file): ?>
        <script src="<?= e($file) ?>" defer></script>
    <?php endforeach; ?>
</body>

</html>
