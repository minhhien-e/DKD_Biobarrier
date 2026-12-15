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
    <table class="admin-table admin-table-compact">
        <thead>
            <tr>
                <th class="whitespace-nowrap">Mã đơn</th>
                <th>Khách hàng</th>
                <th class="whitespace-nowrap text-center">SL / Dòng</th>
                <th class="whitespace-nowrap">Tổng gốc (VNĐ)</th>
                <th class="whitespace-nowrap">Trạng thái</th>
                <th class="whitespace-nowrap">Ngày đặt</th>
                <th class="text-right whitespace-nowrap">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($orders === []): ?>
                <tr>
                    <td colspan="7" class="text-center py-8 text-paragraph">Chưa có đơn hàng nào phù hợp.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $detailUrl = APP_URL . '/admin/orders/' . (int) $order->id
                        . ($filterQuery !== '' ? ('?return=' . urlencode($filterQuery)) : '');
                    $refTotal = $order->getFormattedReferenceTotal($order->languageCode);
                    ?>
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="<?= e($detailUrl) ?>" class="font-bold text-secondary no-underline hover:underline">
                                #<?= e($order->orderCode) ?>
                            </a>
                            <span class="ml-1.5 px-1.5 py-0.5 rounded bg-surface text-[10px] font-bold text-dark uppercase">
                                <?= e($order->languageCode) ?>
                            </span>
                        </td>
                        <td class="whitespace-nowrap">
                            <strong class="text-dark block"><?= e($order->customerName) ?></strong>
                            <span class="text-xs text-secondary"><?= e($order->getFullPhone()) ?></span>
                            <?php if ($order->customerEmail !== ''): ?>
                                <span class="block text-xs text-paragraph"><?= e($order->customerEmail) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center whitespace-nowrap text-xs text-dark">
                            <strong><?= $order->getTotalQuantity() ?></strong>
                            <span class="text-paragraph">(<?= count($order->items) ?> dòng)</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <strong class="text-secondary block"><?= e($order->getFormattedVndTotal()) ?></strong>
                            <?php if ($refTotal !== null): ?>
                                <span class="text-[11px] text-paragraph">≈ <?= e($refTotal) ?> (tham khảo)</span>
                            <?php endif; ?>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?= e($order->status->badgeClass()) ?>">
                                <?= e($order->status->label()) ?>
                            </span>
                        </td>
                        <td class="text-xs text-paragraph whitespace-nowrap">
                            <?= e($order->createdAt) ?>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="<?= e($detailUrl) ?>" class="admin-btn-edit no-underline">Chi tiết</a>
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
