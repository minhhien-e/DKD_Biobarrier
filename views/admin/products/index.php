<?php
$total = count($products);
$unitLabel = 'sản phẩm';
$createUrl = APP_URL . '/admin/products/create';
$createLabel = '+ Thêm sản phẩm';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="mb-3 flex items-center justify-end min-h-[24px]">
    <span data-batch-status class="text-xs font-semibold text-secondary hidden" aria-live="polite"></span>
</div>

<div class="admin-card overflow-x-auto"
    data-bulk-table
    data-bulk-entity="products"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-product-flags-batch
    data-batch-url="<?= e(APP_URL . '/admin/products/batch-flags') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" data-bulk-all aria-label="Chọn tất cả" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th>Ảnh</th>
                <th>Tên sản phẩm</th>
                <th>Danh mục</th>
                <th>Giá</th>
                <th>Nhãn (HOT / NEW)</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $prod): ?>
                <tr data-product-row="<?= (int) $prod->id ?>">
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $prod->id ?>" aria-label="Chọn sản phẩm #<?= (int) $prod->id ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td><?= (int) $prod->id ?></td>
                    <td>
                        <img src="<?= e($prod->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="font-semibold text-dark"><?= e($prod->name) ?></td>
                    <td class="text-paragraph"><?= e($prod->categoryName ?: '—') ?></td>
                    <td class="font-semibold text-secondary"><?= e($prod->getFormattedPrice()) ?></td>
                    <td class="whitespace-nowrap">
                        <div class="inline-flex items-center gap-4">
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-dark cursor-pointer select-none">
                                <input type="checkbox"
                                    data-flag-input="is_hot"
                                    <?= $prod->isHot ? 'checked' : '' ?>
                                    class="w-4 h-4 accent-secondary cursor-pointer">
                                <span>HOT</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-dark cursor-pointer select-none">
                                <input type="checkbox"
                                    data-flag-input="is_new"
                                    <?= $prod->isNew ? 'checked' : '' ?>
                                    class="w-4 h-4 accent-primary cursor-pointer">
                                <span>NEW</span>
                            </label>
                        </div>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <a href="<?= e(APP_URL . '/admin/reviews?product_id=' . $prod->id) ?>" class="admin-btn-ghost">Đánh giá</a>
                        <?php
                        $editUrl = APP_URL . '/admin/products/edit/' . (int) $prod->id;
                        $deleteUrl = APP_URL . '/admin/products/delete/' . (int) $prod->id;
                        $deleteConfirm = 'Xóa sản phẩm này?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
