<?php

interface AdminReviewRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?Review;
}
