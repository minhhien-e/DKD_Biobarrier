<?php
/**
 * @var Customer $customer
 * @var Order[] $orders
 * @var int $totalOrders
 * @var int $page
 * @var int $totalPages
 * @var array{search: string, status: string, date_from: string, date_to: string} $filters
 * @var string $csrf
 * @var string $lang
 */
$initial = mb_strtoupper(mb_substr(trim($customer->fullName) ?: 'U', 0, 1, 'UTF-8'), 'UTF-8');
$allowedTabs = ['profile', 'orders', 'addresses'];
$requestedTab = (string) ($_GET['tab'] ?? 'orders');
$activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'orders';

$buildUrl = static function (int $targetPage) use ($filters): string {
    $params = array_filter([
        'tab' => 'orders',
        'search' => $filters['search'],
        'status' => $filters['status'],
        'date_from' => $filters['date_from'],
        'date_to' => $filters['date_to'],
        'page' => $targetPage > 1 ? $targetPage : null,
    ], static fn($v): bool => $v !== null && $v !== '');
    return public_url('/tai-khoan') . ($params ? ('?' . http_build_query($params)) : '');
};

$statusMessages = [
    OrderStatus::Pending->value => 'Đơn hàng đang chờ cửa hàng xác nhận',
    OrderStatus::Confirmed->value => 'Đơn hàng đã được xác nhận',
    OrderStatus::Shipping->value => 'Đơn hàng đang được giao đến bạn',
    OrderStatus::Completed->value => 'Đơn hàng đã giao thành công',
    OrderStatus::Cancelled->value => 'Đơn hàng đã bị hủy',
];

