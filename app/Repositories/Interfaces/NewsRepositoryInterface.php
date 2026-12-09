<?php

interface NewsRepositoryInterface extends ReadableRepositoryInterface, SluggableRepositoryInterface
{
    /** @return News[] */
    public function findAll(?int $limit = null): array;

    public function findById(int $id): ?News;

    public function findBySlug(string $slug): ?News;
}
