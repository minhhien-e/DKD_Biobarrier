<?php

interface ImageUploader
{
    public function upload(?array $file): ?string;

    public function uploadMultiple(?array $files): array;
}
