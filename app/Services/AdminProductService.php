<?php

class AdminProductService
{
    private const SLUG_CONFLICT = 'validation.slug_conflict';

    public function __construct(
        private AdminProductRepositoryInterface $productRepository,
        private CategoryRepositoryInterface $categoryRepository,
        private ImageUploader $uploads,
        private AdminSeoEditor $seoEditor,
        private LanguageService $languages,
        private ContentTranslations $translations,
        private ProductVariantServiceInterface $variantService
    ) {
    }

    /** @return array{slug: string, error: ?string} */
    public function checkSlug(mixed $name, mixed $slug, ?int $productId = null, ?string $language = null): array
    {
        $candidate = $this->resolveSlug($name, $slug);
        $language ??= ($productId === null ? null : $this->productRepository->findById($productId)?->languageCode) ?? RequestLanguage::DEFAULT;

        return [
            'slug' => $candidate,
            'error' => $this->slugConflict($candidate, $productId, $language),
        ];
    }

    public function validatedSlug(mixed $name, mixed $slug, ?int $productId = null, ?string $language = null): string
    {
        return SlugGenerator::requireAvailable($this->checkSlug($name, $slug, $productId, $language));
    }

    public function save(array $data, ?int $id = null): int
    {
        try {
            if ($id === null) {
                return $this->productRepository->create($data);
            }

            $this->productRepository->update($id, $data);
            return $id;
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            $message = Translator::translate(self::SLUG_CONFLICT);
            throw new ValidationException($message, ['slug' => $message]);
        }
    }

