<?php
$statusFilter = (string) ($_GET['status'] ?? '');
$statusLabels = [
    'active' => ['Hoạt động', 'admin-badge-green'],
    'draft' => ['Nháp', 'admin-badge-muted'],
    'paused' => ['Tạm dừng', 'admin-badge-amber'],
    'expired' => ['Hết hạn', 'admin-badge-red'],
];
?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <a href="<?= e(APP_URL . '/admin/vouchers/create') ?>" class="admin-btn-primary no-underline">+ Tạo Khuyến mãi</a>

    <form method="GET" action="<?= e(APP_URL . '/admin/vouchers') ?>" class="flex flex-wrap items-center gap-2">
        <input
            type="search"
            name="search"
            value="<?= e($_GET['search'] ?? '') ?>"
            placeholder="Tìm mã coupon hoặc tên..."
            class="admin-input w-56 sm:w-64"
        >
        <select name="status" class="admin-input w-40">
            <option value="">Mọi trạng thái</option>
            <?php foreach ($statusLabels as $key => [$label, $cls]): ?>
                <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="admin-btn-ghost px-4 py-2 text-xs">Tìm kiếm</button>
    </form>
</div>

<div class="admin-card overflow-x-auto">
    <table class="admin-table admin-table-compact">
        <thead>
            <tr>
                <th>Mã Coupon</th>
                <th>Tên chương trình</th>
                <th>Loại ưu đãi</th>
                <th>Lượt dùng</th>
                <th>Trạng thái</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($vouchers)): ?>
                <tr>
                    <td colspan="6" class="text-center py-8 text-paragraph">Chưa có chương trình khuyến mãi nào.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($vouchers as $item): ?>
                    <?php
                        $vType = (string) ($item['voucher_type'] ?? '');
                        $typeLabel = $voucherTypes[$vType]['label'] ?? $vType;
                        $st = (string) ($item['status'] ?? 'draft');
                        [$stLabel, $stClass] = $statusLabels[$st] ?? [$st, 'admin-badge-muted'];
                        $maxUses = $item['max_uses'] !== null ? (int) $item['max_uses'] : null;
                        $usedCount = (int) ($item['used_count'] ?? 0);
                    ?>
                    <tr>
                        <td>
                            <span class="font-mono font-bold text-secondary"><?= e($item['coupon_code'] ?? '—') ?></span>
                        </td>
                        <td class="font-semibold text-dark"><?= e($item['name'] ?? '') ?></td>
                        <td class="text-xs text-paragraph"><?= e($typeLabel) ?></td>
                        <td class="text-xs text-paragraph">
                            <?= $usedCount ?><?= $maxUses !== null ? (' / ' . $maxUses) : ' / ∞' ?>
                        </td>
                        <td>
                            <span class="admin-badge <?= e($stClass) ?>"><?= e($stLabel) ?></span>
                        </td>
                        <td class="text-right">
                            <a href="<?= e(APP_URL . '/admin/vouchers/' . (int) $item['id']) ?>" class="admin-btn-ghost text-xs px-3 py-1 no-underline">Sửa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
