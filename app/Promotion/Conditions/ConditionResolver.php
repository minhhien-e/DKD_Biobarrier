<?php

final class ConditionResolver
{
    /** @var array<string, PromotionConditionInterface> */
    private array $conditions = [];

    /**
     * @param PromotionConditionInterface[] $conditions
     */
    public function __construct(array $conditions = [])
    {
        foreach ($conditions as $condition) {
            $this->register($condition);
        }
    }

    public function register(PromotionConditionInterface $condition): void
    {
        $this->conditions[$condition->type()] = $condition;
    }

    public function resolve(string $type): PromotionConditionInterface
    {
        if (!isset($this->conditions[$type])) {
            throw new DomainException('Không hỗ trợ loại điều kiện khuyến mãi: ' . $type);
        }
        return $this->conditions[$type];
    }
}
