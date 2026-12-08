<?php

interface NewsServiceInterface
{
    /** @return News[] */
    public function getLatestNews(int $limit = 3): array;

    public function getNewsBySlug(string $slug): ?News;
}
