<?php

class OrderService implements OrderServiceInterface
{
    public function __construct(
        private PDO $pdo,
        private OrderRepositoryInterface $orderRepository,
        private CartRepositoryInterface $cartRepository,
        private ProductRepositoryInterface $productRepository,
        private ProductVariantRepositoryInterface $variantRepository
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

        $cartItems = $this->cartRepository->findByCartToken($token, $checkoutLanguage);
        if ($cartItems === []) {
            throw new ValidationException('Giỏ hàng đang trống.');
        }

        $lines = array_map(static fn(CartItem $ci): array => [
            'product_group_id' => $ci->productGroupId,
            'variant_group_id' => $ci->variantGroupId,
            'quantity' => max(1, $ci->quantity),
        ], $cartItems);

        return $this->persistOrder($lines, $customerInput, $checkoutLanguage, $key, clearCartToken: $token);
    }

    /** @param array<string, mixed> $customerInput */
    public function createDirectOrder(
        int $productGroupId,
        ?int $variantGroupId,
        int $quantity,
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
        ]], $customerInput, $checkoutLanguage, $key, clearCartToken: null);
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

    public function updateShippingAddress(int $id, string $adminAddress, string $detailAddress, string $changedBy = 'customer'): Order
    {
        $admin = trim($adminAddress);
        $detail = trim($detailAddress);
        if ($admin === '' || $detail === '') {
            throw new ValidationException('Vui lòng nhập đầy đủ Tỉnh/Thành phố, Phường/Xã và Địa chỉ chi tiết.');
        }

        PdoTransaction::run($this->pdo, function () use ($id, $admin, $detail, $changedBy): void {
            $order = $this->orderRepository->findById($id);
            if ($order === null) {
                throw new NotFoundException('Order', $id);
            }

            if (!$order->canEditAddress()) {
                throw new ValidationException('Không thể đổi địa chỉ khi đơn hàng đang giao, đã hoàn thành hoặc đã hủy.');
            }

            $this->orderRepository->updateShippingAddress($id, $admin, $detail);
            $this->orderRepository->addStatusHistory(
                $id,
                $order->status->value,
                $order->status->value,
                "Cập nhật địa chỉ: {$detail}, {$admin}",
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
        ?string $clearCartToken
    ): Order {
        $orderId = PdoTransaction::run($this->pdo, function () use ($lines, $customerInput, $checkoutLanguage, $idempotencyKey, $clearCartToken): int {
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

                $defaultProduct = null;
                foreach ($productTranslations as $p) {
                    if ($p->languageCode === RequestLanguage::DEFAULT) {
                        $defaultProduct = $p;
                        break;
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

            $orderCode = 'DKD' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
            $createdId = $this->orderRepository->createOrder([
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
                'total_amount' => $totalAmountVnd,
                'status' => OrderStatus::Pending,
            ], $orderItemRows);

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
