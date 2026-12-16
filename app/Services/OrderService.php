<?php

class OrderService implements OrderServiceInterface
{
    public function __construct(
        private PDO $pdo,
        private OrderRepositoryInterface $orderRepository,
        private CartRepositoryInterface $cartRepository,
        private ProductRepositoryInterface $productRepository,
        private ProductVariantRepositoryInterface $variantRepository,
        private PromotionEngine $promotionEngine,
        private PromotionRedemptionService $promotionRedemption,
        private PromotionRepositoryInterface $promotionRepository,
        private PaymentRepository $payments
    ) {
    }

    /** @param array<string, mixed> $customerInput */
    public function createFromCart(
        string $cartToken,
        array $customerInput,
        string $checkoutLanguage = RequestLanguage::DEFAULT,
        ?string $idempotencyKey = null
    ): Order {
        $key = $this->normalizeIdempotencyKey($idempotencyKey ?? ($customerInput['idempotency_key'] ?? null));
        if ($key !== null) {
            $existing = $this->orderRepository->findByIdempotencyKey($key);
            if ($existing !== null) {
                return $existing;
            }
        }

        $token = trim($cartToken);
        if ($token === '') {
            throw new ValidationException('Giỏ hàng không hợp lệ.');
        }

        $this->validateCustomerInput($customerInput);

        return $this->persistOrder([], $customerInput, $checkoutLanguage, $key, clearCartToken: $token, walletToken: $token);
    }

    /** @param array<string, mixed> $customerInput */
    public function createDirectOrder(
        int $productGroupId,
        ?int $variantGroupId,
        int $quantity,
        array $customerInput,
        string $checkoutLanguage = RequestLanguage::DEFAULT,
        ?string $idempotencyKey = null,
        string $walletToken = ''
    ): Order {
        $key = $this->normalizeIdempotencyKey($idempotencyKey ?? ($customerInput['idempotency_key'] ?? null));
        if ($key !== null) {
            $existing = $this->orderRepository->findByIdempotencyKey($key);
            if ($existing !== null) {
                return $existing;
            }
        }

        if ($productGroupId <= 0) {
            throw new ValidationException('Sản phẩm không hợp lệ.');
        }

        $this->validateCustomerInput($customerInput);

        $resolvedVgId = ($variantGroupId !== null && $variantGroupId > 0)
            ? $variantGroupId
            : $this->cartRepository->findDefaultVariantGroupId($productGroupId);

        return $this->persistOrder([[
            'product_group_id' => $productGroupId,
            'variant_group_id' => $resolvedVgId,
            'quantity' => max(1, $quantity),
        ]], $customerInput, $checkoutLanguage, $key, clearCartToken: null, walletToken: $walletToken);
    }

    public function getOrder(int $id): Order
    {
        $order = $this->orderRepository->findById($id);
        if ($order === null) {
            throw new NotFoundException('Order', $id);
        }

        return $order;
    }

    public function getOrderByCode(string $orderCode): Order
    {
        $order = $this->orderRepository->findByCode($orderCode);
        if ($order === null) {
            throw new NotFoundException('Order', $orderCode);
        }

        return $order;
    }

    /** @param string[] $codes @return Order[] */
    public function getOrdersByCodes(array $codes): array
    {
        return $this->orderRepository->findByCodes($codes);
    }

    /** @return Order[] */
    public function findOrdersByPhone(string $phone): array
    {
        return $this->orderRepository->findByPhone($phone);
    }

    /**
     * @return array{items: Order[], total: int, page: int, perPage: int, totalPages: int}
     */
    public function searchOrdersPaginated(
        string $term = '',
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $page = 1,
        int $perPage = 15,
        ?int $customerId = null
    ): array {
        return $this->orderRepository->searchPaginated($term, $status, $dateFrom, $dateTo, $page, $perPage, $customerId);
    }

