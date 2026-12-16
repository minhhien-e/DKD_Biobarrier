<?php
/** @var Order $order */
/** @var string $selectedLang */
/** @var Language[] $languages */
/** @var string $returnQuery */
$allowedNext = $order->status->allowedNextStatuses();
$backUrl = APP_URL . '/admin/orders' . ($returnQuery ?? '');
$refTotal = $order->getFormattedReferenceTotal($selectedLang);
?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="<?= e($backUrl) ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">
        ← Quay lại danh sách
    </a>

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-semibold text-paragraph">Ngôn ngữ hiển thị tên SP:</span>
        <?php foreach ($languages as $langOpt): ?>
            <?php
            $isActive = $selectedLang === $langOpt->code;
            $langUrl = APP_URL . '/admin/orders/' . (int) $order->id . '?lang=' . urlencode($langOpt->code)
                . (($returnQuery ?? '') !== '' ? '&return=' . urlencode($returnQuery) : '');
            ?>
            <a href="<?= e($langUrl) ?>"
                class="<?= $isActive ? 'admin-btn-primary' : 'admin-btn-ghost' ?> text-xs px-3 py-1.5 no-underline">
                <?= e(strtoupper($langOpt->code)) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 flex flex-col gap-5">
        <div class="admin-card p-5 flex flex-col gap-4">
            <div class="pb-3 border-b border-border flex items-center justify-between gap-2">
                <h2 class="m-0 text-base font-bold text-dark">Thông tin đơn hàng</h2>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?= e($order->status->badgeClass()) ?>">
                    <?= e($order->status->label()) ?>
                </span>
            </div>

            <div class="flex flex-col gap-2.5 text-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-paragraph">Mã đơn hàng</span>
                    <strong class="text-secondary">#<?= e($order->orderCode) ?></strong>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-paragraph">Ngày đặt</span>
                    <span class="text-xs text-dark"><?= e($order->createdAt) ?></span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-paragraph">Ngôn ngữ lúc đặt</span>
                    <span class="px-1.5 py-0.5 rounded bg-surface text-[11px] font-bold text-dark uppercase"><?= e($order->languageCode) ?></span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-paragraph">Số dòng / Tổng SL</span>
                    <strong class="text-dark"><?= count($order->items) ?> dòng / <?= $order->getTotalQuantity() ?> sản phẩm</strong>
                </div>
                <hr class="border-border my-1">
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
                <?php if ($order->shippingAdminAddress !== ''): ?>
                    <div>
                        <span class="text-xs text-paragraph block">Tỉnh/Thành phố, Phường/Xã</span>
                        <strong class="text-dark"><?= e($order->shippingAdminAddress) ?></strong>
                    </div>
                <?php endif; ?>
                <div>
                    <span class="text-xs text-paragraph block">Địa chỉ chi tiết</span>
                    <span class="text-dark"><?= e($order->shippingAddress) ?></span>
                </div>
                <?php if ($order->note !== ''): ?>
                    <div>
                        <span class="text-xs text-paragraph block">Ghi chú của khách</span>
                        <span class="text-dark"><?= e($order->note) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pt-3 border-t border-border">
                <?php if ($allowedNext !== []): ?>
                    <form action="<?= e(APP_URL . '/admin/orders/status/' . (int) $order->id) ?>" method="POST"
                        class="flex flex-col gap-2.5"
                        onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.textContent='Đang xử lý...';}">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="return_to" value="<?= e('/admin/orders/' . (int) $order->id . '?lang=' . urlencode($selectedLang) . (($returnQuery ?? '') !== '' ? '&return=' . urlencode($returnQuery) : '')) ?>">
                        <label for="order-next-status" class="admin-label mb-0">Chuyển trạng thái</label>
                        <select id="order-next-status" name="status" required class="admin-input text-sm">
                            <?php foreach ($allowedNext as $next): ?>
                                <option value="<?= e($next->value) ?>"><?= e($next->label()) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="note" maxlength="255" placeholder="Ghi chú xử lý (tùy chọn)..." class="admin-input text-xs py-2">
                        <button type="submit" class="admin-btn-primary w-full py-2 text-xs">Cập nhật trạng thái</button>
                    </form>
                <?php else: ?>
                    <p class="m-0 text-xs text-paragraph">
                        Đơn hàng đang ở trạng thái cuối (<strong><?= e($order->status->label()) ?></strong>)<?= $order->stockRestored ? ' · Đã hoàn tồn kho' : '' ?>.
                    </p>
                <?php endif; ?>
            </div>
        </div>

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

    <div class="lg:col-span-8 admin-card overflow-x-auto">
        <div class="px-5 py-4 border-b border-border flex items-center justify-between">
            <h2 class="m-0 text-base font-bold text-dark">Sản phẩm trong đơn (<?= e(strtoupper($selectedLang)) ?>)</h2>
            <span class="text-xs text-paragraph"><?= count($order->items) ?> dòng · <?= $order->getTotalQuantity() ?> sản phẩm</span>
        </div>

        <table class="admin-table admin-table-compact">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th class="whitespace-nowrap">SKU</th>
                    <th class="whitespace-nowrap">Đơn giá (VNĐ)</th>
                    <th class="whitespace-nowrap text-center">SL</th>
                    <th class="whitespace-nowrap text-right">Thành tiền (VNĐ)</th>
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
                    <tr><td colspan="4">Tạm tính / phí vận chuyển</td><td><?= e(CurrencyConverter::formatVnd($order->subtotal)) ?> / <?= e(CurrencyConverter::formatVnd($order->shippingFee)) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($order->voucherSnapshots ?: (isset($order->voucher['voucher_id']) ? [$order->voucher] : []) as $v): ?>
                    <?php
                        $vId = (int) ($v['voucher_id'] ?? $v['promotion_id'] ?? 0);
                        $vCode = (string) ($v['voucher_code'] ?? $v['coupon_code'] ?? '');
                        $vName = (string) ($v['voucher_name'] ?? $v['promotion_name'] ?? '');
                        $vType = (string) ($v['voucher_type'] ?? '');
                        $vDiscount = (float) ($v['voucher_discount_amount'] ?? $v['total_discount_vnd'] ?? 0);
                        $vShipDiscount = (float) ($v['voucher_shipping_discount_amount'] ?? $v['shipping_discount_amount_vnd'] ?? 0);
                        $vMax = $v['voucher_max_discount_amount'] ?? $v['max_discount_amount'] ?? null;
                    ?>
                    <tr>
                        <td colspan="4" class="text-xs text-paragraph">
                            <strong class="text-dark">Voucher #<?= $vId ?> · <?= e($vCode) ?></strong>
                            <?php if ($vName !== ''): ?> · <?= e($vName) ?><?php endif; ?>
                            <?php if ($vType !== ''): ?> <span class="px-1.5 py-0.5 rounded bg-surface font-mono text-[11px]"><?= e($vType) ?></span><?php endif; ?>
                            <?php if ($vMax !== null && (float) $vMax > 0): ?> · Giảm tối đa <?= e(CurrencyConverter::formatVnd((float) $vMax)) ?><?php endif; ?>
                            <?php if ($vShipDiscount > 0): ?> · Giảm phí vận chuyển <?= e(CurrencyConverter::formatVnd($vShipDiscount)) ?><?php endif; ?>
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
                            Quy đổi tham khảo (<?= e(CurrencyConverter::code($selectedLang)) ?> — không thay đổi giá gốc đơn)
                        </td>
                        <td class="text-right text-xs font-semibold text-paragraph whitespace-nowrap">
                            ≈ <?= e($refTotal) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tfoot>
        </table>
    </div>
