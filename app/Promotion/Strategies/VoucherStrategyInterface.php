<?php

interface VoucherStrategyInterface
{
    public function type(): string;

    public function calculate(PromotionVoucher $voucher, OrderContext $context): DiscountResult;

    /**
     * Describe this voucher in human-friendly Vietnamese for UI display.
     *
     * @param array<int, string> $productNames Map of product_group_id => display name
     * @return array{faceTop: string, faceMain: string, headline: string, detail: string}
     */
    public function describe(PromotionVoucher $voucher, array $productNames = []): array;
}
