<?php

class CartService implements CartServiceInterface
{
    public function __construct(
        private CartItemRepository $items,
        private CartRepositoryInterface $guestCarts,
        private ProductServiceInterface $productService,
        private CustomerSession $session,
        private CartMergeService $merge,
        private CartContextResolver $context,
        private PDO $pdo
    ) {
    }

    /** Run the complete read/modify/write operation while holding the cart row lock. */
    public function withCurrentCart(callable $operation): array
    {
        $customer = $this->session->currentCustomer();
        $warnings = [];
        if ($customer !== null) {
            $warnings = $_SESSION['cart_warnings'][$customer->id] ?? [];
            $pending = $_SESSION['cart_merge_pending'][$customer->id] ?? null;
            if ($pending === hash('sha256', GuestCartCookie::readCartToken())) {
                $result = $this->merge->attempt($customer);
                $warnings = $result->warnings;
                if (!$result->retry) {
                    unset($_SESSION['cart_merge_pending'][$customer->id]);
                }
            }
        }
        $token = $customer === null ? GuestCartCookie::ensureCartToken() : '';
        $result = PdoTransaction::retryDeadlocks($this->pdo, function () use ($customer, $operation, $token): ?array {
            $id = $this->context->lockActiveCart($customer, $token);
            return $id === null ? null : $operation($id);
        });
        if ($result === null) {
            GuestCartCookie::forget();
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                return $this->withCurrentCart($operation);
            }
            throw new DomainException('Giỏ khách đã đóng. Vui lòng tải lại giỏ và thử lại.');
        }
        if ($customer !== null) {
            unset($_SESSION['cart_warnings'][$customer->id]);
        }
        $result['warnings'] = array_values(array_unique($warnings));
        return $result;
    }

    public function addProduct(int $cartId, int $productGroupId, int $quantity = 1, string $language = RequestLanguage::DEFAULT, ?int $variantGroupId = null): CartItem
    {
        if ($cartId <= 0) {
            throw new InvalidArgumentException('Cart ID is required.');
        }

        $product = $this->productService->findProductByGroup($productGroupId, $language);
        if ($product === null) {
            throw new NotFoundException(Translator::translate('admin.products'), $productGroupId);
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Số lượng phải lớn hơn 0.');
        }

        $resolvedVariantGroupId = ($variantGroupId !== null && $variantGroupId > 0)
            ? $variantGroupId
            : $this->items->findDefaultVariantGroupId($productGroupId);

        $current = $this->items->lineQuantity($cartId, $productGroupId, $resolvedVariantGroupId);
        $stock = $this->items->getStockQuantity($productGroupId, $resolvedVariantGroupId);
        $qty = min($quantity, max(0, $stock - $current));
        if ($qty <= 0) {
            throw new InvalidArgumentException('Sản phẩm đã đạt số lượng tồn kho.');
        }
        $this->items->upsertItem($cartId, $productGroupId, $resolvedVariantGroupId, $qty);

        return $this->items->findItem($cartId, $productGroupId, $resolvedVariantGroupId, $language)
            ?? new CartItem(
                cartId: $cartId,
                productGroupId: $productGroupId,
                variantGroupId: $resolvedVariantGroupId,
                quantity: $qty,
                product: $product
            );
    }

    public function updateQuantity(int $cartId, int $productGroupId, int $quantity, ?int $variantGroupId = null): void
    {
        if ($cartId <= 0 || $productGroupId <= 0) {
            return;
        }

        $resolvedVariantGroupId = ($variantGroupId !== null && $variantGroupId > 0) ? $variantGroupId : null;

        if ($quantity <= 0) {
            $this->items->removeItem($cartId, $productGroupId, $resolvedVariantGroupId);
            return;
        }

        $stock = $this->items->getStockQuantity($productGroupId, $resolvedVariantGroupId);
        if ($stock <= 0) {
            throw new InvalidArgumentException('Sản phẩm hiện không còn hàng.');
        }

        $safeQuantity = min($quantity, $stock);
        $this->items->updateQuantity($cartId, $productGroupId, $resolvedVariantGroupId, $safeQuantity);
    }

    public function switchVariant(int $cartId, int $productGroupId, ?int $oldVariantGroupId, int $newVariantGroupId, string $language = RequestLanguage::DEFAULT): void
    {
        if ($cartId <= 0 || $productGroupId <= 0 || $newVariantGroupId <= 0 || $oldVariantGroupId === $newVariantGroupId) {
            return;
        }

        $oldItem = $this->items->findItem($cartId, $productGroupId, $oldVariantGroupId, $language);
        if ($oldItem === null) {
            return;
        }

        $targetStock = $this->items->getStockQuantity($productGroupId, $newVariantGroupId);
        if ($targetStock <= 0) {
            return;
        }

        $existingTargetQty = $this->items->findItem($cartId, $productGroupId, $newVariantGroupId, $language)?->quantity ?? 0;
        $mergedQty = min($targetStock, $existingTargetQty + $oldItem->quantity);

        $this->items->removeItem($cartId, $productGroupId, $oldVariantGroupId);
        if ($existingTargetQty > 0) {
            $this->items->updateQuantity($cartId, $productGroupId, $newVariantGroupId, $mergedQty);
        } else {
            $this->items->upsertItem($cartId, $productGroupId, $newVariantGroupId, $mergedQty);
        }
    }

    public function removeProduct(int $cartId, int $productGroupId, ?int $variantGroupId = null): void
    {
        if ($cartId <= 0 || $productGroupId <= 0) {
            return;
        }

        $resolvedVariantGroupId = ($variantGroupId !== null && $variantGroupId > 0) ? $variantGroupId : null;
        $this->items->removeItem($cartId, $productGroupId, $resolvedVariantGroupId);
    }

    public function clear(int $cartId): void
    {
        if ($cartId <= 0) {
            return;
        }

        $this->items->clearCart($cartId);
    }

    /** @return array{items: CartItem[], totalQuantity: int, subtotal: float} */
    public function getSummaryByCartId(int $cartId, string $language = RequestLanguage::DEFAULT): array
    {
        return $this->summarize($this->items->findByCartId($cartId, $language));
    }

    public function getGuestSummaryByToken(string $token, string $language = RequestLanguage::DEFAULT): array
    {
        return $this->summarize($this->guestCarts->findByCartToken($token, $language));
    }

    /** @param CartItem[] $items */
    private function summarize(array $items): array
    {
        $totalQuantity = 0;
        $subtotal = 0.0;

        foreach ($items as $item) {
            $totalQuantity += $item->quantity;
            $subtotal += $item->getLineTotal();
        }

        return [
            'items' => $items,
            'totalQuantity' => $totalQuantity,
            'subtotal' => $subtotal,
        ];
    }
}
