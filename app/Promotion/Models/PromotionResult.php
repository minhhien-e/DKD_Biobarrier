<?php

final class PromotionResult
{
    /**
     * @param ConditionResult[] $conditionResults
     */
    public function __construct(
        public readonly bool $applied,
        public readonly string $couponCode,
        public readonly ?Promotion $promotion = null,
        public readonly ?PromotionCoupon $coupon = null,
        public readonly ?DiscountResult $discountResult = null,
        public readonly array $conditionResults = [],
        public readonly string $rejectionReason = ''
    ) {}

    public static function rejected(
        string $couponCode,
        string $reason,
        ?Promotion $promotion = null,
        ?PromotionCoupon $coupon = null,
        array $conditionResults = []
    ): self {
        return new self(
            applied: false,
            couponCode: $couponCode,
            promotion: $promotion,
            coupon: $coupon,
            discountResult: null,
            conditionResults: $conditionResults,
            rejectionReason: $reason
        );
    }

    public static function success(
        string $couponCode,
        Promotion $promotion,
        PromotionCoupon $coupon,
        DiscountResult $discountResult,
        array $conditionResults = []
    ): self {
        return new self(
            applied: true,
            couponCode: $couponCode,
            promotion: $promotion,
            coupon: $coupon,
            discountResult: $discountResult,
            conditionResults: $conditionResults,
            rejectionReason: ''
        );
    }

    /**
     * Immutable snapshot payload for storing on Order.
     *
     * @return array<string, mixed>
     */
    public function toSnapshotArray(): array
    {
        return [
            'promotion_id' => $this->promotion?->id,
            'promotion_name' => $this->promotion?->name ?? '',
            'coupon_id' => $this->coupon?->id,
            'coupon_code' => $this->couponCode,
            'voucher_code' => $this->couponCode,
            'voucher_id' => $this->promotion?->voucher->id,
            'voucher_type' => $this->promotion?->voucher->type ?? '',
            'voucher_config' => $this->promotion?->voucher->config ?? [],
            'max_discount_amount' => $this->promotion?->voucher->maxDiscountAmount,
            'discount_amount_vnd' => $this->discountResult?->discountAmountVnd ?? 0,
            'shipping_discount_amount_vnd' => $this->discountResult?->shippingDiscountAmountVnd ?? 0,
            'total_discount_vnd' => $this->discountResult?->totalDiscountVnd() ?? 0,
            'voucher_discount_amount' => $this->discountResult?->totalDiscountVnd() ?? 0,
            'eligible_item_indices' => $this->discountResult?->eligibleItemIndices ?? [],
            'item_allocations' => $this->discountResult?->itemAllocations ?? [],
            'breakdown' => $this->discountResult?->breakdown ?? [],
            'evaluated_at' => (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
        ];
    }
}