$progressSteps = [
    ['key' => OrderStatus::Pending->value, 'label' => 'Đặt hàng'],
    ['key' => OrderStatus::Confirmed->value, 'label' => 'Xác nhận'],
    ['key' => OrderStatus::Shipping->value, 'label' => 'Đang giao'],
    ['key' => OrderStatus::Completed->value, 'label' => 'Hoàn thành'],
];
$stepIndexMap = [
    OrderStatus::Pending->value => 0,
    OrderStatus::Confirmed->value => 1,
    OrderStatus::Shipping->value => 2,
    OrderStatus::Completed->value => 3,
];
$headerBgMap = [
    OrderStatus::Pending->value => 'bg-amber-500 text-white',
    OrderStatus::Confirmed->value => 'bg-sky-600 text-white',
    OrderStatus::Shipping->value => 'bg-indigo-600 text-white',
    OrderStatus::Completed->value => 'bg-secondary text-white',
    OrderStatus::Cancelled->value => 'bg-rose-600 text-white',
];
?>
<section class="max-w-7xl mx-auto px-4 py-10 lg:py-14">
    <?php if (!empty($orderFlash['message'])): ?>
        <div role="status" class="mb-6 px-4 py-3 rounded-xl border text-sm font-medium <?= ($orderFlash['type'] ?? '') === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
            <?= e($orderFlash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
        <!-- Sidebar điều hướng bên trái -->
        <aside class="lg:col-span-3 flex flex-col gap-2.5">
            <button type="button" data-account-tab="profile"
                class="w-full text-left px-5 py-3.5 rounded-xl border text-sm font-semibold cursor-pointer transition <?= $activeTab === 'profile' ? 'bg-secondary text-white border-secondary shadow-sm' : 'bg-white text-dark border-border hover:border-secondary hover:text-secondary' ?>">
                Thông tin cá nhân
            </button>

            <button type="button" data-account-tab="orders"
                class="w-full text-left px-5 py-3.5 rounded-xl border text-sm font-semibold cursor-pointer transition <?= $activeTab === 'orders' ? 'bg-secondary text-white border-secondary shadow-sm' : 'bg-white text-dark border-border hover:border-secondary hover:text-secondary' ?>">
                Đơn hàng của tôi
            </button>

            <button type="button" data-account-tab="addresses"
                class="w-full text-left px-5 py-3.5 rounded-xl border text-sm font-semibold cursor-pointer transition <?= $activeTab === 'addresses' ? 'bg-secondary text-white border-secondary shadow-sm' : 'bg-white text-dark border-border hover:border-secondary hover:text-secondary' ?>">
                Sổ địa chỉ
            </button>

            <a href="<?= e(public_url('/voucher') . '?tab=saved') ?>"
                class="w-full block text-left px-5 py-3.5 rounded-xl border border-border bg-white text-dark text-sm font-semibold no-underline hover:border-secondary hover:text-secondary transition">
                Ví voucher của tôi
            </a>

            <form method="POST" action="<?= e(public_url('/dang-xuat')) ?>" class="m-0">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button type="submit"
                    class="w-full text-left px-5 py-3.5 rounded-xl border border-red-200 bg-red-50 text-red-700 text-sm font-semibold cursor-pointer hover:bg-red-600 hover:text-white hover:border-red-600 transition">
                    Đăng xuất
                </button>
            </form>
        </aside>

        <!-- Nội dung chính bên phải -->
        <div class="lg:col-span-9 min-w-0">
            <!-- TAB 1: ĐƠN HÀNG CỦA TÔI -->
            <div data-account-panel="orders" class="<?= $activeTab === 'orders' ? 'flex' : 'hidden' ?> flex-col gap-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h1 class="m-0 text-lg lg:text-xl font-bold text-dark">Đơn hàng (<?= (int) $totalOrders ?>)</h1>

                    <form method="GET" action="<?= e(public_url('/tai-khoan')) ?>" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="tab" value="orders">
                        <input type="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Tìm mã đơn, tên SP..."
                            class="px-3.5 py-2 text-xs text-dark bg-white border border-border rounded-full outline-none focus:border-secondary w-44 sm:w-52">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs text-paragraph hidden sm:inline">Lọc:</span>
                            <select name="status" onchange="this.form.submit()"
                                class="px-3.5 py-2 text-xs font-medium text-dark bg-white border border-border rounded-full outline-none focus:border-secondary cursor-pointer">
                                <option value="">Tất cả</option>
                                <?php foreach (OrderStatus::cases() as $st): ?>
                                    <option value="<?= e($st->value) ?>" <?= $filters['status'] === $st->value ? 'selected' : '' ?>><?= e($st->label()) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-full bg-secondary text-white text-xs font-bold border-0 cursor-pointer hover:opacity-90 transition">
                            Tìm
                        </button>
                        <?php if ($filters['search'] !== '' || $filters['status'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== ''): ?>
                            <a href="<?= e(public_url('/tai-khoan') . '?tab=orders') ?>" class="px-3 py-2 rounded-full border border-border text-xs font-semibold text-paragraph no-underline hover:text-dark">
                                Xóa lọc
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="bg-white rounded-2xl border border-border p-12 text-center flex flex-col items-center gap-3">
                        <p class="m-0 text-sm text-paragraph">Bạn chưa có đơn hàng nào.</p>
                        <a href="<?= e(public_url('/san-pham')) ?>" class="px-6 py-2.5 rounded-full bg-secondary text-white text-xs font-bold no-underline hover:opacity-90 transition">
                            Khám phá sản phẩm
                        </a>
                    </div>
                <?php else: ?>
                    <div class="flex flex-col gap-5">
                        <?php foreach ($orders as $order): ?>
                            <?php
                                $orderDate = $order->createdAt ? date('d/m/Y', strtotime($order->createdAt)) : '';
                                $statusDesc = $statusMessages[$order->status->value] ?? $order->status->label();
                                $headerBgClass = $headerBgMap[$order->status->value] ?? 'bg-secondary text-white';
                            ?>
                            <article data-order-card data-open="0" class="bg-white rounded-2xl border border-border overflow-hidden shadow-xs">
                                <!-- Header màu theo trạng thái - bấm để thu gọn / mở rộng cả đơn -->
                                <button type="button" data-order-toggle aria-expanded="false"
                                    class="w-full text-left <?= e($headerBgClass) ?> px-5 py-3.5 cursor-pointer border-0 flex items-center justify-between gap-3 hover:brightness-95 transition">
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 flex-1 min-w-0">
                                        <div>
                                            <span class="block text-[11px] text-white/80">Mã đơn hàng</span>
                                            <strong class="block text-sm font-bold mt-0.5 truncate">#<?= e($order->orderCode) ?></strong>
                                        </div>
                                        <div>
                                            <span class="block text-[11px] text-white/80">Tổng thanh toán</span>
                                            <strong class="block text-sm font-bold mt-0.5"><?= e($order->getFormattedVndTotal()) ?></strong>
                                        </div>
                                        <div>
                                            <span class="block text-[11px] text-white/80">Trạng thái</span>
                                            <span class="inline-flex items-center mt-0.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white border border-white/30">
                                                <?= e($order->status->label()) ?>
                                            </span>
                                        </div>
                                        <div>
                                            <span class="block text-[11px] text-white/80">Ngày đặt</span>
                                            <strong class="block text-sm font-bold mt-0.5"><?= e($orderDate) ?></strong>
                                        </div>
                                    </div>
                                    <span class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center shrink-0" aria-hidden="true">
                                        <svg data-order-arrow class="w-4 h-4 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6"></path>
                                        </svg>
                                    </span>
                                </button>

                                <div data-order-body class="grid transition-[grid-template-rows] duration-300 ease-in-out" style="grid-template-rows: 0fr;">
                                <div class="overflow-hidden">
                                <!-- Danh sách sản phẩm trong đơn -->
                                <div class="px-5 divide-y divide-border">
                                    <?php foreach ($order->items as $item): ?>
                                        <?php $variantLabel = $item->getVariantLabel($lang); ?>
                                        <div class="py-3.5 flex items-center justify-between gap-4">
                                            <div class="flex items-center gap-3.5 min-w-0">
                                                <?php if ($item->productImage !== ''): ?>
                                                    <img src="<?= e($item->productImage) ?>" alt="<?= e($item->getLocalizedName($lang)) ?>"
                                                        class="w-14 h-14 rounded-xl object-cover border border-border bg-surface shrink-0">
                                                <?php else: ?>
                                                    <div class="w-14 h-14 rounded-xl border border-border bg-surface shrink-0"></div>
                                                <?php endif; ?>
                                                <div class="min-w-0">
                                                    <strong class="block text-sm font-bold text-dark truncate"><?= e($item->getLocalizedName($lang)) ?></strong>
                                                    <div class="text-xs text-paragraph mt-0.5 flex flex-wrap items-center gap-1.5">
                                                        <?php if ($variantLabel !== ''): ?>
                                                            <span><?= e($variantLabel) ?></span>
                                                            <span aria-hidden="true">|</span>
                                                        <?php endif; ?>
                                                        <span>SL: <?= (int) $item->quantity ?></span>
                                                        <span aria-hidden="true">·</span>
                                                        <span><?= e($item->getFormattedFinalUnitPrice($lang)) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <strong class="text-sm font-bold text-dark whitespace-nowrap shrink-0"><?= e($item->getFormattedLineTotal($lang)) ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Thanh tiến độ đơn hàng -->
                                <?php if ($order->status === OrderStatus::Cancelled): ?>
                                    <div class="px-5 py-3 bg-red-50/70 border-t border-red-100 flex items-center gap-2 text-xs text-red-700 font-medium">
                                        <span class="w-2.5 h-2.5 rounded-full bg-red-500 shrink-0"></span>
                                        <span>Đơn hàng đã bị hủy</span>
                                    </div>
                                <?php else: ?>
                                    <?php
                                        $currentStep = $stepIndexMap[$order->status->value] ?? 0;
                                        $progressPct = (int) round(($currentStep / (count($progressSteps) - 1)) * 100);
                                    ?>
                                    <div class="px-5 py-4 border-t border-border bg-white">
                                        <div class="relative pt-1">
                                            <!-- Đường nối nền -->
                                            <div class="absolute top-3 left-4 right-4 h-1 bg-border rounded-full overflow-hidden" aria-hidden="true">
                                                <div class="h-full bg-secondary rounded-full transition-all duration-300" style="width: <?= $progressPct ?>%;"></div>
                                            </div>
                                            <!-- Các mốc trạng thái -->
                                            <div class="relative grid grid-cols-4 gap-2">
                                                <?php foreach ($progressSteps as $idx => $step): ?>
                                                    <?php
                                                        $reached = $idx <= $currentStep;
                                                        $isCurrent = $idx === $currentStep;
                                                        $alignClass = $idx === 0 ? 'items-start text-left' : ($idx === count($progressSteps) - 1 ? 'items-end text-right' : 'items-center text-center');
                                                    ?>
                                                    <div class="flex flex-col <?= $alignClass ?> gap-1.5">
                                                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold transition <?= $reached ? 'bg-secondary text-white' : 'bg-white border-2 border-border text-transparent' ?> <?= $isCurrent ? 'ring-4 ring-secondary/20' : '' ?>">
                                                            <?= $reached ? '✓' : '' ?>
                                                        </span>
                                                        <span class="text-[11px] leading-tight <?= $isCurrent ? 'font-bold text-secondary' : ($reached ? 'font-semibold text-dark' : 'text-paragraph') ?>">
                                                            <?= e($step['label']) ?>
                                                        </span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Địa chỉ nhận hàng tóm tắt -->
                                <div class="px-5 py-2.5 bg-surface/50 border-t border-border text-xs text-paragraph flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span><strong class="text-dark"><?= e($order->customerName) ?></strong> · <?= e($order->getFullPhone()) ?></span>
                                    <span class="truncate"><?= e($order->getFullAddress()) ?></span>
                                </div>

                                <!-- Trạng thái & nút hành động -->
                                <?php
                                    $displayStatusDesc = $statusDesc;
                                    if ($order->status === OrderStatus::Shipping) {
                                        if ($order->isAdminDelivered() && !$order->isCustomerReceived()) {
                                            $displayStatusDesc = 'Shop đã giao hàng — Vui lòng xác nhận nếu bạn đã nhận được hàng.';
                                        } elseif ($order->isCustomerReceived() && !$order->isAdminDelivered()) {
                                            $displayStatusDesc = 'Bạn đã xác nhận nhận hàng — Đang chờ shop xác nhận hoàn tất.';
                                        }
                                    }
                                    $hasPrimaryReceive = $order->canCustomerConfirmReceived();
                                ?>
                                <div class="px-5 py-4 border-t border-border flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2.5 text-xs min-w-0">
                                        <span class="px-3 py-1 rounded-full text-[11px] font-semibold border shrink-0 <?= e($order->status->badgeClass()) ?>">
                                            <?= e($order->status->label()) ?>
                                        </span>
                                        <span class="text-dark font-medium"><?= e($displayStatusDesc) ?></span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                        <?php if ($hasPrimaryReceive): ?>
                                            <button type="button"
                                                data-open-receive-modal
                                                data-order-code="<?= e($order->orderCode) ?>"
                                                class="px-5 py-2 rounded-full bg-secondary text-white text-xs font-bold border-0 cursor-pointer hover:opacity-90 transition">
                                                Đã nhận được hàng
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= e(public_url('/tra-cuu-don-hang') . '?code=' . urlencode($order->orderCode)) ?>"
                                            class="px-5 py-2 rounded-full text-xs font-bold no-underline transition <?= $hasPrimaryReceive ? 'border border-border bg-white text-dark hover:border-secondary hover:text-secondary' : 'bg-secondary text-white hover:opacity-90' ?>">
                                            Xem chi tiết
                                        </a>
                                        <?php if ($order->canEditAddress()): ?>
                                            <button type="button"
                                                data-open-address-modal
                                                data-order-code="<?= e($order->orderCode) ?>"
                                                data-admin-address="<?= e($order->shippingAdminAddress) ?>"
                                                data-detail-address="<?= e($order->shippingAddress) ?>"
                                                class="px-5 py-2 rounded-full border border-secondary bg-white text-secondary text-xs font-bold cursor-pointer hover:bg-bg-soft transition">
                                                Đổi địa chỉ
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($order->status === OrderStatus::Pending): ?>
                                            <button type="button"
                                                data-open-cancel-modal
                                                data-order-code="<?= e($order->orderCode) ?>"
                                                class="text-xs font-semibold text-red-600 hover:underline bg-transparent border-0 cursor-pointer px-2 py-1">
                                                Hủy đơn hàng
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Phân trang đơn hàng" class="pt-2 flex items-center justify-between gap-2">
                            <span class="text-xs text-paragraph">Trang <?= $page ?> / <?= $totalPages ?></span>
                            <div class="flex items-center gap-1.5">
                                <?php if ($page > 1): ?>
                                    <a href="<?= e($buildUrl($page - 1)) ?>" class="px-4 py-1.5 rounded-full border border-border bg-white text-xs font-semibold text-dark no-underline hover:border-secondary">← Trước</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="<?= e($buildUrl($page + 1)) ?>" class="px-4 py-1.5 rounded-full border border-border bg-white text-xs font-semibold text-dark no-underline hover:border-secondary">Sau →</a>
                                <?php endif; ?>
                            </div>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- TAB 2: THÔNG TIN CÁ NHÂN -->
            <div data-account-panel="profile" class="<?= $activeTab === 'profile' ? 'flex' : 'hidden' ?> flex-col gap-5">
                <h1 class="m-0 text-lg lg:text-xl font-bold text-dark">Thông tin cá nhân</h1>

                <div class="bg-white rounded-2xl border border-border p-6 flex flex-col gap-6">
                    <div class="flex items-center gap-4 pb-5 border-b border-border">
                        <div class="w-14 h-14 rounded-full bg-secondary text-white font-bold text-xl flex items-center justify-center shrink-0">
                            <?= e($initial) ?>
                        </div>
                        <div class="min-w-0">
                            <strong class="block text-base font-bold text-dark truncate"><?= e($customer->fullName) ?></strong>
                            <span class="block text-xs text-paragraph truncate mt-0.5"><?= e($customer->email) ?></span>
                        </div>
                    </div>

                    <form method="POST" action="<?= e(public_url('/tai-khoan/cap-nhat')) ?>" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <div>
                            <label for="profile-name" class="block text-xs font-semibold text-dark mb-1.5">Họ và tên <span class="text-red-600">*</span></label>
                            <input id="profile-name" type="text" name="full_name" required maxlength="150" value="<?= e($customer->fullName) ?>"
                                class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                        </div>
                        <div>
                            <label for="profile-phone" class="block text-xs font-semibold text-dark mb-1.5">Số điện thoại</label>
                            <input id="profile-phone" type="tel" name="phone" maxlength="32" value="<?= e($customer->phone) ?>" placeholder="VD: 0901234567"
                                class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-paragraph mb-1.5">Email</label>
                            <input type="email" value="<?= e($customer->email) ?>" disabled
                                class="w-full px-3.5 py-2.5 text-sm text-paragraph bg-surface border border-border rounded-xl cursor-not-allowed">
                        </div>
                        <div class="sm:col-span-2 pt-2">
                            <button type="submit" class="px-6 py-2.5 rounded-full bg-secondary text-white text-xs font-bold border-0 cursor-pointer hover:opacity-90 transition">
                                Lưu thay đổi
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- TAB 3: SỔ ĐỊA CHỈ -->
            <div data-account-panel="addresses" class="<?= $activeTab === 'addresses' ? 'flex' : 'hidden' ?> flex-col gap-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h1 class="m-0 text-lg lg:text-xl font-bold text-dark">Sổ địa chỉ (<?= count($addresses ?? []) ?>)</h1>
                    <button type="button" data-open-book-modal="0"
                        class="px-5 py-2 rounded-full bg-secondary text-white text-xs font-bold border-0 cursor-pointer hover:opacity-90 transition">
                        + Thêm địa chỉ mới
                    </button>
                </div>

                <?php if (empty($addresses)): ?>
                    <div class="bg-white rounded-2xl border border-border p-12 text-center flex flex-col items-center gap-3">
                        <p class="m-0 text-sm text-paragraph">Chưa có địa chỉ nhận hàng nào. Thêm địa chỉ để tự động điền khi đặt hàng.</p>
                        <button type="button" data-open-book-modal="0"
                            class="px-6 py-2.5 rounded-full bg-secondary text-white text-xs font-bold border-0 cursor-pointer hover:opacity-90 transition">
                            + Thêm địa chỉ đầu tiên
                        </button>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($addresses as $addr): ?>
                            <?php
                                $aParts = array_reverse(array_values(array_filter(array_map('trim', explode(',', (string) ($addr['admin_address'] ?? ''))))));
                                $fullAddr = implode(', ', array_filter([trim((string) ($addr['detail_address'] ?? '')), ...$aParts]));
                            ?>
                            <div class="p-5 rounded-2xl border <?= !empty($addr['is_default']) ? 'border-secondary bg-bg-soft/30' : 'border-border bg-white' ?> flex flex-col justify-between gap-3">
                                <div class="flex flex-col gap-1.5 text-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <strong class="text-dark truncate"><?= e($addr['recipient_name']) ?></strong>
                                        <?php if (!empty($addr['is_default'])): ?>
                                            <span class="px-2.5 py-0.5 rounded-full bg-secondary/10 text-secondary text-[11px] font-bold shrink-0">Mặc định</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-xs text-paragraph"><?= e(trim(($addr['phone_country'] ?? '+84') . ' ' . ($addr['phone'] ?? ''))) ?></span>
                                    <span class="text-xs text-dark leading-relaxed"><?= e($fullAddr) ?></span>
                                </div>

                                <div class="pt-3 border-t border-border flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-3">
                                        <button type="button"
                                            data-open-book-modal="<?= (int) $addr['id'] ?>"
                                            data-book-addr="<?= e(json_encode($addr, JSON_UNESCAPED_UNICODE)) ?>"
                                            class="text-xs font-semibold text-secondary hover:underline bg-transparent border-0 cursor-pointer p-0">Sửa</button>
                                        <?php if (empty($addr['is_default'])): ?>
                                            <form method="POST" action="<?= e(public_url('/tai-khoan/dia-chi/mac-dinh/' . (int) $addr['id'])) ?>" class="inline m-0">
                                                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                                <button type="submit" class="text-xs font-semibold text-dark hover:text-secondary bg-transparent border-0 cursor-pointer p-0">Đặt mặc định</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" action="<?= e(public_url('/tai-khoan/dia-chi/xoa/' . (int) $addr['id'])) ?>" class="inline m-0"
                                        onsubmit="return confirm('Xóa địa chỉ này?');">
                                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline bg-transparent border-0 cursor-pointer p-0">Xóa</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Xác nhận đã nhận hàng -->
    <div data-receive-modal class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl border border-border shadow-xl w-full max-w-md p-6 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="m-0 text-lg font-bold text-dark">Xác nhận đã nhận hàng</h2>
                    <p class="m-0 mt-1 text-xs text-paragraph leading-relaxed">
                        Bạn xác nhận đã nhận đủ sản phẩm của đơn hàng <strong data-receive-modal-code class="text-secondary"></strong>? Hãy kiểm tra kỹ hàng hóa trước khi xác nhận.
                    </p>
                </div>
                <button type="button" data-close-receive-modal class="w-8 h-8 rounded-full bg-surface text-paragraph hover:text-dark border-0 cursor-pointer font-bold shrink-0">×</button>
            </div>
            <form method="POST" action="<?= e(public_url('/don-hang/xac-nhan-nhan-hang')) ?>" class="flex items-center justify-end gap-2 pt-2">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="order_code" data-receive-input-code value="">
                <button type="button" data-close-receive-modal class="px-4 py-2 rounded-xl border border-border bg-white text-xs font-semibold text-dark cursor-pointer">Để sau</button>
                <button type="submit" class="px-5 py-2 rounded-xl border-0 bg-secondary text-white text-xs font-bold cursor-pointer hover:opacity-90">Xác nhận đã nhận</button>
            </form>
        </div>
    </div>

    <!-- Modal Hủy đơn hàng -->
    <div data-cancel-modal class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl border border-border shadow-xl w-full max-w-md p-6 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="m-0 text-lg font-bold text-dark">Xác nhận hủy đơn hàng</h2>
                    <p class="m-0 mt-1 text-xs text-paragraph">Đơn hàng <strong data-cancel-modal-code class="text-secondary"></strong> sẽ được hủy và hoàn lại tồn kho.</p>
                </div>
                <button type="button" data-close-cancel-modal class="w-8 h-8 rounded-full bg-surface text-paragraph hover:text-dark border-0 cursor-pointer font-bold">×</button>
            </div>
            <form method="POST" action="<?= e(public_url('/don-hang/huy')) ?>" class="flex flex-col gap-3">
                <input type="hidden" name="order_code" data-cancel-input-code value="">
                <div>
                    <label for="acc-cancel-phone" class="block text-xs font-semibold text-dark mb-1">Số điện thoại đặt hàng <span class="text-red-600">*</span></label>
                    <input id="acc-cancel-phone" type="tel" name="customer_phone" required placeholder="Nhập SĐT để xác nhận"
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>
                <div>
                    <label for="acc-cancel-reason" class="block text-xs font-semibold text-dark mb-1">Lý do hủy (tùy chọn)</label>
                    <input id="acc-cancel-reason" type="text" name="reason" maxlength="200" placeholder="VD: Đổi ý, đặt nhầm sản phẩm..."
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" data-close-cancel-modal class="px-4 py-2 rounded-xl border border-border bg-white text-xs font-semibold text-dark cursor-pointer">Quay lại</button>
                    <button type="submit" class="px-4 py-2 rounded-xl border-0 bg-red-600 text-white text-xs font-bold cursor-pointer hover:bg-red-700">Xác nhận hủy đơn</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Đổi địa chỉ đơn hàng -->
    <div data-address-modal class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl border border-border shadow-xl w-full max-w-2xl p-6 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="m-0 text-lg font-bold text-dark">Đổi địa chỉ giao hàng</h2>
                    <p class="m-0 mt-1 text-xs text-paragraph">Cập nhật địa chỉ cho đơn hàng <strong data-address-modal-code class="text-secondary"></strong>.</p>
                </div>
                <button type="button" data-close-address-modal class="w-8 h-8 rounded-full bg-surface text-paragraph hover:text-dark border-0 cursor-pointer font-bold">×</button>
            </div>
            <form method="POST" action="<?= e(public_url('/don-hang/cap-nhat-dia-chi')) ?>" class="flex flex-col gap-3">
                <input type="hidden" name="order_code" data-address-input-code value="">
                <div>
                    <label for="acc-addr-phone" class="block text-xs font-semibold text-dark mb-1">Số điện thoại đặt hàng <span class="text-red-600">*</span></label>
                    <input id="acc-addr-phone" type="tel" name="customer_phone" required placeholder="Nhập SĐT để xác nhận"
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>
                <?php
                    $adminAddressValue = '';
                    $adminAddressIdPrefix = 'acc-addr';
                    require VIEWS_PATH . '/components/ui/address_picker.php';
                ?>
                <div>
                    <label for="acc-addr-detail" class="block text-xs font-semibold text-dark mb-1">Địa chỉ chi tiết <span class="text-red-600">*</span></label>
                    <input id="acc-addr-detail" type="text" name="shipping_address" required placeholder="Số nhà, tên đường..."
                        class="w-full px-3.5 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" data-close-address-modal class="px-4 py-2 rounded-xl border border-border bg-white text-xs font-semibold text-dark cursor-pointer">Quay lại</button>
                    <button type="submit" class="px-4 py-2 rounded-xl border-0 bg-secondary text-white text-xs font-bold cursor-pointer hover:opacity-90">Lưu địa chỉ</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Thêm / Sửa địa chỉ nhận hàng -->
    <div data-book-modal class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl border border-border shadow-xl w-full max-w-2xl p-6 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <h2 data-book-modal-title class="m-0 text-lg font-bold text-dark">Thêm địa chỉ mới</h2>
                <button type="button" data-close-book-modal class="w-8 h-8 rounded-full bg-surface text-paragraph hover:text-dark border-0 cursor-pointer font-bold">×</button>
            </div>
            <form method="POST" action="<?= e(public_url('/tai-khoan/dia-chi')) ?>" class="flex flex-col gap-3">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="address_id" data-book-id value="0">
                <div>
                    <label for="book-recipient" class="block text-xs font-semibold text-dark mb-1">Tên người nhận <span class="text-red-600">*</span></label>
                    <input id="book-recipient" type="text" name="recipient_name" required maxlength="150" value="<?= e($customer->fullName) ?>"
                        class="w-full px-3.5 py-2 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="book-dial" class="block text-xs font-semibold text-dark mb-1">Mã vùng</label>
                        <select id="book-dial" name="phone_country" class="w-full px-2.5 py-2 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                            <option value="+84">VN (+84)</option>
                            <option value="+1">US (+1)</option>
                            <option value="+81">JP (+81)</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label for="book-phone" class="block text-xs font-semibold text-dark mb-1">Số điện thoại <span class="text-red-600">*</span></label>
                        <input id="book-phone" type="tel" name="phone" required maxlength="32" value="<?= e($customer->phone) ?>" placeholder="0901234567"
                            class="w-full px-3.5 py-2 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                    </div>
                </div>
                <?php
                    $adminAddressValue = '';
                    $adminAddressIdPrefix = 'book-addr';
                    require VIEWS_PATH . '/components/ui/address_picker.php';
                ?>
                <div>
                    <label for="book-detail" class="block text-xs font-semibold text-dark mb-1">Địa chỉ chi tiết <span class="text-red-600">*</span></label>
                    <input id="book-detail" type="text" name="shipping_address" required maxlength="255" placeholder="Số nhà, tên đường..."
                        class="w-full px-3.5 py-2 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-dark cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" data-book-default class="w-4 h-4 accent-secondary">
                    Đặt làm địa chỉ mặc định
                </label>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" data-close-book-modal class="px-4 py-2 rounded-xl border border-border bg-white text-xs font-semibold text-dark cursor-pointer">Hủy</button>
                    <button type="submit" class="px-4 py-2 rounded-xl border-0 bg-secondary text-white text-xs font-bold cursor-pointer hover:opacity-90">Lưu địa chỉ</button>
                </div>
            </form>
        </div>
    </div>
</section>
<script>
(() => {
    const tabBtns = document.querySelectorAll('[data-account-tab]');
    const panels = document.querySelectorAll('[data-account-panel]');
    const activeCls = ['bg-secondary', 'text-white', 'border-secondary', 'shadow-sm'];
    const idleCls = ['bg-white', 'text-dark', 'border-border', 'hover:border-secondary', 'hover:text-secondary'];

    const switchTab = (name) => {
        tabBtns.forEach((b) => {
            const on = b.dataset.accountTab === name;
            activeCls.forEach((c) => b.classList.toggle(c, on));
            idleCls.forEach((c) => b.classList.toggle(c, !on));
        });
        panels.forEach((p) => {
            const on = p.dataset.accountPanel === name;
            p.classList.toggle('hidden', !on);
            p.classList.toggle('flex', on);
        });
        const url = new URL(window.location.href);
        url.searchParams.set('tab', name);
        window.history.replaceState({}, '', url.toString());
    };

    tabBtns.forEach((b) => b.addEventListener('click', () => switchTab(b.dataset.accountTab)));

    document.querySelectorAll('[data-order-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const card = btn.closest('[data-order-card]');
            if (!card) return;
            const body = card.querySelector('[data-order-body]');
            const arrow = card.querySelector('[data-order-arrow]');
            const isOpen = card.dataset.open === '1';
            const nextOpen = !isOpen;
            card.dataset.open = nextOpen ? '1' : '0';
            btn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
            if (body) body.style.gridTemplateRows = nextOpen ? '1fr' : '0fr';
            if (arrow) arrow.classList.toggle('rotate-180', nextOpen);
        });
    });

    const cancelModal = document.querySelector('[data-cancel-modal]');
    const addrModal = document.querySelector('[data-address-modal]');
    const bookModal = document.querySelector('[data-book-modal]');
    const receiveModal = document.querySelector('[data-receive-modal]');
    [cancelModal, addrModal, bookModal, receiveModal].forEach((m) => { if (m && m.parentElement !== document.body) document.body.appendChild(m); });

    const toggle = (m, open) => {
        if (!m) return;
        m.classList.toggle('hidden', !open);
        m.classList.toggle('flex', open);
    };

    document.querySelectorAll('[data-open-book-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = Number(btn.dataset.openBookModal || 0);
            const data = btn.dataset.bookAddr ? JSON.parse(btn.dataset.bookAddr) : null;
            bookModal.querySelector('[data-book-modal-title]').textContent = id > 0 ? 'Sửa địa chỉ nhận hàng' : 'Thêm địa chỉ mới';
            bookModal.querySelector('[data-book-id]').value = String(id);
            if (data) {
                bookModal.querySelector('#book-recipient').value = data.recipient_name || '';
                bookModal.querySelector('#book-dial').value = data.phone_country || '+84';
                bookModal.querySelector('#book-phone').value = data.phone || '';
                bookModal.querySelector('#book-detail').value = data.detail_address || '';
                bookModal.querySelector('[data-book-default]').checked = Boolean(Number(data.is_default || 0));
                const picker = bookModal.querySelector('[data-address-picker]');
                if (picker && typeof picker.setAdminAddress === 'function') {
                    picker.setAdminAddress(data.admin_address || '');
                }
            } else {
                bookModal.querySelector('#book-detail').value = '';
                bookModal.querySelector('[data-book-default]').checked = false;
            }
            toggle(bookModal, true);
        });
    });
    bookModal?.querySelectorAll('[data-close-book-modal]').forEach((b) => b.addEventListener('click', () => toggle(bookModal, false)));
    bookModal?.addEventListener('click', (e) => { if (e.target === bookModal) toggle(bookModal, false); });

    document.querySelectorAll('[data-open-receive-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const code = btn.dataset.orderCode || '';
            receiveModal.querySelector('[data-receive-modal-code]').textContent = '#' + code;
            receiveModal.querySelector('[data-receive-input-code]').value = code;
            toggle(receiveModal, true);
        });
    });
    receiveModal?.querySelectorAll('[data-close-receive-modal]').forEach((b) => b.addEventListener('click', () => toggle(receiveModal, false)));
    receiveModal?.addEventListener('click', (e) => { if (e.target === receiveModal) toggle(receiveModal, false); });

    document.querySelectorAll('[data-open-cancel-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const code = btn.dataset.orderCode || '';
            cancelModal.querySelector('[data-cancel-modal-code]').textContent = '#' + code;
            cancelModal.querySelector('[data-cancel-input-code]').value = code;
            toggle(cancelModal, true);
        });
    });
    cancelModal?.querySelectorAll('[data-close-cancel-modal]').forEach((b) => b.addEventListener('click', () => toggle(cancelModal, false)));
    cancelModal?.addEventListener('click', (e) => { if (e.target === cancelModal) toggle(cancelModal, false); });

    document.querySelectorAll('[data-open-address-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const code = btn.dataset.orderCode || '';
            addrModal.querySelector('[data-address-modal-code]').textContent = '#' + code;
            addrModal.querySelector('[data-address-input-code]').value = code;
            const picker = addrModal.querySelector('[data-address-picker]');
            if (picker && typeof picker.setAdminAddress === 'function') {
                picker.setAdminAddress(btn.dataset.adminAddress || '');
            }
            const detail = addrModal.querySelector('#acc-addr-detail');
            if (detail) detail.value = btn.dataset.detailAddress || '';
            toggle(addrModal, true);
        });
    });
    addrModal?.querySelectorAll('[data-close-address-modal]').forEach((b) => b.addEventListener('click', () => toggle(addrModal, false)));
    addrModal?.addEventListener('click', (e) => { if (e.target === addrModal) toggle(addrModal, false); });
})();
</script>
