<?php

class NewsService implements NewsServiceInterface
{
    private NewsRepositoryInterface $newsRepository;

    public function __construct(NewsRepositoryInterface $newsRepository)
    {
        $this->newsRepository = $newsRepository;
    }

    public function getLatestNews(int $limit = 3): array
    {
        return $this->newsRepository->findAll($limit);
    }

    public function getNewsBySlug(string $slug): ?News
    {
        return $this->newsRepository->findBySlug($slug);
    }
}
