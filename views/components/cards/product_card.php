<?php
/** @var Product $product */
$prodUrl = $product->getUrl();
?>
<article class="group flex flex-col">
    <div class="relative w-full aspect-4/5 max-h-[500px] bg-surface overflow-hidden">
        <?php if ($product->isHot || $product->isNew): ?>
            <div class="absolute top-3 left-3 z-10 flex flex-col gap-1.5">
                <?php
                if ($product->isHot) {
                    $badge = 'BÁN CHẠY';
                    require VIEWS_PATH . '/components/ui/badge.php';
                }
                if ($product->isNew) {
                    $badge = 'MỚI';
                    require VIEWS_PATH . '/components/ui/badge.php';
                }
                ?>
            </div>
        <?php endif; ?>

        <a href="<?= htmlspecialchars($prodUrl, ENT_QUOTES, 'UTF-8') ?>" class="block w-full h-full img-zoom">
            <img src="<?= htmlspecialchars($product->image, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?>"
                class="w-full h-full object-cover block"
                width="400" height="500" loading="lazy" decoding="async">
        </a>

        <div class="absolute inset-x-4 bottom-5 z-10 flex justify-center opacity-0 translate-y-3 pointer-events-none group-hover:opacity-100 group-hover:translate-y-0 group-hover:pointer-events-auto transition-all duration-300">
            <a href="<?= htmlspecialchars($prodUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="btn btn-rounded gap-10 py-3 px-6 text-xs lg:text-sm font-semibold uppercase no-underline shadow-md">
                <span>XEM SẢN PHẨM</span>
                <img src="<?= IMAGES_URL ?>/icons/eyes.svg" alt="" width="20" height="20" loading="lazy" aria-hidden="true">
            </a>
        </div>
    </div>

    <div class="pt-3 flex flex-col gap-1">
        <?php if ($product->categoryName !== ''): ?>
            <span class="text-xs font-semibold uppercase text-secondary">
                <?= htmlspecialchars($product->categoryName, ENT_QUOTES, 'UTF-8') ?>
            </span>
        <?php endif; ?>

        <h3 class="m-0 text-base font-bold uppercase leading-snug">
            <a href="<?= htmlspecialchars($prodUrl, ENT_QUOTES, 'UTF-8') ?>" class="no-underline text-black hover:text-secondary transition-colors">
                <?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </h3>

        <p class="m-0 text-small line-clamp-2 leading-relaxed">
            <?= htmlspecialchars($product->description, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p class="m-0 mt-1 text-base font-bold text-black">
            <?= htmlspecialchars($product->getFormattedPrice(), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
</article>
