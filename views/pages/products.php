<?php
/**
 * Trang danh sách sản phẩm (/san-pham và /cham-soc-da/{slug}).
 * @var string $heading
 * @var list<BreadcrumbItem> $breadcrumbs
 * @var Product[] $products
 */
?>
<section class="max-w-7xl mx-auto px-4 pb-16">
    <?php require VIEWS_PATH . '/components/ui/breadcrumb.php'; ?>

    <h1 class="mb-8 font-bold text-secondary text-[clamp(24px,3vw,40px)]">
        <?= e($heading) ?>
    </h1>

    <?php if (!empty($subcategories)): ?>
        <nav aria-label="<?= e($t('product.catalog.subcategories')) ?>" class="mb-8">
            <ul class="flex flex-wrap gap-3">
                <?php foreach ($subcategories as $subcategory): ?>
                    <li>
                        <a href="<?= e(entity_url($subcategory)) ?>"
                            class="inline-block rounded-lg border border-gray-300 px-4 py-2 text-dark transition-colors hover:text-secondary">
                            <?= e($subcategory->name) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-10">
        <?php foreach ($products as $product): ?>
            <?php require VIEWS_PATH . '/components/cards/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<?php require VIEWS_PATH . '/components/sections/skincare_routine.php'; ?>

<?php require VIEWS_PATH . '/components/sections/reviews_section.php'; ?>
