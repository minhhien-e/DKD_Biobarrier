<?php

final class FixedAmountDiscountStrategy implements VoucherStrategyInterface
{
    public function __construct(private ProrationAllocator $allocator) {}

    public function type(): string
    {
        return 'fixed_amount';
    }

    public function calculate(PromotionVoucher $voucher, OrderContext $context): DiscountResult
    {
        $amount = max(0, (int) ($voucher->config['amount'] ?? 0));

        $eligibleTotals = [];
        foreach ($context->items as $item) {
            $eligibleTotals[$item->index] = $item->lineTotalVnd();
        }

        $eligibleSum = array_sum($eligibleTotals);
        if ($eligibleSum <= 0 || $amount <= 0) {
            return new DiscountResult(0, 0, [], [], ['type' => $this->type(), 'amount' => $amount]);
        }

        $discount = min($eligibleSum, $amount);
        if ($voucher->maxDiscountAmount !== null && $voucher->maxDiscountAmount > 0) {
            $discount = min($discount, $voucher->maxDiscountAmount);
        }

        $allocations = $this->allocator->allocate($eligibleTotals, $discount);

        return new DiscountResult(
            discountAmountVnd: $discount,
            shippingDiscountAmountVnd: 0,
            eligibleItemIndices: array_keys($eligibleTotals),
            itemAllocations: $allocations,
            breakdown: [
                'type' => $this->type(),
                'configured_amount_vnd' => $amount,
                'eligible_subtotal_vnd' => $eligibleSum,
            ]
        );
    }

    public function describe(PromotionVoucher $voucher, array $productNames = []): array
    {
        $amt = CurrencyConverter::formatVnd((float) ($voucher->config['amount'] ?? 0));
        return [
            'faceTop' => 'Giảm',
            'faceMain' => $amt,
            'headline' => 'Giảm trực tiếp ' . $amt,
            'detail' => 'Trừ thẳng ' . $amt . ' vào tổng tiền đơn hàng',
        ];
    }
}
