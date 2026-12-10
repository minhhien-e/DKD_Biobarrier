<?php

class AdminNewsService
{
    private const SLUG_CONFLICT = 'Slug này đã được bài viết khác sử dụng.';

    public function __construct(
        private AdminNewsRepositoryInterface $newsRepository,
        private NewsCategoryService $categories,
        private ImageUploader $uploads,
        private AdminSeoEditor $seoEditor
    ) {
    }

    /** @return array{slug: string, error: ?string} */
    public function checkSlug(mixed $title, mixed $slug, ?int $id = null): array
    {
        $source = is_string($slug) && trim($slug) === '' ? $this->validatedTitle($title) : '';
        $candidate = SlugGenerator::candidate($slug, $source);

        $existing = $this->newsRepository->findBySlug($candidate);
        return [
            'slug' => $candidate,
            'error' => $existing !== null && $existing->id !== $id ? self::SLUG_CONFLICT : null,
        ];
    }

    public function validatedSlug(mixed $title, mixed $slug, ?int $id = null): string
    {
        return SlugGenerator::requireAvailable($this->checkSlug($this->validatedTitle($title), $slug, $id));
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
            throw new ValidationException(self::SLUG_CONFLICT, ['slug' => self::SLUG_CONFLICT]);
        }
    }

    public function publicationDate(mixed $value): string
    {
        $date = is_string($value) ? News::normalizePublishedDate($value) : null;
        if ($date === null) {
            throw new ValidationException('Ngày đăng không hợp lệ.', ['published_at' => 'Hãy chọn một ngày hợp lệ.']);
        }

        return $date;
    }

    public function saveForm(array $input, array $files, ?int $id = null): void
    {
        InputValidator::required($input, ['title' => 'Tiêu đề', 'content' => 'Nội dung']);
        $news = $id === null ? null : $this->newsRepository->findById($id);
        if ($id !== null && $news === null) {
            throw new NotFoundException('Bài viết', $id);
        }
        $title = $this->validatedTitle($input['title'] ?? '');
        $slug = $this->validatedSlug($title, $input['slug'] ?? '', $id);
        $categoryId = array_key_exists('category_id', $input)
            ? $this->categories->validateCategoryId($input['category_id'])
            : $news?->categoryId;
        $date = $input['published_at'] ?? '';
        $publication = $date !== '' || $id === null
            ? ['published_at' => $this->publicationDate($date === '' ? date('Y-m-d') : $date)]
            : [];

        $this->uploads->withRollback(function () use ($input, $files, $id, $news, $title, $slug, $categoryId, $publication): void {
            $data = $publication + [
                'category_id' => $categoryId,
                'title' => $title,
                'slug' => $slug,
                'description' => trim((string) ($input['description'] ?? '')),
                'content' => trim((string) ($input['content'] ?? '')),
                'image' => $this->uploads->uploadOrKeep($files['image_file'] ?? null, $input['image'] ?? $news?->image ?? ''),
                'location' => trim((string) ($input['location'] ?? '')),
            ];
            if ($id === null) {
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
            throw new ValidationException('Tiêu đề không hợp lệ.', ['title' => 'Nhập tiêu đề tối đa 500 ký tự.']);
        }

        return $value;
    }
}
