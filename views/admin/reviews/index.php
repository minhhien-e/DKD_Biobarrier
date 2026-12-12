<?php
$total = count($reviews);
$unitLabel = $t('admin.review_unit');
$createUrl = APP_URL . '/admin/reviews/create'
    . ($selectedProductId !== null ? '?product_id=' . $selectedProductId : '');
$createLabel = $t('admin.add_review');
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto"
    data-bulk-table
    data-bulk-entity="reviews"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" data-bulk-all aria-label="<?= e($t('admin.select_all')) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th>Avatar</th>
                <th><?= e($t('admin.customer')) ?></th>
                <th><?= e($t('admin.products')) ?></th>
                <th><?= e($t('admin.body')) ?></th>
                <th><?= e($t('admin_pages.stars')) ?></th>
                <th class="text-right"><?= e($t('admin.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reviews as $rv): ?>
                <tr>
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $rv->id ?>" aria-label="<?= e($t('admin.select_review', ['id' => $rv->id])) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td><?= (int) $rv->id ?></td>
                    <td>
                        <img src="<?= e($rv->avatar) ?>" alt="" class="w-10 h-10 rounded-full object-cover block" width="40" height="40">
                    </td>
                    <td class="whitespace-nowrap">
                        <strong class="text-dark"><?= e($rv->author) ?></strong><br>
                        <span class="text-xs text-secondary"><?= e($rv->customer_type) ?></span>
                    </td>
                    <td>
                        <?php if ($rv->productId !== null): ?>
                            <a class="text-secondary font-semibold" href="<?= e(APP_URL . '/admin/products/edit/' . $rv->productId) ?>">
                                <?= e($rv->productName) ?>
                            </a>
                        <?php else: ?>
                            <span class="text-paragraph"><?= e($t('admin.general_review')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="max-w-md text-paragraph"><?= e($rv->content) ?></td>
                    <td class="font-bold text-secondary"><?= (int) $rv->rating ?> ★</td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $editUrl = APP_URL . '/admin/reviews/edit/' . (int) $rv->id;
                        $deleteUrl = APP_URL . '/admin/reviews/delete/' . (int) $rv->id;
                        $deleteConfirm = $t('admin.delete_review');
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
