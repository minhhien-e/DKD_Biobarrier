<?php

final class ConditionEvaluator
{
    public function __construct(private ConditionResolver $resolver) {}

    /**
     * Evaluate all conditions for a promotion using AND or OR operator.
     *
     * @param PromotionCondition[] $conditions
     * @return array{valid: bool, reason: string, results: ConditionResult[]}
     */
    public function evaluate(array $conditions, OrderContext $context, string $operator = 'AND'): array
    {
        if ($conditions === []) {
            return ['valid' => true, 'reason' => '', 'results' => []];
        }

        $results = [];
        $passedCount = 0;
        $firstFailureReason = '';

        foreach ($conditions as $condition) {
            $handler = $this->resolver->resolve($condition->type);
            $result = $handler->evaluate($condition, $context);
            $results[] = $result;

            if ($result->valid) {
                $passedCount++;
            } elseif ($firstFailureReason === '') {
                $firstFailureReason = $result->reason;
            }
        }

        $isOr = strtoupper($operator) === 'OR';
        $valid = $isOr ? ($passedCount > 0) : ($passedCount === count($conditions));

        return [
            'valid' => $valid,
            'reason' => $valid ? '' : ($firstFailureReason !== '' ? $firstFailureReason : 'Đơn hàng không thỏa điều kiện khuyến mãi.'),
            'results' => $results,
        ];
    }
}
