<?php
$statusFilter = (string) ($_GET['status'] ?? '');
$hasFilters = ($_GET['search'] ?? '') !== '' || $statusFilter !== '';
$statusLabels = [
    'active' => ['Hoạt động', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'draft' => ['Nháp', 'bg-surface text-paragraph border-border'],
    'paused' => ['Tạm dừng', 'bg-amber-50 text-amber-700 border-amber-200'],
    'expired' => ['Hết hạn', 'bg-red-50 text-red-700 border-red-200'],
];
?>
<div class="admin-card p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="<?= e(APP_URL . '/admin/vouchers/create') ?>" class="admin-btn-primary no-underline shrink-0">+ Tạo Khuyến mãi</a>

    <form method="GET" action="<?= e(APP_URL . '/admin/vouchers') ?>" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto sm:flex-initial sm:justify-end">
        <div class="w-full sm:w-64">
            <input
                type="search"
                name="search"
                value="<?= e($_GET['search'] ?? '') ?>"
                placeholder="Tìm mã coupon hoặc tên..."
                class="admin-input"
            >
        </div>
        <div class="w-full sm:w-44">
            <select aria-label="L?c theo tr?ng th?i" name="status" class="admin-input">
                <option value="">Mọi trạng thái</option>
                <?php foreach ($statusLabels as $key => [$label, $cls]): ?>
                    <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="admin-btn-ghost px-4 py-2.5 text-xs shrink-0 whitespace-nowrap">Tìm kiếm</button>
        <?php if ($hasFilters): ?>
            <a href="<?= e(APP_URL . '/admin/vouchers') ?>" class="admin-btn-ghost px-3 py-2.5 text-xs no-underline shrink-0">Xóa lọc</a>
        <?php endif; ?>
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
                        [$stLabel, $stClass] = $statusLabels[$st] ?? [$st, 'bg-surface text-paragraph border-border'];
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
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= e($stClass) ?>">
                                <?= e($stLabel) ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="<?= e(APP_URL . '/admin/vouchers/' . (int) $item['id']) ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">Sửa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
