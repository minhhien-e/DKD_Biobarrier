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

    public function getProductReviews(int $productId): array
    {
        return array_values(array_filter(
            $this->reviewRepository->findByProductId($productId),
            static fn(Review $review): bool => trim($review->author) !== '' && $review->getContentText() !== ''
        ));
    }

    public function getReviewById(int $id): Review
    {
        $review = $this->reviewRepository->findById($id);
        if ($review === null) {
            throw new NotFoundException(Translator::translate('admin.reviews'), $id);
        }
        return $review;
    }
}
