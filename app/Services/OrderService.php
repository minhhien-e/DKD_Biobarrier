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
    public function createFromCart(string $cartToken, array $customerInput, string $checkoutLanguage = RequestLanguage::DEFAULT): Order
    {
        $token = trim($cartToken);
        if ($token === '') {
            throw new ValidationException('Giỏ hàng không hợp lệ.');
        }

        InputValidator::required($customerInput, [
            'customer_name' => 'Họ và tên',
            'customer_phone' => 'Số điện thoại',
            'shipping_address' => 'Địa chỉ giao hàng',
        ]);

        $cartItems = $this->cartRepository->findByCartToken($token, $checkoutLanguage);
        if ($cartItems === []) {
            throw new ValidationException('Giỏ hàng đang trống.');
        }

        $orderId = PdoTransaction::run($this->pdo, function () use ($token, $customerInput, $checkoutLanguage, $cartItems): int {
            $totalAmount = 0.0;
            $orderItemRows = [];

            foreach (array_values($cartItems) as $index => $cartItem) {
                $lineNumber = $index + 1;
                $quantity = max(1, $cartItem->quantity);

                if ($cartItem->variantGroupId !== null && $cartItem->variantGroupId > 0) {
                    $deducted = $this->orderRepository->deductVariantStock($cartItem->variantGroupId, $quantity);
                    if (!$deducted) {
                        $name = $cartItem->product?->name ?? ('#' . $cartItem->productGroupId);
                        throw new ValidationException("Sản phẩm \"{$name}\" không đủ tồn kho.");
                    }
                }

                $totalAmount += $cartItem->getLineTotal();

                // Lấy toàn bộ bản dịch của Product và Variant để lưu đủ mọi language_code vào order_items
                $productTranslations = $this->productRepository->findTranslations($cartItem->productGroupId);
                $variantsByLang = [];
                $variantGroup = null;
                if ($cartItem->variantGroupId !== null && $cartItem->variantGroupId > 0) {
                    $variantGroup = $this->variantRepository->findGroupById($cartItem->variantGroupId);
                    foreach ($this->variantRepository->findByVariantGroupId($cartItem->variantGroupId) as $v) {
                        $variantsByLang[$v->languageCode] = $v;
                    }
                }

                foreach ($productTranslations as $localizedProduct) {
                    $lang = $localizedProduct->languageCode;
                    $localizedVariant = $variantsByLang[$lang] ?? null;
                    $unitPrice = $localizedVariant !== null && $localizedVariant->price > 0
                        ? $localizedVariant->price
                        : $localizedProduct->price;
                    $discountPercent = $variantGroup?->discountPercent ?? 0;
                    $decimals = Currency::forLanguage($lang)['decimals'];
                    $finalUnitPrice = $discountPercent > 0
                        ? round($unitPrice * (100 - $discountPercent) / 100, $decimals)
                        : $unitPrice;

                    $orderItemRows[] = [
                        'line_number' => $lineNumber,
                        'product_group_id' => $cartItem->productGroupId,
                        'variant_group_id' => $cartItem->variantGroupId,
                        'language_code' => $lang,
                        'product_name' => $localizedProduct->name,
                        'product_sku' => $variantGroup?->sku ?? $localizedProduct->group->sku,
                        'product_image' => $localizedProduct->image,
                        'variant_attributes' => $localizedVariant?->attributes ?? [],
                        'unit_price' => $unitPrice,
                        'discount_percent' => $discountPercent,
                        'final_unit_price' => $finalUnitPrice,
                        'currency_code' => Currency::code($lang),
                        'quantity' => $quantity,
                        'line_total' => round($finalUnitPrice * $quantity, $decimals),
                    ];
                }
            }

            $defaultDialCode = match ($checkoutLanguage) {
                'en' => '+1',
                'ja' => '+81',
                default => '+84',
            };
            $phoneCountry = trim((string) ($customerInput['customer_phone_country'] ?? ''));
            if ($phoneCountry === '') {
                $phoneCountry = $defaultDialCode;
            }

            $orderCode = 'DKD' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
            $createdId = $this->orderRepository->createOrder([
                'order_code' => $orderCode,
                'customer_name' => trim((string) $customerInput['customer_name']),
                'customer_phone_country' => mb_substr($phoneCountry, 0, 10, 'UTF-8'),
                'customer_phone' => trim((string) $customerInput['customer_phone']),
                'customer_email' => trim((string) ($customerInput['customer_email'] ?? '')),
                'shipping_address' => trim((string) $customerInput['shipping_address']),
                'note' => trim((string) ($customerInput['note'] ?? '')),
                'status' => 'pending',
            ], $orderItemRows);

            $this->cartRepository->clearCart($token);

            return $createdId;
        });

        return $this->getOrder($orderId, $checkoutLanguage);
    }

    /** @param array<string, mixed> $customerInput */
    public function createDirectOrder(int $productGroupId, ?int $variantGroupId, int $quantity, array $customerInput, string $checkoutLanguage = RequestLanguage::DEFAULT): Order
    {
        if ($productGroupId <= 0) {
            throw new ValidationException('Sản phẩm không hợp lệ.');
        }

        InputValidator::required($customerInput, [
            'customer_name' => 'Họ và tên',
            'customer_phone' => 'Số điện thoại',
            'shipping_address' => 'Địa chỉ giao hàng',
        ]);

        $qty = max(1, $quantity);
        $resolvedVariantGroupId = ($variantGroupId !== null && $variantGroupId > 0)
            ? $variantGroupId
            : $this->cartRepository->findDefaultVariantGroupId($productGroupId);

        $orderId = PdoTransaction::run($this->pdo, function () use ($productGroupId, $resolvedVariantGroupId, $qty, $customerInput, $checkoutLanguage): int {
            if ($resolvedVariantGroupId !== null && $resolvedVariantGroupId > 0) {
                $deducted = $this->orderRepository->deductVariantStock($resolvedVariantGroupId, $qty);
                if (!$deducted) {
                    throw new ValidationException('Sản phẩm không đủ tồn kho.');
                }
            }

            $productTranslations = $this->productRepository->findTranslations($productGroupId);
            if ($productTranslations === []) {
                throw new ValidationException('Sản phẩm không tồn tại.');
            }

            $variantsByLang = [];
            $variantGroup = null;
            if ($resolvedVariantGroupId !== null && $resolvedVariantGroupId > 0) {
                $variantGroup = $this->variantRepository->findGroupById($resolvedVariantGroupId);
                foreach ($this->variantRepository->findByVariantGroupId($resolvedVariantGroupId) as $v) {
                    $variantsByLang[$v->languageCode] = $v;
                }
            }

            $orderItemRows = [];
            foreach ($productTranslations as $localizedProduct) {
                $lang = $localizedProduct->languageCode;
                $localizedVariant = $variantsByLang[$lang] ?? null;
                $unitPrice = $localizedVariant !== null && $localizedVariant->price > 0
                    ? $localizedVariant->price
                    : $localizedProduct->price;
                $discountPercent = $variantGroup?->discountPercent ?? 0;
                $decimals = Currency::forLanguage($lang)['decimals'];
                $finalUnitPrice = $discountPercent > 0
                    ? round($unitPrice * (100 - $discountPercent) / 100, $decimals)
                    : $unitPrice;

                $orderItemRows[] = [
                    'line_number' => 1,
                    'product_group_id' => $productGroupId,
                    'variant_group_id' => $resolvedVariantGroupId,
                    'language_code' => $lang,
                    'product_name' => $localizedProduct->name,
                    'product_sku' => $variantGroup?->sku ?? $localizedProduct->group->sku,
                    'product_image' => $localizedProduct->image,
                    'variant_attributes' => $localizedVariant?->attributes ?? [],
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discountPercent,
                    'final_unit_price' => $finalUnitPrice,
                    'currency_code' => Currency::code($lang),
                    'quantity' => $qty,
                    'line_total' => round($finalUnitPrice * $qty, $decimals),
                ];
            }

            $defaultDialCode = match ($checkoutLanguage) {
                'en' => '+1',
                'ja' => '+81',
                default => '+84',
            };
            $phoneCountry = trim((string) ($customerInput['customer_phone_country'] ?? '')) ?: $defaultDialCode;

            $orderCode = 'DKD' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
            return $this->orderRepository->createOrder([
                'order_code' => $orderCode,
                'customer_name' => trim((string) $customerInput['customer_name']),
                'customer_phone_country' => mb_substr($phoneCountry, 0, 10, 'UTF-8'),
                'customer_phone' => trim((string) $customerInput['customer_phone']),
                'customer_email' => trim((string) ($customerInput['customer_email'] ?? '')),
                'shipping_address' => trim((string) $customerInput['shipping_address']),
                'note' => trim((string) ($customerInput['note'] ?? '')),
                'status' => 'pending',
            ], $orderItemRows);
        });

        return $this->getOrder($orderId, $checkoutLanguage);
    }

    public function getOrder(int $id, string $language = RequestLanguage::DEFAULT): Order
    {
        $order = $this->orderRepository->findById($id, $language);
        if ($order === null) {
            throw new NotFoundException('Order', $id);
        }

        return $order;
    }

    public function getOrderByCode(string $orderCode, string $language = RequestLanguage::DEFAULT): Order
    {
        $order = $this->orderRepository->findByCode($orderCode, $language);
        if ($order === null) {
            throw new NotFoundException('Order', $orderCode);
        }

        return $order;
    }

    /** @return Order[] */
    public function searchOrders(
        string $term = '',
        string $language = RequestLanguage::DEFAULT,
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        return $this->orderRepository->search($term, $language, $status, $dateFrom, $dateTo);
    }

    public function updateStatus(int $id, string $status): bool
    {
        return $this->orderRepository->updateStatus($id, $status);
    }
}
