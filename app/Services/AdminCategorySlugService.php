<?php

class AdminCategorySlugService
{
    public const CONFLICT = 'validation.slug_conflict';

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private NewsCategoryRepository $newsCategories,
        private ProductRepositoryInterface $products
    ) {
    }

    /** @return array{slug: string, error: ?string} */
    public function checkSlug(mixed $name, mixed $slug, ?int $id = null, bool $newsCategory = false, ?string $language = null): array
    {
        $source = is_string($slug) && trim($slug) === '' ? $this->validateName($name) : '';
        $candidate = SlugGenerator::candidate($slug, $source);

        $repository = $newsCategory ? $this->newsCategories : $this->categories;
        $language ??= ($id === null ? null : $repository->findById($id)?->languageCode) ?? RequestLanguage::DEFAULT;
        $existing = $repository->findBySlug($candidate, $language);
        $conflict = $existing !== null && $existing->id !== $id;
        if (!$newsCategory && (SlugGenerator::isReservedPublicSlug($candidate) || $this->products->findBySlug($candidate, $language) !== null)) {
            $conflict = true;
        }

        return ['slug' => $candidate, 'error' => $conflict ? Translator::translate(self::CONFLICT) : null];
    }

    public function validatedSlug(mixed $name, mixed $slug, ?int $id = null, bool $newsCategory = false, ?string $language = null): string
    {
        return SlugGenerator::requireAvailable($this->checkSlug($this->validateName($name), $slug, $id, $newsCategory, $language));
    }

    private function validateName(mixed $name): string
    {
        $value = is_string($name) ? trim($name) : '';
        if ($value === '' || mb_strlen($value, 'UTF-8') > 255) {
            throw new ValidationException(Translator::translate('validation.category_name'), ['name' => Translator::translate('validation.category_name_length')]);
        }

        return $value;
    }
}
