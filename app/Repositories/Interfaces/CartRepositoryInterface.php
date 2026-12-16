<?php

interface CartRepositoryInterface
{
    public function lockCart(string $token): void;

    public function getStockQuantity(int $productGroupId, ?int $variantGroupId = null): int;

    public function findDefaultVariantGroupId(int $productGroupId): ?int;

    /** @return CartItem[] */
    public function findByCartToken(string $cartToken, string $language = RequestLanguage::DEFAULT): array;

    public function findItem(string $cartToken, int $productGroupId, ?int $variantGroupId = null, string $language = RequestLanguage::DEFAULT): ?CartItem;

    public function upsertItem(string $cartToken, int $productGroupId, ?int $variantGroupId, int $quantity): void;

    public function updateQuantity(string $cartToken, int $productGroupId, ?int $variantGroupId, int $quantity): bool;

    public function removeItem(string $cartToken, int $productGroupId, ?int $variantGroupId = null): bool;

    public function clearCart(string $cartToken): bool;
}
