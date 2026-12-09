<?php
$pageTitle = $pageTitle ?? APP_NAME;
$metaDescription = $metaDescription ?? '';
$metaKeywords = $metaKeywords ?? '';
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$canonicalUrl = $canonicalUrl ?? APP_URL . '/' . ltrim($requestPath, '/');
$ogImage = $ogImage ?? null;
$structuredData = $structuredData ?? null;
$css = $css ?? [];
$js = $js ?? [];
$content = $content ?? '';
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title><?= e($pageTitle) ?></title>
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <?php if ($metaDescription !== ''): ?>
        <meta name="description" content="<?= e($metaDescription) ?>">
    <?php endif; ?>
    <?php if ($metaKeywords !== ''): ?>
        <meta name="keywords" content="<?= e($metaKeywords) ?>">
    <?php endif; ?>

    <!-- Open Graph -->
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <?php if ($metaDescription !== ''): ?>
        <meta property="og:description" content="<?= e($metaDescription) ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <?php if ($ogImage !== null && $ogImage !== ''): ?>
        <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <?php if (is_array($structuredData)): ?>
        <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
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