    public function transitionStatus(int $id, string $nextStatus, string $note = '', string $changedBy = 'admin'): Order
    {
        $target = OrderStatus::tryFrom($nextStatus);
        if ($target === null) {
            throw new ValidationException('Trạng thái đơn hàng không hợp lệ.');
        }

        PdoTransaction::run($this->pdo, function () use ($id, $target, $note, $changedBy): void {
            $this->orderRepository->lockOrder($id);
            $order = $this->orderRepository->findById($id);
            if ($order === null) {
                throw new NotFoundException('Order', $id);
            }

            if ($order->status === $target) {
                return;
            }

            if (!$order->status->canTransitionTo($target)) {
                throw new ValidationException(
                    sprintf('Không thể chuyển trạng thái từ "%s" sang "%s".', $order->status->label(), $target->label())
                );
            }

            // Quy tắc xác nhận 2 chiều: Admin đánh dấu đã giao; chỉ hoàn thành khi khách cũng đã xác nhận nhận hàng
            if ($target === OrderStatus::Completed && $changedBy === 'admin') {
                $this->orderRepository->markAdminDelivered($id);
                if (!$order->isCustomerReceived()) {
                    $historyNote = trim($note) !== ''
                        ? trim($note)
                        : 'Shop đã xác nhận giao hàng. Đang chờ khách xác nhận đã nhận.';
                    $this->orderRepository->addStatusHistory($id, $order->status->value, $order->status->value, $historyNote, $changedBy);
                    return;
                }
            }

            $this->orderRepository->updateStatus($id, $target);

            $payment = $this->payments->find($id);
            if ($target === OrderStatus::Completed) {
                if ($payment && $payment['status'] === 'failed') {
                    throw new ValidationException('Cần thử lại thanh toán trước khi hoàn tất đơn.');
                }
                $this->payments->change($id, 'paid');
                $this->promotionRedemption->commit($id);
            } elseif ($target === OrderStatus::Cancelled) {
                if ($payment && $payment['status'] !== 'expired') {
                    $this->payments->change($id, 'cancelled');
                }
                $this->promotionRedemption->release($id);
            }

            // Hủy đơn: hoàn tồn kho đúng 1 lần duy nhất
            if ($target === OrderStatus::Cancelled && $this->orderRepository->markStockRestored($id)) {
                foreach ($order->items as $item) {
                    if ($item->variantGroupId !== null && $item->variantGroupId > 0) {
                        $this->orderRepository->restoreVariantStock($item->variantGroupId, $item->quantity);
                    }
                }
            }

            $historyNote = trim($note);
            if ($target === OrderStatus::Cancelled && $historyNote === '') {
                $historyNote = 'Hủy đơn hàng và hoàn tồn kho.';
            } elseif ($target === OrderStatus::Completed && $historyNote === '') {
                $historyNote = 'Shop đã xác nhận giao hàng. Đơn hàng hoàn thành (cả 2 bên đã xác nhận).';
            }
            $this->orderRepository->addStatusHistory($id, $order->status->value, $target->value, $historyNote, $changedBy);
        });

        return $this->getOrder($id);
    }

    public function confirmCustomerReceived(int $id, string $note = ''): Order
    {
        PdoTransaction::run($this->pdo, function () use ($id, $note): void {
            $this->orderRepository->lockOrder($id);
            $order = $this->orderRepository->findById($id);
            if ($order === null) {
                throw new NotFoundException('Order', $id);
            }

            if ($order->status === OrderStatus::Completed || $order->isCustomerReceived()) {
                return;
            }

            if ($order->status !== OrderStatus::Shipping) {
                throw new ValidationException('Chỉ có thể xác nhận đã nhận hàng khi đơn đang trong quá trình giao.');
            }

            $this->orderRepository->markCustomerReceived($id);

            if ($order->isAdminDelivered()) {
                $payment = $this->payments->find($id);
                if ($payment && $payment['status'] === 'failed') {
                    throw new ValidationException('Cần thử lại thanh toán trước khi hoàn tất đơn.');
                }
                $this->orderRepository->updateStatus($id, OrderStatus::Completed);
                $this->payments->change($id, 'paid');
                $this->promotionRedemption->commit($id);

                $historyNote = trim($note) !== ''
                    ? trim($note)
                    : 'Khách đã xác nhận nhận hàng. Đơn hàng hoàn thành (cả 2 bên đã xác nhận).';
                $this->orderRepository->addStatusHistory($id, $order->status->value, OrderStatus::Completed->value, $historyNote, 'customer');
                return;
            }

            $historyNote = trim($note) !== ''
                ? trim($note)
                : 'Khách đã xác nhận nhận hàng. Đang chờ shop xác nhận đã giao.';
            $this->orderRepository->addStatusHistory($id, $order->status->value, $order->status->value, $historyNote, 'customer');
        });

        return $this->getOrder($id);
    }

