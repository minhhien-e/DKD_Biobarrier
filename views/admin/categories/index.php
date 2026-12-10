<?php
$total = count($categoryRows);
$unitLabel = 'danh mục';
$categoryBaseUrl = APP_URL . ($categoryBasePath ?? '/admin/categories');
$createUrl = $categoryBaseUrl . '/create';
$createLabel = '+ Thêm danh mục';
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
                    <input type="checkbox" data-bulk-all aria-label="Chọn tất cả" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th>Ảnh</th>
                <th>Tên danh mục</th>
                <th>Slug</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categoryRows as ['node' => $cat, 'depth' => $depth]): ?>
                <tr>
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $cat->id ?>" aria-label="Chọn danh mục #<?= (int) $cat->id ?>" class="w-4 h-4 accent-secondary cursor-pointer">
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
                        $deleteConfirm = 'Xóa danh mục này? Danh mục con trực tiếp sẽ trở thành danh mục gốc.';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
