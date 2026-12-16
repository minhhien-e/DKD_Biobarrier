<?php

final class UsageLimitCondition implements PromotionConditionInterface
{
    public function type(): string
    {
        return 'usage_limit';
    }

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult
    {
        $maxTotal = isset($condition->config['max_total_uses']) ? (int) $condition->config['max_total_uses'] : null;
        $maxPerCustomer = isset($condition->config['max_per_customer']) ? (int) $condition->config['max_per_customer'] : null;

        $totalUsed = (int) ($context->usageCounts['total'] ?? 0);
        $customerUsed = (int) ($context->usageCounts['customer'] ?? 0);

        if ($maxTotal !== null && $maxTotal > 0 && $totalUsed >= $maxTotal) {
            return ConditionResult::fail($this->type(), 'Chương trình khuyến mãi đã hết lượt sử dụng.');
        }

        if ($maxPerCustomer !== null && $maxPerCustomer > 0 && $customerUsed >= $maxPerCustomer) {
            return ConditionResult::fail($this->type(), 'Bạn đã sử dụng hết lượt của khuyến mãi này.');
        }

        return ConditionResult::pass($this->type());
    }
}
