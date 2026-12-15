<?php
/**
 * Trang chi tiết sản phẩm (/san-pham/{slug}).
 * @var list<BreadcrumbItem> $breadcrumbs
 * @var Product $product
 * @var Product[] $relatedProducts
 */
$gallery = $product->gallery;
?>
<section class="max-w-7xl mx-auto px-4 pb-16">
    <?php require VIEWS_PATH . '/components/ui/breadcrumb.php'; ?>

    <!-- Chi tiết sản phẩm: Trái thông tin & form, Phải ảnh + gallery tròn -->
    <div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-8 lg:gap-12 py-6">
        <div class="lg:col-span-6 flex flex-col gap-5">
            <h1 class="m-0 leading-tight uppercase">
                <?= e($product->name) ?>
            </h1>

            <?php
            $variants = $variants ?? [];
            $defaultVariant = $variants[0] ?? null;
            $hasDiscount = $defaultVariant !== null && $defaultVariant->hasDiscount();
            $displayPrice = ($defaultVariant !== null && $defaultVariant->price > 0)
                ? $defaultVariant->getFormattedDiscountedPrice()
                : $product->getFormattedPrice();
            $displayOriginalPrice = $hasDiscount ? $defaultVariant->getFormattedPrice() : '';
            $displayDiscountPercent = $hasDiscount ? $defaultVariant->group->discountPercent : 0;
            $defaultVariantGroupId = $defaultVariant?->variantGroupId;
            $defaultStock = $defaultVariant !== null ? $defaultVariant->group->stockQuantity : $product->group->stockQuantity;
            ?>
            <div class="flex flex-wrap items-baseline gap-3">
                <h2 class="m-0 uppercase text-dark" data-product-price-display>
                    <?= e($displayPrice) ?>
                </h2>
                <span data-product-original-price-display class="text-base text-paragraph line-through <?= $hasDiscount ? '' : 'hidden' ?>">
                    <?= e($displayOriginalPrice) ?>
                </span>
                <span data-product-discount-badge class="px-2 py-0.5 rounded bg-red-100 text-red-600 text-xs font-bold <?= $hasDiscount ? '' : 'hidden' ?>">
                    -<?= (int) $displayDiscountPercent ?>%
                </span>
            </div>

            <?php if ($variants !== []): ?>
                <div class="flex flex-col gap-2" data-variant-selector>
                    <span class="text-xs font-semibold uppercase tracking-wide text-paragraph">Dung tích</span>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($variants as $idx => $variant): ?>
                            <?php
                            $vHasDiscount = $variant->hasDiscount();
                            $vPrice = $variant->price > 0 ? $variant->getFormattedDiscountedPrice() : $product->getFormattedPrice();
                            $vOriginalPrice = $vHasDiscount ? $variant->getFormattedPrice() : '';
                            $vDiscount = $vHasDiscount ? $variant->group->discountPercent : 0;
                            ?>
                            <button type="button"
                                data-variant-option
                                data-variant-group-id="<?= (int) $variant->variantGroupId ?>"
                                data-variant-price="<?= e($vPrice) ?>"
                                data-variant-original-price="<?= e($vOriginalPrice) ?>"
                                data-variant-discount="<?= (int) $vDiscount ?>"
                                data-variant-stock="<?= (int) $variant->group->stockQuantity ?>"
                                class="px-4 py-2 rounded-lg border text-sm font-semibold cursor-pointer transition-colors <?= $idx === 0 ? 'bg-secondary text-white border-secondary' : 'bg-white text-dark border-border hover:border-secondary hover:text-secondary' ?>">
                                <?= e($variant->getDisplayLabel()) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="m-0 leading-relaxed">
                <?= e($product->shortDescription) ?>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <div class="inline-flex items-center border border-border rounded-lg bg-white overflow-hidden" data-detail-qty-wrap>
                    <button type="button" data-detail-minus class="w-9 h-10 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">−</button>
                    <input type="text" inputmode="numeric" value="1" data-detail-quantity aria-label="Số lượng"
                        class="w-12 h-10 text-center text-sm font-semibold text-dark border-0 border-x border-border outline-none">
                    <button type="button" data-detail-plus class="w-9 h-10 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">+</button>
                </div>
                <span class="text-xs text-paragraph" data-product-stock-display>
                    <?= $defaultStock > 0 ? 'Còn ' . (int) $defaultStock . ' sản phẩm' : 'Hết hàng' ?>
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="button" class="btn btn-outline py-3 text-sm font-bold uppercase"
                    data-cart-action="add"
                    data-product-group="<?= (int) $product->groupId ?>"
                    data-variant-group="<?= $defaultVariantGroupId !== null ? (int) $defaultVariantGroupId : '' ?>"
                    data-product-name="<?= e($product->name) ?>"
                    data-product-image="<?= e($product->image) ?>"
                    data-product-stock="<?= (int) $defaultStock ?>">Thêm vào giỏ</button>
                <button type="button" class="btn btn-square py-3 text-sm font-bold uppercase"
                    data-cart-action="buy"
                    data-checkout-url="<?= e(public_url('/thanh-toan')) ?>"
                    data-product-group="<?= (int) $product->groupId ?>"
                    data-variant-group="<?= $defaultVariantGroupId !== null ? (int) $defaultVariantGroupId : '' ?>"
                    data-product-name="<?= e($product->name) ?>"
                    data-product-image="<?= e($product->image) ?>"
                    data-product-stock="<?= (int) $defaultStock ?>">Mua ngay</button>
            </div>

            <div class="pt-2">
                <h3 class="m-0 mb-4 text-xl font-bold text-dark">
                    <?= e($t('contact.consultation.title')) ?>
                </h3>

                <form action="<?= e(public_url('/tu-van-san-pham')) ?>" method="POST" class="flex flex-col gap-4">
                    <input type="hidden" name="product_id" value="<?= (int) $product->id ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="fullname" autocomplete="name" placeholder="<?= e($t('contact.name.placeholder')) ?>" aria-label="<?= e($t('contact.name.label')) ?>"
                            autocomplete="name" required
                            class="w-full px-4 py-3 text-sm bg-white border border-gray-300 outline-none focus:border-secondary">

                        <input type="tel" name="phone" autocomplete="tel" placeholder="<?= e($t('contact.phone.placeholder')) ?>" aria-label="<?= e($t('contact.phone.label')) ?>"
                            autocomplete="tel" required
                            class="w-full px-4 py-3 text-sm bg-white border border-gray-300 outline-none focus:border-secondary">
                    </div>

                    <?php
                    $btn = [
                        'text' => $t('contact.consultation.submit'),
                        'variant' => 'btn-square',
                        'class' => 'w-full py-3.5 text-sm font-bold uppercase',
                        'type' => 'submit',
                    ];
                    require VIEWS_PATH . '/components/ui/button.php';
                    ?>
                </form>
            </div>
        </div>

        <div class="lg:col-span-6" data-product-gallery>
            <div class="relative w-full aspect-4/5 max-h-[560px] bg-surface overflow-hidden">
                <?php if ($gallery !== []): ?>
                    <img data-gallery-main src="<?= e($gallery[0]) ?>"
                        alt="<?= e($product->name) ?>"
                        class="w-full h-full object-cover block" width="500" height="560" fetchpriority="high"
                        decoding="async">
                <?php endif; ?>

                <?php if (count($gallery) > 1): ?>
                    <div class="absolute top-6 right-5 z-10 flex flex-col gap-3">
                        <?php foreach ($gallery as $idx => $thumb): ?>
                            <button type="button" data-gallery-thumb="<?= e($thumb) ?>"
                                aria-label="<?= e($t('product.gallery.view_image', ['number' => $idx + 1])) ?>"
                                class="w-12 h-12 rounded-full overflow-hidden bg-white p-0.5 cursor-pointer border <?= $idx === 0 ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-300 opacity-80 hover:opacity-100' ?> transition">
                                <img src="<?= e($thumb) ?>" alt=""
                                    class="w-full h-full object-cover rounded-full block" width="48" height="48" loading="lazy"
                                    aria-hidden="true">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Mô tả sản phẩm (trái) + Tin tức mới nhất (phải) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-8 lg:gap-12 pt-10 lg:pt-14">
        <div class="lg:col-span-8">
            <?php require __DIR__ . '/product/product_description.php'; ?>
        </div>

        <div class="lg:col-span-4">
            <?php require __DIR__ . '/product/latest_news_sidebar.php'; ?>
        </div>
    </div>

    <?php if (($reviewsSummary = $product->getReviewSummary()) !== null):
        $reviews = $product->reviews;
        $reviewsTitle = $t('product.reviews');
        $reviewsSingleRow = false;
        require VIEWS_PATH . '/components/sections/reviews_section.php';
    endif; ?>

    <!-- Sản phẩm liên quan -->
    <div class="pt-12 lg:pt-16">
        <h3 class="mb-8 text-2xl font-bold text-secondary"><?= e($t('product.related')) ?></h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($relatedProducts as $product): ?>
                <?php require VIEWS_PATH . '/components/cards/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

