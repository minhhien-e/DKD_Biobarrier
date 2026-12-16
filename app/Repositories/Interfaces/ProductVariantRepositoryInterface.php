<?php

interface ProductVariantRepositoryInterface
{
    /** @return ProductVariantGroup[] */
    public function findGroupsByProductGroupId(int $productGroupId, bool $onlyActive = false): array;

    public function findGroupById(int $variantGroupId): ?ProductVariantGroup;

    /** @return ProductVariant[] */
    public function findByProductGroupId(int $productGroupId, ?string $language = null, bool $onlyActive = false): array;

    /** @return ProductVariant[] */
    public function findByVariantGroupId(int $variantGroupId): array;

    public function findByVariantGroupAndLanguage(int $variantGroupId, string $language): ?ProductVariant;

    public function findById(int $id): ?ProductVariant;

    /** @param array<string, mixed> $data */
    public function createGroup(array $data): int;

    /** @param array<string, mixed> $data */
    public function updateGroup(int $variantGroupId, array $data): bool;

    public function saveSelection(int $variantGroupId, ?array $attributeIds, string $image, string $language): void;

    public function deleteGroup(int $variantGroupId): bool;

    /** @param array<string, mixed> $data */
    public function upsertVariant(int $variantGroupId, string $languageCode, array $data): int;

    public function deleteVariant(int $id): bool;

    public function getTotalStockByProductGroupId(int $productGroupId): int;
}
