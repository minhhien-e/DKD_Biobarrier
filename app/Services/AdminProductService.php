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
        private ContentTranslations $translations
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
        $price = $groupId === null
            ? InputValidator::positiveNumber($input + ['price' => $id === null ? 0 : null], 'price', Translator::translate('admin.price'))
            : 0;
        $category = $input['category_id'] ?? $product?->categoryId ?? '';
        $categoryId = $category === '' ? null : filter_var($category, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $category = is_int($categoryId) ? $this->categoryRepository->findById($categoryId) : null;
        if ($categoryId !== null && $category === null) {
            throw new ValidationException(Translator::translate('validation.category_invalid'), ['category_id' => Translator::translate('validation.choose_product_category')]);
        }
        if ($category !== null && $groupId !== null && $category->languageCode !== $language) {
            $message = Translator::translate('translation.category_language');
            throw new ValidationException($message, ['category_id' => $message]);
        }
        $sku = $groupId === null ? ($input['sku'] ?? $product?->group->sku ?? '') : '';
        if (!is_string($sku) || mb_strlen(trim($sku), 'UTF-8') > 100) {
            throw new ValidationException(Translator::translate('validation.sku'), ['sku' => Translator::translate('validation.sku_length')]);
        }

        $this->uploads->withRollback(function () use ($input, $files, $id, $product, $name, $slug, $price, $categoryId, $sku, $language, $groupId): void {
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
                'sku' => trim($sku),
                'description' => trim((string) ($input['description'] ?? '')),
                'short_description' => trim((string) ($input['short_description'] ?? '')),
                'image' => $image,
                'price' => $price,
                'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : ($product?->group->isActive === false ? 0 : 1),
                'tags' => json_encode($tags, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'gallery' => json_encode($gallery, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ];
            if ($id === null) {
                if ($groupId !== null) {
                    $data['group_id'] = $groupId;
                }
                $this->seoEditor->createWithDefaults(SeoSchemaType::Product, fn(): int => $this->save($data));
            } else {
                $this->save($data, $id);
            }
        });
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
