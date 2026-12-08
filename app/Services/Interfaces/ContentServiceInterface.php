<?php

interface ContentServiceInterface
{
    public function getSection(string $key): ?ContentSection;
}
