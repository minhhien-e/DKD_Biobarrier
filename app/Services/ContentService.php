<?php

class ContentService implements ContentServiceInterface
{
    private ContentRepositoryInterface $contentRepository;

    public function __construct(ContentRepositoryInterface $contentRepository)
    {
        $this->contentRepository = $contentRepository;
    }

    public function getSection(string $key): ?ContentSection
    {
        return $this->contentRepository->getByKey($key);
    }

}
