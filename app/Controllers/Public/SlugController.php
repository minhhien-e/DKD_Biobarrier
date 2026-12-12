<?php

class SlugController
{
    public function __construct(
        private CategoryServiceInterface $categoryService,
        private ProductController $productController,
        private ProductDetailController $productDetailController,
        private ProductServiceInterface $products,
        private NewsRepositoryInterface $newsRepository
    ) {
    }

    public function resolve(string $slug): void
    {
        $slug = rawurldecode($slug);
        $language = RequestLanguage::current();
        $category = $this->categoryService->findCategoryBySlug($slug, $language);
        if ($category !== null) {
            $this->productController->byCategory($category);
            return;
        }

        $product = $this->products->findProductBySlug($slug, $language);
        if ($product !== null) {
            $this->productDetailController->index($product);
            return;
        }

        $news = $this->newsRepository->findBySlug($slug, $language);
        if ($news === null) {
            throw new NotFoundException(Translator::translate('breadcrumb.products'), $slug);
        }

        header('Location: ' . entity_url($news), true, 301);
    }
}
