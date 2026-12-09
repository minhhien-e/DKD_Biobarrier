<?php
$total = count($products);
$unitLabel = 'sản phẩm';
$createUrl = APP_URL . '/admin/products/create';
$createLabel = '+ Thêm sản phẩm';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Ảnh</th>
                <th>Tên sản phẩm</th>
                <th>Giá</th>
                <th>Nhãn</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $prod): ?>
                <tr>
                    <td><?= (int) $prod->id ?></td>
                    <td>
                        <img src="<?= e($prod->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="font-semibold text-dark"><?= e($prod->name) ?></td>
                    <td class="font-semibold text-secondary"><?= e($prod->getFormattedPrice()) ?></td>
                    <td>
                        <?php if ($prod->isHot): ?>
                            <span class="px-2 py-0.5 rounded bg-secondary text-white text-xs font-semibold mr-1">HOT</span>
                        <?php endif; ?>
                        <?php if ($prod->isNew): ?>
                            <span class="px-2 py-0.5 rounded bg-primary text-white text-xs font-semibold">NEW</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-right whitespace-nowrap">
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
