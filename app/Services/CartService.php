<?php

class CartService implements CartServiceInterface
{
    public function __construct(
        private CartRepositoryInterface $cartRepository,
        private ProductServiceInterface $productService
    ) {
    }

    /** @return CartItem[] */
    public function getItems(string $cartToken, string $language = RequestLanguage::DEFAULT): array
    {
        $token = trim($cartToken);
        if ($token === '') {
            return [];
        }

        return $this->cartRepository->findByCartToken($token, $language);
    }

    public function addProduct(string $cartToken, int $productGroupId, int $quantity = 1, string $language = RequestLanguage::DEFAULT, ?int $variantGroupId = null): CartItem
    {
        $token = trim($cartToken);
        if ($token === '') {
            throw new InvalidArgumentException('Cart token is required.');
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
            : $this->cartRepository->findDefaultVariantGroupId($productGroupId);

        $current = $this->cartRepository->findItem($token, $productGroupId, $resolvedVariantGroupId, $language)?->quantity ?? 0;
        $stock = $this->cartRepository->getStockQuantity($productGroupId, $resolvedVariantGroupId);
        $qty = min($quantity, max(0, $stock - $current));
        if ($qty <= 0) {
            throw new InvalidArgumentException('Sản phẩm đã đạt số lượng tồn kho.');
        }
        $this->cartRepository->upsertItem($token, $productGroupId, $resolvedVariantGroupId, $qty);

        return $this->cartRepository->findItem($token, $productGroupId, $resolvedVariantGroupId, $language)
            ?? new CartItem(
                cartToken: $token,
                productGroupId: $productGroupId,
                variantGroupId: $resolvedVariantGroupId,
                quantity: $qty,
                product: $product
            );
    }

    public function updateQuantity(string $cartToken, int $productGroupId, int $quantity, ?int $variantGroupId = null): void
    {
        $token = trim($cartToken);
        if ($token === '' || $productGroupId <= 0) {
            return;
        }

        $resolvedVariantGroupId = ($variantGroupId !== null && $variantGroupId > 0) ? $variantGroupId : null;

        if ($quantity <= 0) {
            $this->cartRepository->removeItem($token, $productGroupId, $resolvedVariantGroupId);
            return;
        }

        $stock = $this->cartRepository->getStockQuantity($productGroupId, $resolvedVariantGroupId);
        if ($stock <= 0) {
            $this->cartRepository->removeItem($token, $productGroupId, $resolvedVariantGroupId);
            return;
        }

        $safeQuantity = min($quantity, $stock);
        $this->cartRepository->updateQuantity($token, $productGroupId, $resolvedVariantGroupId, $safeQuantity);
    }

    public function switchVariant(string $cartToken, int $productGroupId, ?int $oldVariantGroupId, int $newVariantGroupId, string $language = RequestLanguage::DEFAULT): void
    {
        $token = trim($cartToken);
        if ($token === '' || $productGroupId <= 0 || $newVariantGroupId <= 0 || $oldVariantGroupId === $newVariantGroupId) {
            return;
        }

        $oldItem = $this->cartRepository->findItem($token, $productGroupId, $oldVariantGroupId, $language);
        if ($oldItem === null) {
            return;
        }

        $targetStock = $this->cartRepository->getStockQuantity($productGroupId, $newVariantGroupId);
        if ($targetStock <= 0) {
            return;
        }

        $existingTargetQty = $this->cartRepository->findItem($token, $productGroupId, $newVariantGroupId, $language)?->quantity ?? 0;
        $mergedQty = min($targetStock, $existingTargetQty + $oldItem->quantity);

        $this->cartRepository->removeItem($token, $productGroupId, $oldVariantGroupId);
        if ($existingTargetQty > 0) {
            $this->cartRepository->updateQuantity($token, $productGroupId, $newVariantGroupId, $mergedQty);
        } else {
            $this->cartRepository->upsertItem($token, $productGroupId, $newVariantGroupId, $mergedQty);
        }
    }

    public function removeProduct(string $cartToken, int $productGroupId, ?int $variantGroupId = null): void
    {
        $token = trim($cartToken);
        if ($token === '' || $productGroupId <= 0) {
            return;
        }

        $resolvedVariantGroupId = ($variantGroupId !== null && $variantGroupId > 0) ? $variantGroupId : null;
        $this->cartRepository->removeItem($token, $productGroupId, $resolvedVariantGroupId);
    }

    public function clear(string $cartToken): void
    {
        $token = trim($cartToken);
        if ($token === '') {
            return;
        }

        $this->cartRepository->clearCart($token);
    }

    /** @return array{items: CartItem[], totalQuantity: int, subtotal: float} */
    public function getSummary(string $cartToken, string $language = RequestLanguage::DEFAULT): array
    {
        $items = $this->getItems($cartToken, $language);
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
