<?php

class ContentService implements ContentServiceInterface
{
    private ContentRepositoryInterface $contentRepository;

    public function __construct(ContentRepositoryInterface $contentRepository)
    {
        $this->contentRepository = $contentRepository;
    }

    public function getSection(string $key, string $language = RequestLanguage::DEFAULT): ?ContentSection
    {
        return $this->contentRepository->getByKey($key, $language);
    }

    public function getLocalizedSection(string $key, string $language): ?ContentSection
    {
        return $this->getSection($key, $language)
            ?? ($language === RequestLanguage::DEFAULT ? null : $this->getSection($key));
    }
}
