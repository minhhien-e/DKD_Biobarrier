<?php

final class VoucherStrategyResolver
{
    /** @var array<string, VoucherStrategyInterface> */
    private array $strategies = [];

    /**
     * @param VoucherStrategyInterface[] $strategies
     */
    public function __construct(array $strategies = [])
    {
        foreach ($strategies as $strategy) {
            $this->register($strategy);
        }
    }

    public function register(VoucherStrategyInterface $strategy): void
    {
        $this->strategies[$strategy->type()] = $strategy;
    }

    public function resolve(string $type): VoucherStrategyInterface
    {
        if (!isset($this->strategies[$type])) {
            throw new DomainException('Không hỗ trợ loại voucher: ' . $type);
        }
        return $this->strategies[$type];
    }
}
