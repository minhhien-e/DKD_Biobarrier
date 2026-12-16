<?php
$total = count($productGroups);
$unitLabel = $t('translation.product_groups');
$createUrl = APP_URL . '/admin/products/create';
$createLabel = $t('admin.add_product');
$tagOptions = require CONFIG_PATH . '/product_tags.php';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="mb-3 flex items-center justify-between gap-3">
    <a class="admin-btn-ghost" href="<?= e(APP_URL . '/admin/products/attributes') ?>"><?= e($t('attributes.manage')) ?></a>
    <span class="text-xs text-paragraph">Kéo thả ⋮⋮ hoặc nhập số để đổi vị trí hiển thị sản phẩm.</span>
</div>

<div data-batch-status role="status" aria-live="polite" class="admin-toast hidden"></div>

<div class="admin-card overflow-x-auto"
    data-bulk-table data-bulk-reload
    data-bulk-entity="products"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-product-flags-batch
    data-batch-url="<?= e(APP_URL . '/admin/products/batch-flags') ?>"
    data-group-active-url="<?= e(APP_URL . '/admin/products/group-active') ?>"
    data-reorder-url="<?= e(APP_URL . '/admin/products/reorder') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table admin-table-compact">
        <thead>
            <tr>
                <th class="w-9">
                    <input type="checkbox" data-bulk-all aria-label="<?= e($t('admin.select_all')) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th class="w-24 whitespace-nowrap">Vị trí</th>
                <th><?= e($t('admin.products')) ?></th>
                <th class="whitespace-nowrap"><?= e($t('admin.category')) ?></th>
                <th class="whitespace-nowrap"><?= e($t('admin.price')) ?></th>
                <th class="whitespace-nowrap text-center">Hiển thị</th>
                <th class="whitespace-nowrap"><?= e($t('admin.product_flags')) ?></th>
                <th class="text-right whitespace-nowrap"><?= e($t('admin.actions')) ?></th>
            </tr>
        </thead>
        <tbody data-sortable-tbody>
            <?php foreach ($productGroups as $groupId => $variants): ?>
                <?php
                $localized = array_column($variants, null, 'languageCode');
                $rep = $localized[RequestLanguage::DEFAULT] ?? $variants[0];
                $isActive = $rep->group->isActive;
                $sortOrder = $rep->group->sortOrder;
                ?>
                <tr draggable="true"
                    data-product-group="<?= (int) $groupId ?>"
                    data-product-row="<?= (int) $rep->id ?>"
                    class="<?= $isActive ? '' : 'opacity-60' ?>">
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $rep->id ?>" aria-label="<?= e($t('admin.select_product', ['id' => $rep->id])) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td class="whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            <span class="admin-drag-handle" title="Kéo để sắp xếp" aria-hidden="true">⋮⋮</span>
                            <input type="number"
                                min="1"
                                max="<?= max(1, (int) $total) ?>"
                                step="1"
                                value="<?= (int) $sortOrder ?>"
                                data-sort-input
                                data-group-id="<?= (int) $groupId ?>"
                                aria-label="Vị trí sản phẩm #<?= (int) $groupId ?>"
                                class="admin-input admin-sort-input">
                        </div>
                    </td>
                    <td>
                        <div class="flex items-center gap-2.5 min-w-[180px] max-w-[280px]">
                            <img src="<?= e($rep->image) ?>" alt="" class="w-10 h-10 rounded-lg object-cover block shrink-0 border border-border" width="40" height="40">
                            <div class="min-w-0">
                                <a href="<?= e(APP_URL . '/admin/products/edit/' . (int) $rep->id) ?>" class="font-semibold text-dark no-underline hover:text-secondary block leading-snug line-clamp-2">
                                    <?= e($rep->name) ?>
                                </a>
                                <div class="flex flex-wrap items-center gap-1 mt-1">
                                    <?php if ($rep->group->sku !== ''): ?>
                                        <span class="text-[11px] text-paragraph">SKU: <?= e($rep->group->sku) ?></span>
                                    <?php endif; ?>
                                    <?php foreach (array_keys($localized) as $langCode): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-surface text-[10px] font-bold text-dark uppercase leading-none">
                                            <?= e($langCode) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="text-paragraph text-xs min-w-[120px] max-w-[170px] leading-snug">
                        <?php if ($rep->categoryNames !== []): ?>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($rep->categoryNames as $catName): ?>
                                    <span class="inline-block px-2 py-0.5 rounded bg-surface text-dark text-[11px] font-medium"><?= e($catName) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td class="font-semibold text-secondary whitespace-nowrap"><?= e($rep->getFormattedPrice()) ?></td>
                    <td class="whitespace-nowrap text-center">
                        <button type="button"
                            data-group-active-toggle
                            data-group-id="<?= (int) $groupId ?>"
                            data-active="<?= $isActive ? '1' : '0' ?>"
                            title="<?= $isActive ? 'Đang hiển thị — bấm để ẩn' : 'Đang ẩn — bấm để hiện' ?>"
                            aria-label="<?= $isActive ? 'Đang hiển thị — bấm để ẩn' : 'Đang ẩn — bấm để hiện' ?>"
                            class="admin-eye-btn <?= $isActive ? 'is-active' : '' ?>">
                            <svg data-eye-open class="w-4 h-4 <?= $isActive ? '' : 'hidden' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg data-eye-closed class="w-4 h-4 <?= $isActive ? 'hidden' : '' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                <line x1="2" x2="22" y1="2" y2="22"/>
                            </svg>
                        </button>
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center gap-1 min-w-[120px] max-w-[180px]">
                            <?php foreach ($tagOptions as $code => $option): ?>
                                <?php $checked = in_array($code, $rep->badges, true); ?>
                                <label class="admin-tag-chip <?= $checked ? 'is-checked' : '' ?>">
                                    <input type="checkbox"
                                        data-flag-input="<?= e($code) ?>"
                                        <?= $checked ? 'checked' : '' ?>
                                        class="sr-only">
                                    <span><?= e($option['short']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            <a href="<?= e(APP_URL . '/admin/reviews?product_id=' . $rep->id) ?>" class="admin-btn-ghost text-xs px-2.5 py-1.5 no-underline"><?= e($t('admin.reviews')) ?></a>
                            <?php
                            $editUrl = APP_URL . '/admin/products/edit/' . (int) $rep->id;
                            $deleteUrl = APP_URL . '/admin/products/delete/' . (int) $rep->id;
                            $deleteConfirm = 'Xóa cả nhóm sản phẩm này (mọi bản dịch)?';
                            require VIEWS_PATH . '/admin/_components/table_actions.php';
                            ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
