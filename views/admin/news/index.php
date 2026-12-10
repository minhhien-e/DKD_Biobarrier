<?php
$total = count($newsList);
$unitLabel = 'bài viết';
$createUrl = APP_URL . '/admin/news/create';
$createLabel = '+ Thêm bài viết';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto"
    data-bulk-table
    data-bulk-entity="news"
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
                <th>Tiêu đề</th>
                <th>Danh mục</th>
                <th>Ngày / Địa điểm</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($newsList as $item): ?>
                <tr>
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $item->id ?>" aria-label="Chọn bài viết #<?= (int) $item->id ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td><?= (int) $item->id ?></td>
                    <td>
                        <img src="<?= e($item->image) ?>" alt="" class="w-14 h-10 rounded-lg object-cover block" width="56" height="40">
                    </td>
                    <td class="font-semibold text-dark max-w-md"><?= e($item->title) ?></td>
                    <td class="text-paragraph"><?= e($item->categoryName ?: '—') ?></td>
                    <td class="text-paragraph whitespace-nowrap">
                        <?= e($item->publishedAt) ?><br>
                        <span class="text-xs"><?= e($item->location) ?></span>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $editUrl = APP_URL . '/admin/news/edit/' . (int) $item->id;
                        $deleteUrl = APP_URL . '/admin/news/delete/' . (int) $item->id;
                        $deleteConfirm = 'Xóa bài viết này?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
