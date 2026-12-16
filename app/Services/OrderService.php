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
        int $perPage = 15
    ): array {
        return $this->orderRepository->searchPaginated($term, $status, $dateFrom, $dateTo, $page, $perPage);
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
            }
            $this->orderRepository->addStatusHistory($id, $order->status->value, $target->value, $historyNote, $changedBy);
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
                'pending' => ['failed','expired'],
                'failed' => ['pending','expired'],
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
        $orderId = PdoTransaction::run($this->pdo, function () use ($lines, $customerInput, $checkoutLanguage, $idempotencyKey, $clearCartToken, $walletToken): int {
            if ($clearCartToken !== null) {
                $this->cartRepository->lockCart($clearCartToken);
                if ($idempotencyKey !== null && ($existing = $this->orderRepository->findByIdempotencyKey($idempotencyKey))) {
                    return $existing->id;
                }
                $cartItems = $this->cartRepository->findByCartToken($clearCartToken, $checkoutLanguage);
                if ($cartItems === []) {
                    throw new ValidationException('Giỏ hàng đang trống.');
                }

                $lines = array_map(static fn(CartItem $ci): array => [
                    'product_group_id' => $ci->productGroupId,
                    'variant_group_id' => $ci->variantGroupId,
                    'quantity' => max(1, $ci->quantity),
                ], $cartItems);
            }
            $totalAmountVnd = 0.0;
            $orderItemRows = [];

            foreach (array_values($lines) as $idx => $line) {
                $lineNumber = $idx + 1;
                $pgId = (int) $line['product_group_id'];
                $vgId = $line['variant_group_id'] !== null ? (int) $line['variant_group_id'] : null;
                $quantity = max(1, (int) $line['quantity']);

                $productTranslations = $this->productRepository->findTranslations($pgId);
                if ($productTranslations === []) {
                    throw new ValidationException('Sản phẩm không tồn tại hoặc đã bị xóa.');
                }

                $checkoutProduct = null;
                $defaultProduct = null;
                foreach ($productTranslations as $p) {
                    if ($p->languageCode === $checkoutLanguage) {
                        $checkoutProduct = $p;
                    }
                    if ($p->languageCode === RequestLanguage::DEFAULT) {
                        $defaultProduct = $p;
                    }
                }
                $defaultProduct ??= $productTranslations[0];

                if (!$defaultProduct->group->isActive) {
                    throw new ValidationException("Sản phẩm \"{$defaultProduct->name}\" hiện đang tạm ngưng bán.");
                }

                $variantGroup = null;
                $variantsByLang = [];
                if ($vgId !== null && $vgId > 0) {
                    $variantGroup = $this->variantRepository->findGroupById($vgId);
                    if ($variantGroup === null || !$variantGroup->isActive || $variantGroup->productGroupId !== $pgId) {
                        throw new ValidationException("Biến thể của sản phẩm \"{$defaultProduct->name}\" không hợp lệ.");
                    }

                    if (!$this->orderRepository->deductVariantStock($vgId, $quantity)) {
                        throw new ValidationException("Sản phẩm \"{$defaultProduct->name}\" không đủ tồn kho.");
                    }

                    foreach ($this->variantRepository->findByVariantGroupId($vgId) as $v) {
                        $variantsByLang[$v->languageCode] = $v;
                    }
                }

                // Giá gốc luôn tính bằng VND từ DB tại thời điểm checkout
                $unitPriceVnd = round($variantGroup !== null ? $variantGroup->price : $defaultProduct->price);
                $discountPercent = min(100, max(0, $variantGroup?->discountPercent ?? 0));
                $finalUnitPriceVnd = $discountPercent > 0
                    ? round($unitPriceVnd * (100 - $discountPercent) / 100)
                    : $unitPriceVnd;
                $lineTotalVnd = round($finalUnitPriceVnd * $quantity);
                $totalAmountVnd += $lineTotalVnd;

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
                $orderItemRows[] = [
                    'line_number' => $lineNumber,
                    'product_id' => (int)($checkoutProduct ?? $defaultProduct)->id,
                    'product_group_id' => $pgId,
                    'variant_group_id' => $vgId,
                    'product_name' => $defaultProduct->name,
                    'product_sku' => $variantGroup?->sku ?? $defaultProduct->group->sku,
                    'product_image' => $defaultProduct->image,
                    'variant_attributes' => $defaultVariant?->attributes ?? [],
                    'translations' => $translations,
                    'unit_price' => $unitPriceVnd,
                    'discount_percent' => $discountPercent,
                    'final_unit_price' => $finalUnitPriceVnd,
                    'quantity' => $quantity,
                    'line_total' => $lineTotalVnd,
                ];
            }

            $defaultDialCode = match ($checkoutLanguage) {
                'en' => '+1',
                'ja' => '+81',
                default => '+84',
            };
            $phoneCountry = trim((string) ($customerInput['customer_phone_country'] ?? '')) ?: $defaultDialCode;

            $snapshot = [];
            $codes = [];
            foreach (['voucher_code','shipping_voucher_code'] as $field) {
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
            $appliedResults = [];
            $customerKey = '';
            $totalDiscountVnd = 0;
            $shippingDiscountVnd = 0;
            if ($codes) {
                $cleanPhone = preg_replace('/[\s().-]/', '', trim((string) $customerInput['customer_phone']));
                $customerKey = str_starts_with($cleanPhone, '+') ? $cleanPhone : ($phoneCountry . ltrim($cleanPhone, '0'));

                $pgIds = array_map(static fn(array $r): int => (int) $r['product_group_id'], $orderItemRows);
                $catMap = $this->promotionRepository->getCategoryGroupMap($pgIds);
                $contextItems = [];
                foreach ($orderItemRows as $idx => $row) {
                    $contextItems[] = new OrderContextItem(
                        productGroupId: (int) $row['product_group_id'],
                        variantGroupId: (int) $row['variant_group_id'],
                        sku: (string) ($row['product_sku'] ?? ''),
                        name: (string) ($row['product_name'] ?? ''),
                        unitPriceVnd: (int) round((float) ($row['final_unit_price'] ?? $row['unit_price'] ?? 0)),
                        quantity: (int) $row['quantity'],
                        categoryGroupIds: $catMap[(int) $row['product_group_id']] ?? [],
                        index: (int) $idx
                    );
                }
                $orderContext = new OrderContext(
                    items: $contextItems,
                    shippingFeeVnd: SHIPPING_FEE_VND,
                    customerKey: $customerKey
                );

                asort($codes, SORT_STRING);
                foreach ($codes as $field => $code) {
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
            }
            $orderCode = 'DKD' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
            $createdId = $this->orderRepository->createOrder($snapshot + [
                'order_code' => $orderCode,
                'idempotency_key' => $idempotencyKey,
                'customer_name' => trim((string) $customerInput['customer_name']),
                'customer_phone_country' => mb_substr($phoneCountry, 0, 10, 'UTF-8'),
                'customer_phone' => trim((string) $customerInput['customer_phone']),
                'customer_email' => trim((string) ($customerInput['customer_email'] ?? '')),
                'shipping_admin_address' => trim((string) ($customerInput['shipping_admin_address'] ?? '')),
                'shipping_address' => trim((string) $customerInput['shipping_address']),
                'note' => trim((string) ($customerInput['note'] ?? '')),
                'language_code' => $checkoutLanguage,
                'subtotal' => $totalAmountVnd,
                'shipping_fee' => SHIPPING_FEE_VND,
                'total_amount' => max(0, $totalAmountVnd + SHIPPING_FEE_VND - $totalDiscountVnd),
                'status' => OrderStatus::Pending,
            ], $orderItemRows);

            foreach ($appliedResults as $appliedResult) {
                $this->promotionRedemption->recordRedemption($createdId, $appliedResult, $customerKey);
            }
            $this->payments->createCod($createdId);
            $this->orderRepository->addStatusHistory($createdId, null, OrderStatus::Pending->value, 'Tạo đơn hàng mới.', 'customer');

            if ($clearCartToken !== null) {
                $this->cartRepository->clearCart($clearCartToken);
            }

            return $createdId;
        });

        return $this->getOrder($orderId);
    }

    /** @param array<string, mixed> $customerInput */
    private function validateCustomerInput(array $customerInput): void
    {
        InputValidator::required($customerInput, [
            'customer_name' => 'Họ và tên',
            'customer_phone' => 'Số điện thoại',
            'shipping_admin_address' => 'Tỉnh/Thành phố, Phường/Xã',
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
