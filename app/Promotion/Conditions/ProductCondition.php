<?php

final class ProductCondition implements PromotionConditionInterface
{
    public function type(): string
    {
        return 'product';
    }

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult
    {
        $allowedProductGroupIds = array_map('intval', (array) ($condition->config['product_group_ids'] ?? []));
        if ($allowedProductGroupIds === []) {
            return ConditionResult::pass($this->type());
        }

        foreach ($context->items as $item) {
            if (in_array($item->productGroupId, $allowedProductGroupIds, true)) {
                return ConditionResult::pass($this->type());
            }
        }

        return ConditionResult::fail($this->type(), 'Đơn hàng không có sản phẩm thuộc phạm vi khuyến mãi.');
    }
}
