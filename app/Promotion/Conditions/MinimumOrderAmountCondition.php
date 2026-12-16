<?php

final class MinimumOrderAmountCondition implements PromotionConditionInterface
{
    public function type(): string
    {
        return 'min_order_amount';
    }

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult
    {
        $minAmount = max(0, (int) ($condition->config['min_amount'] ?? 0));
        if ($context->subtotalVnd() < $minAmount) {
            return ConditionResult::fail(
                $this->type(),
                'Đơn hàng chưa đạt giá trị tối thiểu ' . number_format($minAmount, 0, ',', '.') . ' đ.'
            );
        }

        return ConditionResult::pass($this->type());
    }
}
