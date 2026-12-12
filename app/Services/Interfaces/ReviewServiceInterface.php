<?php

interface ReviewServiceInterface
{
    /** @return Review[] */
    public function getReviews(int $limit = 4): array;

    public function getReviewById(int $id): Review;

    /** @return Review[] */
    public function getProductReviews(int $productId): array;

    public function loadProductReviews(Product $product): void;
}
