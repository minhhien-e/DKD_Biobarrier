<?php
/**
 * @var string $code
 * @var ?Order $order
 * @var bool $notFound
 * @var string $lang
 * @var ?array{type: string, message: string} $orderFlash
 */
?>
<section class="max-w-3xl mx-auto px-4 py-10 lg:py-14">
    <div class="mb-6 text-center">
        <h1 class="m-0 text-2xl lg:text-3xl font-bold text-dark">Tra cứu đơn hàng</h1>
        <p class="m-0 mt-1.5 text-sm text-paragraph">Nhập mã đơn hàng đã nhận sau khi đặt để kiểm tra trạng thái và chi tiết đơn.</p>
    </div>

    <form method="GET" action="<?= e(public_url('/tra-cuu-don-hang')) ?>"
        class="bg-white rounded-2xl border border-border shadow-sm p-4 sm:p-5 mb-6 flex flex-col sm:flex-row gap-3">
        <input
            type="text"
            name="code"
            value="<?= e($code) ?>"
            required
            placeholder="Nhập mã đơn hàng (VD: DKD20261216BC47C1)..."
            class="flex-1 px-4 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary font-mono uppercase"
        >
        <button type="submit"
            class="px-6 py-2.5 rounded-xl bg-secondary text-white text-sm font-bold border-0 cursor-pointer hover:opacity-90 transition shrink-0">
            Tra cứu
        </button>
    </form>

    <?php if (!empty($orderFlash['message'])): ?>
        <div role="status" class="mb-5 px-4 py-3 rounded-xl border text-sm font-medium <?= ($orderFlash['type'] ?? '') === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
            <?= e($orderFlash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($notFound): ?>
        <div class="bg-white rounded-2xl border border-border p-8 text-center">
            <p class="m-0 text-sm font-semibold text-dark">Không tìm thấy đơn hàng <span class="font-mono text-secondary">#<?= e($code) ?></span>.</p>
            <p class="m-0 mt-1 text-xs text-paragraph">Vui lòng kiểm tra lại mã đơn hàng hoặc <a href="<?= e(public_url('/dang-nhap')) ?>" class="text-secondary font-semibold no-underline hover:underline">đăng nhập tài khoản</a> để xem toàn bộ lịch sử mua hàng.</p>
        </div>
    <?php elseif ($order !== null): ?>
        <div class="bg-white rounded-2xl border border-border shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-surface/50 border-b border-border flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <strong class="text-base font-bold text-secondary font-mono">#<?= e($order->orderCode) ?></strong>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= e($order->status->badgeClass()) ?>">
                        <?= e($order->status->label()) ?>
                    </span>
                </div>
                <span class="text-xs text-paragraph">Ngày đặt: <?= e($order->createdAt) ?></span>
            </div>

            <div class="p-5 flex flex-col gap-5">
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
                                    </div>
                                </div>
                            </div>
                            <strong class="text-sm text-dark whitespace-nowrap"><?= e($item->getFormattedLineTotal($lang)) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="pt-3 border-t border-border flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-xs text-paragraph block">Tổng thanh toán (VNĐ)</span>
                        <strong class="text-lg font-bold text-secondary"><?= e($order->getFormattedVndTotal()) ?></strong>
                    </div>
                    <a href="<?= e(public_url('/tai-khoan')) ?>" class="text-xs font-semibold text-secondary no-underline hover:underline">
                        <?= !empty($isLoggedIn) ? 'Xem tài khoản & đơn hàng của tôi →' : 'Đăng nhập để quản lý đơn hàng →' ?>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