    public function payment(int $id): ?array
    {
        return $this->payments->find($id);
    }

    public function changePayment(int $id, string $next, ?string $reference): void
    {
        PdoTransaction::run($this->pdo, function () use ($id, $next, $reference): void {
            $this->orderRepository->lockOrder($id);
            $payment = $this->payments->find($id) ?? throw new NotFoundException('Payment', $id);
            $current = $payment['status'];
            if ($current === $next) {
                return;
            }
            $allowed = match ($current) {
                'pending' => ['paid', 'failed', 'expired'],
                'failed' => ['pending', 'expired'],
                'paid' => ['refunded'],
                default => [],
            };
            if (!in_array($next, $allowed, true) || strlen($reference ?? '') > 100) {
                throw new ValidationException('Thay đổi thanh toán không hợp lệ.');
            }
            $this->payments->change($id, $next, $reference ?: null);
            if ($next === 'expired') {
                $this->transitionStatus($id, OrderStatus::Cancelled->value, 'Hết hạn thanh toán.');
            }
        });
    }

    public function updateShippingAddress(int $id, string $adminAddress, string $detailAddress, string $changedBy = 'customer'): Order
    {
        $admin = trim($adminAddress);
        $detail = trim($detailAddress);
        if ($admin === '' || $detail === '') {
            throw new ValidationException('Vui lòng nhập đầy đủ Tỉnh/Thành phố, Phường/Xã và Địa chỉ chi tiết.');
        }

        PdoTransaction::run($this->pdo, function () use ($id, $admin, $detail, $changedBy): void {
            $this->orderRepository->lockOrder($id);
            $order = $this->orderRepository->findById($id);
            if ($order === null) {
                throw new NotFoundException('Order', $id);
            }

            if (!$order->canEditAddress()) {
                throw new ValidationException('Không thể đổi địa chỉ khi đơn hàng đang giao, đã hoàn thành hoặc đã hủy.');
            }

            $oldFullAddress = $order->getFullAddress();
            $newAdminParts = array_reverse(array_values(array_filter(
                array_map('trim', explode(',', $admin)),
                static fn(string $v): bool => $v !== ''
            )));
            $newFullAddress = implode(', ', array_filter([$detail, ...$newAdminParts], static fn(string $v): bool => $v !== ''));

            $this->orderRepository->updateShippingAddress($id, $admin, $detail);
            $this->orderRepository->addStatusHistory(
                $id,
                $order->status->value,
                $order->status->value,
                "Đổi địa chỉ: \"{$oldFullAddress}\" → \"{$newFullAddress}\"",
                $changedBy
            );
        });

        return $this->getOrder($id);
    }

    /**
     * @param array<int, array{product_group_id: int, variant_group_id: ?int, quantity: int}> $lines
     * @param array<string, mixed> $customerInput
     */
    private function persistOrder(
        array $lines,
        array $customerInput,
        string $checkoutLanguage,
        ?string $idempotencyKey,
        ?string $clearCartToken,
        string $walletToken
    ): Order {
        $orderId = PdoTransaction::run($this->pdo, function () use ($lines, $customerInput, $checkoutLanguage, $idempotencyKey, $clearCartToken): int {
            $resolved = $this->resolveOrderLinesAndIdempotency($lines, $checkoutLanguage, $idempotencyKey, $clearCartToken);
            if ($resolved['existing_order_id'] !== null) {
                return $resolved['existing_order_id'];
            }

            $built = $this->buildOrderItemsAndSubtotal($resolved['lines'], $checkoutLanguage);
            $orderItemRows = $built['items'];
            $subtotalVnd = $built['subtotal'];

            $phoneCountry = $this->resolvePhoneCountry($customerInput, $checkoutLanguage);
            $promotion = $this->applyPromotions($orderItemRows, $customerInput, $phoneCountry);

            $createdId = $this->createOrderRecord(
                $customerInput,
                $checkoutLanguage,
                $idempotencyKey,
                $phoneCountry,
                $subtotalVnd,
                $promotion['total_discount'],
                $promotion['snapshot'],
                $orderItemRows
            );

            $this->finalizeOrder($createdId, $promotion['applied_results'], $promotion['customer_key'], $clearCartToken);

            return $createdId;
        });

        return $this->getOrder($orderId);
    }

