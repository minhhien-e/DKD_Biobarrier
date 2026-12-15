<?php
/**
 * Header nhận $menuItems và $companyInfo từ BaseController.
 * @var array $menuItems
 * @var ContentSection|null $companyInfo
 */
$brandTitle = ($companyInfo?->title ?? '') !== '' ? $companyInfo->title : APP_NAME;
$brandImage = $companyInfo?->image ?? '';
?>
<header class="site-header">
    <div class="header-container">
        <a href="<?= e(public_url()) ?>" class="header-logo"
            aria-label="<?= e($brandTitle) ?>">
            <?php if ($brandImage !== ''): ?>
                <img src="<?= e($brandImage) ?>"
                    alt="<?= e($brandTitle) ?>" width="150" height="60"
                    decoding="async">
            <?php else: ?>
                <span class="font-bold text-primary"><?= e($brandTitle) ?></span>
            <?php endif; ?>
        </a>

        <div class="header-overlay" data-menu-overlay aria-hidden="true"></div>

        <nav class="header-nav" data-menu-drawer aria-label="<?= e($t('navigation.main')) ?>">
            <ul class="header-menu">
                <?php foreach ($menuItems as $item): ?>
                    <?php require VIEWS_PATH . '/components/ui/menu_item.php'; ?>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="header-actions">
            <nav class="header-language" aria-label="<?= e($t('navigation.language')) ?>">
                <span class="sr-only"><?= e($t('navigation.language')) ?></span>
                <?php
                $switchPath = RequestLanguage::routePath(normalize_request_path());
                $switchQuery = $_GET;
                unset($switchQuery['language']);
                $switchQuery = $switchQuery === [] ? '' : '?' . http_build_query($switchQuery);
                ?>
                <?php foreach ($languages as $option): ?>
                    <?php
                    $switchUrl = $translationEntity === null
                        ? public_url($switchPath, $option->code) . $switchQuery
                        : (isset($translationUrls[$option->code])
                            ? $translationUrls[$option->code] . $switchQuery
                            : public_url('/', $option->code));
                    ?>
                    <a href="<?= e($switchUrl) ?>"
                        lang="<?= e($option->htmlTag()) ?>"
                        aria-label="<?= e($option->name) ?>"
                        title="<?= e($option->name) ?>"
                        <?= $language === $option->code ? 'aria-current="true"' : '' ?>><?= e(strtoupper($option->code)) ?> <span class="header-language-name"><?= e($option->name) ?></span></a>
                <?php endforeach; ?>
            </nav>

            <button type="button" class="header-search-btn" data-search-toggle aria-expanded="false" aria-controls="site-search" aria-label="<?= e($t('navigation.search')) ?>">
                <img src="<?= IMAGES_URL ?>/icons/search.svg" alt="" width="22" height="22" aria-hidden="true">
            </button>

            <form id="site-search" class="site-search" data-site-search action="<?= e(public_url('/san-pham')) ?>" method="GET" hidden>
                <label class="sr-only" for="site-search-input"><?= e($t('navigation.search_products')) ?></label>
                <input id="site-search-input" name="search" type="search" placeholder="<?= e($t('navigation.search_placeholder')) ?>" autocomplete="off">
            </form>

            <button type="button" class="header-menu-toggle" data-menu-open aria-label="<?= e($t('navigation.open_menu')) ?>" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
