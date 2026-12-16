<?php

final class QuantityCondition implements PromotionConditionInterface
{
    public function type(): string
    {
        return 'quantity';
    }

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult
    {
        $minQty = max(1, (int) ($condition->config['min_quantity'] ?? 1));
        $productGroupIds = array_map('intval', (array) ($condition->config['product_group_ids'] ?? []));

        if ($productGroupIds === []) {
            $actualQty = $context->totalQuantity();
        } else {
            $actualQty = 0;
            foreach ($context->items as $item) {
                if (in_array($item->productGroupId, $productGroupIds, true)) {
                    $actualQty += $item->quantity;
                }
            }
        }

        if ($actualQty < $minQty) {
            return ConditionResult::fail(
                $this->type(),
                'Đơn hàng cần tối thiểu ' . $minQty . ' sản phẩm để áp dụng khuyến mãi.'
            );
        }

        return ConditionResult::pass($this->type());
    }
}
