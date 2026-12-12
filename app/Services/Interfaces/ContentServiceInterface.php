<?php

interface ContentServiceInterface
{
    public function getSection(string $key, string $language = RequestLanguage::DEFAULT): ?ContentSection;

    public function getLocalizedSection(string $key, string $language): ?ContentSection;
}