    /**
     * @param array<int, array{product_group_id: int, variant_group_id: ?int, quantity: int}> $lines
     * @return array{existing_order_id: ?int, lines: array<int, array{product_group_id: int, variant_group_id: ?int, quantity: int}>}
     */
    private function resolveOrderLinesAndIdempotency(
        array $lines,
        string $checkoutLanguage,
        ?string $idempotencyKey,
        ?string $clearCartToken
    ): array {
        if ($clearCartToken === null) {
            return ['existing_order_id' => null, 'lines' => $lines];
        }

        $this->cartRepository->lockCart($clearCartToken);
        if ($idempotencyKey !== null && ($existing = $this->orderRepository->findByIdempotencyKey($idempotencyKey)) !== null) {
            return ['existing_order_id' => (int) $existing->id, 'lines' => []];
        }

        $cartItems = $this->cartRepository->findByCartToken($clearCartToken, $checkoutLanguage);
        if ($cartItems === []) {
            throw new ValidationException('Giỏ hàng đang trống.');
        }

        $cartLines = array_map(static fn(CartItem $ci): array => [
            'product_group_id' => $ci->productGroupId,
            'variant_group_id' => $ci->variantGroupId,
            'quantity' => max(1, $ci->quantity),
        ], $cartItems);

        return ['existing_order_id' => null, 'lines' => $cartLines];
    }

    /**
     * @param array<int, array{product_group_id: int, variant_group_id: ?int, quantity: int}> $lines
     * @return array{items: array<int, array<string, mixed>>, subtotal: float}
     */
    private function buildOrderItemsAndSubtotal(array $lines, string $checkoutLanguage): array
    {
        $subtotalVnd = 0.0;
        $orderItemRows = [];

        foreach (array_values($lines) as $idx => $line) {
            $pgId = (int) $line['product_group_id'];
            $vgId = $line['variant_group_id'] !== null ? (int) $line['variant_group_id'] : null;
            $quantity = max(1, (int) $line['quantity']);

            $productData = $this->resolveProductTranslations($pgId, $checkoutLanguage);
            $variantData = $this->resolveAndDeductVariant($pgId, $vgId, $quantity, $productData['default']->name);
            $pricing = $this->calculateLinePricing($productData['default'], $variantData['group'], $quantity);

            $subtotalVnd += $pricing['line_total'];
            $orderItemRows[] = $this->buildOrderItemSnapshotRow(
                $idx + 1,
                $pgId,
                $vgId,
                $quantity,
                $productData['translations'],
                $productData['checkout'],
                $productData['default'],
                $variantData['group'],
                $variantData['by_lang'],
                $pricing
            );
        }

        return ['items' => $orderItemRows, 'subtotal' => $subtotalVnd];
    }

    /**
     * @return array{translations: Product[], checkout: ?Product, default: Product}
     */
    private function resolveProductTranslations(int $productGroupId, string $checkoutLanguage): array
    {
        $productTranslations = $this->productRepository->findTranslations($productGroupId);
        if ($productTranslations === []) {
            throw new ValidationException('Sản phẩm không tồn tại hoặc đã bị xóa.');
        }

        $checkoutProduct = null;
        $defaultProduct = null;
        foreach ($productTranslations as $product) {
            if ($product->languageCode === $checkoutLanguage) {
                $checkoutProduct = $product;
            }
            if ($product->languageCode === RequestLanguage::DEFAULT) {
                $defaultProduct = $product;
            }
        }
        $defaultProduct ??= $productTranslations[0];

        if (!$defaultProduct->group->isActive) {
            throw new ValidationException("Sản phẩm \"{$defaultProduct->name}\" hiện đang tạm ngưng bán.");
        }

        return [
            'translations' => $productTranslations,
            'checkout' => $checkoutProduct,
            'default' => $defaultProduct,
        ];
    }

