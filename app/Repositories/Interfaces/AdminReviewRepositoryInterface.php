<?php

interface AdminReviewRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?Review;

    /** @return Review[] */
    public function search(string $term, ?int $productId = null): array;
}
