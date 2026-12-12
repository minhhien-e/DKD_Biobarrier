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

            <h2 class="m-0 uppercase text-dark">
                <?= e($product->getFormattedPrice()) ?>
            </h2>

            <?php if ($product->group->sku !== ''): ?>
                <p class="m-0 text-small">SKU <?= e($product->group->sku) ?></p>
            <?php endif; ?>

            <div class="m-0 leading-relaxed">
                <?= e($product->shortDescription) ?>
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

