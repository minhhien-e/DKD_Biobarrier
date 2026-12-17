<?php
/** @var Product $product */
$prodUrl = entity_url($product);
?>
<article class="product-card group flex flex-col">
    <div class="relative w-full aspect-4/5 max-h-[500px] bg-surface overflow-hidden">
        <?php if ($product->badges !== []): ?>
            <div class="absolute top-3 left-3 z-10 flex flex-col gap-1.5">
                <?php foreach ($product->badges as $badgeCode): ?>
                    <?php $badge = $t('product.badge.' . $badgeCode); ?>
                    <?php require VIEWS_PATH . '/components/ui/badge.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="<?= e($prodUrl) ?>" class="block w-full h-full img-zoom">
            <img src="<?= e($product->image) ?>"
                alt="<?= e($product->name) ?>"
                class="w-full h-full object-cover block"
                width="400" height="500" loading="lazy" decoding="async">
        </a>

        <div class="absolute inset-x-4 bottom-5 z-10 flex justify-center opacity-0 translate-y-3 pointer-events-none group-hover:opacity-100 group-hover:translate-y-0 group-hover:pointer-events-auto transition-all duration-300">
            <a href="<?= e($prodUrl) ?>"
                class="btn btn-rounded gap-10 py-3 px-6 text-xs lg:text-sm font-semibold uppercase no-underline shadow-md">
                <span><?= e($t('product.view')) ?></span>
                <img src="<?= IMAGES_URL ?>/icons/eyes.svg" alt="" width="20" height="20" loading="lazy" aria-hidden="true">
            </a>
        </div>
    </div>

    <div class="pt-3 flex flex-col gap-1">
        <?php if ($product->categoryName !== ''): ?>
            <span class="text-xs font-semibold uppercase text-secondary">
                <?= e($product->categoryName) ?>
            </span>
        <?php endif; ?>

        <h3 class="m-0 text-base font-bold uppercase leading-snug">
            <a href="<?= e($prodUrl) ?>" class="no-underline text-black hover:text-secondary transition-colors">
                <?= e($product->name) ?>
            </a>
        </h3>

        <p class="m-0 text-small line-clamp-2 leading-relaxed">
            <?= e($product->shortDescription) ?>
        </p>

        <p class="m-0 mt-1 text-base font-bold text-black">
            <?= e($product->getFormattedPrice()) ?>
        </p>

        <?php $isCardSoldOut = $product->group->stockQuantity <= 0; ?>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <button type="button" class="btn btn-outline py-2 px-2 text-[11px] font-bold uppercase disabled:opacity-50 disabled:cursor-not-allowed" data-cart-action="add" data-original-text="Thêm vào giỏ" data-product-group="<?= (int) $product->groupId ?>" data-product-name="<?= e($product->name) ?>" data-product-image="<?= e($product->image) ?>" data-product-stock="<?= (int) $product->group->stockQuantity ?>" <?= $isCardSoldOut ? 'disabled' : '' ?>>
                <?= $isCardSoldOut ? 'Hết hàng' : 'Thêm vào giỏ' ?>
            </button>
            <button type="button" class="btn btn-square py-2 px-2 text-[11px] font-bold uppercase disabled:opacity-50 disabled:cursor-not-allowed" data-cart-action="buy" data-original-text="Mua ngay" data-checkout-url="<?= e(public_url('/thanh-toan')) ?>" data-product-group="<?= (int) $product->groupId ?>" data-product-name="<?= e($product->name) ?>" data-product-image="<?= e($product->image) ?>" data-product-stock="<?= (int) $product->group->stockQuantity ?>" <?= $isCardSoldOut ? 'disabled' : '' ?>>
                <?= $isCardSoldOut ? 'Hết hàng' : 'Mua ngay' ?>
            </button>
        </div>
    </div>
</article>

