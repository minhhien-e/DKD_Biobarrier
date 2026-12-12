<?php

interface LayoutServiceInterface
{
    /** @return array<string, mixed> */
    public function getLayoutData(string $language = RequestLanguage::DEFAULT, ?BaseEntity $entity = null): array;
}
