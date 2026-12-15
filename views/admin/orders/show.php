<?php
/** @var Order $order */
/** @var string $selectedLang */
/** @var Language[] $languages */
$statusLabels = OrderStatus::labels();
?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="<?= e(APP_URL . '/admin/orders?lang=' . urlencode($selectedLang)) ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">
        ← Quay lại danh sách
    </a>

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-semibold text-paragraph">Xem sản phẩm theo ngôn ngữ:</span>
        <?php foreach ($languages as $langOpt): ?>
            <?php $isActive = $selectedLang === $langOpt->code; ?>
            <a href="<?= e(APP_URL . '/admin/orders/' . (int) $order->id . '?lang=' . urlencode($langOpt->code)) ?>"
                class="<?= $isActive ? 'admin-btn-primary' : 'admin-btn-ghost' ?> text-xs px-3 py-1.5 no-underline">
                <?= e(strtoupper($langOpt->code)) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 admin-card p-5 flex flex-col gap-4">
        <div class="pb-3 border-b border-border flex items-center justify-between gap-2">
            <h2 class="m-0 text-base font-bold text-dark">Thông tin đơn hàng</h2>
            <span class="text-xs text-paragraph"><?= e($order->createdAt) ?></span>
        </div>

        <div class="flex flex-col gap-2.5 text-sm">
            <div>
                <span class="text-xs text-paragraph block">Mã đơn hàng</span>
                <strong class="text-secondary">#<?= e($order->orderCode) ?></strong>
            </div>
            <div>
                <span class="text-xs text-paragraph block">Khách hàng</span>
                <strong class="text-dark"><?= e($order->customerName) ?></strong>
            </div>
            <div>
                <span class="text-xs text-paragraph block">Số điện thoại</span>
                <strong class="text-dark"><?= e($order->getFullPhone()) ?></strong>
            </div>
            <?php if ($order->customerEmail !== ''): ?>
                <div>
                    <span class="text-xs text-paragraph block">Email</span>
                    <span class="text-dark"><?= e($order->customerEmail) ?></span>
                </div>
            <?php endif; ?>
            <div>
                <span class="text-xs text-paragraph block">Địa chỉ giao hàng</span>
                <span class="text-dark"><?= e($order->shippingAddress) ?></span>
            </div>
            <?php if ($order->note !== ''): ?>
                <div>
                    <span class="text-xs text-paragraph block">Ghi chú</span>
                    <span class="text-dark"><?= e($order->note) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <form action="<?= e(APP_URL . '/admin/orders/status/' . (int) $order->id) ?>" method="POST" class="pt-3 border-t border-border flex flex-col gap-2">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="return_to" value="<?= e('/admin/orders/' . (int) $order->id . '?lang=' . urlencode($selectedLang)) ?>">
            <label for="order-status" class="admin-label mb-0">Trạng thái đơn hàng</label>
            <div class="flex gap-2">
                <select id="order-status" name="status" class="admin-input flex-1 text-sm">
                    <?php foreach ($statusLabels as $val => $text): ?>
                        <option value="<?= e($val) ?>" <?= $order->status->value === $val ? 'selected' : '' ?>><?= e($text) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="admin-btn-primary text-xs px-4">Lưu</button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-8 admin-card overflow-x-auto">
        <div class="px-5 py-4 border-b border-border flex items-center justify-between">
            <h2 class="m-0 text-base font-bold text-dark">Sản phẩm trong đơn (<?= e(strtoupper($selectedLang)) ?>)</h2>
            <span class="text-xs text-paragraph"><?= count($order->items) ?> dòng sản phẩm</span>
        </div>

        <table class="admin-table admin-table-compact">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th class="whitespace-nowrap">SKU</th>
                    <th class="whitespace-nowrap">Đơn giá</th>
                    <th class="whitespace-nowrap text-center">SL</th>
                    <th class="whitespace-nowrap text-right">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($order->items === []): ?>
                    <tr>
                        <td colspan="5" class="text-center py-8 text-paragraph">Không có dữ liệu bản dịch cho ngôn ngữ <?= e(strtoupper($selectedLang)) ?>.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($order->items as $item): ?>
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <?php if ($item->productImage !== ''): ?>
                                        <img src="<?= e($item->productImage) ?>" alt="" class="w-11 h-11 rounded-lg object-cover border border-border shrink-0">
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <strong class="block text-sm text-dark"><?= e($item->productName) ?></strong>
                                        <?php if ($item->getVariantLabel() !== ''): ?>
                                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-surface text-[11px] text-paragraph">
                                                <?= e($item->getVariantLabel()) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="text-xs text-paragraph whitespace-nowrap"><?= e($item->productSku ?: '—') ?></td>
                            <td class="whitespace-nowrap">
                                <span class="font-semibold text-dark"><?= e($item->getFormattedFinalUnitPrice()) ?></span>
                                <?php if ($item->discountPercent > 0): ?>
                                    <div class="text-[11px] text-paragraph">
                                        <span class="line-through"><?= e($item->getFormattedUnitPrice()) ?></span>
                                        <span class="text-red-600 font-bold ml-1">-<?= (int) $item->discountPercent ?>%</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center font-semibold text-dark whitespace-nowrap"><?= (int) $item->quantity ?></td>
                            <td class="text-right font-bold text-secondary whitespace-nowrap"><?= e($item->getFormattedLineTotal()) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="border-t border-border bg-surface/50">
                    <td colspan="4" class="text-right font-bold text-dark">Tổng cộng</td>
                    <td class="text-right font-bold text-lg text-secondary whitespace-nowrap">
                        <?= e($order->getFormattedTotal($selectedLang)) ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
