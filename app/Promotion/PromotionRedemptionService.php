<?php

final class PromotionRedemptionService
{
    public function __construct(
        private PromotionEngine $engine,
        private PromotionRepositoryInterface $repository
    ) {}

    /**
     * Evaluate under row lock, reserve quota, and persist immutable snapshot for an order.
     */
    public function redeemForOrder(int $orderId, string $couponCode, OrderContext $context): PromotionResult
    {
        $result = $this->engine->apply($couponCode, $context, true);
        if (!$result->applied || $result->promotion === null || $result->discountResult === null) {
            throw new ValidationException($result->rejectionReason !== '' ? $result->rejectionReason : 'Không thể áp dụng mã khuyến mãi.');
        }

        $this->repository->reserveUsage(
            $orderId,
            $result->promotion->id,
            $result->coupon?->id,
            $context->customerKey,
            $result->discountResult->totalDiscountVnd()
        );
        $this->repository->saveOrderSnapshot($orderId, $result);

        return $result;
    }

    public function recordRedemption(int $orderId, PromotionResult $result, string $customerKey): void
    {
        if (!$result->applied || $result->promotion === null || $result->discountResult === null) {
            return;
        }

        $this->repository->reserveUsage(
            $orderId,
            $result->promotion->id,
            $result->coupon?->id,
            $customerKey,
            $result->discountResult->totalDiscountVnd()
        );
        $this->repository->saveOrderSnapshot($orderId, $result);
    }

    public function commit(int $orderId): void
    {
        $this->repository->updateUsageStatus($orderId, 'used');
    }

    public function release(int $orderId): void
    {
        $this->repository->updateUsageStatus($orderId, 'released');
    }
}
