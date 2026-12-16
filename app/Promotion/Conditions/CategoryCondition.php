<?php

final class CategoryCondition implements PromotionConditionInterface
{
    public function type(): string
    {
        return 'category';
    }

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult
    {
        $allowedCategoryGroupIds = array_map('intval', (array) ($condition->config['category_group_ids'] ?? []));
        if ($allowedCategoryGroupIds === []) {
            return ConditionResult::pass($this->type());
        }

        foreach ($context->items as $item) {
            if (array_intersect($item->categoryGroupIds, $allowedCategoryGroupIds) !== []) {
                return ConditionResult::pass($this->type());
            }
        }

        return ConditionResult::fail($this->type(), 'Đơn hàng không có sản phẩm thuộc danh mục áp dụng.');
    }
}
