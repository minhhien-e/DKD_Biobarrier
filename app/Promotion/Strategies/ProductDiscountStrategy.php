<?php

final class ProductDiscountStrategy implements VoucherStrategyInterface
{
    public function __construct(private ProrationAllocator $allocator) {}

    public function type(): string
    {
        return 'product_discount';
    }

    public function calculate(PromotionVoucher $voucher, OrderContext $context): DiscountResult
    {
        $productGroupIds = array_map('intval', (array) ($voucher->config['product_group_ids'] ?? []));
        $categoryGroupIds = array_map('intval', (array) ($voucher->config['category_group_ids'] ?? []));
        $mode = (string) ($voucher->config['mode'] ?? 'percentage'); // percentage | fixed_amount
        $value = (float) ($voucher->config['value'] ?? 0);

        $eligibleTotals = [];
        foreach ($context->items as $item) {
            $matchesProduct = $productGroupIds !== [] && in_array($item->productGroupId, $productGroupIds, true);
            $matchesCategory = $categoryGroupIds !== [] && array_intersect($item->categoryGroupIds, $categoryGroupIds) !== [];
            $matchesAll = $productGroupIds === [] && $categoryGroupIds === [];

            if ($matchesAll || $matchesProduct || $matchesCategory) {
                $eligibleTotals[$item->index] = $item->lineTotalVnd();
            }
        }

        $eligibleSum = array_sum($eligibleTotals);
        if ($eligibleSum <= 0 || $value <= 0) {
            return new DiscountResult(0, 0, [], [], ['type' => $this->type(), 'eligible_subtotal_vnd' => $eligibleSum]);
        }

        if ($mode === 'fixed_amount') {
            $discount = min($eligibleSum, (int) $value);
        } else {
            $bps = (int) round(min(100.0, $value) * 100);
            $discount = min($eligibleSum, (int) intdiv($eligibleSum * $bps + 5000, 10000));
        }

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
                'mode' => $mode,
                'value' => $value,
                'eligible_subtotal_vnd' => $eligibleSum,
            ]
        );
    }

    public function describe(PromotionVoucher $voucher, array $productNames = []): array
    {
        $mode = (string) ($voucher->config['mode'] ?? 'percentage');
        $val = (float) ($voucher->config['value'] ?? 0);
        $formatted = $mode === 'fixed_amount'
            ? CurrencyConverter::formatVnd($val)
            : (rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') . '%');
        $maxText = ($voucher->maxDiscountAmount !== null && $voucher->maxDiscountAmount > 0)
            ? (' · Giảm tối đa ' . CurrencyConverter::formatVnd($voucher->maxDiscountAmount))
            : '';

        return [
            'faceTop' => 'Giảm SP',
            'faceMain' => $formatted,
            'headline' => 'Giảm ' . $formatted . ' cho sản phẩm áp dụng',
            'detail' => 'Chỉ tính giảm ' . $formatted . ' trên các sản phẩm/danh mục trong chương trình' . $maxText,
        ];
    }
}
