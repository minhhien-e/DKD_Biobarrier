<?php
$total = count($categoryRows);
$unitLabel = $t('admin.category_unit');
$categoryBaseUrl = APP_URL . ($categoryBasePath ?? '/admin/categories');
$createUrl = $categoryBaseUrl . '/create';
$createLabel = $t('admin.add_category');
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto"
    data-bulk-table
    data-bulk-entity="<?= e($categoryBulkEntity ?? 'categories') ?>"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" data-bulk-all aria-label="<?= e($t('admin.select_all')) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th><?= e($t('admin.image')) ?></th>
                <th><?= e($t('admin.category_name')) ?></th>
                <th>Slug</th>
                <th class="text-right"><?= e($t('admin.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categoryRows as ['node' => $cat, 'depth' => $depth]): ?>
                <tr>
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $cat->id ?>" aria-label="<?= e($t('admin.select_category', ['id' => $cat->id])) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td><?= (int) $cat->id ?></td>
                    <td>
                        <img src="<?= e($cat->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="font-semibold text-dark"><?= e(str_repeat('— ', $depth) . $cat->name) ?></td>
                    <td class="text-paragraph"><?= e($cat->slug) ?></td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $editUrl = $categoryBaseUrl . '/edit/' . (int) $cat->id;
                        $deleteUrl = $categoryBaseUrl . '/delete/' . (int) $cat->id;
                        $deleteConfirm = $t('admin.delete_category');
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
