<?php

interface AdminCategoryRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?Category;
}
