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

        $language = is_string($input['language_code'] ?? null) ? $input['language_code'] : RequestLanguage::DEFAULT;
        $existing = $this->content->findRawByKey($key, $language) ?? [];
        $this->uploads->withRollback(function () use ($key, $schema, $existing, $input, $files, $language): void {
            $payload = $this->formMapper->buildPayload($schema, $existing, $input, $files);
            $payload['page_key'] = (string) ($schema['pageKey'] ?? '');
            if (!$this->content->upsert($key, $payload, $language)) {
                throw new RuntimeException('Không thể lưu nội dung.');
            }
        });

        return true;
    }
}
