<?php

class SlugController
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
        private ProductController $productController,
        private ProductDetailController $productDetailController
    ) {
    }

    public static function url(object|string $target): string
    {
        $slug = is_string($target) ? $target : (string) $target->slug;
        return url($slug);
    }

    public function resolve(string $slug): void
    {
        if ($this->categoryRepository->findBySlug($slug) !== null) {
            $this->productController->byCategory($slug);
            return;
        }

        $this->productDetailController->index($slug);
    }
}
