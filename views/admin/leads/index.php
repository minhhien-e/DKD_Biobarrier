<?php
$statusLabels = [
    'new' => 'Mới',
    'contacted' => 'Đã liên hệ',
    'closed' => 'Hoàn tất',
];
?>
<div class="mb-6">
    <p class="m-0 text-sm">Tổng cộng: <strong><?= count($leads) ?></strong> yêu cầu liên hệ</p>
</div>

<div class="bg-white rounded-xl border border-border overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-surface border-b border-border text-dark">
            <tr>
                <th class="px-4 py-3">ID</th>
                <th class="px-4 py-3">Loại</th>
                <th class="px-4 py-3">Khách hàng</th>
                <th class="px-4 py-3">Nội dung / Sản phẩm</th>
                <th class="px-4 py-3">Trạng thái</th>
                <th class="px-4 py-3 text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            <?php if (empty($leads)): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-paragraph">Chưa có khách hàng nào gửi thông tin.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($leads as $lead): ?>
                <tr>
                    <td class="px-4 py-3"><?= (int) $lead['id'] ?></td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $lead['type'] === 'product_consultation' ? 'bg-secondary text-white' : 'bg-primary/20 text-dark' ?>">
                            <?= $lead['type'] === 'product_consultation' ? 'Tư vấn SP' : 'Nhận tin' ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <strong class="text-dark"><?= e($lead['fullname']) ?></strong><br>
                        <span class="text-xs text-secondary"><?= e($lead['phone']) ?></span>
                        <?php if (!empty($lead['email'])): ?>
                            <br><span class="text-xs text-paragraph"><?= e($lead['email']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 max-w-md text-paragraph">
                        <?php if (!empty($lead['product_name'])): ?>
                            <strong class="text-dark">SP: <?= e($lead['product_name']) ?></strong><br>
                        <?php endif; ?>
                        <?= e($lead['description']) ?>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <form action="<?= APP_URL ?>/admin/leads/status/<?= (int) $lead['id'] ?>" method="POST" class="inline-flex items-center gap-2">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <select name="status" onchange="this.form.submit()"
                                class="px-2.5 py-1.5 text-xs border border-gray-300 rounded-lg bg-white">
                                <?php foreach ($statusLabels as $val => $text): ?>
                                    <option value="<?= e($val) ?>" <?= $lead['status'] === $val ? 'selected' : '' ?>><?= e($text) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <form action="<?= APP_URL ?>/admin/leads/delete/<?= (int) $lead['id'] ?>" method="POST" class="inline"
                            onsubmit="return confirm('Xóa liên hệ này?')">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="px-3 py-1.5 rounded bg-red-100 text-red-700 font-semibold border-0 cursor-pointer">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
