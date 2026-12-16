<?php

interface CartServiceInterface
{
    public function withCurrentCart(callable $operation): array;

    public function addProduct(int $cartId, int $productGroupId, int $quantity = 1, string $language = RequestLanguage::DEFAULT, ?int $variantGroupId = null): CartItem;

    public function updateQuantity(int $cartId, int $productGroupId, int $quantity, ?int $variantGroupId = null): void;

    public function switchVariant(int $cartId, int $productGroupId, ?int $oldVariantGroupId, int $newVariantGroupId, string $language = RequestLanguage::DEFAULT): void;

    public function removeProduct(int $cartId, int $productGroupId, ?int $variantGroupId = null): void;

    public function clear(int $cartId): void;

    /** @return array{items: CartItem[], totalQuantity: int, subtotal: float} */
    public function getSummaryByCartId(int $cartId, string $language = RequestLanguage::DEFAULT): array;

    public function getGuestSummaryByToken(string $token, string $language = RequestLanguage::DEFAULT): array;
}
