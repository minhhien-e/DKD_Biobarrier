<?php
$total = count($productGroups);
$unitLabel = $t('translation.product_groups');
$createUrl = APP_URL . '/admin/products/create';
$createLabel = $t('admin.add_product');
$showVariants = $searchTerm !== '' || ($listFilter['selected'] ?? null) !== null;
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="mb-3 flex items-center justify-end min-h-[24px]">
    <span data-batch-status class="text-xs font-semibold text-secondary hidden" aria-live="polite"></span>
</div>

<div class="admin-card overflow-x-auto"
    data-bulk-table data-bulk-reload
    data-bulk-entity="products"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-product-flags-batch
    data-batch-url="<?= e(APP_URL . '/admin/products/batch-flags') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <?php foreach ($productGroups as $groupId => $variants): ?>
        <?php
        $localized = array_column($variants, null, 'languageCode');
        $representative = $localized[RequestLanguage::DEFAULT] ?? $variants[0];
        ?>
        <details class="admin-product-group" data-product-group="<?= (int) $groupId ?>" <?= $showVariants ? 'open' : '' ?>>
            <summary class="admin-product-group-summary">
                <span class="text-sm text-paragraph">#<?= (int) $groupId ?></span>
                <img src="<?= e($representative->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                <span>
                    <strong class="block text-dark"><?= e($representative->name) ?></strong>
                    <?php if ($representative->group->sku !== ''): ?>
                        <small class="text-paragraph">SKU <?= e($representative->group->sku) ?></small>
                    <?php endif; ?>
                </span>
                <span class="font-semibold text-secondary whitespace-nowrap"><?= e($representative->getFormattedPrice()) ?></span>
                <span class="text-sm text-paragraph"><?= e($t('translation.group_variants', [
                    'languages' => implode(', ', array_map('strtoupper', array_keys($localized))),
                ])) ?></span>
            </summary>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="w-10"></th>
                        <th><?= e($t('translation.language')) ?></th>
                        <th><?= e($t('admin.image')) ?></th>
                        <th><?= e($t('admin.product_name')) ?></th>
                        <th><?= e($t('admin.category')) ?></th>
                        <th><?= e($t('admin.product_flags')) ?></th>
                        <th class="text-right"><?= e($t('admin.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($variants as $prod): ?>
                        <tr data-product-row="<?= (int) $prod->id ?>">
                            <td>
                                <input type="checkbox" data-bulk-item value="<?= (int) $prod->id ?>" aria-label="<?= e($t('admin.select_product', ['id' => $prod->id])) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                            </td>
                            <td><?= e(strtoupper($prod->languageCode)) ?></td>
                            <td>
                                <img src="<?= e($prod->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                            </td>
                            <td class="font-semibold text-dark"><?= e($prod->name) ?></td>
                            <td class="text-paragraph"><?= e($prod->categoryName ?: '—') ?></td>
                            <td class="whitespace-nowrap">
                                <div class="inline-flex items-center gap-4">
                                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-dark cursor-pointer select-none">
                                        <input type="checkbox"
                                            data-flag-input="is_hot"
                                            <?= in_array('hot', $prod->badges, true) ? 'checked' : '' ?>
                                            class="w-4 h-4 accent-secondary cursor-pointer">
                                        <span>HOT</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-dark cursor-pointer select-none">
                                        <input type="checkbox"
                                            data-flag-input="is_new"
                                            <?= in_array('new', $prod->badges, true) ? 'checked' : '' ?>
                                            class="w-4 h-4 accent-primary cursor-pointer">
                                        <span>NEW</span>
                                    </label>
                                </div>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <a href="<?= e(APP_URL . '/admin/reviews?product_id=' . $prod->id) ?>" class="admin-btn-ghost"><?= e($t('admin.reviews')) ?></a>
                                <?php
                                $editUrl = APP_URL . '/admin/products/edit/' . (int) $prod->id;
                                $deleteUrl = APP_URL . '/admin/products/delete/' . (int) $prod->id;
                                $deleteConfirm = $t('admin.delete_product');
                                require VIEWS_PATH . '/admin/_components/table_actions.php';
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    <?php endforeach; ?>
</div>
