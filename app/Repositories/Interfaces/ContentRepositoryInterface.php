<?php

interface ContentRepositoryInterface
{
    public function getByKey(string $key, string $language = RequestLanguage::DEFAULT): ?ContentSection;
}
