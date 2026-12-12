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
        return $this->publishedReviews($this->reviewRepository->findByProductId($productId));
    }

    public function loadProductReviews(Product $product): void
    {
        $groupId = $product->groupId;
        $reviews = $groupId === null
            ? ($product->id === null ? [] : $this->getProductReviews($product->id))
            : $this->publishedReviews($this->reviewRepository->findByProductGroupId($groupId));
        $product->setGroupReviews($reviews);
    }

    /** @param list<Review> $reviews @return list<Review> */
    private function publishedReviews(array $reviews): array
    {
        return array_values(array_filter(
            $reviews,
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
