<?php

class AdminCategoryService
{
    public function __construct(
        private AdminCategoryRepositoryInterface $products,
        private NewsCategoryRepository $news,
        private AdminCategorySlugService $slugs,
        private ImageUploader $uploads,
        private AdminSeoEditor $seoEditor
    ) {
    }

    public function saveForm(array $input, array $files, ?int $id = null, bool $newsCategory = false): void
    {
        $repository = $newsCategory ? $this->news : $this->products;
        $existing = $id === null ? null : $repository->findById($id);
        if ($id !== null && $existing === null) {
            throw new NotFoundException($newsCategory ? 'Danh mục tin tức' : 'Danh mục sản phẩm', $id);
        }

        $name = $input['name'] ?? '';
        $slug = $this->slugs->validatedSlug($name, $input['slug'] ?? '', $id, $newsCategory);
        $parent = $input['parent_id'] ?? $existing?->parentId ?? '';
        $parentId = $parent === '' ? null : filter_var($parent, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($parentId === false) {
            throw new ValidationException('Danh mục cha không hợp lệ.', ['parent_id' => 'Hãy chọn một danh mục hiện có.']);
        }

        try {
            $this->uploads->withRollback(function () use ($repository, $input, $files, $existing, $id, $newsCategory, $name, $slug, $parentId): void {
                $data = [
                    'name' => trim($name),
                    'slug' => $slug,
                    'parent_id' => $parentId,
                    'description' => trim((string) ($input['description'] ?? '')),
                    'image' => $this->uploads->uploadOrKeep($files['image_file'] ?? null, $input['image'] ?? $existing?->image ?? ''),
                ];
                if ($id !== null) {
                    $repository->update($id, $data);
                } elseif ($newsCategory) {
                    $repository->create($data);
                } else {
                    $this->seoEditor->createWithDefaults(SeoSchemaType::Category, fn(): int => $repository->create($data));
                }
            });
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            throw new ValidationException(AdminCategorySlugService::CONFLICT, ['slug' => AdminCategorySlugService::CONFLICT]);
        }
    }
}
