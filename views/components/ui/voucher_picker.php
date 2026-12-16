<?php
$available = array_values($voucherOptions ?? []);
$productNames = $voucherProductNames ?? [];
$selectedItemCode = strtoupper(trim((string) ($oldInput['voucher_code'] ?? '')));
$selectedShipCode = strtoupper(trim((string) ($oldInput['shipping_voucher_code'] ?? '')));
$selectedCodes = array_values(array_filter([$selectedItemCode, $selectedShipCode]));
$previewItems = array_values(array_map(static fn(CartItem $item): array => [
    'product_group_id' => $item->productGroupId,
    'variant_group_id' => (int) ($item->variantGroupId ?? 0),
    'unit_price_vnd' => (int) round($item->getLineTotal() / max(1, (int) $item->quantity)),
    'quantity' => (int) $item->quantity,
    'name' => $item->product?->name ?? '',
], $summary['items'] ?? []));
?>
<link rel="stylesheet" href="<?= e(CSS_URL . '/vouchers.css') ?>">
<details class="voucher-picker" data-voucher-filter data-preview-url="<?= e(APP_URL . '/api/promotion/preview') ?>"
    data-preview-items="<?= e(json_encode($previewItems)) ?>" data-shipping-fee="<?= (int) SHIPPING_FEE_VND ?>"
    data-lang="<?= e($lang) ?>" <?= $selectedCodes ? 'open' : '' ?>>
    <summary>
        <strong>Voucher giảm giá</strong>
        <span data-selection><?= e(implode(' + ', $selectedCodes) ?: 'Chọn voucher từ ví') ?></span>
    </summary>
    <div class="voucher-picker-body">
        <input type="hidden" id="checkout-coupon-input" name="voucher_code" value="<?= e($selectedItemCode) ?>">
        <input type="hidden" id="checkout-ship-coupon-input" name="shipping_voucher_code"
            value="<?= e($selectedShipCode) ?>">

        <?php if (!empty($available)): ?>
            <input type="search" data-search placeholder="Tìm nhanh voucher trong ví..." aria-label="Tìm voucher trong ví">
            <?php foreach (['items' => 'Ưu đãi đơn hàng / sản phẩm', 'shipping' => 'Ưu đãi phí vận chuyển'] as $slot => $title):
                $options = array_values(array_filter(
                    $available,
                    static fn(array $v): bool => (($v['voucher_type'] ?? '') === 'free_shipping') === ($slot === 'shipping')
                ));
                if ($options === []) {
                    continue;
                }
                $currentCode = $slot === 'shipping' ? $selectedShipCode : $selectedItemCode;
                ?>
                <fieldset data-slot="<?= e($slot) ?>">
                    <legend><?= e($title) ?></legend>
                    <label class="voucher-option">
                        <input type="radio" name="_pick_<?= e($slot) ?>" value="" data-pick-slot="<?= e($slot) ?>"
                            <?= $currentCode === '' ? 'checked' : '' ?>>
                        <span>Không dùng voucher <?= e(mb_strtolower($title)) ?></span>
                    </label>
                    <?php foreach ($options as $v):
                        $code = (string) ($v['coupon_code'] ?? '');
                        $name = (string) ($v['name'] ?? '');
                        $desc = $promotionDisplay->describe($v, $productNames);
                        ?>
                        <label class="voucher-option" data-filter-text="<?= e($name . ' ' . $code . ' ' . $desc['headline']) ?>">
                            <input type="radio" name="_pick_<?= e($slot) ?>" value="<?= e($code) ?>"
                                data-pick-slot="<?= e($slot) ?>" <?= $currentCode === $code ? 'checked' : '' ?>>
                            <span>
                                <strong><?= e($name) ?> · <?= e($desc['headline']) ?></strong>
                                <small><?= e($desc['detail']) ?></small>
                                <small class="font-mono"><?= e($code) ?> · Đã lưu trong ví</small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
        <?php else: ?>
            <p role="status" class="text-xs text-paragraph m-0">Bạn chưa lưu voucher nào trong ví.</p>
        <?php endif; ?>

        <a href="<?= e(public_url('/voucher')) ?>">Đến Kho voucher để lưu thêm ưu đãi</a>
    </div>
</details>
<script>
    (() => {
        const picker = document.querySelector('.voucher-picker');
        if (!picker) return;
        const itemInput = document.getElementById('checkout-coupon-input');
        const shipInput = document.getElementById('checkout-ship-coupon-input');
        const selectionEl = picker.querySelector('[data-selection]');
        const refreshPreview = async (codes) => {
            const summaryEl = document.querySelector('[data-voucher-summary]');
            const totalEl = document.querySelector('[data-checkout-total]');
            const url = picker.dataset.previewUrl;
            if (!url) return;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        codes,
                        items: JSON.parse(picker.dataset.previewItems || '[]'),
                        shipping_fee: Number(picker.dataset.shippingFee || 0),
                        lang: picker.dataset.lang || 'vi',
                    }),
                });
                const data = await res.json();
                if (totalEl && data.formatted_total) {
                    totalEl.textContent = data.formatted_total;
                }
                if (summaryEl) {
                    if (data.errors && data.errors.length > 0) {
                        summaryEl.hidden = false;
                        summaryEl.innerHTML = `<div class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-2.5 py-1.5">${data.errors.join('<br>')}</div>`;
                    } else if (data.discount_vnd > 0) {
                        summaryEl.hidden = false;
                        summaryEl.innerHTML = `<div class="flex items-center justify-between text-sm text-emerald-700 font-semibold"><span>Giảm giá voucher (${codes.join(' + ')})</span><span>-${data.formatted_discount}</span></div>`;
                    } else {
                        summaryEl.hidden = true;
                        summaryEl.innerHTML = '';
                    }
                }
            } catch (e) {}
        };
        const updateLabel = () => {
            const codes = [itemInput?.value.trim().toUpperCase(), shipInput?.value.trim().toUpperCase()].filter(Boolean);
            if (selectionEl) selectionEl.textContent = codes.length ? codes.join(' + ') : 'Chọn voucher từ ví';
            refreshPreview(codes);
        };
        picker.querySelectorAll('[data-pick-slot]').forEach((radio) => {
            radio.addEventListener('change', () => {
                if (radio.dataset.pickSlot === 'shipping' && shipInput) {
                    shipInput.value = radio.value;
                } else if (itemInput) {
                    itemInput.value = radio.value;
                }
                updateLabel();
            });
        });
        if (itemInput?.value || shipInput?.value) {
            updateLabel();
        }
        document.addEventListener('checkout:items', (e) => {
            const list = Array.isArray(e.detail) ? e.detail : [];
            const mapped = list.map((item) => ({
                product_group_id: Number(item.product_group_id || 0),
                variant_group_id: Number(item.variant_group_id || 0),
                unit_price_vnd: Math.round(Number(item.line_total || 0) / Math.max(1, Number(item.quantity || 1))),
                quantity: Number(item.quantity || 1),
                name: String(item.name || ''),
            }));
            picker.dataset.previewItems = JSON.stringify(mapped);
            updateLabel();
        });
        const search = picker.querySelector('[data-search]');
        search?.addEventListener('input', () => {
            const q = search.value.trim().toLocaleLowerCase();
            picker.querySelectorAll('[data-filter-text]').forEach((el) => {
                el.hidden = q !== '' && !el.dataset.filterText.toLocaleLowerCase().includes(q);
            });
        });
    })();
</script>