    /**
     * @return array{group: ?ProductVariantGroup, by_lang: array<string, ProductVariant>}
     */
    private function resolveAndDeductVariant(int $productGroupId, ?int $variantGroupId, int $quantity, string $productName): array
    {
        if ($variantGroupId === null || $variantGroupId <= 0) {
            return ['group' => null, 'by_lang' => []];
        }

        $variantGroup = $this->variantRepository->findGroupById($variantGroupId);
        if ($variantGroup === null || !$variantGroup->isActive || $variantGroup->productGroupId !== $productGroupId) {
            throw new ValidationException("Biến thể của sản phẩm \"{$productName}\" không hợp lệ.");
        }

        if (!$this->orderRepository->deductVariantStock($variantGroupId, $quantity)) {
            throw new ValidationException("Sản phẩm \"{$productName}\" không đủ tồn kho.");
        }

        $variantsByLang = [];
        foreach ($this->variantRepository->findByVariantGroupId($variantGroupId) as $variant) {
            $variantsByLang[$variant->languageCode] = $variant;
        }

        return ['group' => $variantGroup, 'by_lang' => $variantsByLang];
    }

    /**
     * @return array{unit_price: float, discount_percent: int, final_unit_price: float, line_total: float}
     */
    private function calculateLinePricing(Product $defaultProduct, ?ProductVariantGroup $variantGroup, int $quantity): array
    {
        // Giá gốc luôn tính bằng VND từ DB tại thời điểm checkout
        $unitPriceVnd = round($variantGroup !== null ? $variantGroup->price : $defaultProduct->price);
        $discountPercent = min(100, max(0, $variantGroup?->discountPercent ?? 0));
        $finalUnitPriceVnd = $discountPercent > 0
            ? round($unitPriceVnd * (100 - $discountPercent) / 100)
            : $unitPriceVnd;

        return [
            'unit_price' => $unitPriceVnd,
            'discount_percent' => $discountPercent,
            'final_unit_price' => $finalUnitPriceVnd,
            'line_total' => round($finalUnitPriceVnd * $quantity),
        ];
    }

    /**
     * @param Product[] $productTranslations
     * @param array<string, ProductVariant> $variantsByLang
     * @param array{unit_price: float, discount_percent: int, final_unit_price: float, line_total: float} $pricing
     * @return array<string, mixed>
     */
    private function buildOrderItemSnapshotRow(
        int $lineNumber,
        int $productGroupId,
        ?int $variantGroupId,
        int $quantity,
        array $productTranslations,
        ?Product $checkoutProduct,
        Product $defaultProduct,
        ?ProductVariantGroup $variantGroup,
        array $variantsByLang,
        array $pricing
    ): array {
        // Đóng gói snapshot đa ngôn ngữ vào JSON (1 dòng order_item duy nhất)
        $translations = [];
        foreach ($productTranslations as $localizedProduct) {
            $lang = $localizedProduct->languageCode;
            $localizedVariant = $variantsByLang[$lang] ?? null;
            $translations[$lang] = [
                'name' => $localizedProduct->name,
                'variant_attributes' => $localizedVariant?->attributes ?? [],
            ];
        }

        $defaultVariant = $variantsByLang[RequestLanguage::DEFAULT] ?? (reset($variantsByLang) ?: null);

        return [
            'line_number' => $lineNumber,
            'product_id' => (int) ($checkoutProduct ?? $defaultProduct)->id,
            'product_group_id' => $productGroupId,
            'variant_group_id' => $variantGroupId,
            'product_name' => $defaultProduct->name,
            'product_sku' => $variantGroup?->sku ?? $defaultProduct->group->sku,
            'product_image' => $defaultProduct->image,
            'variant_attributes' => $defaultVariant?->attributes ?? [],
            'translations' => $translations,
            'unit_price' => $pricing['unit_price'],
            'discount_percent' => $pricing['discount_percent'],
            'final_unit_price' => $pricing['final_unit_price'],
            'quantity' => $quantity,
            'line_total' => $pricing['line_total'],
        ];
    }