    public function saveForm(array $input, array $files, ?int $id = null): void
    {
        $product = $id === null ? null : $this->productRepository->findById($id);
        if ($id !== null && $product === null) {
            throw new NotFoundException(Translator::translate('admin.products'), $id);
        }
        $name = $input['name'] ?? '';
        $language = $this->languages->forContent($input, $product?->languageCode);
        $groupId = $this->translations->groupForSave(SeoSchemaType::Product, $input, $product, $language);
        $slug = $this->validatedSlug($name, $input['slug'] ?? '', $id, $language);
        $categoryIds = $this->resolveCategoryIds($input, $product, $language, $groupId !== null);
        $categoryId = $categoryIds[0] ?? null;

        $this->uploads->withRollback(function () use ($input, $files, $id, $product, $name, $slug, $categoryId, $categoryIds, $language, $groupId): void {
            $image = $this->uploads->uploadOrKeep($files['image_file'] ?? null, $input['image'] ?? $product?->image ?? '');
            $gallery = array_key_exists('gallery_text', $input)
                ? preg_split('/\R/', trim((string) $input['gallery_text']))
                : ($product?->gallery ?? []);
            $gallery = array_values(array_unique(array_merge(
                array_filter(array_map('trim', $gallery ?: [])),
                $this->uploads->uploadMultiple($files['gallery_files'] ?? null)
            )));
            if ($gallery === [] && $image !== '') {
                $gallery[] = $image;
            }

            $tags = $this->normalizeTags($input['tags'] ?? []);

            $data = [
                'category_id' => $categoryId,
                'name' => trim($name),
                'slug' => $slug,
                'language_code' => $language,
                'description' => trim((string) ($input['description'] ?? '')),
                'short_description' => trim((string) ($input['short_description'] ?? '')),
                'image' => $image,
                'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : ($product?->group->isActive === false ? 0 : 1),
                'tags' => json_encode($tags, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'gallery' => json_encode($gallery, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ];
            if ($id === null) {
                if ($groupId !== null) {
                    $data['group_id'] = $groupId;
                }
                $savedId = null;
                $this->seoEditor->createWithDefaults(SeoSchemaType::Product, function () use ($data, &$savedId): int {
                    $savedId = $this->save($data);
                    return $savedId;
                });
                if ($savedId !== null) {
                    $this->productRepository->syncCategories($savedId, $categoryIds);
                    $savedProduct = $this->productRepository->findById($savedId);
                    if ($savedProduct !== null && $savedProduct->groupId !== null && array_key_exists('variants', $input)) {
                        $this->syncVariants((int) $savedProduct->groupId, $language, $input['variants']);
                    }
                }
            } else {
                $this->save($data, $id);
                $this->productRepository->syncCategories($id, $categoryIds);
                if ($product?->groupId !== null && array_key_exists('variants', $input)) {
                    $this->syncVariants((int) $product->groupId, $language, $input['variants']);
                }
            }
        });
    }

    private function syncVariants(int $productGroupId, string $language, mixed $rawVariants): void
    {
        if (!is_array($rawVariants)) {
            return;
        }

        $existingGroups = $this->variantService->getGroupsByProductGroup($productGroupId);
        $existingIds = array_map(static fn(ProductVariantGroup $g): int => (int) $g->id, $existingGroups);
        $keptIds = [];

        foreach (array_values($rawVariants) as $sortIndex => $row) {
            if (!is_array($row)) {
                continue;
            }
            $variantGroupId = (int) ($row['group_id'] ?? 0);
            $sku = trim((string) ($row['sku'] ?? ''));
            $stock = max(0, (int) ($row['stock_quantity'] ?? 0));
            $discountPercent = min(100, max(0, (int) ($row['discount_percent'] ?? 0)));
            $price = $row['price'] ?? 0;

            $attributes = [];
            $seenKeys = [];
            $attrKeys = is_array($row['attr_keys'] ?? null) ? $row['attr_keys'] : [];
            $attrVals = is_array($row['attr_vals'] ?? null) ? $row['attr_vals'] : [];
            foreach ($attrKeys as $i => $rawKey) {
                $k = trim((string) $rawKey);
                $v = trim((string) ($attrVals[$i] ?? ''));
                if ($k !== '' && $v !== '') {
                    $normalizedKey = mb_strtolower($k, 'UTF-8');
                    if (isset($seenKeys[$normalizedKey])) {
                        throw new ValidationException(
                            "Thuộc tính \"{$k}\" bị trùng trong cùng 1 biến thể.",
                            ['variants' => "Thuộc tính \"{$k}\" bị trùng trong cùng 1 biến thể."]
                        );
                    }
                    $seenKeys[$normalizedKey] = true;
                    $attributes[$k] = $v;
                }
            }
            if ($attributes === [] && isset($row['volume']) && trim((string) $row['volume']) !== '') {
                $attributes['Dung tích'] = trim((string) $row['volume']);
            }

            if ($variantGroupId <= 0 && $attributes === [] && $sku === '') {
                continue;
            }

            if ($variantGroupId > 0 && in_array($variantGroupId, $existingIds, true)) {
                $this->variantService->updateVariantGroup($variantGroupId, [
                    'sku' => $sku,
                    'price' => $price,
                    'stock_quantity' => $stock,
                    'discount_percent' => $discountPercent,
                    'sort_order' => $sortIndex,
                ]);
                $keptIds[] = $variantGroupId;
            } else {
                $variantGroupId = $this->variantService->createVariantGroup($productGroupId, [
                    'sku' => $sku,
                    'price' => $price,
                    'stock_quantity' => $stock,
                    'discount_percent' => $discountPercent,
                    'sort_order' => $sortIndex,
                ]);
                $keptIds[] = $variantGroupId;
            }

            if ($attributes !== []) {
                $this->variantService->saveVariantTranslation($variantGroupId, $language, [
                    'attributes' => $attributes,
                    'price' => $price,
                ]);
            }
        }

        foreach (array_diff($existingIds, $keptIds) as $removedGroupId) {
            $this->variantService->deleteVariantGroup($removedGroupId);
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return int[]
     */
    private function resolveCategoryIds(array $input, ?Product $product, string $language, bool $isTranslation): array
    {
        if (array_key_exists('category_ids', $input)) {
            $rawList = is_array($input['category_ids']) ? $input['category_ids'] : [$input['category_ids']];
        } elseif (array_key_exists('category_id', $input)) {
            $rawList = $input['category_id'] === '' || $input['category_id'] === null ? [] : [$input['category_id']];
        } else {
            return $product?->categoryIds ?? [];
        }

        $categoryIds = [];
        foreach ($rawList as $raw) {
            if ($raw === '' || $raw === null) {
                continue;
            }
            $catId = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_int($catId)) {
                throw new ValidationException(Translator::translate('validation.category_invalid'), ['category_id' => Translator::translate('validation.choose_product_category')]);
            }
            $category = $this->categoryRepository->findById($catId);
            if ($category === null) {
                throw new ValidationException(Translator::translate('validation.category_invalid'), ['category_id' => Translator::translate('validation.choose_product_category')]);
            }
            if ($isTranslation && $category->languageCode !== $language) {
                $message = Translator::translate('translation.category_language');
                throw new ValidationException($message, ['category_id' => $message]);
            }
            $categoryIds[$catId] = $catId;
        }

        return array_values($categoryIds);
    }

    /**
     * Cập nhật hàng loạt theo đúng các field gửi lên (chỉ cho phép các cột hợp lệ).
     *
     * @param array<int, mixed> $items
     */
    public function batchUpdate(array $items): int
    {
        $normalized = [];
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $fields = [];
            if (array_key_exists('tags', $row) && is_array($row['tags'])) {
                $fields['tags'] = json_encode($this->normalizeTags($row['tags']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
            if (array_key_exists('price', $row)) {
                $fields['price'] = max(0.0, (float) $row['price']);
            }
            if (array_key_exists('category_id', $row)) {
                $fields['category_id'] = ((int) $row['category_id']) > 0 ? (int) $row['category_id'] : null;
            }

            if ($fields !== []) {
                $normalized[] = ['id' => $id, 'fields' => $fields];
            }
        }

        return $this->productRepository->batchUpdate($normalized);
    }

    public function setGroupActive(int $groupId, bool $isActive): bool
    {
        if ($groupId <= 0) {
            return false;
        }
        return $this->productRepository->updateGroupActive($groupId, $isActive);
    }

    /** @param array<int, mixed> $rawOrders */
    public function reorderGroups(array $rawOrders): int
    {
        $orders = [];
        foreach ($rawOrders as $row) {
            if (!is_array($row)) {
                continue;
            }
            $groupId = (int) ($row['group_id'] ?? 0);
            if ($groupId <= 0) {
                continue;
            }
            $orders[$groupId] = max(0, (int) ($row['sort_order'] ?? 0));
        }

        return $this->productRepository->reorderGroups($orders);
    }

    /**
     * @param mixed $raw
     * @return list<string>
     */
    private function normalizeTags(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $tags = [];
        foreach ($raw as $tag) {
            if (!is_string($tag)) {
                continue;
            }
            $clean = strtolower(trim($tag));
            if ($clean !== '' && !in_array($clean, $tags, true)) {
                $tags[] = $clean;
            }
        }

        return $tags;
    }

    private function resolveSlug(mixed $name, mixed $slug): string
    {
        if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name), 'UTF-8') > 255) {
            throw new ValidationException(Translator::translate('validation.product_name'), ['name' => Translator::translate('validation.product_name_length')]);
        }

        return SlugGenerator::candidate($slug, $name);
    }

    private function slugConflict(string $slug, ?int $productId, string $language): ?string
    {
        if ( $this->categoryRepository->findBySlug($slug, $language) !== null
        ) {
            return Translator::translate(self::SLUG_CONFLICT);
        }

        $product = $this->productRepository->findBySlug($slug, $language);

        return $product !== null && $product->id !== $productId ? Translator::translate(self::SLUG_CONFLICT) : null;
    }
}
