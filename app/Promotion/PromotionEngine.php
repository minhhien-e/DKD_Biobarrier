<?php

final class PromotionEngine
{
    public function __construct(
        private PromotionRepositoryInterface $repository,
        private ConditionEvaluator $conditionEvaluator,
        private VoucherStrategyResolver $strategyResolver
    ) {}

    /**
     * Orchestrate promotion evaluation:
     * 1. Find coupon & promotion
     * 2. Validate coupon & promotion status/window
     * 3. Evaluate conditions via ConditionEvaluator
     * 4. Resolve VoucherStrategy via VoucherStrategyResolver
     * 5. Execute strategy & return unified PromotionResult
     */
    public function apply(string $couponCode, OrderContext $context, bool $forUpdate = false): PromotionResult
    {
        $code = strtoupper(trim($couponCode));
        if ($code === '') {
            return PromotionResult::rejected('', 'Vui lòng nhập mã khuyến mãi.');
        }

        $found = $this->repository->findByCouponCode($code, $forUpdate);
        if ($found === null) {
            return PromotionResult::rejected($code, 'Mã khuyến mãi không tồn tại.');
        }

        $coupon = $found['coupon'];
        $promotion = $found['promotion'];

        if (!$coupon->isActive) {
            return PromotionResult::rejected($code, 'Mã khuyến mãi đã ngừng hoạt động.', $promotion, $coupon);
        }

        if ($coupon->maxUses !== null && $coupon->usedCount >= $coupon->maxUses) {
            return PromotionResult::rejected($code, 'Mã khuyến mãi đã hết lượt sử dụng.', $promotion, $coupon);
        }

        if (!$promotion->isActiveAt($context->now())) {
            return PromotionResult::rejected($code, 'Chương trình khuyến mãi không có hiệu lực.', $promotion, $coupon);
        }

        $usageCounts = $context->usageCounts;
        if ($usageCounts === [] && $promotion->id > 0) {
            $usageCounts = $this->repository->getUsageCounts($promotion->id, $context->customerKey, $forUpdate);
        }
        $enrichedContext = $context->withUsageCounts($usageCounts);

        $evaluation = $this->conditionEvaluator->evaluate(
            $promotion->conditions,
            $enrichedContext,
            $promotion->conditionOperator
        );

        if (!$evaluation['valid']) {
            return PromotionResult::rejected(
                $code,
                $evaluation['reason'],
                $promotion,
                $coupon,
                $evaluation['results']
            );
        }

        $strategy = $this->strategyResolver->resolve($promotion->voucher->type);
        $discountResult = $strategy->calculate($promotion->voucher, $enrichedContext);

        if ($discountResult->totalDiscountVnd() <= 0) {
            $reason = (string) ($discountResult->breakdown['reason'] ?? 'Không có mức giảm giá áp dụng cho đơn hàng hiện tại.');
            return PromotionResult::rejected(
                $code,
                $reason,
                $promotion,
                $coupon,
                $evaluation['results']
            );
        }

        return PromotionResult::success(
            $code,
            $promotion,
            $coupon,
            $discountResult,
            $evaluation['results']
        );
    }
}
