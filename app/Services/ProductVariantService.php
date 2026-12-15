<?php

class ProductVariantService implements ProductVariantServiceInterface
{
    public function __construct(
        private ProductVariantRepositoryInterface $variantRepository,
        private LanguageService $languages
    ) {
    }

    /** @return ProductVariantGroup[] */
    public function getGroupsByProductGroup(int $productGroupId, bool $onlyActive = false): array
    {
        if ($productGroupId <= 0) {
            return [];
        }

        return $this->variantRepository->findGroupsByProductGroupId($productGroupId, $onlyActive);
    }

    /** @return ProductVariant[] */
    public function getVariantsByProductGroup(int $productGroupId, ?string $language = null, bool $onlyActive = true): array
    {
        if ($productGroupId <= 0) {
            return [];
        }

        return $this->variantRepository->findByProductGroupId($productGroupId, $language, $onlyActive);
    }

    /** @param array<string, mixed> $input */
    public function createVariantGroup(int $productGroupId, array $input): int
    {
        if ($productGroupId <= 0) {
            throw new ValidationException('Product group không hợp lệ.', ['product_group_id' => 'Product group không hợp lệ.']);
        }

        $sku = trim((string) ($input['sku'] ?? ''));
        if (mb_strlen($sku, 'UTF-8') > 100) {
            throw new ValidationException(Translator::translate('validation.sku'), ['sku' => Translator::translate('validation.sku_length')]);
        }

        $stock = filter_var($input['stock_quantity'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($stock === false) {
            throw new ValidationException('Tồn kho phải là số nguyên không âm.', ['stock_quantity' => 'Tồn kho phải là số nguyên không âm.']);
        }

        $discount = filter_var($input['discount_percent'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
        if ($discount === false) {
            throw new ValidationException('Phần trăm giảm giá phải từ 0 đến 100.', ['discount_percent' => 'Phần trăm giảm giá phải từ 0 đến 100.']);
        }

        $rawPrice = isset($input['price']) && is_string($input['price'])
            ? CurrencyConverter::parseVndInput($input['price'])
            : ($input['price'] ?? 0);
        $price = InputValidator::positiveNumber(['price' => $rawPrice], 'price', Translator::translate('admin.price'));

        return $this->variantRepository->createGroup([
            'product_group_id' => $productGroupId,
            'sku' => $sku,
            'price' => $price,
            'stock_quantity' => $stock,
            'discount_percent' => $discount,
            'is_active' => array_key_exists('is_active', $input) ? !empty($input['is_active']) : true,
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ]);
    }

    /** @param array<string, mixed> $input */
    public function updateVariantGroup(int $variantGroupId, array $input): bool
    {
        if ($this->variantRepository->findGroupById($variantGroupId) === null) {
            throw new NotFoundException('ProductVariantGroup', $variantGroupId);
        }

        $data = [];
        if (array_key_exists('sku', $input)) {
            $sku = trim((string) $input['sku']);
            if (mb_strlen($sku, 'UTF-8') > 100) {
                throw new ValidationException(Translator::translate('validation.sku'), ['sku' => Translator::translate('validation.sku_length')]);
            }
            $data['sku'] = $sku;
        }
        if (array_key_exists('price', $input)) {
            $rawPrice = is_string($input['price']) ? CurrencyConverter::parseVndInput($input['price']) : $input['price'];
            $data['price'] = InputValidator::positiveNumber(['price' => $rawPrice], 'price', Translator::translate('admin.price'));
        }
        if (array_key_exists('stock_quantity', $input)) {
            $stock = filter_var($input['stock_quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($stock === false) {
                throw new ValidationException('Tồn kho phải là số nguyên không âm.', ['stock_quantity' => 'Tồn kho phải là số nguyên không âm.']);
            }
            $data['stock_quantity'] = $stock;
        }
        if (array_key_exists('discount_percent', $input)) {
            $discount = filter_var($input['discount_percent'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
            if ($discount === false) {
                throw new ValidationException('Phần trăm giảm giá phải từ 0 đến 100.', ['discount_percent' => 'Phần trăm giảm giá phải từ 0 đến 100.']);
            }
            $data['discount_percent'] = $discount;
        }
        if (array_key_exists('is_active', $input)) {
            $data['is_active'] = !empty($input['is_active']);
        }
        if (array_key_exists('sort_order', $input)) {
            $data['sort_order'] = (int) $input['sort_order'];
        }

        return $this->variantRepository->updateGroup($variantGroupId, $data);
    }

    public function deleteVariantGroup(int $variantGroupId): bool
    {
        return $this->variantRepository->deleteGroup($variantGroupId);
    }

    /** @param array<string, mixed> $input */
    public function saveVariantTranslation(int $variantGroupId, string $languageCode, array $input): int
    {
        if ($this->variantRepository->findGroupById($variantGroupId) === null) {
            throw new NotFoundException('ProductVariantGroup', $variantGroupId);
        }

        $language = $this->languages->find($languageCode)?->code;
        if ($language === null) {
            throw new ValidationException('Ngôn ngữ không hợp lệ.', ['language_code' => 'Ngôn ngữ không hợp lệ.']);
        }

        $attributes = [];
        if (is_array($input['attributes'] ?? null)) {
            foreach ($input['attributes'] as $k => $v) {
                $key = trim((string) $k);
                $val = trim((string) $v);
                if ($key !== '' && $val !== '') {
                    $attributes[$key] = $val;
                }
            }
        } elseif (isset($input['volume'])) {
            $volume = trim((string) $input['volume']);
            if ($volume !== '') {
                $attributes['Dung tích'] = $volume;
            }
        }

        if ($attributes === []) {
            throw new ValidationException('Thuộc tính biến thể không hợp lệ.', ['attributes' => 'Vui lòng nhập ít nhất 1 thuộc tính (VD: Dung tích).']);
        }

        $rawPrice = isset($input['price']) && is_string($input['price'])
            ? Currency::parseInput($input['price'], $language)
            : ($input['price'] ?? 0);
        $price = InputValidator::positiveNumber(['price' => $rawPrice], 'price', Translator::translate('admin.price'));

        return $this->variantRepository->upsertVariant($variantGroupId, $language, [
            'attributes' => $attributes,
            'price' => $price,
        ]);
    }

    public function getTotalStock(int $productGroupId): int
    {
        return $this->variantRepository->getTotalStockByProductGroupId($productGroupId);
    }
}
