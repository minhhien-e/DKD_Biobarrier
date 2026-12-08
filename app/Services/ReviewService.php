<?php

class ReviewService implements ReviewServiceInterface
{
    private ReviewRepositoryInterface $reviewRepository;

    public function __construct(ReviewRepositoryInterface $reviewRepository)
    {
        $this->reviewRepository = $reviewRepository;
    }

    public function getReviews(int $limit = 4): array
    {
        return $this->reviewRepository->findAll($limit);
    }

    public function getReviewById(int $id): ?Review
    {
        return $this->reviewRepository->findById($id);
    }
}
