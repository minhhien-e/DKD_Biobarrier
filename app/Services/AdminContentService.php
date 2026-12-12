<?php

final class AdminContentService
{
    public function __construct(
        private AdminContentRepositoryInterface $content,
        private ContentFormMapper $formMapper,
        private ImageUploader $uploads
    ) {
    }

    public function saveForm(string $key, array $input, array $files): bool
    {
        $schema = ContentSchema::get($key);
        if ($schema === null) {
            return false;
        }

        $existing = $this->content->findRawByKey($key) ?? [];
        $this->uploads->withRollback(function () use ($key, $schema, $existing, $input, $files): void {
            $payload = $this->formMapper->buildPayload($schema, $existing, $input, $files);
            if (!$this->content->upsert($key, $payload)) {
                throw new RuntimeException('Không thể lưu nội dung.');
            }
        });

        return true;
    }
}
