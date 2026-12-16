<?php

final class FreeShippingStrategy implements VoucherStrategyInterface
{
    public function type(): string
    {
        return 'free_shipping';
    }

    public function calculate(PromotionVoucher $voucher, OrderContext $context): DiscountResult
    {
        $shippingFee = max(0, $context->shippingFeeVnd);
        if ($shippingFee <= 0) {
            return new DiscountResult(0, 0, [], [], ['type' => $this->type(), 'shipping_fee_vnd' => 0]);
        }

        $discount = $shippingFee;
        if (isset($voucher->config['amount']) && (int) $voucher->config['amount'] > 0) {
            $discount = min($discount, (int) $voucher->config['amount']);
        }
        if ($voucher->maxDiscountAmount !== null && $voucher->maxDiscountAmount > 0) {
            $discount = min($discount, $voucher->maxDiscountAmount);
        }

        return new DiscountResult(
            discountAmountVnd: 0,
            shippingDiscountAmountVnd: $discount,
            eligibleItemIndices: [],
            itemAllocations: [],
            breakdown: [
                'type' => $this->type(),
                'shipping_fee_vnd' => $shippingFee,
                'shipping_discount_vnd' => $discount,
            ]
        );
    }

    public function describe(PromotionVoucher $voucher, array $productNames = []): array
    {
        $amt = (int) ($voucher->config['amount'] ?? 0);
        $maxText = ($voucher->maxDiscountAmount !== null && $voucher->maxDiscountAmount > 0)
            ? (' · Tối đa ' . CurrencyConverter::formatVnd($voucher->maxDiscountAmount))
            : '';

        return [
            'faceTop' => 'Freeship',
            'faceMain' => $amt > 0 ? CurrencyConverter::formatVnd($amt) : '100%',
            'headline' => $amt > 0 ? ('Giảm ' . CurrencyConverter::formatVnd($amt) . ' phí vận chuyển') : 'Miễn phí vận chuyển',
            'detail' => ($amt > 0 ? 'Hỗ trợ ' . CurrencyConverter::formatVnd($amt) . ' phí giao hàng' : 'Miễn phí 100% phí giao hàng') . $maxText,
        ];
    }
}
