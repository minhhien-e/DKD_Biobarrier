<?php

interface ContentRepositoryInterface
{
    public function getByKey(string $key): ?ContentSection;
}
