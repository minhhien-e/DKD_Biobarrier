<?php
$total = count($productGroups);
$unitLabel = $t('translation.product_groups');
$createUrl = APP_URL . '/admin/products/create';
$createLabel = $t('admin.add_product');
$tagOptions = require CONFIG_PATH . '/product_tags.php';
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
    data-group-active-url="<?= e(APP_URL . '/admin/products/group-active') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" data-bulk-all aria-label="<?= e($t('admin.select_all')) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th><?= e($t('admin.image')) ?></th>
                <th><?= e($t('admin.product_name')) ?></th>
                <th><?= e($t('admin.category')) ?></th>
                <th><?= e($t('admin.price')) ?></th>
                <th><?= e($t('translation.language')) ?></th>
                <th>Trạng thái</th>
                <th><?= e($t('admin.product_flags')) ?></th>
                <th class="text-right"><?= e($t('admin.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productGroups as $groupId => $variants): ?>
                <?php
                $localized = array_column($variants, null, 'languageCode');
                $rep = $localized[RequestLanguage::DEFAULT] ?? $variants[0];
                $isActive = $rep->group->isActive;
                ?>
                <tr data-product-group="<?= (int) $groupId ?>" data-product-row="<?= (int) $rep->id ?>" class="<?= $isActive ? '' : 'opacity-60' ?>">
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $rep->id ?>" aria-label="<?= e($t('admin.select_product', ['id' => $rep->id])) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td>#<?= (int) $groupId ?></td>
                    <td>
                        <img src="<?= e($rep->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td>
                        <strong class="block text-dark"><?= e($rep->name) ?></strong>
                        <?php if ($rep->group->sku !== ''): ?>
                            <small class="text-paragraph">SKU <?= e($rep->group->sku) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-paragraph"><?= e($rep->categoryName ?: '—') ?></td>
                    <td class="font-semibold text-secondary whitespace-nowrap"><?= e($rep->getFormattedPrice()) ?></td>
                    <td class="whitespace-nowrap">
                        <div class="inline-flex flex-wrap gap-1">
                            <?php foreach (array_keys($localized) as $langCode): ?>
                                <span class="px-2 py-0.5 rounded bg-surface text-xs font-semibold text-dark uppercase">
                                    <?= e($langCode) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td class="whitespace-nowrap">
                        <button type="button"
                            data-group-active-toggle
                            data-group-id="<?= (int) $groupId ?>"
                            data-active="<?= $isActive ? '1' : '0' ?>"
                            class="px-3 py-1 rounded-full text-xs font-semibold border-0 cursor-pointer transition whitespace-nowrap <?= $isActive ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                            <?= $isActive ? 'Đang hiển thị' : 'Đang ẩn' ?>
                        </button>
                    </td>
                    <td class="whitespace-nowrap">
                        <div class="inline-flex flex-wrap items-center gap-3">
                            <?php foreach ($tagOptions as $code => $option): ?>
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-dark cursor-pointer select-none">
                                    <input type="checkbox"
                                        data-flag-input="<?= e($code) ?>"
                                        <?= in_array($code, $rep->badges, true) ? 'checked' : '' ?>
                                        class="w-4 h-4 accent-secondary cursor-pointer">
                                    <span><?= e($option['short']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <a href="<?= e(APP_URL . '/admin/reviews?product_id=' . $rep->id) ?>" class="admin-btn-ghost"><?= e($t('admin.reviews')) ?></a>
                        <?php
                        $editUrl = APP_URL . '/admin/products/edit/' . (int) $rep->id;
                        $deleteUrl = APP_URL . '/admin/products/delete/' . (int) $rep->id;
                        $deleteConfirm = 'Xóa cả nhóm sản phẩm này (mọi bản dịch)?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
