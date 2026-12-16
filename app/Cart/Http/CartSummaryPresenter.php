<?php

final class CartSummaryPresenter
{
    public function __construct(private ProductVariantServiceInterface $variantService) {}

    /**
     * @param array{items: CartItem[], totalQuantity: int, subtotal: float} $summary
     * @return array<string, mixed>
     */
    public function present(array $summary, string $language): array
    {
        $variantsCache = [];
        $items = array_map(function (CartItem $item) use ($language, &$variantsCache): array {
            $pgId = $item->productGroupId;
            if (!isset($variantsCache[$pgId])) {
                $variantsCache[$pgId] = array_map(
                    static fn(ProductVariant $v): array => [
                        'variant_group_id' => $v->variantGroupId,
                        'volume' => $v->getDisplayLabel(),
                        'attributes' => $v->attributes,
                        'formatted_price' => $v->price > 0 ? $v->getFormattedPrice() : '',
                        'stock_quantity' => $v->group->stockQuantity,
                    ],
                    $this->variantService->getVariantsByProductGroup($pgId, $language, onlyActive: true)
                );
            }

            return [
                'product_id' => $item->product?->id,
                'product_group_id' => $pgId,
                'variant_group_id' => $item->variantGroupId,
                'volume' => $item->variant?->getDisplayLabel() ?? '',
                'attributes' => $item->variant?->attributes ?? [],
                'variants' => $variantsCache[$pgId],
                'name' => $item->product?->name ?? '',
                'image' => $item->product?->image ?? '',
                'url' => $item->product !== null ? entity_url($item->product) : '#',
                'unit_price' => $item->getUnitPrice(),
                'formatted_unit_price' => $item->getFormattedUnitPrice($language),
                'line_total' => $item->getLineTotal(),
                'formatted_line_total' => $item->getFormattedLineTotal($language),
                'stock_quantity' => $item->getStockQuantity(),
                'quantity' => $item->quantity,
            ];
        }, $summary['items']);

        return [
            'ok' => true,
            'items' => $items,
            'totalQuantity' => $summary['totalQuantity'],
            'subtotal' => $summary['subtotal'],
            'formattedSubtotal' => Currency::format($summary['subtotal'], $language),
        ];
    }
}
