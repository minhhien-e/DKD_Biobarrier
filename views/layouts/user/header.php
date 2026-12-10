<?php
/**
 * Header nhận $menuItems và $companyInfo từ BaseController.
 * @var array $menuItems
 * @var ContentSection $companyInfo
 */
?>
<header class="site-header">
    <div class="header-container">
        <a href="<?= APP_URL ?>/" class="header-logo"
            aria-label="<?= e($companyInfo->title) ?>">
            <img src="<?= e($companyInfo->image) ?>"
                alt="<?= e($companyInfo->title) ?>" width="150" height="60"
                decoding="async">
        </a>

        <div class="header-overlay" data-menu-overlay aria-hidden="true"></div>

        <nav class="header-nav" data-menu-drawer aria-label="Menu chính">
            <ul class="header-menu">
                <?php foreach ($menuItems as $item): ?>
                    <?php require VIEWS_PATH . '/components/ui/menu_item.php'; ?>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="header-actions">
            <button type="button" class="header-search-btn" data-search-toggle aria-expanded="false" aria-controls="site-search" aria-label="Tìm kiếm">
                <img src="<?= IMAGES_URL ?>/icons/search.svg" alt="" width="22" height="22" aria-hidden="true">
            </button>

            <form id="site-search" class="site-search" data-site-search action="<?= APP_URL ?>/san-pham" method="GET" hidden>
                <label class="sr-only" for="site-search-input">Tìm sản phẩm</label>
                <input id="site-search-input" name="search" type="search" placeholder="Tìm sản phẩm..." autocomplete="off">
            </form>

            <button type="button" class="header-menu-toggle" data-menu-open aria-label="Mở menu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
