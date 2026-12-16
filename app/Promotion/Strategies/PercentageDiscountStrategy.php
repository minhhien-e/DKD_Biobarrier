<?php

final class PercentageDiscountStrategy implements VoucherStrategyInterface
{
    public function __construct(private ProrationAllocator $allocator) {}

    public function type(): string
    {
        return 'percentage';
    }

    public function calculate(PromotionVoucher $voucher, OrderContext $context): DiscountResult
    {
        $percent = max(0.0, min(100.0, (float) ($voucher->config['percent'] ?? 0)));
        $percentBasisPoints = (int) round($percent * 100); // e.g. 12.5% => 1250 bps

        $eligibleTotals = [];
        foreach ($context->items as $item) {
            $eligibleTotals[$item->index] = $item->lineTotalVnd();
        }

        $eligibleSum = array_sum($eligibleTotals);
        if ($eligibleSum <= 0 || $percentBasisPoints <= 0) {
            return new DiscountResult(0, 0, [], [], ['type' => $this->type(), 'percent' => $percent]);
        }

        $rawDiscount = (int) intdiv($eligibleSum * $percentBasisPoints + 5000, 10000);
        $discount = min($eligibleSum, $rawDiscount);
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
                'percent' => $percent,
                'eligible_subtotal_vnd' => $eligibleSum,
                'max_discount_amount' => $voucher->maxDiscountAmount,
            ]
        );
    }

    public function describe(PromotionVoucher $voucher, array $productNames = []): array
    {
        $pct = rtrim(rtrim(number_format((float) ($voucher->config['percent'] ?? 0), 2, '.', ''), '0'), '.');
        $maxText = ($voucher->maxDiscountAmount !== null && $voucher->maxDiscountAmount > 0)
            ? (' · Giảm tối đa ' . CurrencyConverter::formatVnd($voucher->maxDiscountAmount))
            : '';

        return [
            'faceTop' => 'Giảm',
            'faceMain' => $pct . '%',
            'headline' => 'Giảm ' . $pct . '% tổng đơn hàng',
            'detail' => 'Áp dụng giảm ' . $pct . '% trên giá trị sản phẩm' . $maxText,
        ];
    }
}
