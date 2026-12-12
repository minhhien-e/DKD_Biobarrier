<?php

interface ReviewRepositoryInterface extends ReadableRepositoryInterface
{
    /** @return Review[] */
    public function findAll(?int $limit = null): array;

    public function findById(int $id): ?Review;

    /** @return Review[] */
    public function findByProductId(int $productId): array;

    /** @return Review[] */
    public function findByProductGroupId(int $groupId): array;
}
