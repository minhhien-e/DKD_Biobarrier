<?php

class AdminCategorySlugService
{
    public const CONFLICT = 'Slug này đã được sử dụng. Vui lòng chọn slug khác.';

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private NewsCategoryRepository $newsCategories,
        private ProductRepositoryInterface $products
    ) {
    }

    /** @return array{slug: string, error: ?string} */
    public function checkSlug(mixed $name, mixed $slug, ?int $id = null, bool $newsCategory = false): array
    {
        $source = is_string($slug) && trim($slug) === '' ? $this->validateName($name) : '';
        $candidate = SlugGenerator::candidate($slug, $source);

        $existing = $newsCategory
            ? $this->newsCategories->findBySlug($candidate)
            : $this->categories->findBySlug($candidate);
        $conflict = $existing !== null && $existing->id !== $id;
        if (!$newsCategory && (SlugGenerator::isReservedPublicSlug($candidate) || $this->products->findBySlug($candidate) !== null)) {
            $conflict = true;
        }

        return ['slug' => $candidate, 'error' => $conflict ? self::CONFLICT : null];
    }

    public function validatedSlug(mixed $name, mixed $slug, ?int $id = null, bool $newsCategory = false): string
    {
        return SlugGenerator::requireAvailable($this->checkSlug($this->validateName($name), $slug, $id, $newsCategory));
    }

    private function validateName(mixed $name): string
    {
        $value = is_string($name) ? trim($name) : '';
        if ($value === '' || mb_strlen($value, 'UTF-8') > 255) {
            throw new ValidationException('Tên danh mục không hợp lệ.', ['name' => 'Nhập tên danh mục tối đa 255 ký tự.']);
        }

        return $value;
    }
}
