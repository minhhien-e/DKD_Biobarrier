<?php

interface PromotionConditionInterface
{
    public function type(): string;

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult;
}
