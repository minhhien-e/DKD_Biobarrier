<?php

final class PromotionDisplayHelper
{
    public function __construct(private VoucherStrategyResolver $strategyResolver) {}

    /**
     * Delegate display description to the registered VoucherStrategy (Open/Closed).
     *
     * @param array<string, mixed> $item
     * @param array<int, string> $productNames Map of product_group_id => display name
     * @return array{faceTop: string, faceMain: string, headline: string, detail: string}
     */
    public function describe(array $item, array $productNames = []): array
    {
        $type = (string) ($item['voucher_type'] ?? '');
        $config = json_decode((string) ($item['voucher_config'] ?? '{}'), true) ?: [];
        $maxDiscount = isset($item['max_discount_amount']) && $item['max_discount_amount'] !== null
            ? (int) $item['max_discount_amount']
            : null;

        $voucher = new PromotionVoucher(
            id: isset($item['id']) ? (int) $item['id'] : null,
            type: $type,
            config: $config,
            maxDiscountAmount: $maxDiscount
        );

        try {
            return $this->strategyResolver->resolve($type)->describe($voucher, $productNames);
        } catch (DomainException) {
            return [
                'faceTop' => 'Ưu đãi',
                'faceMain' => 'HOT',
                'headline' => (string) ($item['name'] ?? 'Ưu đãi đặc biệt'),
                'detail' => (string) ($item['description'] ?? ''),
            ];
        }
    }
}
