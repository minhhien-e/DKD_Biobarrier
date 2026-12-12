<?php

class AdminReviewService
{
    public function __construct(
        private AdminReviewRepositoryInterface $reviews,
        private ProductRepositoryInterface $products,
        private ImageUploader $uploads
    ) {
    }

    public function saveForm(array $input, array $files, ?int $id = null): ?int
    {
        InputValidator::required($input, ['author' => Translator::translate('validation.review_author'), 'content' => Translator::translate('admin.body')]);
        $review = $id === null ? null : $this->reviews->findById($id);
        if ($id !== null && $review === null) {
            throw new NotFoundException(Translator::translate('admin.reviews'), $id);
        }
        $productId = array_key_exists('product_id', $input) ? $this->readProductId($input['product_id']) : $review?->productId;
        $this->uploads->withRollback(function () use ($input, $files, $id, $review, $productId): void {
            $data = [
                'product_id' => $productId,
                'author' => trim((string) $input['author']),
                'customer_type' => trim((string) ($input['customer_type'] ?? '')),
                'avatar' => $this->uploads->uploadOrKeep($files['avatar_file'] ?? null, $input['avatar'] ?? $review?->avatar ?? ''),
                'content' => trim((string) $input['content']),
                'rating' => max(1, min(5, (int) ($input['rating'] ?? 5))),
            ];
            if ($id === null) {
                $this->reviews->create($data + ['image' => '']);
            } else {
                $this->reviews->update($id, $data);
            }
        });
        return $productId;
    }

    private function readProductId(mixed $value): ?int
    {
        if ($value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $this->products->findById($id) === null) {
            throw new ValidationException(Translator::translate('validation.product_invalid'), ['product_id' => Translator::translate('validation.choose_product')]);
        }
        return $id;
    }
}
