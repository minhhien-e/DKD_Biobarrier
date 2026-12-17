<?php
/** @var array{items: CartItem[], totalQuantity: int, subtotal: float} $summary */
/** @var Order|null $completedOrder */
/** @var string|null $checkoutError */
/** @var array<string, string> $oldInput */
/** @var string $currentLanguage */
$items = $summary['items'] ?? [];
$totalQuantity = (int) ($summary['totalQuantity'] ?? 0);
$subtotal = (float) ($summary['subtotal'] ?? 0);
$lang = $currentLanguage ?? RequestLanguage::current();
$defaultDialCode = match ($lang) {
    'en' => '+1',
    'ja' => '+81',
    default => '+84',
};
$selectedDialCode = ($oldInput['customer_phone_country'] ?? '') !== '' ? $oldInput['customer_phone_country'] : $defaultDialCode;
$dialCodes = [
    '+84' => 'VN (+84)',
    '+1' => 'US (+1)',
    '+81' => 'JP (+81)',
    '+82' => 'KR (+82)',
    '+65' => 'SG (+65)',
    '+61' => 'AU (+61)',
    '+44' => 'UK (+44)',
];
?>
<section class="max-w-7xl mx-auto px-4 py-10 lg:py-14">
    <div class="mb-8">
        <h1 class="m-0 text-2xl lg:text-3xl font-bold text-dark uppercase">Thanh toán</h1>
    </div>

    <?php if ($completedOrder !== null): ?>
        <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-border shadow-sm p-6 lg:p-8 flex flex-col gap-6">
            <div class="flex items-start gap-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                <span class="w-9 h-9 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold shrink-0">✓</span>
                <div>
                    <h2 class="m-0 text-lg font-bold text-emerald-900">Đặt hàng thành công!</h2>
                    <p class="m-0 mt-1 text-sm text-emerald-800">
                        Mã đơn hàng: <strong class="font-bold">#<?= e($completedOrder->orderCode) ?></strong>
                        · <a href="<?= e(public_url('/tra-cuu-don-hang') . '?code=' . rawurlencode($completedOrder->orderCode)) ?>" class="underline font-semibold text-emerald-900">Tra cứu đơn hàng</a>
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm p-4 rounded-xl bg-surface">
                <div>
                    <span class="text-xs uppercase text-paragraph block">Khách hàng</span>
                    <strong class="text-dark"><?= e($completedOrder->customerName) ?></strong>
                </div>
                <div>
                    <span class="text-xs uppercase text-paragraph block">Số điện thoại</span>
                    <strong class="text-dark"><?= e($completedOrder->getFullPhone()) ?></strong>
                </div>
                <?php if ($completedOrder->customerEmail !== ''): ?>
                    <div>
                        <span class="text-xs uppercase text-paragraph block">Email</span>
                        <strong class="text-dark"><?= e($completedOrder->customerEmail) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="sm:col-span-2">
                    <span class="text-xs uppercase text-paragraph block">Địa chỉ giao hàng</span>
                    <strong class="text-dark"><?= e($completedOrder->getFullAddress()) ?></strong>
                </div>
                <?php if ($completedOrder->note !== ''): ?>
                    <div class="sm:col-span-2">
                        <span class="text-xs uppercase text-paragraph block">Ghi chú</span>
                        <span class="text-dark"><?= e($completedOrder->note) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="flex flex-col divide-y divide-border">
                <?php foreach ($completedOrder->items as $orderItem): ?>
                    <div class="py-3 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <?php if ($orderItem->productImage !== ''): ?>
                                <img src="<?= e($orderItem->productImage) ?>" alt="<?= e($orderItem->getLocalizedName($lang)) ?>"
                                    class="w-14 h-14 rounded-lg object-cover border border-border shrink-0">
                            <?php endif; ?>
                            <div class="min-w-0">
                                <strong class="block text-sm text-dark truncate"><?= e($orderItem->getLocalizedName($lang)) ?></strong>
                                <?php if ($orderItem->getVariantLabel($lang) !== ''): ?>
                                    <span class="block text-xs text-paragraph"><?= e($orderItem->getVariantLabel($lang)) ?></span>
                                <?php endif; ?>
                                <span class="text-xs text-paragraph">
                                    <?= (int) $orderItem->quantity ?> × <?= e($orderItem->getFormattedFinalUnitPrice($lang)) ?>
                                    <?php if ($orderItem->discountPercent > 0): ?>
                                        <span class="line-through ml-1"><?= e($orderItem->getFormattedUnitPrice($lang)) ?></span>
                                        <span class="text-red-600 font-semibold ml-1">-<?= (int) $orderItem->discountPercent ?>%</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        <strong class="text-sm text-secondary whitespace-nowrap"><?= e($orderItem->getFormattedLineTotal($lang)) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-4 border-t border-border flex flex-col gap-1">
                <?php foreach ($completedOrder->voucherSnapshots as $snapshot): ?>
                    <?php
                        $snapCode = (string) ($snapshot['voucher_code'] ?? $snapshot['coupon_code'] ?? '');
                        $snapDiscount = (float) ($snapshot['voucher_discount_amount'] ?? $snapshot['total_discount_vnd'] ?? 0);
                    ?>
                    <p class="text-sm text-paragraph">Voucher <?= e($snapCode) ?> · −<?= e(CurrencyConverter::formatVnd($snapDiscount)) ?></p>
                <?php endforeach; ?>
                <?php if ($completedOrder->shippingFee > 0): ?>
                    <p class="text-sm text-paragraph">Phí vận chuyển: <?= e(CurrencyConverter::formatVnd($completedOrder->shippingFee)) ?>
                        <?php if (!empty($completedOrder->voucher['voucher_shipping_discount_amount'])): ?>
                            · Giảm phí vận chuyển: −<?= e(CurrencyConverter::formatVnd($completedOrder->voucher['voucher_shipping_discount_amount'])) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <div class="flex items-center justify-between">
                    <span class="text-base font-semibold text-dark">Tổng thanh toán (VNĐ)</span>
                    <strong class="text-xl font-bold text-secondary"><?= e($completedOrder->getFormattedVndTotal()) ?></strong>
                </div>
                <?php if (($refTotal = $completedOrder->getFormattedReferenceTotal($lang)) !== null): ?>
                    <div class="flex items-center justify-between text-xs text-paragraph">
                        <span>Quy đổi tham khảo (<?= e(CurrencyConverter::code($lang)) ?>)</span>
                        <span>≈ <?= e($refTotal) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pt-2 flex flex-wrap gap-3">
                <a href="<?= e(public_url('/don-hang') . '?code=' . rawurlencode($completedOrder->orderCode)) ?>" class="btn btn-outline inline-flex items-center justify-center px-6 py-3 text-sm font-bold uppercase no-underline">
                    Theo dõi đơn hàng
                </a>
                <a href="<?= e(public_url('/san-pham')) ?>" class="btn btn-square inline-flex items-center justify-center px-6 py-3 text-sm font-bold uppercase no-underline">
                    Tiếp tục mua sắm
                </a>
            </div>
        </div>
    <?php elseif ($items === []): ?>
        <div class="bg-white rounded-2xl border border-border p-10 text-center flex flex-col items-center gap-4">
            <span class="text-4xl" aria-hidden="true">🛍</span>
            <p class="m-0 text-base text-paragraph">Giỏ hàng của bạn đang trống.</p>
            <a href="<?= e(public_url('/san-pham')) ?>" class="btn btn-square px-6 py-3 text-sm font-bold uppercase no-underline">
                Tiếp tục mua sắm
            </a>
        </div>
    <?php else: ?>
        <?php if ($checkoutError !== null && $checkoutError !== ''): ?>
            <div class="mb-6 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-sm font-medium text-red-700">
                <?= e($checkoutError) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <form method="POST" action="<?= e(public_url('/thanh-toan/dat-hang')) ?>"
                class="lg:col-span-7 bg-white rounded-2xl border border-border shadow-sm p-6 lg:p-8 flex flex-col gap-5">
                <input type="hidden" name="idempotency_key" value="<?= e($idempotencyKey ?? '') ?>">
                <?php if (!empty($buyNow)): ?>
                    <input type="hidden" name="buy_now" value="1">
                    <input type="hidden" name="product_group_id" value="<?= (int) $buyNow['product_group_id'] ?>">
                    <input type="hidden" name="variant_group_id" value="<?= (int) ($buyNow['variant_group_id'] ?? 0) ?>">
                    <input type="hidden" name="quantity" value="<?= (int) $buyNow['quantity'] ?>">
                <?php endif; ?>
                <h2 class="m-0 text-lg font-bold text-dark pb-3 border-b border-border">Thông tin nhận hàng</h2>

                <?php if (!empty($savedAddresses)): ?>
                    <div class="rounded-xl border border-border bg-bg-soft/40 p-3.5 flex flex-col gap-2.5" data-checkout-saved-addresses>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-dark uppercase tracking-wide">Địa chỉ đã lưu</span>
                            <a href="<?= e(public_url('/tai-khoan')) ?>" class="text-xs font-semibold text-secondary no-underline hover:underline">Quản lý sổ địa chỉ</a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <?php foreach ($savedAddresses as $idx => $addr): ?>
                                <?php
                                    $aParts = array_reverse(array_values(array_filter(array_map('trim', explode(',', (string) ($addr['admin_address'] ?? ''))))));
                                    $fullAddr = implode(', ', array_filter([trim((string) ($addr['detail_address'] ?? '')), ...$aParts]));
                                ?>
                                <button type="button"
                                    data-pick-saved-addr
                                    data-addr-json="<?= e(json_encode($addr, JSON_UNESCAPED_UNICODE)) ?>"
                                    class="text-left p-2.5 rounded-xl border transition cursor-pointer bg-white <?= $idx === 0 ? 'border-secondary ring-1 ring-secondary/20' : 'border-border hover:border-secondary/60' ?>">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <strong class="text-xs text-dark truncate"><?= e($addr['recipient_name']) ?></strong>
                                        <?php if (!empty($addr['is_default'])): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-secondary/10 text-secondary text-[10px] font-bold shrink-0">Mặc định</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="block text-[11px] text-paragraph mt-0.5"><?= e(trim(($addr['phone_country'] ?? '+84') . ' ' . ($addr['phone'] ?? ''))) ?></span>
                                    <span class="block text-[11px] text-dark truncate mt-0.5"><?= e($fullAddr) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <script>
                    (() => {
                        const box = document.querySelector('[data-checkout-saved-addresses]');
                        if (!box) return;
                        const btns = Array.from(box.querySelectorAll('[data-pick-saved-addr]'));
                        btns.forEach((btn) => {
                            btn.addEventListener('click', () => {
                                const data = JSON.parse(btn.dataset.addrJson || '{}');
                                btns.forEach((b) => {
                                    const active = b === btn;
                                    b.classList.toggle('border-secondary', active);
                                    b.classList.toggle('ring-1', active);
                                    b.classList.toggle('ring-secondary/20', active);
                                    b.classList.toggle('border-border', !active);
                                });
                                const nameEl = document.getElementById('checkout-name');
                                const dialEl = document.querySelector('[name="customer_phone_country"]');
                                const phoneEl = document.getElementById('checkout-phone');
                                const detailEl = document.getElementById('checkout-address');
                                const picker = document.querySelector('[data-address-picker]');
                                if (nameEl) nameEl.value = data.recipient_name || '';
                                if (dialEl && data.phone_country) dialEl.value = data.phone_country;
                                if (phoneEl) phoneEl.value = data.phone || '';
                                if (detailEl) detailEl.value = data.detail_address || '';
                                if (picker && typeof picker.setAdminAddress === 'function') {
                                    picker.setAdminAddress(data.admin_address || '');
                                }
                            });
                        });
                    })();
                    </script>
                <?php endif; ?>

                <div>
                    <label for="checkout-name" class="block text-sm font-semibold text-dark mb-1.5">Họ và tên <span class="text-red-600">*</span></label>
                    <input id="checkout-name" name="customer_name" type="text" required maxlength="150" autocomplete="name"
                        value="<?= e($oldInput['customer_name'] ?? '') ?>"
                        placeholder="Nguyễn Văn A"
                        class="w-full px-4 py-3 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="checkout-phone" class="block text-sm font-semibold text-dark mb-1.5">Số điện thoại <span class="text-red-600">*</span></label>
                        <div class="flex gap-2">
                            <select name="customer_phone_country" aria-label="Mã quốc gia"
                                class="w-28 shrink-0 px-2.5 py-3 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                                <?php foreach ($dialCodes as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $selectedDialCode === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input id="checkout-phone" name="customer_phone" type="tel" required maxlength="30" autocomplete="tel"
                                value="<?= e($oldInput['customer_phone'] ?? '') ?>"
                                placeholder="0901 234 567"
                                class="flex-1 min-w-0 px-4 py-3 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary transition">
                        </div>
                    </div>

                    <div>
                        <label for="checkout-email" class="block text-sm font-semibold text-dark mb-1.5">Email</label>
                        <input id="checkout-email" name="customer_email" type="email" maxlength="150" autocomplete="email"
                            value="<?= e($oldInput['customer_email'] ?? '') ?>"
                            placeholder="email@example.com"
                            class="w-full px-4 py-3 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary transition">
                    </div>
                </div>

                <?php
                $adminAddressValue = $oldInput['shipping_admin_address'] ?? '';
                $adminAddressIdPrefix = 'checkout-addr';
                require VIEWS_PATH . '/components/ui/address_picker.php';
                ?>

                <div>
                    <label for="checkout-address" class="block text-sm font-semibold text-dark mb-1.5">Địa chỉ chi tiết (số nhà, tên đường) <span class="text-red-600">*</span></label>
                    <input id="checkout-address" name="shipping_address" type="text" required autocomplete="street-address"
                        value="<?= e($oldInput['shipping_address'] ?? '') ?>"
                        placeholder="VD: 123 Lê Lợi, tầng 2..."
                        class="w-full px-4 py-3 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary transition">
                </div>

                <div>
                    <?php require VIEWS_PATH.'/components/ui/voucher_picker.php'; ?>
                </div>

                <div>
                    <label for="checkout-note" class="block text-sm font-semibold text-dark mb-1.5">Ghi chú đơn hàng</label>
                    <textarea id="checkout-note" name="note" rows="2"
                        placeholder="Ghi chú thêm về thời gian giao hàng, hướng dẫn..."
                        class="w-full px-4 py-3 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary transition"><?= e($oldInput['note'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-square w-full py-3.5 rounded-xl text-sm font-bold uppercase tracking-wide">
                    Xác nhận đặt hàng
                </button>
            </form>

            <aside data-checkout-summary <?= !empty($buyNow) ? 'data-buy-now="1"' : '' ?> class="lg:col-span-5 bg-white rounded-2xl border border-border shadow-sm p-6 lg:p-7 flex flex-col gap-4 lg:sticky lg:top-24">
                <div class="flex items-center justify-between pb-3 border-b border-border">
                    <h2 class="m-0 text-lg font-bold text-dark">Đơn hàng của bạn</h2>
                    <span class="text-xs font-semibold text-paragraph"><span data-checkout-total-qty><?= $totalQuantity ?></span> sản phẩm</span>
                </div>

                <div data-checkout-items class="flex flex-col divide-y divide-border max-h-[460px] overflow-y-auto pr-1">
                    <?php
                    $variantsByProductGroup = $variantsByProductGroup ?? [];
                    foreach ($items as $item):
                        $variant = $item->variant;
                        $variantLabel = $variant?->getDisplayLabel() ?? '';
                        $hasDiscount = $variant !== null && $variant->hasDiscount();
                        $productVariants = $variantsByProductGroup[$item->productGroupId] ?? [];
                    ?>
                        <div data-checkout-item
                            data-product-group="<?= (int) $item->productGroupId ?>"
                            data-variant-group="<?= $item->variantGroupId !== null ? (int) $item->variantGroupId : '' ?>"
                            class="py-3.5 flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <?php if (($item->product?->image ?? '') !== ''): ?>
                                    <img src="<?= e($item->product->image) ?>" alt="<?= e($item->product->name) ?>"
                                        class="w-16 h-16 rounded-xl object-cover border border-border block shrink-0">
                                <?php endif; ?>
                                <div class="min-w-0 flex-1">
                                    <strong class="block text-sm font-semibold text-dark leading-snug line-clamp-2">
                                        <?= e($item->product?->name ?? '') ?>
                                    </strong>
                                    <?php if (count($productVariants) > 1): ?>
                                        <select data-checkout-variant class="mt-1.5 text-xs border border-border rounded-lg px-2 py-1 bg-white text-dark outline-none focus:border-secondary">
                                            <?php foreach ($productVariants as $pv): ?>
                                                <?php $pvSoldOut = $pv->group->stockQuantity <= 0; ?>
                                                <option value="<?= (int) $pv->variantGroupId ?>"
                                                    <?= $pv->variantGroupId === $item->variantGroupId ? 'selected' : '' ?>
                                                    <?= $pvSoldOut ? 'disabled' : '' ?>>
                                                    <?= e($pv->getDisplayLabel()) ?><?= $pvSoldOut ? ' (Hết hàng)' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php elseif ($variantLabel !== ''): ?>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-surface text-[11px] font-medium text-paragraph">
                                            <?= e($variantLabel) ?>
                                        </span>
                                    <?php endif; ?>
                                    <div class="mt-1 text-xs text-paragraph flex flex-wrap items-center gap-1.5">
                                        <span><?= e($item->getFormattedUnitPrice($lang)) ?></span>
                                        <?php if ($hasDiscount): ?>
                                            <span class="line-through opacity-75"><?= e(CurrencyConverter::formatFromVnd($variant->price, $lang)) ?></span>
                                            <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-600 text-[10px] font-bold">-<?= (int) $variant->group->discountPercent ?>%</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-2 inline-flex items-center border border-border rounded-lg bg-white overflow-hidden">
                                        <button type="button" data-checkout-minus class="w-7 h-7 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">−</button>
                                        <input type="text" inputmode="numeric" value="<?= (int) $item->quantity ?>" data-checkout-qty aria-label="Số lượng"
                                            class="w-11 h-7 text-center text-xs font-semibold text-dark border-0 border-x border-border outline-none">
                                        <button type="button" data-checkout-plus class="w-7 h-7 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">+</button>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-2 shrink-0">
                                <button type="button" data-checkout-remove title="Xóa sản phẩm" aria-label="Xóa sản phẩm"
                                    class="text-xs text-paragraph hover:text-red-600 bg-transparent border-0 cursor-pointer font-bold">×</button>
                                <strong class="text-sm font-bold text-dark whitespace-nowrap">
                                    <?= e($item->getFormattedLineTotal($lang)) ?>
                                </strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="pt-4 border-t border-border flex flex-col gap-2">
                    <div class="flex items-center justify-between text-sm text-paragraph">
                        <span>Tạm tính (<span data-checkout-total-qty-2><?= $totalQuantity ?></span> sản phẩm)</span>
                        <span data-checkout-subtotal><?= e(Currency::format($subtotal, $lang)) ?></span>
                    </div>
                    <div class="flex justify-between text-sm"><span>Phí vận chuyển</span><span><?= e(CurrencyConverter::formatFromVnd(SHIPPING_FEE_VND, $lang)) ?></span></div>
                    <div data-voucher-summary hidden aria-live="polite"></div>
                    <div class="flex items-center justify-between pt-2 border-t border-border">
                        <span class="text-base font-bold text-dark">Tổng dự kiến</span>
                        <strong data-checkout-total class="text-xl font-bold text-secondary"><?= e(CurrencyConverter::formatFromVnd($subtotal + SHIPPING_FEE_VND, $lang)) ?></strong>
                    </div>
                    <?php if (!CurrencyConverter::isBaseLanguage($lang)): ?>
                        <p class="m-0 text-[11px] text-paragraph text-right">
                            Giá quy đổi chỉ mang tính tham khảo · Tạm tính tiền hàng: <strong><?= e(CurrencyConverter::formatVnd($subtotal)) ?></strong>
                        </p>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</section>
