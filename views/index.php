<?php
$pageTitle = $pageTitle ?? APP_NAME;
$metaDescription = $metaDescription ?? '';
$metaKeywords = $metaKeywords ?? '';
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

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php if ($metaDescription !== ''): ?>
        <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if ($metaKeywords !== ''): ?>
        <meta name="keywords" content="<?= htmlspecialchars($metaKeywords, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <!-- Open Graph -->
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($metaDescription !== ''): ?>
        <meta property="og:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>">

    <!-- CSS chung toàn bộ web -->
    <link rel="stylesheet" href="<?= CSS_URL ?>/styles.css">

    <!-- CSS riêng từ layout-->
    <?php foreach ($css as $file): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($file, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>

    <!-- CSS Responsive -->
    <link rel="stylesheet" href="<?= CSS_URL ?>/responsive/tablet.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>/responsive/mobile.css">
</head>

<body>
    <?= $content ?>

    <!-- JS chung toàn bộ web -->
    <script src="<?= JS_URL ?>/app.js"></script>

    <!-- JS riêng từ layout -->
    <?php foreach ($js as $file): ?>
        <script src="<?= htmlspecialchars($file, ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endforeach; ?>
</body>

</html>