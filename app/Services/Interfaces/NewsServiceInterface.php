<?php

interface NewsServiceInterface
{
    /** @return News[] */
    public function getLatestNews(int $limit = 3, string $language = RequestLanguage::DEFAULT): array;

    public function getNewsBySlug(string $slug, string $language = RequestLanguage::DEFAULT): News;
}
