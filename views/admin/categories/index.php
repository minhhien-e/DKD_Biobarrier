<?php
$total = count($categories);
$unitLabel = 'danh mục';
$createUrl = APP_URL . '/admin/categories/create';
$createLabel = '+ Thêm danh mục';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Ảnh</th>
                <th>Tên danh mục</th>
                <th>Slug</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= (int) $cat->id ?></td>
                    <td>
                        <img src="<?= e($cat->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="font-semibold text-dark"><?= e($cat->name) ?></td>
                    <td class="text-paragraph"><?= e($cat->slug) ?></td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $editUrl = APP_URL . '/admin/categories/edit/' . (int) $cat->id;
                        $deleteUrl = APP_URL . '/admin/categories/delete/' . (int) $cat->id;
                        $deleteConfirm = 'Xóa danh mục này?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