    /** @param array<string, mixed> $customerInput */
    private function resolvePhoneCountry(array $customerInput, string $checkoutLanguage): string
    {
        $defaultDialCode = match ($checkoutLanguage) {
            'en' => '+1',
            'ja' => '+81',
            default => '+84',
        };
        return trim((string) ($customerInput['customer_phone_country'] ?? '')) ?: $defaultDialCode;
    }

    /**
     * @param array<int, array<string, mixed>> $orderItemRows
     * @param array<string, mixed> $customerInput
     * @return array{snapshot: array<string, mixed>, applied_results: PromotionResult[], customer_key: string, total_discount: int}
     */
    private function applyPromotions(array &$orderItemRows, array $customerInput, string $phoneCountry): array
    {
        $codes = $this->extractCouponCodes($customerInput);
        if ($codes === []) {
            return ['snapshot' => [], 'applied_results' => [], 'customer_key' => '', 'total_discount' => 0];
        }

        $cleanPhone = (string) preg_replace('/[\s().-]/', '', trim((string) $customerInput['customer_phone']));
        $customerKey = str_starts_with($cleanPhone, '+') ? $cleanPhone : ($phoneCountry . ltrim($cleanPhone, '0'));
        $orderContext = $this->buildPromotionContext($orderItemRows, $customerKey);

        $appliedResults = [];
        $totalDiscountVnd = 0;
        $shippingDiscountVnd = 0;

        asort($codes, SORT_STRING);
        foreach ($codes as $code) {
            $result = $this->promotionEngine->apply($code, $orderContext, true);
            if (!$result->applied || $result->discountResult === null) {
                throw new ValidationException($result->rejectionReason !== '' ? $result->rejectionReason : 'Mã khuyến mãi không hợp lệ.');
            }
            $appliedResults[] = $result;
            $totalDiscountVnd += $result->discountResult->totalDiscountVnd();
            $shippingDiscountVnd += $result->discountResult->shippingDiscountAmountVnd;
            foreach ($result->discountResult->itemAllocations as $itemIdx => $allocVnd) {
                if (isset($orderItemRows[$itemIdx])) {
                    $orderItemRows[$itemIdx]['voucher_discount_amount'] = (int) ($orderItemRows[$itemIdx]['voucher_discount_amount'] ?? 0) + $allocVnd;
                }
            }
        }

        $primary = $appliedResults[0];
        $snapshot = [
            'voucher_code' => $primary->couponCode,
            'voucher_name' => $primary->promotion?->name ?? '',
            'voucher_type' => $primary->promotion?->voucher->type ?? '',
            'voucher_discount_amount' => $totalDiscountVnd,
            'voucher_shipping_discount_amount' => $shippingDiscountVnd,
            'voucher_snapshots' => array_map(static fn(PromotionResult $r): array => $r->toSnapshotArray(), $appliedResults),
        ];

        return [
            'snapshot' => $snapshot,
            'applied_results' => $appliedResults,
            'customer_key' => $customerKey,
            'total_discount' => $totalDiscountVnd,
        ];
    }

    /**
     * @param array<string, mixed> $customerInput
     * @return array<string, string>
     */
    private function extractCouponCodes(array $customerInput): array
    {
        $codes = [];
        foreach (['voucher_code', 'shipping_voucher_code'] as $field) {
            $raw = $customerInput[$field] ?? '';
            if (!is_string($raw) || strlen($raw) > 64) {
                throw new ValidationException('Mã voucher không hợp lệ.');
            }
            if (trim($raw) !== '') {
                $codes[$field] = strtoupper(trim($raw));
            }
        }
        if (count($codes) !== count(array_unique($codes))) {
            throw new ValidationException('Không thể dùng cùng một mã voucher hai lần trong một đơn.');
        }
        return $codes;
    }

