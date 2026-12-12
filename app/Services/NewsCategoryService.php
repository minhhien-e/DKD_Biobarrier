<?php

class NewsCategoryService
{
    public function __construct(private NewsCategoryRepository $repository)
    {
    }

    /** @return NewsCategory[] */
    public function getCategoryTree(): array
    {
        return NewsCategory::buildTree($this->repository->findAll());
    }

    /** @return array<int, NewsCategory> */
    public function getRootCategoryTree(): array
    {
        return NewsCategory::indexRoots($this->getCategoryTree());
    }

    /** @return list<NewsCategory> */
    public function getCategoryPath(?int $categoryId, string $language): array
    {
        if ($categoryId === null) {
            return [];
        }

        return NewsCategory::pathTo($this->repository->findAll(language: $language), $categoryId);
    }

    public function validateCategoryId(mixed $value, ?string $language = null): ?int
    {
        if ($value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $category = $id === false ? null : $this->repository->findById($id);
        if ($category === null) {
            throw new ValidationException(Translator::translate('validation.news_category_invalid'), [
                'category_id' => Translator::translate('validation.choose_news_category'),
            ]);
        }
        if ($language !== null && $category->languageCode !== $language) {
            $message = Translator::translate('translation.category_language');
            throw new ValidationException($message, ['category_id' => $message]);
        }

        return $id;
    }
}
