<?php
/** @var Order[] $orders */
/** @var array{items: Order[], total: int, page: int, perPage: int, totalPages: int} $pagination */
/** @var string $searchTerm */
/** @var string $selectedStatus */
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var string $currentLanguage */
/** @var array{type: string, message: string}|null $orderFlash */
$lang = $currentLanguage ?? RequestLanguage::current();
$statusLabels = OrderStatus::labels();
$total = (int) ($pagination['total'] ?? count($orders));
$page = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['totalPages'] ?? 1);
$hasFilters = $searchTerm !== '' || $selectedStatus !== '' || $dateFrom !== '' || $dateTo !== '';
$buildUrl = static function (int $targetPage) use ($searchTerm, $selectedStatus, $dateFrom, $dateTo): string {
    $params = array_filter([
        'q' => $searchTerm,
        'status' => $selectedStatus,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'page' => $targetPage > 1 ? (string) $targetPage : '',
    ], static fn(string $v): bool => $v !== '');
    return public_url('/don-hang') . ($params !== [] ? ('?' . http_build_query($params)) : '');
};
$backQuery = parse_url($buildUrl($page), PHP_URL_QUERY);
$backQuery = is_string($backQuery) && $backQuery !== '' ? ('?' . $backQuery) : '';
?>
<section class="max-w-5xl mx-auto px-4 py-10 lg:py-14">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="m-0 text-2xl lg:text-3xl font-bold text-dark uppercase">Danh sách đơn hàng</h1>
            <p class="m-0 mt-1 text-sm text-paragraph">Tổng cộng <strong><?= $total ?></strong> đơn hàng</p>
        </div>
        <a href="<?= e(public_url('/san-pham')) ?>" class="text-sm font-semibold text-secondary no-underline hover:underline">
            ← Tiếp tục mua sắm
        </a>
    </div>

    <?php if ($orderFlash !== null): ?>
        <div class="mb-6 px-4 py-3 rounded-xl text-sm font-medium border <?= ($orderFlash['type'] ?? '') === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
            <?= e($orderFlash['message'] ?? '') ?>
        </div>
    <?php endif; ?>

    <form method="GET" action="<?= e(public_url('/don-hang')) ?>"
        class="bg-white rounded-2xl border border-border shadow-sm p-5 mb-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="sm:col-span-2 lg:col-span-4">
            <label for="user-order-q" class="block text-xs font-semibold text-paragraph mb-1">Tìm kiếm</label>
            <input id="user-order-q" type="search" name="q" value="<?= e($searchTerm) ?>"
                placeholder="Mã đơn, tên khách, SĐT, tên sản phẩm..."
                class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
        </div>
        <div class="lg:col-span-2">
            <label for="user-order-status" class="block text-xs font-semibold text-paragraph mb-1">Trạng thái</label>
            <select id="user-order-status" name="status"
                class="w-full px-3 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                <option value="">Tất cả</option>
                <?php foreach ($statusLabels as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $selectedStatus === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="user-order-from" class="block text-xs font-semibold text-paragraph mb-1">Từ ngày</label>
            <input id="user-order-from" type="date" name="date_from" value="<?= e($dateFrom) ?>"
                class="w-full px-3 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
        </div>
        <div class="lg:col-span-2">
            <label for="user-order-to" class="block text-xs font-semibold text-paragraph mb-1">Đến ngày</label>
            <input id="user-order-to" type="date" name="date_to" value="<?= e($dateTo) ?>"
                class="w-full px-3 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
        </div>
        <div class="lg:col-span-2 flex gap-2">
            <button type="submit" class="btn btn-square flex-1 py-2.5 rounded-xl text-xs font-bold uppercase">Áp dụng</button>
            <?php if ($hasFilters): ?>
                <a href="<?= e(public_url('/don-hang')) ?>" class="px-3 py-2.5 rounded-xl border border-border text-xs font-semibold text-dark no-underline hover:bg-surface">Xóa</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($orders === []): ?>
        <div class="bg-white rounded-2xl border border-border p-10 text-center flex flex-col items-center gap-3">
            <span class="text-4xl" aria-hidden="true">📦</span>
            <p class="m-0 text-sm text-paragraph">Không tìm thấy đơn hàng nào phù hợp.</p>
        </div>
    <?php else: ?>
        <div class="flex flex-col gap-3">
            <?php foreach ($orders as $order): ?>
                <?php $refTotal = $order->getFormattedReferenceTotal($lang); ?>
                <details class="group bg-white rounded-2xl border border-border shadow-sm overflow-hidden">
                    <summary class="px-5 py-4 bg-white hover:bg-surface/60 cursor-pointer list-none flex flex-wrap items-center justify-between gap-3 transition-colors">
                        <div class="flex flex-wrap items-center gap-3 min-w-0">
                            <strong class="text-sm sm:text-base text-secondary">#<?= e($order->orderCode) ?></strong>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= e($order->status->badgeClass()) ?>">
                                <?= e($order->status->label()) ?>
                            </span>
                            <span class="text-xs font-medium text-dark"><?= e($order->customerName) ?></span>
                            <span class="text-xs text-paragraph"><?= e($order->createdAt) ?></span>
                        </div>
                        <div class="flex items-center gap-4 shrink-0">
                            <span class="text-xs text-paragraph hidden sm:inline"><?= $order->getTotalQuantity() ?> sản phẩm</span>
                            <strong class="text-sm sm:text-base font-bold text-secondary"><?= e($order->getFormattedVndTotal()) ?></strong>
                            <span class="text-xs text-paragraph transition-transform group-open:rotate-180" aria-hidden="true">▾</span>
                        </div>
                    </summary>

                    <div class="p-5 border-t border-border flex flex-col gap-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs bg-surface/40 rounded-xl p-3.5">
                            <div>
                                <span class="text-paragraph block">Người nhận</span>
                                <strong class="text-dark"><?= e($order->customerName) ?></strong>
                            </div>
                            <div>
                                <span class="text-paragraph block">Số điện thoại</span>
                                <strong class="text-dark"><?= e($order->getFullPhone()) ?></strong>
                            </div>
                            <div>
                                <span class="text-paragraph block">Địa chỉ giao hàng</span>
                                <span class="text-dark"><?= e($order->getFullAddress()) ?></span>
                            </div>
                        </div>

                        <div class="flex flex-col divide-y divide-border">
                            <?php foreach ($order->items as $item): ?>
                                <?php $variantLabel = $item->getVariantLabel($lang); ?>
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <?php if ($item->productImage !== ''): ?>
                                            <img src="<?= e($item->productImage) ?>" alt="<?= e($item->getLocalizedName($lang)) ?>"
                                                class="w-12 h-12 rounded-lg object-cover border border-border shrink-0">
                                        <?php endif; ?>
                                        <div class="min-w-0">
                                            <strong class="block text-sm text-dark truncate"><?= e($item->getLocalizedName($lang)) ?></strong>
                                            <?php if ($variantLabel !== ''): ?>
                                                <span class="inline-block text-[11px] px-2 py-0.5 rounded bg-surface text-paragraph"><?= e($variantLabel) ?></span>
                                            <?php endif; ?>
                                            <div class="text-xs text-paragraph mt-0.5">
                                                <?= (int) $item->quantity ?> × <?= e($item->getFormattedFinalUnitPrice($lang)) ?>
                                                <?php if ($item->discountPercent > 0): ?>
                                                    <span class="line-through ml-1"><?= e($item->getFormattedUnitPrice($lang)) ?></span>
                                                    <span class="text-red-600 font-semibold ml-1">-<?= (int) $item->discountPercent ?>%</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <strong class="text-sm text-dark whitespace-nowrap"><?= e($item->getFormattedLineTotal($lang)) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php
                            $voucher = $order->voucher ?? [];
                            $voucherCode = (string) ($voucher['voucher_code'] ?? '');
                            $voucherDiscount = (float) ($voucher['voucher_discount_amount'] ?? 0);
                            $voucherType = (string) ($voucher['voucher_type'] ?? '');
                            $voucherValue = (float) ($voucher['voucher_value'] ?? 0);
                            $voucherBadge = $voucherType === 'percent'
                                ? ('-' . rtrim(rtrim(number_format($voucherValue, 2, '.', ''), '0'), '.') . '%')
                                : ($voucherValue > 0 ? ('-' . CurrencyConverter::formatVnd($voucherValue)) : '');
                        ?>
                        <div class="pt-3 border-t border-border flex flex-wrap items-end justify-between gap-4">
                            <div class="flex flex-col gap-1.5">
                                <?php if ($voucherCode !== '' && $voucherDiscount > 0): ?>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-paragraph">
                                        <span>Tạm tính: <strong class="text-dark"><?= e(CurrencyConverter::formatVnd((float) ($order->subtotal > 0 ? $order->subtotal : ($order->getTotalAmount() + $voucherDiscount)))) ?></strong></span>
                                        <span aria-hidden="true">·</span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <span>Voucher</span>
                                            <span class="font-mono font-bold text-secondary bg-surface px-1.5 py-0.5 rounded"><?= e($voucherCode) ?></span>
                                            <?php if ($voucherBadge !== ''): ?>
                                                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded"><?= e($voucherBadge) ?></span>
                                            <?php endif; ?>
                                            <strong class="text-emerald-700">-<?= e(CurrencyConverter::formatVnd($voucherDiscount)) ?></strong>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <div>
                    <?php foreach ($order->voucherSnapshots as $snapshot): ?>
                        <?php
                            $snapCode = (string) ($snapshot['voucher_code'] ?? $snapshot['coupon_code'] ?? '');
                            $snapDiscount = (float) ($snapshot['voucher_discount_amount'] ?? $snapshot['total_discount_vnd'] ?? 0);
                        ?>
                        <p class="text-sm text-paragraph">Voucher <?= e($snapCode) ?> · −<?= e(CurrencyConverter::formatVnd($snapDiscount)) ?></p>
                    <?php endforeach; ?>
                <?php if ($order->shippingFee > 0): ?>
                    <p class="text-sm text-paragraph">Phí vận chuyển: <?= e(CurrencyConverter::formatVnd($order->shippingFee)) ?>
                        <?php if (!empty($order->voucher['voucher_shipping_discount_amount'])): ?>
                            · Giảm phí vận chuyển: −<?= e(CurrencyConverter::formatVnd($order->voucher['voucher_shipping_discount_amount'])) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                                <span class="text-xs text-paragraph block">Tổng thanh toán (VNĐ)</span>
                                    <strong class="text-lg font-bold text-secondary"><?= e($order->getFormattedVndTotal()) ?></strong>
                                    <?php if ($refTotal !== null): ?>
                                        <span class="text-xs text-paragraph ml-2">(≈ <?= e($refTotal) ?> tham khảo)</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <?php if ($order->canEditAddress()): ?>
                                    <button type="button"
                                        data-open-address-modal
                                        data-order-code="<?= e($order->orderCode) ?>"
                                        data-admin-address="<?= e($order->shippingAdminAddress) ?>"
                                        data-detail-address="<?= e($order->shippingAddress) ?>"
                                        class="px-4 py-2 rounded-lg border border-secondary bg-white text-secondary text-xs font-semibold cursor-pointer hover:bg-surface transition">
                                        Đổi địa chỉ
                                    </button>
                                <?php endif; ?>

                                <?php if ($order->status === OrderStatus::Pending): ?>
                                    <button type="button"
                                        data-open-cancel-modal
                                        data-order-code="<?= e($order->orderCode) ?>"
                                        class="px-4 py-2 rounded-lg border border-red-200 bg-red-50 text-red-700 text-xs font-semibold cursor-pointer hover:bg-red-100 transition">
                                        Hủy đơn hàng
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Phân trang đơn hàng" class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs text-paragraph">Trang <?= $page ?> / <?= $totalPages ?></span>
                <div class="flex items-center gap-1.5">
                    <?php if ($page > 1): ?>
                        <a href="<?= e($buildUrl($page - 1)) ?>" class="px-3 py-1.5 rounded-lg border border-border text-xs font-semibold text-dark no-underline hover:bg-surface">← Trước</a>
                    <?php endif; ?>
                    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                        <a href="<?= e($buildUrl($p)) ?>"
                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold no-underline <?= $p === $page ? 'bg-secondary border-secondary text-white' : 'border-border text-dark hover:bg-surface' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e($buildUrl($page + 1)) ?>" class="px-3 py-1.5 rounded-lg border border-border text-xs font-semibold text-dark no-underline hover:bg-surface">Sau →</a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>

    <div data-cancel-modal class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
        <div class="bg-white rounded-2xl border border-border shadow-xl w-full max-w-md p-6 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="cancel-modal-title" class="m-0 text-lg font-bold text-dark">Xác nhận hủy đơn hàng</h2>
                    <p class="m-0 mt-1 text-xs text-paragraph">Đơn hàng <strong data-cancel-modal-code class="text-secondary"></strong> sẽ được hủy và hoàn lại tồn kho.</p>
                </div>
                <button type="button" data-close-cancel-modal aria-label="Đóng"
                    class="w-8 h-8 rounded-full bg-surface text-paragraph hover:text-dark border-0 cursor-pointer font-bold">×</button>
            </div>

            <form method="POST" action="<?= e(public_url('/don-hang/huy')) ?>" class="flex flex-col gap-3">
                <input type="hidden" name="order_code" data-cancel-input-code value="">
                <input type="hidden" name="back_query" value="<?= e($backQuery) ?>">

                <div>
                    <label for="cancel-phone" class="block text-xs font-semibold text-dark mb-1">Số điện thoại đặt hàng <span class="text-red-600">*</span></label>
                    <input id="cancel-phone" type="tel" name="customer_phone" required placeholder="Nhập SĐT để xác nhận"
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>

                <div>
                    <label for="cancel-reason" class="block text-xs font-semibold text-dark mb-1">Lý do hủy (tùy chọn)</label>
                    <input id="cancel-reason" type="text" name="reason" maxlength="200" placeholder="VD: Đổi ý, đặt nhầm sản phẩm..."
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" data-close-cancel-modal
                        class="px-4 py-2 rounded-xl border border-border bg-white text-xs font-semibold text-dark cursor-pointer hover:bg-surface">
                        Quay lại
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl border-0 bg-red-600 text-white text-xs font-bold cursor-pointer hover:bg-red-700 transition">
                        Xác nhận hủy đơn
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div data-address-modal class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="address-modal-title">
        <div class="bg-white rounded-2xl border border-border shadow-xl w-full max-w-md p-6 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="address-modal-title" class="m-0 text-lg font-bold text-dark">Đổi địa chỉ giao hàng</h2>
                    <p class="m-0 mt-1 text-xs text-paragraph">Cập nhật địa chỉ cho đơn hàng <strong data-address-modal-code class="text-secondary"></strong>.</p>
                </div>
                <button type="button" data-close-address-modal aria-label="Đóng"
                    class="w-8 h-8 rounded-full bg-surface text-paragraph hover:text-dark border-0 cursor-pointer font-bold">×</button>
            </div>

            <form method="POST" action="<?= e(public_url('/don-hang/cap-nhat-dia-chi')) ?>" class="flex flex-col gap-3">
                <input type="hidden" name="order_code" data-address-input-code value="">
                <input type="hidden" name="back_query" value="<?= e($backQuery) ?>">

                <div>
                    <label for="edit-addr-phone" class="block text-xs font-semibold text-dark mb-1">Số điện thoại đặt hàng <span class="text-red-600">*</span></label>
                    <input id="edit-addr-phone" type="tel" name="customer_phone" required placeholder="Nhập SĐT để xác nhận"
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>

                <?php
                $adminAddressValue = '';
                $adminAddressIdPrefix = 'modal-addr';
                require VIEWS_PATH . '/components/ui/address_picker.php';
                ?>

                <div>
                    <label for="edit-addr-detail" class="block text-xs font-semibold text-dark mb-1">Địa chỉ chi tiết (số nhà, tên đường) <span class="text-red-600">*</span></label>
                    <input id="edit-addr-detail" type="text" name="shipping_address" required placeholder="Số nhà, tên đường..."
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" data-close-address-modal
                        class="px-4 py-2 rounded-xl border border-border bg-white text-xs font-semibold text-dark cursor-pointer hover:bg-surface">
                        Quay lại
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl border-0 bg-secondary text-white text-xs font-bold cursor-pointer hover:opacity-90 transition">
                        Lưu địa chỉ mới
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (() => {
            const addrModal = document.querySelector('[data-address-modal]');
            if (addrModal) {
                document.body.appendChild(addrModal);
                const codeEl = addrModal.querySelector('[data-address-modal-code]');
                const codeInput = addrModal.querySelector('[data-address-input-code]');
                const pickerEl = addrModal.querySelector('[data-address-picker]');
                const detailInput = addrModal.querySelector('#edit-addr-detail');
                const phoneInput = addrModal.querySelector('#edit-addr-phone');

                const closeAddr = () => {
                    addrModal.classList.add('hidden');
                    addrModal.classList.remove('flex');
                };

                document.querySelectorAll('[data-open-address-modal]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        if (codeEl) codeEl.textContent = '#' + (btn.dataset.orderCode || '');
                        if (codeInput) codeInput.value = btn.dataset.orderCode || '';
                        if (pickerEl && typeof pickerEl.setAdminAddress === 'function') {
                            pickerEl.setAdminAddress(btn.dataset.adminAddress || '');
                        }
                        if (detailInput) detailInput.value = btn.dataset.detailAddress || '';
                        addrModal.classList.remove('hidden');
                        addrModal.classList.add('flex');
                        phoneInput?.focus();
                    });
                });
                addrModal.querySelectorAll('[data-close-address-modal]').forEach((btn) => btn.addEventListener('click', closeAddr));
                addrModal.addEventListener('click', (e) => { if (e.target === addrModal) closeAddr(); });
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !addrModal.classList.contains('hidden')) closeAddr(); });
            }

            const modal = document.querySelector('[data-cancel-modal]');
            if (!modal) return;
            document.body.appendChild(modal);
            const codeText = modal.querySelector('[data-cancel-modal-code]');
            const codeInput = modal.querySelector('[data-cancel-input-code]');
            const phoneInput = modal.querySelector('#cancel-phone');

            const openModal = (code) => {
                if (codeText) codeText.textContent = '#' + code;
                if (codeInput) codeInput.value = code;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                phoneInput?.focus();
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.querySelectorAll('[data-open-cancel-modal]').forEach((btn) => {
                btn.addEventListener('click', () => openModal(btn.dataset.orderCode || ''));
            });
            modal.querySelectorAll('[data-close-cancel-modal]').forEach((btn) => {
                btn.addEventListener('click', closeModal);
            });
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });
        })();
    </script>
</section>
