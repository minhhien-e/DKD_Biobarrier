<?php

class AdminNewsService
{
    private const SLUG_CONFLICT = 'validation.news_slug_conflict';

    public function __construct(
        private AdminNewsRepositoryInterface $newsRepository,
        private NewsCategoryService $categories,
        private ImageUploader $uploads,
        private AdminSeoEditor $seoEditor,
        private LanguageService $languages,
        private ContentTranslations $translations
    ) {
    }

    /** @return array{slug: string, error: ?string} */
    public function checkSlug(mixed $title, mixed $slug, ?int $id = null, ?string $language = null): array
    {
        $source = is_string($slug) && trim($slug) === '' ? $this->validatedTitle($title) : '';
        $candidate = SlugGenerator::candidate($slug, $source);

        $language ??= ($id === null ? null : $this->newsRepository->findById($id)?->languageCode) ?? RequestLanguage::DEFAULT;
        $existing = $this->newsRepository->findBySlug($candidate, $language);
        return [
            'slug' => $candidate,
            'error' => $existing !== null && $existing->id !== $id ? Translator::translate(self::SLUG_CONFLICT) : null,
        ];
    }

    public function validatedSlug(mixed $title, mixed $slug, ?int $id = null, ?string $language = null): string
    {
        return SlugGenerator::requireAvailable($this->checkSlug($this->validatedTitle($title), $slug, $id, $language));
    }

    public function save(array $data, ?int $id = null): int
    {
        try {
            if ($id === null) {
                return $this->newsRepository->create($data);
            }

            $this->newsRepository->update($id, $data);
            return $id;
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            $message = Translator::translate(self::SLUG_CONFLICT);
            throw new ValidationException($message, ['slug' => $message]);
        }
    }

    public function publicationDate(mixed $value): string
    {
        $date = is_string($value) ? News::normalizePublishedDate($value) : null;
        if ($date === null) {
            throw new ValidationException(Translator::translate('validation.date_invalid'), ['published_at' => Translator::translate('validation.choose_date')]);
        }

        return $date;
    }

    public function saveForm(array $input, array $files, ?int $id = null): void
    {
        InputValidator::required($input, ['title' => 'Tiêu đề', 'content' => 'Nội dung']);
        $news = $id === null ? null : $this->newsRepository->findById($id);
        if ($id !== null && $news === null) {
            throw new NotFoundException(Translator::translate('seo_admin.article'), $id);
        }
        $title = $this->validatedTitle($input['title'] ?? '');
        $language = $this->languages->forContent($input, $news?->languageCode);
        $groupId = $this->translations->groupForSave(SeoSchemaType::News, $input, $news, $language);
        $slug = $this->validatedSlug($title, $input['slug'] ?? '', $id, $language);
        $categoryId = array_key_exists('category_id', $input)
            ? $this->categories->validateCategoryId($input['category_id'], $groupId === null ? null : $language)
            : $news?->categoryId;
        $date = $input['published_at'] ?? '';
        $publication = $date !== '' || $id === null
            ? ['published_at' => $this->publicationDate($date === '' ? date('Y-m-d') : $date)]
            : [];

        $this->uploads->withRollback(function () use ($input, $files, $id, $news, $title, $slug, $categoryId, $publication, $language, $groupId): void {
            $data = $publication + [
                'category_id' => $categoryId,
                'title' => $title,
                'slug' => $slug,
                'language_code' => $language,
                'description' => trim((string) ($input['description'] ?? '')),
                'content' => trim((string) ($input['content'] ?? '')),
                'image' => $this->uploads->uploadOrKeep($files['image_file'] ?? null, $input['image'] ?? $news?->image ?? ''),
                'location' => trim((string) ($input['location'] ?? '')),
            ];
            if ($id === null) {
                if ($groupId !== null) {
                    $data['group_id'] = $groupId;
                }
                $this->seoEditor->createWithDefaults(SeoSchemaType::News, fn(): int => $this->save($data));
            } else {
                $this->save($data, $id);
            }
        });
    }

    private function validatedTitle(mixed $title): string
    {
        $value = is_string($title) ? trim($title) : '';
        if ($value === '' || mb_strlen($value, 'UTF-8') > 500) {
            throw new ValidationException(Translator::translate('validation.title_invalid'), ['title' => Translator::translate('validation.title_length')]);
        }

        return $value;
    }
}
