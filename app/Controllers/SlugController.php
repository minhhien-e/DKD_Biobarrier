<?php

class SlugController
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
        private ProductController $productController,
        private ProductDetailController $productDetailController,
        private NewsRepositoryInterface $newsRepository
    ) {
    }

    public function resolve(string $slug): void
    {
        if ($this->categoryRepository->findBySlug($slug) !== null) {
            $this->productController->byCategory($slug);
            return;
        }

        try {
            $this->productDetailController->index($slug);
        } catch (NotFoundException $exception) {
            $news = $this->newsRepository->findBySlug(rawurldecode($slug));
            if ($news === null) {
                throw $exception;
            }
            header('Location: ' . entity_url($news), true, 301);
        }
    }
}
