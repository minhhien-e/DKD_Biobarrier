<?php
$total = count($reviews);
$unitLabel = 'đánh giá';
$createUrl = APP_URL . '/admin/reviews/create';
$createLabel = '+ Thêm đánh giá';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Avatar</th>
                <th>Khách hàng</th>
                <th>Nội dung</th>
                <th>Sao</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reviews as $rv): ?>
                <tr>
                    <td><?= (int) $rv->id ?></td>
                    <td>
                        <img src="<?= e($rv->avatar) ?>" alt="" class="w-10 h-10 rounded-full object-cover block" width="40" height="40">
                    </td>
                    <td class="whitespace-nowrap">
                        <strong class="text-dark"><?= e($rv->author) ?></strong><br>
                        <span class="text-xs text-secondary"><?= e($rv->customer_type) ?></span>
                    </td>
                    <td class="max-w-md text-paragraph"><?= e($rv->content) ?></td>
                    <td class="font-bold text-secondary"><?= (int) $rv->rating ?> ★</td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $editUrl = APP_URL . '/admin/reviews/edit/' . (int) $rv->id;
                        $deleteUrl = APP_URL . '/admin/reviews/delete/' . (int) $rv->id;
                        $deleteConfirm = 'Xóa đánh giá này?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
