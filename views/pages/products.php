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
        <?php
        $baseFilterUrl = $parentCategoryUrl ?? '';
        $activeCatId = $activeCategoryId ?? null;
        ?>
        <nav aria-label="<?= e($t('product.catalog.subcategories')) ?>" class="mb-8">
            <ul class="flex flex-wrap gap-2.5">
                <li>
                    <a href="<?= e($baseFilterUrl) ?>"
                        class="inline-block rounded-full border px-4 py-2 text-sm font-semibold no-underline transition-colors <?= $activeCatId === null ? 'bg-secondary border-secondary text-white' : 'border-border bg-white text-dark hover:border-secondary hover:text-secondary' ?>">
                        <?= e($t('common.all') !== 'common.all' ? $t('common.all') : 'Tất cả') ?>
                    </a>
                </li>
                <?php foreach ($subcategories as $subcategory): ?>
                    <?php $isActive = $activeCatId === $subcategory->id; ?>
                    <li>
                        <a href="<?= e($baseFilterUrl . '?cat=' . (int) $subcategory->id) ?>"
                            class="inline-block rounded-full border px-4 py-2 text-sm font-semibold no-underline transition-colors <?= $isActive ? 'bg-secondary border-secondary text-white' : 'border-border bg-white text-dark hover:border-secondary hover:text-secondary' ?>">
                            <?= e($subcategory->name) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>

    <?php if ($products !== []): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-10">
            <?php foreach ($products as $product): ?>
                <?php require VIEWS_PATH . '/components/cards/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="py-12 text-center text-paragraph"><?= e($t('admin.no_filter_results')) ?></p>
    <?php endif; ?>
</section>

<?php require VIEWS_PATH . '/components/sections/skincare_routine.php'; ?>

<?php require VIEWS_PATH . '/components/sections/reviews_section.php'; ?>
