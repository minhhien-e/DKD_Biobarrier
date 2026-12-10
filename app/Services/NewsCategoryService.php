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

    public function validateCategoryId(mixed $value): ?int
    {
        if ($value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $this->repository->findById($id) === null) {
            throw new ValidationException('Danh mục tin tức không hợp lệ.', [
                'category_id' => 'Hãy chọn một danh mục tin tức hiện có.',
            ]);
        }

        return $id;
    }
}
