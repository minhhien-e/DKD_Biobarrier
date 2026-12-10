<?php

interface ImageUploader
{
    public function upload(?array $file): ?string;

    public function uploadMultiple(?array $files): array;

    public function uploadOrKeep(?array $file, mixed $existing): string;

    public function withRollback(callable $operation): mixed;
}
