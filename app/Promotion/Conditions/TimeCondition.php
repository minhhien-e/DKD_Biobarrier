<?php

final class TimeCondition implements PromotionConditionInterface
{
    public function type(): string
    {
        return 'time';
    }

    public function evaluate(PromotionCondition $condition, OrderContext $context): ConditionResult
    {
        $now = $context->now();

        $startsAtRaw = (string) ($condition->config['starts_at'] ?? '');
        if ($startsAtRaw !== '') {
            $startsAt = new DateTimeImmutable($startsAtRaw);
            if ($now < $startsAt) {
                return ConditionResult::fail($this->type(), 'Khuyến mãi chưa đến thời gian áp dụng.');
            }
        }

        $endsAtRaw = (string) ($condition->config['ends_at'] ?? '');
        if ($endsAtRaw !== '') {
            $endsAt = new DateTimeImmutable($endsAtRaw);
            if ($now >= $endsAt) {
                return ConditionResult::fail($this->type(), 'Khuyến mãi đã hết thời gian áp dụng.');
            }
        }

        $allowedDays = array_map('intval', (array) ($condition->config['days_of_week'] ?? []));
        if ($allowedDays !== [] && !in_array((int) $now->format('N'), $allowedDays, true)) {
            return ConditionResult::fail($this->type(), 'Khuyến mãi không áp dụng vào ngày hôm nay.');
        }

        return ConditionResult::pass($this->type());
    }
}
