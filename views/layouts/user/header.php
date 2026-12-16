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
                <li><a href="<?= e(public_url('/voucher')) ?>">Kho voucher</a></li>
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

            <a href="<?= e(public_url('/tai-khoan')) ?>" class="header-search-btn no-underline text-dark hover:text-secondary" title="Tài khoản của tôi" aria-label="Tài khoản của tôi">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
            </a>

            <button type="button" class="header-cart-btn" data-cart-toggle aria-expanded="false" aria-controls="site-cart" aria-label="Xem giỏ hàng">
                <span class="cart-icon" aria-hidden="true">🛒</span><b data-cart-count>0</b>
            </button>

            <form id="site-search" class="site-search" data-site-search action="<?= e(public_url('/san-pham')) ?>" method="GET" hidden>
                <label class="sr-only" for="site-search-input"><?= e($t('navigation.search_products')) ?></label>
                <input id="site-search-input" name="search" type="search" placeholder="<?= e($t('navigation.search_placeholder')) ?>" autocomplete="off">
            </form>

            <aside id="site-cart" class="site-cart" data-site-cart hidden>
                <div class="site-cart-header flex items-center justify-between gap-3">
                    <div><strong>Giỏ hàng</strong><small><span data-cart-count-label>0</span> sản phẩm</small></div>
                    <button type="button" data-cart-clear hidden
                        style="font-size:12px;line-height:1;text-decoration:none;background:#fef2f2;color:#dc2626;border:1px solid #fecaca;padding:6px 10px;border-radius:8px;display:inline-flex;align-items:center;gap:5px;font-weight:600;cursor:pointer;">
                        <svg style="width:14px;height:14px;flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0l1 14h8l1-14"/>
                        </svg>
                        <span data-cart-clear-label>Xóa tất cả</span>
                    </button>
                </div>
                <p data-cart-warnings role="status" hidden></p>
                <div data-cart-items class="site-cart-items"></div>
                <div data-cart-empty class="site-cart-empty" hidden><span class="site-cart-empty-icon">🛍</span><strong>Giỏ hàng đang trống</strong><small>Hãy chọn sản phẩm bạn yêu thích.</small></div>
                <div class="site-cart-footer">
                    <div data-cart-subtotal-wrap class="flex items-center justify-between gap-3 mb-3 text-sm" hidden>
                        <span class="text-paragraph font-medium">Tổng tiền</span>
                        <strong data-cart-subtotal class="text-base font-bold text-secondary">0 đ</strong>
                    </div>
                    <a href="<?= e(public_url('/thanh-toan')) ?>" data-cart-checkout class="btn btn-square w-full py-3 mb-3 font-bold uppercase no-underline text-sm">Thanh toán</a>
                    <div class="flex flex-wrap items-center justify-center gap-3 mt-2 text-xs">
                        <a href="<?= e(public_url('/san-pham')) ?>">Tiếp tục mua sắm</a>
                        <span class="text-border">·</span>
                        <a href="<?= e(public_url('/tra-cuu-don-hang')) ?>">Tra cứu đơn hàng</a>
                        <span class="text-border">·</span>
                        <a href="<?= e(public_url('/tai-khoan')) ?>">Tài khoản</a>
                    </div>
                </div>
            </aside>

            <button type="button" class="header-menu-toggle" data-menu-open aria-label="<?= e($t('navigation.open_menu')) ?>" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
