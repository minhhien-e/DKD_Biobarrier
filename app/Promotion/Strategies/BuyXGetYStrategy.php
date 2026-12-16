<?php

final class BuyXGetYStrategy implements VoucherStrategyInterface
{
    public function type(): string
    {
        return 'buy_x_get_y';
    }

    public function calculate(PromotionVoucher $voucher, OrderContext $context): DiscountResult
    {
        $buyQty = max(1, (int) ($voucher->config['buy_qty'] ?? 1));
        $getQty = max(1, (int) ($voucher->config['get_qty'] ?? 1));
        $getDiscountPercent = max(0.0, min(100.0, (float) ($voucher->config['get_discount_percent'] ?? 100)));
        $bps = (int) round($getDiscountPercent * 100);
        $allowedProductGroupIds = array_map('intval', (array) ($voucher->config['product_group_ids'] ?? []));
        $buyProductGroupId = max(0, (int) ($voucher->config['buy_product_group_id'] ?? 0));
        if ($buyProductGroupId > 0) {
            $allowedProductGroupIds = [$buyProductGroupId];
        }
        $rewardProductGroupId = max(0, (int) ($voucher->config['reward_product_group_id'] ?? 0));

        if ($rewardProductGroupId > 0) {
            $buyUnitsCount = 0;
            $rewardUnits = [];
            foreach ($context->items as $item) {
                $isBuyEligible = $allowedProductGroupIds === [] || in_array($item->productGroupId, $allowedProductGroupIds, true);
                if ($item->productGroupId === $rewardProductGroupId) {
                    for ($i = 0; $i < $item->quantity; $i++) {
                        $rewardUnits[] = ['index' => $item->index, 'price' => $item->unitPriceVnd];
                    }
                } elseif ($isBuyEligible) {
                    $buyUnitsCount += $item->quantity;
                }
            }
            if ($buyUnitsCount === 0 && count($rewardUnits) > 0) {
                // Same product for both X and Y
                $freeUnitsCount = intdiv(count($rewardUnits), $buyQty + $getQty) * $getQty;
            } else {
                $freeUnitsCount = min(count($rewardUnits), intdiv($buyUnitsCount, $buyQty) * $getQty);
            }
            $units = $rewardUnits;
        } else {
            // Expand eligible units sorted by unitPriceVnd ascending (cheapest items are discounted first)
            $units = [];
            foreach ($context->items as $item) {
                if ($allowedProductGroupIds !== [] && !in_array($item->productGroupId, $allowedProductGroupIds, true)) {
                    continue;
                }
                for ($i = 0; $i < $item->quantity; $i++) {
                    $units[] = ['index' => $item->index, 'price' => $item->unitPriceVnd];
                }
            }
            $freeUnitsCount = intdiv(count($units), $buyQty + $getQty) * $getQty;
        }

        if ($freeUnitsCount <= 0 || $bps <= 0) {
            $reason = $rewardProductGroupId > 0
                ? 'Cần mua đủ ' . $buyQty . ' sản phẩm và thêm sản phẩm tặng vào giỏ hàng để áp dụng ưu đãi Mua ' . $buyQty . ' tặng ' . $getQty . '.'
                : 'Giỏ hàng cần tối thiểu ' . ($buyQty + $getQty) . ' sản phẩm (mua ' . $buyQty . ' + ' . $getQty . ' sản phẩm tặng) để áp dụng ưu đãi Mua ' . $buyQty . ' tặng ' . $getQty . '.';

            return new DiscountResult(0, 0, [], [], [
                'type' => $this->type(),
                'free_units' => 0,
                'reason' => $reason,
            ]);
        }

        usort($units, static fn(array $a, array $b): int => $a['price'] <=> $b['price']);

        $allocations = [];
        $totalDiscount = 0;
        for ($i = 0; $i < $freeUnitsCount; $i++) {
            $unit = $units[$i];
            $unitDiscount = (int) intdiv($unit['price'] * $bps + 5000, 10000);
            $allocations[$unit['index']] = ($allocations[$unit['index']] ?? 0) + $unitDiscount;
            $totalDiscount += $unitDiscount;
        }

        if ($voucher->maxDiscountAmount !== null && $voucher->maxDiscountAmount > 0 && $totalDiscount > $voucher->maxDiscountAmount) {
            $allocator = new ProrationAllocator();
            $allocations = $allocator->allocate($allocations, $voucher->maxDiscountAmount);
            $totalDiscount = array_sum($allocations);
        }

        return new DiscountResult(
            discountAmountVnd: $totalDiscount,
            shippingDiscountAmountVnd: 0,
            eligibleItemIndices: array_keys($allocations),
            itemAllocations: $allocations,
            breakdown: [
                'type' => $this->type(),
                'buy_qty' => $buyQty,
                'get_qty' => $getQty,
                'get_discount_percent' => $getDiscountPercent,
                'free_units' => $freeUnitsCount,
            ]
        );
    }

    public function describe(PromotionVoucher $voucher, array $productNames = []): array
    {
        $cleanName = static fn(string $raw): string => trim((string) preg_replace('/\s*#\d+$/', '', $raw));
        $buy = max(1, (int) ($voucher->config['buy_qty'] ?? 1));
        $get = max(1, (int) ($voucher->config['get_qty'] ?? 1));
        $pct = (float) ($voucher->config['get_discount_percent'] ?? 100);
        $pctText = rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.');
        $buyId = (int) ($voucher->config['buy_product_group_id'] ?? 0);
        $buyName = ($buyId > 0 && isset($productNames[$buyId]))
            ? $cleanName($productNames[$buyId])
            : 'sản phẩm bất kỳ';
        $rewardId = (int) ($voucher->config['reward_product_group_id'] ?? 0);
        $rewardName = ($rewardId > 0 && isset($productNames[$rewardId]))
            ? $cleanName($productNames[$rewardId])
            : 'sản phẩm giá thấp nhất';
        $maxText = ($voucher->maxDiscountAmount !== null && $voucher->maxDiscountAmount > 0)
            ? (' · Giảm tối đa ' . CurrencyConverter::formatVnd($voucher->maxDiscountAmount))
            : '';

        $benefit = $pct >= 100
            ? ('tặng miễn phí ' . $get . ' ' . $rewardName)
            : ('giảm ' . $pctText . '% cho ' . $get . ' ' . $rewardName);

        return [
            'faceTop' => 'Mua ' . $buy,
            'faceMain' => $pct >= 100 ? ('Tặng ' . $get) : ('Giảm ' . $pctText . '%'),
            'headline' => 'Mua ' . $buy . ' ' . $buyName . ', ' . $benefit,
            'detail' => 'Thêm đủ ' . $buy . ' ' . $buyName . ' và ' . $get . ' ' . $rewardName . ' vào giỏ để được ' . $benefit . $maxText,
        ];
    }
}
