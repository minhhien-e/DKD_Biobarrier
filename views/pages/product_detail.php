<?php
/**
 * Trang chi tiết sản phẩm (/san-pham/{slug}).
 * @var array $breadcrumbs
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
            <h2 class="m-0 leading-tight uppercase">
                <?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <h2 class="m-0 uppercase text-dark">
                <?= htmlspecialchars($product->getFormattedPrice(), ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <p class="m-0 leading-relaxed">
                <?= htmlspecialchars($product->description, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="pt-2">
                <h3 class="m-0 mb-4 text-xl font-bold text-dark">
                    Để Lại Thông Tin Để Được Tư Vấn
                </h3>

                <form action="<?= APP_URL ?>/tu-van-san-pham" method="POST" class="flex flex-col gap-4">
                    <input type="hidden" name="product_id" value="<?= (int) $product->id ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="fullname" placeholder="Nhập họ và tên" aria-label="Họ và tên"
                            autocomplete="name" required
                            class="w-full px-4 py-3 text-sm bg-white border border-gray-300 outline-none focus:border-secondary">

                        <input type="tel" name="phone" placeholder="Nhập số điện thoại" aria-label="Số điện thoại"
                            autocomplete="tel" required
                            class="w-full px-4 py-3 text-sm bg-white border border-gray-300 outline-none focus:border-secondary">
                    </div>

                    <?php
                    $btn = [
                        'text' => 'GỬI THÔNG TIN TƯ VẤN NGAY',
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
                <img data-gallery-main src="<?= htmlspecialchars($gallery[0], ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full h-full object-contain block p-6" width="500" height="560" fetchpriority="high"
                    decoding="async">

                <?php if (count($gallery) > 1): ?>
                    <div class="absolute top-6 right-5 z-10 flex flex-col gap-3">
                        <?php foreach ($gallery as $idx => $thumb): ?>
                            <button type="button" data-gallery-thumb="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Xem ảnh <?= $idx + 1 ?>"
                                class="w-12 h-12 rounded-full overflow-hidden bg-white p-0.5 cursor-pointer border <?= $idx === 0 ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-300 opacity-80 hover:opacity-100' ?> transition">
                                <img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" alt=""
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

    <!-- Sản phẩm liên quan -->
    <div class="pt-12 lg:pt-16">
        <h3 class="mb-8 text-2xl font-bold text-secondary">Sản phẩm liên quan</h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($relatedProducts as $product): ?>
                <?php require VIEWS_PATH . '/components/cards/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>