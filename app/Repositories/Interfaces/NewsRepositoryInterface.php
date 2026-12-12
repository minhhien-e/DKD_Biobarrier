<?php

interface NewsRepositoryInterface extends ReadableRepositoryInterface, SluggableRepositoryInterface
{
    /** @return News[] */
    public function findAll(?int $limit = null, ?string $language = null): array;

    public function findById(int $id): ?News;

    public function findBySlug(string $slug, ?string $language = null): ?News;

    /** @return list<News> */
    public function findTranslations(int $groupId): array;
}
