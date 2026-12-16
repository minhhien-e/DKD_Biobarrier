<?php

interface CartRepositoryInterface
{
    public function lockCart(string $token): void;
    public function findDefaultVariantGroupId(int $productGroupId): ?int;
    public function findByCartToken(string $cartToken, string $language = RequestLanguage::DEFAULT): array;
    public function clearCart(string $cartToken): bool;
}
