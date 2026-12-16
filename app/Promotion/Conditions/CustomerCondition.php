<?php

final class CustomerCondition implements PromotionConditionInterface
{
    public function type(): string
    {
        return 'customer';
    }

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult
    {
        $firstOrderOnly = (bool) ($condition->config['first_order_only'] ?? false);
        if ($firstOrderOnly && !$context->isFirstOrder) {
            return ConditionResult::fail($this->type(), 'Khuyến mãi chỉ áp dụng cho đơn hàng đầu tiên.');
        }

        $allowedSegments = array_values(array_filter(
            array_map('strval', (array) ($condition->config['segments'] ?? [])),
            static fn(string $s): bool => $s !== ''
        ));
        if ($allowedSegments !== [] && !in_array($context->customerSegment, $allowedSegments, true)) {
            return ConditionResult::fail($this->type(), 'Khuyến mãi không áp dụng cho nhóm khách hàng hiện tại.');
        }

        $allowedCustomers = array_values(array_filter(
            array_map('strval', (array) ($condition->config['customer_keys'] ?? [])),
            static fn(string $c): bool => $c !== ''
        ));
        if ($allowedCustomers !== [] && !in_array($context->customerKey, $allowedCustomers, true)) {
            return ConditionResult::fail($this->type(), 'Khuyến mãi không áp dụng cho tài khoản này.');
        }

        return ConditionResult::pass($this->type());
    }
}
