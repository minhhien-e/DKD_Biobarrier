<?php

interface CartServiceInterface
{
    /** @return CartItem[] */
    public function getItems(string $cartToken, string $language = RequestLanguage::DEFAULT): array;

    public function addProduct(string $cartToken, int $productGroupId, int $quantity = 1, string $language = RequestLanguage::DEFAULT, ?int $variantGroupId = null): CartItem;

    public function updateQuantity(string $cartToken, int $productGroupId, int $quantity, ?int $variantGroupId = null): void;

    public function switchVariant(string $cartToken, int $productGroupId, ?int $oldVariantGroupId, int $newVariantGroupId, string $language = RequestLanguage::DEFAULT): void;

    public function removeProduct(string $cartToken, int $productGroupId, ?int $variantGroupId = null): void;

    public function clear(string $cartToken): void;

    /** @return array{items: CartItem[], totalQuantity: int, subtotal: float} */
    public function getSummary(string $cartToken, string $language = RequestLanguage::DEFAULT): array;
}
