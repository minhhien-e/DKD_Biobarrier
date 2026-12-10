<?php
$statusLabels = [
    'new' => 'Mới',
    'contacted' => 'Đã liên hệ',
    'closed' => 'Hoàn tất',
];
$total = count($leads);
$unitLabel = 'yêu cầu liên hệ';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto"
    data-bulk-table
    data-bulk-entity="leads"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" data-bulk-all aria-label="Chọn tất cả" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th>Loại</th>
                <th>Khách hàng</th>
                <th>Nội dung / Sản phẩm</th>
                <th>Trạng thái</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($leads as $lead): ?>
                <tr>
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $lead['id'] ?>" aria-label="Chọn liên hệ #<?= (int) $lead['id'] ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td><?= (int) $lead['id'] ?></td>
                    <td class="whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $lead['type'] === 'product_consultation' ? 'bg-secondary text-white' : 'bg-primary/20 text-dark' ?>">
                            <?= $lead['type'] === 'product_consultation' ? 'Tư vấn SP' : 'Nhận tin' ?>
                        </span>
                    </td>
                    <td class="whitespace-nowrap">
                        <strong class="text-dark"><?= e($lead['fullname']) ?></strong><br>
                        <span class="text-xs text-secondary"><?= e($lead['phone']) ?></span>
                        <?php if ($lead['email'] !== ''): ?>
                            <br><span class="text-xs text-paragraph"><?= e($lead['email']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="max-w-md text-paragraph">
                        <?php if ($lead['product_name'] !== ''): ?>
                            <strong class="text-dark">SP: <?= e($lead['product_name']) ?></strong><br>
                        <?php endif; ?>
                        <?= e($lead['description']) ?>
                    </td>
                    <td class="whitespace-nowrap">
                        <form action="<?= APP_URL ?>/admin/leads/status/<?= (int) $lead['id'] ?>" method="POST" class="inline-flex items-center gap-2">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <select name="status" onchange="this.form.submit()" class="admin-input w-auto py-1.5 text-xs">
                                <?php foreach ($statusLabels as $val => $text): ?>
                                    <option value="<?= e($val) ?>" <?= $lead['status'] === $val ? 'selected' : '' ?>><?= e($text) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $deleteUrl = APP_URL . '/admin/leads/delete/' . (int) $lead['id'];
                        $deleteConfirm = 'Xóa liên hệ này?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