</div>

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
        'pending' => ['failed' => 'Đánh dấu thất bại', 'expired' => 'Đánh dấu hết hạn'],
        'failed' => ['pending' => 'Thử lại thanh toán', 'expired' => 'Đánh dấu hết hạn'],
        'paid' => ['refunded' => 'Ghi nhận hoàn tiền'],
    ][$payStatus] ?? [];
?>
<section class="admin-card p-5 mt-6 flex flex-col gap-4">
    <div class="pb-3 border-b border-border flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h2 class="m-0 text-base font-bold text-dark">Thanh toán COD</h2>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= e($payBadgeClass) ?>">
                <?= e($payLabel) ?>
            </span>
        </div>
        <div class="flex items-center gap-3 text-sm">
            <strong class="text-secondary text-base"><?= e(CurrencyConverter::formatVnd((float) $payment['amount'])) ?></strong>
            <?php if (!empty($payment['transaction_code'])): ?>
                <span class="font-mono text-xs px-2 py-0.5 rounded bg-surface text-paragraph"><?= e($payment['transaction_code']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($actions): ?>
        <form method="post" action="<?= e(APP_URL . '/admin/orders/payment/' . $order->id) ?>" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <div class="w-full sm:w-72">
                <label class="admin-label" for="payment-ref">Mã giao dịch (tùy chọn)</label>
                <input id="payment-ref" name="reference" maxlength="100" placeholder="VD: COD-123456" class="admin-input">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php foreach ($actions as $value => $label): ?>
                    <button type="submit" name="status" value="<?= e($value) ?>" class="admin-btn-ghost px-4 py-2.5 text-xs">
                        <?= e($label) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>
