<?php

interface ProductRepositoryInterface extends ReadableRepositoryInterface, SluggableRepositoryInterface
{
    /** @return Product[] */
    public function findByCategoryId(int $categoryId): array;
}
