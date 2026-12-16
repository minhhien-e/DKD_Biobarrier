<?php
/** @var Order $order */
/** @var string $selectedLang */
/** @var Language[] $languages */
/** @var string $returnQuery */
$allowedNext = $order->status->allowedNextStatuses();
$backUrl = APP_URL . '/admin/orders' . ($returnQuery ?? '');
$refTotal = $order->getFormattedReferenceTotal($selectedLang);
$orderDate = $order->createdAt ? date('d/m/Y, H:i', strtotime($order->createdAt)) : '';
?>

<!-- Thanh tiêu đề đơn hàng -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <a href="<?= e($backUrl) ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">
            ← Quay lại
        </a>
        <h1 class="m-0 text-xl font-bold text-dark">#<?= e($order->orderCode) ?></h1>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?= e($order->status->badgeClass()) ?>">
            <?= e($order->status->label()) ?>
        </span>
        <?php if ($orderDate !== ''): ?>
            <span class="text-xs text-paragraph"><?= e($orderDate) ?></span>
        <?php endif; ?>
    </div>

    <div class="flex items-center gap-1.5">
        <span class="text-xs text-paragraph mr-1">Tên SP:</span>
        <?php foreach ($languages as $langOpt): ?>
            <?php
            $isActive = $selectedLang === $langOpt->code;
            $langUrl = APP_URL . '/admin/orders/' . (int) $order->id . '?lang=' . urlencode($langOpt->code)
                . (($returnQuery ?? '') !== '' ? '&return=' . urlencode($returnQuery) : '');
            ?>
            <a href="<?= e($langUrl) ?>"
                class="<?= $isActive ? 'admin-btn-primary' : 'admin-btn-ghost' ?> text-xs px-2.5 py-1 no-underline">
                <?= e(strtoupper($langOpt->code)) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- CỘT CHÍNH (Trái - 8 cột): Sản phẩm, Thanh toán, Lịch sử -->
    <div class="lg:col-span-8 flex flex-col gap-5 min-w-0">
        <!-- 1. Sản phẩm trong đơn -->
        <div class="admin-card overflow-x-auto">
            <div class="px-5 py-4 border-b border-border flex items-center justify-between">
                <h2 class="m-0 text-base font-bold text-dark">Sản phẩm trong đơn</h2>
                <span class="text-xs text-paragraph"><?= count($order->items) ?> dòng · <?= $order->getTotalQuantity() ?> sản phẩm</span>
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
                            <td colspan="5" class="text-center py-8 text-paragraph">Đơn hàng không có sản phẩm.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($order->items as $item): ?>
                            <?php $variantLabel = $item->getVariantLabel($selectedLang); ?>
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <?php if ($item->productImage !== ''): ?>
                                            <img src="<?= e($item->productImage) ?>" alt="" class="w-11 h-11 rounded-lg object-cover border border-border shrink-0">
                                        <?php endif; ?>
                                        <div class="min-w-0">
                                            <strong class="block text-sm text-dark"><?= e($item->getLocalizedName($selectedLang)) ?></strong>
                                            <?php if ($variantLabel !== ''): ?>
                                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-surface text-[11px] text-paragraph">
                                                    <?= e($variantLabel) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-xs text-paragraph whitespace-nowrap"><?= e($item->productSku ?: '—') ?></td>
                                <td class="whitespace-nowrap">
                                    <span class="font-semibold text-dark"><?= e($item->getFormattedVndFinalUnitPrice()) ?></span>
                                    <?php if ($item->discountPercent > 0): ?>
                                        <div class="text-[11px] text-paragraph">
                                            <span class="line-through"><?= e($item->getFormattedVndUnitPrice()) ?></span>
                                            <span class="text-red-600 font-bold ml-1">-<?= (int) $item->discountPercent ?>%</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center font-semibold text-dark whitespace-nowrap"><?= (int) $item->quantity ?></td>
                                <td class="text-right font-bold text-secondary whitespace-nowrap"><?= e($item->getFormattedVndLineTotal()) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <?php if ($order->shippingFee > 0 || isset($order->voucher['voucher_id'])): ?>
                        <tr>
                            <td colspan="4" class="text-right text-xs text-paragraph">Tạm tính / Phí vận chuyển</td>
                            <td class="text-right text-xs font-semibold text-dark whitespace-nowrap">
                                <?= e(CurrencyConverter::formatVnd($order->subtotal)) ?> / <?= e(CurrencyConverter::formatVnd($order->shippingFee)) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach (($order->voucherSnapshots ?: (!empty($order->voucher['voucher_id']) ? [$order->voucher] : [])) as $v): ?>
                        <?php
                            $vId = (int) ($v['voucher_id'] ?? $v['promotion_id'] ?? 0);
                            $vCode = (string) ($v['voucher_code'] ?? $v['coupon_code'] ?? '');
                            $vName = (string) ($v['voucher_name'] ?? $v['promotion_name'] ?? '');
                            $vType = (string) ($v['voucher_type'] ?? '');
                            $vMax = $v['voucher_max_discount_amount'] ?? null;
                            $vDiscount = (float) ($v['voucher_discount_amount'] ?? $v['total_discount'] ?? 0);
                            $vShipDiscount = (float) ($v['voucher_shipping_discount_amount'] ?? $v['shipping_discount'] ?? 0);
                        ?>
                        <tr>
                            <td colspan="4" class="text-xs text-paragraph">
                                <strong class="text-dark">Voucher #<?= $vId ?> · <?= e($vCode) ?></strong>
                                <?php if ($vName !== ''): ?> · <?= e($vName) ?><?php endif; ?>
                                <?php if ($vType !== ''): ?> <span class="px-1.5 py-0.5 rounded bg-surface font-mono text-[11px]"><?= e($vType) ?></span><?php endif; ?>
                                <?php if ($vMax !== null && (float) $vMax > 0): ?> · Giảm tối đa <?= e(CurrencyConverter::formatVnd((float) $vMax)) ?><?php endif; ?>
                                <?php if ($vShipDiscount > 0): ?> · Giảm ship <?= e(CurrencyConverter::formatVnd($vShipDiscount)) ?><?php endif; ?>
                            </td>
                            <td class="text-right font-semibold text-emerald-700 whitespace-nowrap">−<?= e(CurrencyConverter::formatVnd($vDiscount)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="border-t border-border bg-surface/50">
                        <td colspan="4" class="text-right font-bold text-dark">Tổng thanh toán (VNĐ)</td>
                        <td class="text-right font-bold text-lg text-secondary whitespace-nowrap">
                            <?= e($order->getFormattedVndTotal()) ?>
                        </td>
                    </tr>
                    <?php if ($refTotal !== null): ?>
                        <tr class="bg-surface/30">
                            <td colspan="4" class="text-right text-xs text-paragraph">
                                Quy đổi tham khảo (<?= e(CurrencyConverter::code($selectedLang)) ?>)
                            </td>
                            <td class="text-right text-xs font-semibold text-paragraph whitespace-nowrap">
                                ≈ <?= e($refTotal) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tfoot>
            </table>
        </div>

        <!-- 2. Thanh toán COD -->
        <?php if ($payment): ?>
            <?php
                $payStatus = (string) ($payment['status'] ?? 'pending');
                $payBadgeMap = [
                    'pending' => ['Chờ thanh toán', 'bg-amber-50 text-amber-700 border-amber-200'],
                    'paid' => ['Đã thanh toán', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    'failed' => ['Thất bại', 'bg-red-50 text-red-700 border-red-200'],
                    'expired' => ['Hết hạn', 'bg-surface text-paragraph border-border'],
                    'cancelled' => ['Đã hủy', 'bg-red-50 text-red-700 border-red-200'],
                    'refunded' => ['Đã hoàn tiền', 'bg-blue-50 text-blue-700 border-blue-200'],
                ];
                [$payLabel, $payBadgeClass] = $payBadgeMap[$payStatus] ?? [$payStatus, 'bg-surface text-paragraph border-border'];
                $actions = [
                    'pending' => ['paid' => 'Xác nhận đã thanh toán', 'failed' => 'Đánh dấu thất bại', 'expired' => 'Đánh dấu hết hạn'],
                    'failed' => ['pending' => 'Thử lại thanh toán', 'expired' => 'Đánh dấu hết hạn'],
                    'paid' => ['refunded' => 'Ghi nhận hoàn tiền'],
                ][$payStatus] ?? [];
            ?>
            <section class="admin-card p-5 flex flex-col gap-4">
                <div class="pb-3 border-b border-border flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="m-0 text-base font-bold text-dark">Thanh toán COD</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= e($payBadgeClass) ?>">
                            <?= e($payLabel) ?>
                        </span>
                    </div>
                    <div class="flex items-center gap-2.5 text-sm">
                        <strong class="text-secondary text-base"><?= e(CurrencyConverter::formatVnd((float) $payment['amount'])) ?></strong>
                        <?php if (!empty($payment['transaction_code'])): ?>
                            <span class="font-mono text-xs px-2 py-0.5 rounded bg-surface text-paragraph"><?= e($payment['transaction_code']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($actions): ?>
                    <form method="post" action="<?= e(APP_URL . '/admin/orders/payment/' . $order->id) ?>" class="flex flex-wrap items-end gap-3">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <div class="w-full sm:w-64">
                            <label class="admin-label" for="payment-ref">Mã giao dịch (tùy chọn)</label>
                            <input id="payment-ref" name="reference" maxlength="100" placeholder="VD: COD-123456" class="admin-input">
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <?php foreach ($actions as $value => $label): ?>
                                <button type="submit" name="status" value="<?= e($value) ?>" class="<?= $value === 'paid' ? 'admin-btn-primary' : 'admin-btn-ghost' ?> px-4 py-2.5 text-xs">
                                    <?= e($label) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <!-- 3. Lịch sử xử lý -->
        <div class="admin-card p-5 flex flex-col gap-3">
            <h2 class="m-0 text-base font-bold text-dark pb-2 border-b border-border">Lịch sử xử lý</h2>
            <?php if ($order->statusHistories === []): ?>
                <p class="m-0 text-xs text-paragraph">Chưa có lịch sử thay đổi trạng thái.</p>
            <?php else: ?>
                <ol class="m-0 p-0 list-none flex flex-col gap-3">
                    <?php foreach ($order->statusHistories as $h): ?>
                        <?php
                        $toEnum = OrderStatus::fromString((string) $h['to_status']);
                        $fromEnum = !empty($h['from_status']) ? OrderStatus::fromString((string) $h['from_status']) : null;
                        ?>
                        <li class="text-xs border-l-2 border-secondary pl-3 normal-case">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="text-dark">
                                    <?php if ($fromEnum !== null && $fromEnum === $toEnum): ?>
                                        Cập nhật thông tin
                                    <?php elseif ($fromEnum !== null): ?>
                                        <?= e($fromEnum->label()) ?> → <?= e($toEnum->label()) ?>
                                    <?php else: ?>
                                        <?= e($toEnum->label()) ?>
                                    <?php endif; ?>
                                </strong>
                                <span class="text-[11px] text-paragraph shrink-0"><?= e((string) $h['created_at']) ?></span>
                            </div>
                            <?php if (!empty($h['note'])): ?>
                                <p class="m-0 mt-1 text-xs leading-relaxed text-paragraph normal-case"><?= e((string) $h['note']) ?></p>
                            <?php endif; ?>
                            <span class="text-[11px] text-paragraph normal-case">Bởi: <?= e((string) $h['changed_by']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    </div>

    <!-- CỘT PHỤ (Phải - 4 cột): Xử lý trạng thái & Thông tin khách hàng -->
    <div class="lg:col-span-4 flex flex-col gap-5">
        <!-- 1. Xử lý đơn hàng -->
        <div class="admin-card p-5 flex flex-col gap-4">
            <h2 class="m-0 text-base font-bold text-dark pb-2.5 border-b border-border">Xử lý đơn hàng</h2>

            <?php if ($order->status === OrderStatus::Shipping || $order->status === OrderStatus::Completed): ?>
                <div class="p-3 rounded-xl bg-surface/60 border border-border flex flex-col gap-1.5 text-xs">
                    <span class="text-[11px] font-semibold uppercase text-paragraph">Xác nhận giao / nhận (2 chiều)</span>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-paragraph">Shop đã giao:</span>
                        <span class="font-semibold <?= $order->isAdminDelivered() ? 'text-emerald-700' : 'text-amber-700' ?>">
                            <?= $order->isAdminDelivered() ? ('✓ ' . e((string) $order->adminDeliveredAt)) : 'Chưa xác nhận' ?>
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-paragraph">Khách đã nhận:</span>
                        <span class="font-semibold <?= $order->isCustomerReceived() ? 'text-emerald-700' : 'text-amber-700' ?>">
                            <?= $order->isCustomerReceived() ? ('✓ ' . e((string) $order->customerReceivedAt)) : 'Chờ khách xác nhận' ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($allowedNext !== []): ?>
                <form action="<?= e(APP_URL . '/admin/orders/status/' . (int) $order->id) ?>" method="POST"
                    class="flex flex-col gap-2.5"
                    onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.textContent='Đang xử lý...';}">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="return_to" value="<?= e('/admin/orders/' . (int) $order->id . '?lang=' . urlencode($selectedLang) . (($returnQuery ?? '') !== '' ? '&return=' . urlencode($returnQuery) : '')) ?>">
                    <label for="order-next-status" class="admin-label mb-0">Chuyển trạng thái</label>
                    <select id="order-next-status" name="status" required class="admin-input text-sm">
                        <?php foreach ($allowedNext as $next): ?>
                            <?php
                                $optLabel = $next->label();
                                if ($next === OrderStatus::Completed) {
                                    $optLabel = $order->isCustomerReceived()
                                        ? 'Xác nhận đã giao & Hoàn thành'
                                        : 'Xác nhận đã giao (chờ khách nhận)';
                                }
                            ?>
                            <option value="<?= e($next->value) ?>"><?= e($optLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="note" maxlength="255" placeholder="Ghi chú xử lý (tùy chọn)..." class="admin-input text-xs py-2">
                    <button type="submit" class="admin-btn-primary w-full py-2.5 text-xs">Cập nhật trạng thái</button>
                </form>
            <?php else: ?>
                <p class="m-0 text-xs text-paragraph">
                    Đơn hàng đang ở trạng thái cuối (<strong><?= e($order->status->label()) ?></strong>)<?= $order->stockRestored ? ' · Đã hoàn tồn kho' : '' ?>.
                </p>
            <?php endif; ?>
        </div>

        <!-- 2. Khách hàng & Giao hàng -->
        <div class="admin-card p-5 flex flex-col gap-3.5 text-sm">
            <div class="pb-2.5 border-b border-border flex items-center justify-between gap-2">
                <h2 class="m-0 text-base font-bold text-dark">Khách hàng & Giao hàng</h2>
                <span class="px-1.5 py-0.5 rounded bg-surface text-[11px] font-bold text-dark uppercase"><?= e($order->languageCode) ?></span>
            </div>

            <div>
                <strong class="block text-dark"><?= e($order->customerName) ?></strong>
                <span class="block text-xs text-secondary font-medium mt-0.5"><?= e($order->getFullPhone()) ?></span>
                <?php if ($order->customerEmail !== ''): ?>
                    <span class="block text-xs text-paragraph mt-0.5"><?= e($order->customerEmail) ?></span>
                <?php endif; ?>
            </div>

            <div class="pt-3 border-t border-border">
                <span class="text-xs font-semibold text-paragraph block mb-1">Địa chỉ giao hàng</span>
                <span class="text-xs text-dark leading-relaxed"><?= e($order->getFullAddress()) ?></span>
            </div>

            <?php if ($order->note !== ''): ?>
                <div class="pt-3 border-t border-border">
                    <span class="text-xs font-semibold text-paragraph block mb-1">Ghi chú của khách</span>
                    <p class="m-0 text-xs text-dark bg-surface/60 rounded-lg p-2.5 leading-relaxed"><?= e($order->note) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
