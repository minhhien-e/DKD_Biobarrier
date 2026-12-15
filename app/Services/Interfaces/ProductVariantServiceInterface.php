<?php

interface ProductVariantServiceInterface
{
    /** @return ProductVariantGroup[] */
    public function getGroupsByProductGroup(int $productGroupId, bool $onlyActive = false): array;

    /** @return ProductVariant[] */
    public function getVariantsByProductGroup(int $productGroupId, ?string $language = null, bool $onlyActive = true): array;

    /** @param array<string, mixed> $input */
    public function createVariantGroup(int $productGroupId, array $input): int;

    /** @param array<string, mixed> $input */
    public function updateVariantGroup(int $variantGroupId, array $input): bool;

    public function deleteVariantGroup(int $variantGroupId): bool;

    /** @param array<string, mixed> $input */
    public function saveVariantTranslation(int $variantGroupId, string $languageCode, array $input): int;

    public function getTotalStock(int $productGroupId): int;
}
