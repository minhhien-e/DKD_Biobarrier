<?php
/** @var Order[] $orders */
/** @var string $searchTerm */
/** @var string $selectedStatus */
/** @var string $selectedLang */
/** @var Language[] $languages */
$statusLabels = OrderStatus::labels();
$total = count($orders);
?>

<div class="mb-4 flex items-center justify-between gap-3">
    <p class="m-0 text-sm text-slate-500">Tổng cộng <strong><?= $total ?></strong> đơn hàng</p>
    <?php if ($searchTerm !== '' || $selectedStatus !== '' || ($dateFrom ?? '') !== '' || ($dateTo ?? '') !== ''): ?>
        <a href="<?= e(APP_URL . '/admin/orders') ?>" class="text-xs font-semibold text-secondary no-underline hover:underline">✕ Xóa bộ lọc</a>
    <?php endif; ?>
</div>

<form method="GET" action="<?= e(APP_URL . '/admin/orders') ?>" role="search"
    class="admin-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
    <div class="sm:col-span-2 lg:col-span-5">
        <label for="order-search-q" class="block text-xs font-semibold text-paragraph mb-1">Tìm kiếm</label>
        <input id="order-search-q" type="search" name="q" value="<?= e($searchTerm) ?>"
            placeholder="Mã đơn, tên khách, SĐT, tên sản phẩm..."
            class="admin-input">
    </div>

    <div class="lg:col-span-2">
        <label for="order-search-status" class="block text-xs font-semibold text-paragraph mb-1">Trạng thái</label>
        <select id="order-search-status" name="status" onchange="this.form.submit()" class="admin-input">
            <option value="">Tất cả</option>
            <?php foreach ($statusLabels as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $selectedStatus === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="lg:col-span-2">
        <label for="order-date-from" class="block text-xs font-semibold text-paragraph mb-1">Từ ngày</label>
        <input id="order-date-from" type="date" name="date_from" value="<?= e($dateFrom ?? '') ?>"
            onchange="this.form.submit()" class="admin-input">
    </div>

    <div class="lg:col-span-2">
        <label for="order-date-to" class="block text-xs font-semibold text-paragraph mb-1">Đến ngày</label>
        <input id="order-date-to" type="date" name="date_to" value="<?= e($dateTo ?? '') ?>"
            onchange="this.form.submit()" class="admin-input">
    </div>

    <div class="lg:col-span-1">
        <button type="submit" class="admin-btn-primary w-full py-2">Tìm</button>
    </div>
</form>

<div class="admin-card overflow-x-auto">
    <table class="admin-table admin-table-compact">
        <thead>
            <tr>
                <th class="whitespace-nowrap">Mã đơn</th>
                <th>Khách hàng</th>
                <th class="whitespace-nowrap">Tổng tiền</th>
                <th class="whitespace-nowrap">Trạng thái</th>
                <th class="whitespace-nowrap">Ngày đặt</th>
                <th class="text-right whitespace-nowrap">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($orders === []): ?>
                <tr>
                    <td colspan="6" class="text-center py-8 text-paragraph">Chưa có đơn hàng nào phù hợp.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="<?= e(APP_URL . '/admin/orders/' . (int) $order->id . '?lang=' . urlencode($selectedLang)) ?>"
                                class="font-bold text-secondary no-underline hover:underline">
                                #<?= e($order->orderCode) ?>
                            </a>
                        </td>
                        <td class="whitespace-nowrap">
                            <strong class="text-dark block"><?= e($order->customerName) ?></strong>
                            <span class="text-xs text-secondary"><?= e($order->getFullPhone()) ?></span>
                            <?php if ($order->customerEmail !== ''): ?>
                                <span class="block text-xs text-paragraph"><?= e($order->customerEmail) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="font-bold text-secondary whitespace-nowrap">
                            <?= e($order->getFormattedTotal($selectedLang)) ?>
                        </td>
                        <td class="whitespace-nowrap">
                            <form action="<?= e(APP_URL . '/admin/orders/status/' . (int) $order->id) ?>" method="POST" class="inline-flex">
                                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="return_to" value="<?= e('/admin/orders?lang=' . urlencode($selectedLang) . ($selectedStatus !== '' ? '&status=' . urlencode($selectedStatus) : '') . ($searchTerm !== '' ? '&q=' . urlencode($searchTerm) : '')) ?>">
                                <select name="status" onchange="this.form.submit()" class="admin-input w-auto py-1 text-xs">
                                    <?php foreach ($statusLabels as $val => $text): ?>
                                        <option value="<?= e($val) ?>" <?= $order->status->value === $val ? 'selected' : '' ?>><?= e($text) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td class="text-xs text-paragraph whitespace-nowrap">
                            <?= e($order->createdAt) ?>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="<?= e(APP_URL . '/admin/orders/' . (int) $order->id . '?lang=' . urlencode($selectedLang)) ?>"
                                class="admin-btn-edit no-underline">Chi tiết</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
