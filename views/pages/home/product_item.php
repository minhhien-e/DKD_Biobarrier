<?php
/** @var Product $product */
?>
<article class="flex items-stretch gap-2.5 sm:gap-3.5">
    <span
        class="product-item-label flex items-center justify-center pl-1.5 sm:pl-2 border-l-2 border-primary font-semibold text-[11px] sm:text-[13px] tracking-widest uppercase text-primary shrink-0">
        SẢN PHẨM
    </span>

    <a href="<?= htmlspecialchars($product->getUrl(), ENT_QUOTES, 'UTF-8') ?>"
        class="flex-1 flex items-center gap-3 sm:gap-4 p-2.5 sm:p-4 bg-white border border-border rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-0.5 no-underline transition">
        <div class="w-21 h-21 sm:w-[110px] sm:h-[110px] rounded-xl shrink-0 img-zoom">
            <img src="<?= htmlspecialchars($product->image, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?>"
                class="w-full h-full object-cover block" width="110" height="110" loading="lazy" decoding="async">
        </div>

        <div class="flex flex-col gap-2">
            <h3 class="m-0 text-sm sm:text-base font-semibold leading-snug text-primary">
                <?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?>
            </h3>
            <p class="m-0 text-lg sm:text-xl font-bold leading-tight text-primary">
                <?= htmlspecialchars($product->getFormattedPrice(), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
    </a>
</article>
<?php unset($product); ?>