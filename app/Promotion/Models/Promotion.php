<?php

final class Promotion
{
    /**
     * @param PromotionCondition[] $conditions
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $status,
        public readonly string $conditionOperator,
        public readonly int $priority,
        public readonly ?DateTimeImmutable $startsAt,
        public readonly ?DateTimeImmutable $endsAt,
        public readonly bool $isPublic,
        public readonly PromotionVoucher $voucher,
        public readonly array $conditions = [],
        public readonly string $description = ''
    ) {}

    public function isActiveAt(DateTimeImmutable $now): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->startsAt !== null && $now < $this->startsAt) {
            return false;
        }
        if ($this->endsAt !== null && $now >= $this->endsAt) {
            return false;
        }
        return true;
    }
}
