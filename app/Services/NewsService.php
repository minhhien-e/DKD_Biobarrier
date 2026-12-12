<?php

class NewsService implements NewsServiceInterface
{
    private NewsRepositoryInterface $newsRepository;

    public function __construct(NewsRepositoryInterface $newsRepository)
    {
        $this->newsRepository = $newsRepository;
    }

    public function getLatestNews(int $limit = 3, string $language = RequestLanguage::DEFAULT): array
    {
        return $this->newsRepository->findAll($limit, $language);
    }

    public function getNewsBySlug(string $slug, string $language = RequestLanguage::DEFAULT): News
    {
        $news = $this->newsRepository->findBySlug($slug, $language);
        if ($news === null) {
            throw new NotFoundException(Translator::translate('breadcrumb.articles'), $slug);
        }
        return $news;
    }
}
