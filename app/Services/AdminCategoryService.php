<?php

class AdminCategoryService
{
    public function __construct(
        private AdminCategoryRepositoryInterface $products,
        private NewsCategoryRepository $news,
        private AdminCategorySlugService $slugs,
        private ImageUploader $uploads,
        private AdminSeoEditor $seoEditor,
        private LanguageService $languages,
        private CategoryServiceInterface $categoryService,
        private NewsCategoryService $newsCategoryService
    ) {
    }

    public function formData(Category|NewsCategory|null $category, bool $newsCategory = false): array
    {
        $type = $newsCategory ? SeoSchemaType::NewsCategory : SeoSchemaType::Category;

        return [
            'category' => $category,
            'categoryTree' => $newsCategory
                ? $this->newsCategoryService->getCategoryTree()
                : $this->categoryService->getCategoryTree(),
            ...($category === null ? [] : $this->seoEditor->viewData($type, (string) $category->id, $category)),
        ];
    }

    public function saveForm(array $input, array $files, ?int $id = null, bool $newsCategory = false): void
    {
        $repository = $newsCategory ? $this->news : $this->products;
        $existing = $id === null ? null : $repository->findById($id);
        if ($id !== null && $existing === null) {
            throw new NotFoundException($newsCategory ? Translator::translate('admin.news_categories') : Translator::translate('admin.categories'), $id);
        }

        $name = $input['name'] ?? '';
        $language = $this->languages->forContent($input, $existing?->languageCode);
        $slug = $this->slugs->validatedSlug($name, $input['slug'] ?? '', $id, $newsCategory, $language);
        $parent = $input['parent_id'] ?? $existing?->parentId ?? '';
        $parentId = $parent === '' ? null : filter_var($parent, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($parentId === false) {
            throw new ValidationException(Translator::translate('validation.parent_invalid'), ['parent_id' => Translator::translate('validation.choose_category')]);
        }

        try {
            $this->uploads->withRollback(function () use ($repository, $input, $files, $existing, $id, $newsCategory, $name, $slug, $parentId, $language): void {
                $data = [
                    'name' => trim($name),
                    'slug' => $slug,
                    'language_code' => $language,
                    'parent_id' => $parentId,
                    'description' => trim((string) ($input['description'] ?? '')),
                    'image' => $this->uploads->uploadOrKeep($files['image_file'] ?? null, $input['image'] ?? $existing?->image ?? ''),
                ];
                if ($id !== null) {
                    $repository->update($id, $data);
                } else {
                    $type = $newsCategory ? SeoSchemaType::NewsCategory : SeoSchemaType::Category;
                    $this->seoEditor->createWithDefaults($type, fn(): int => $repository->create($data));
                }
            });
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            $message = Translator::translate(AdminCategorySlugService::CONFLICT);
            throw new ValidationException($message, ['slug' => $message]);
        }
    }
}
