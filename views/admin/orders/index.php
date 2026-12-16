<?php
/** @var Order[] $orders */
/** @var array{items: Order[], total: int, page: int, perPage: int, totalPages: int} $pagination */
/** @var string $searchTerm */
/** @var string $selectedStatus */
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var string $filterQuery */
$statusLabels = OrderStatus::labels();
$total = (int) ($pagination['total'] ?? count($orders));
$page = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['totalPages'] ?? 1);
$hasFilters = $searchTerm !== '' || $selectedStatus !== '' || $dateFrom !== '' || $dateTo !== '';
$pageUrl = static function (int $targetPage) use ($searchTerm, $selectedStatus, $dateFrom, $dateTo): string {
    $params = array_filter([
        'q' => $searchTerm,
        'status' => $selectedStatus,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'page' => $targetPage > 1 ? (string) $targetPage : '',
    ], static fn(string $v): bool => $v !== '');
    return APP_URL . '/admin/orders' . ($params !== [] ? ('?' . http_build_query($params)) : '');
};
?>

<div class="mb-4 flex items-center justify-between gap-3">
    <p class="m-0 text-sm text-slate-500">Tổng cộng <strong><?= $total ?></strong> đơn hàng</p>
    <?php if ($hasFilters): ?>
        <a href="<?= e(APP_URL . '/admin/orders') ?>" class="text-xs font-semibold text-secondary no-underline hover:underline">✕ Xóa bộ lọc</a>
    <?php endif; ?>
</div>

<form method="GET" action="<?= e(APP_URL . '/admin/orders') ?>" role="search"
    class="admin-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
    <div class="sm:col-span-2 lg:col-span-4">
        <label for="order-search-q" class="block text-xs font-semibold text-paragraph mb-1">Tìm kiếm</label>
        <input id="order-search-q" type="search" name="q" value="<?= e($searchTerm) ?>"
            placeholder="Mã đơn, tên khách, SĐT, tên SP, SKU..."
            class="admin-input">
    </div>

    <div class="lg:col-span-2">
        <label for="order-search-status" class="block text-xs font-semibold text-paragraph mb-1">Trạng thái</label>
        <select id="order-search-status" name="status" class="admin-input">
            <option value="">Tất cả</option>
            <?php foreach ($statusLabels as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $selectedStatus === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="lg:col-span-2">
        <label for="order-date-from" class="block text-xs font-semibold text-paragraph mb-1">Từ ngày</label>
        <input id="order-date-from" type="date" name="date_from" value="<?= e($dateFrom) ?>" class="admin-input">
    </div>

    <div class="lg:col-span-2">
        <label for="order-date-to" class="block text-xs font-semibold text-paragraph mb-1">Đến ngày</label>
        <input id="order-date-to" type="date" name="date_to" value="<?= e($dateTo) ?>" class="admin-input">
    </div>

    <div class="lg:col-span-2 flex gap-2">
        <button type="submit" class="admin-btn-primary flex-1 py-2">Áp dụng</button>
        <?php if ($hasFilters): ?>
            <a href="<?= e(APP_URL . '/admin/orders') ?>" class="admin-btn-ghost py-2 px-3 no-underline">Xóa</a>
        <?php endif; ?>
    </div>
</form>

<div class="admin-card overflow-x-auto">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="whitespace-nowrap">Mã đơn</th>
                <th>Khách hàng</th>
                <th class="whitespace-nowrap text-right">Tổng tiền</th>
                <th class="whitespace-nowrap">Trạng thái</th>
                <th class="text-right whitespace-nowrap"></th>
            </tr>
        </thead>
        <tbody>
            <?php if ($orders === []): ?>
                <tr>
                    <td colspan="5" class="text-center py-10 text-paragraph">Chưa có đơn hàng nào phù hợp.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $detailUrl = APP_URL . '/admin/orders/' . (int) $order->id
                        . ($filterQuery !== '' ? ('?return=' . urlencode($filterQuery)) : '');
                    $shortDate = $order->createdAt ? date('d/m/Y, H:i', strtotime($order->createdAt)) : '';
                    $initial = mb_strtoupper(mb_substr(trim($order->customerName) ?: 'K', 0, 1, 'UTF-8'), 'UTF-8');
                    ?>
                    <tr class="hover:bg-surface/50 transition">
                        <td class="whitespace-nowrap">
                            <a href="<?= e($detailUrl) ?>" class="font-bold text-dark no-underline hover:text-secondary block">
                                #<?= e($order->orderCode) ?>
                            </a>
                            <span class="text-xs text-paragraph"><?= e($shortDate) ?></span>
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-full bg-bg-soft text-secondary font-bold text-xs flex items-center justify-center shrink-0">
                                    <?= e($initial) ?>
                                </span>
                                <span class="font-medium text-dark"><?= e($order->customerName) ?></span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap text-right font-bold text-dark">
                            <?= e($order->getFormattedVndTotal()) ?>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?= e($order->status->badgeClass()) ?>">
                                <?= e($order->status->label()) ?>
                            </span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="<?= e($detailUrl) ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">Chi tiết →</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
    <nav aria-label="Phân trang đơn hàng" class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <span class="text-xs text-paragraph">Trang <?= $page ?> / <?= $totalPages ?></span>
        <div class="flex items-center gap-1.5">
            <?php if ($page > 1): ?>
                <a href="<?= e($pageUrl($page - 1)) ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">← Trước</a>
            <?php endif; ?>
            <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                <a href="<?= e($pageUrl($p)) ?>"
                    class="<?= $p === $page ? 'admin-btn-primary' : 'admin-btn-ghost' ?> text-xs px-3 py-1.5 no-underline">
                    <?= $p ?>
                </a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= e($pageUrl($page + 1)) ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">Sau →</a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