    /** @param array<int, array<string, mixed>> $orderItemRows */
    private function buildPromotionContext(array $orderItemRows, string $customerKey): OrderContext
    {
        $pgIds = array_map(static fn(array $r): int => (int) $r['product_group_id'], $orderItemRows);
        $catMap = $this->promotionRepository->getCategoryGroupMap($pgIds);
        $contextItems = [];

        foreach ($orderItemRows as $idx => $row) {
            $contextItems[] = new OrderContextItem(
                productGroupId: (int) $row['product_group_id'],
                variantGroupId: (int) ($row['variant_group_id'] ?? 0),
                sku: (string) ($row['product_sku'] ?? ''),
                name: (string) ($row['product_name'] ?? ''),
                unitPriceVnd: (int) round((float) ($row['final_unit_price'] ?? $row['unit_price'] ?? 0)),
                quantity: (int) $row['quantity'],
                categoryGroupIds: $catMap[(int) $row['product_group_id']] ?? [],
                index: (int) $idx
            );
        }

        return new OrderContext(
            items: $contextItems,
            shippingFeeVnd: SHIPPING_FEE_VND,
            customerKey: $customerKey
        );
    }

    /**
     * @param array<string, mixed> $customerInput
     * @param array<string, mixed> $voucherSnapshot
     * @param array<int, array<string, mixed>> $orderItemRows
     */
    private function createOrderRecord(
        array $customerInput,
        string $checkoutLanguage,
        ?string $idempotencyKey,
        string $phoneCountry,
        float $subtotalVnd,
        int $totalDiscountVnd,
        array $voucherSnapshot,
        array $orderItemRows
    ): int {
        $orderCode = 'DKD' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));

        return $this->orderRepository->createOrder($voucherSnapshot + [
            'order_code' => $orderCode,
            'idempotency_key' => $idempotencyKey,
            'customer_id' => isset($customerInput['customer_id']) && (int) $customerInput['customer_id'] > 0 ? (int) $customerInput['customer_id'] : null,
            'customer_name' => trim((string) $customerInput['customer_name']),
            'customer_phone_country' => mb_substr($phoneCountry, 0, 10, 'UTF-8'),
            'customer_phone' => trim((string) $customerInput['customer_phone']),
            'customer_email' => trim((string) ($customerInput['customer_email'] ?? '')),
            'shipping_admin_address' => trim((string) ($customerInput['shipping_admin_address'] ?? '')),
            'shipping_address' => trim((string) $customerInput['shipping_address']),
            'note' => trim((string) ($customerInput['note'] ?? '')),
            'language_code' => $checkoutLanguage,
            'subtotal' => $subtotalVnd,
            'shipping_fee' => SHIPPING_FEE_VND,
            'total_amount' => max(0, $subtotalVnd + SHIPPING_FEE_VND - $totalDiscountVnd),
            'status' => OrderStatus::Pending,
        ], $orderItemRows);
    }

    /** @param PromotionResult[] $appliedResults */
    private function finalizeOrder(int $orderId, array $appliedResults, string $customerKey, ?string $clearCartToken): void
    {
        foreach ($appliedResults as $appliedResult) {
            $this->promotionRedemption->recordRedemption($orderId, $appliedResult, $customerKey);
        }
        $this->payments->createCod($orderId);
        $this->orderRepository->addStatusHistory($orderId, null, OrderStatus::Pending->value, 'Tạo đơn hàng mới.', 'customer');

        if ($clearCartToken !== null) {
            $this->cartRepository->clearCart($clearCartToken);
        }
    }

    /** @param array<string, mixed> $customerInput */
    private function validateCustomerInput(array $customerInput): void
    {
        InputValidator::required($customerInput, [
            'customer_name' => 'Họ và tên',
            'customer_phone' => 'Số điện thoại',
            'shipping_address' => 'Địa chỉ chi tiết',
        ]);
    }

    private function normalizeIdempotencyKey(mixed $raw): ?string
    {
        if (!is_string($raw)) {
            return null;
        }
        $key = trim($raw);
        return ($key !== '' && strlen($key) <= 64) ? $key : null;
    }
}
