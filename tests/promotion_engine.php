<?php
// Pure PHP unit tests for Promotion Engine (Strategies, Conditions, Proration, Engine).
if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__) . '/config/config.php';
$container = require APP_PATH . '/DI/bindings.php';

function assertSameValue(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf(
            "FAIL [%s]: expected %s, got %s",
            $label,
            var_export($expected, true),
            var_export($actual, true)
        ));
    }
}

$allocator = $container->make(ProrationAllocator::class);
$conditionEvaluator = $container->make(ConditionEvaluator::class);
$strategyResolver = $container->make(VoucherStrategyResolver::class);

$sampleItems = [
    new OrderContextItem(productGroupId: 1, variantGroupId: 11, sku: 'SKU-A', name: 'Serum A', unitPriceVnd: 100000, quantity: 1, categoryGroupIds: [10], index: 0),
    new OrderContextItem(productGroupId: 2, variantGroupId: 22, sku: 'SKU-B', name: 'Cream B', unitPriceVnd: 200000, quantity: 2, categoryGroupIds: [20], index: 1),
    new OrderContextItem(productGroupId: 3, variantGroupId: 33, sku: 'SKU-C', name: 'Toner C', unitPriceVnd: 50000, quantity: 1, categoryGroupIds: [10], index: 2),
];
$context = new OrderContext(
    items: $sampleItems,
    shippingFeeVnd: 30000,
    customerKey: '+84901234567',
    customerSegment: 'vip',
    isFirstOrder: true,
    evaluatedAt: new DateTimeImmutable('2026-12-16 10:00:00'),
    usageCounts: ['total' => 2, 'customer' => 0]
);

// 1. ProrationAllocator: zero rounding drift + partial refund
$alloc = $allocator->allocate([0 => 33333, 1 => 33333, 2 => 33334], 10000);
assertSameValue(10000, array_sum($alloc), 'Proration sum equals exact discount');
assertSameValue(180000, $allocator->calculatePartialRefund(400000, 40000, 2, 1), 'Partial refund for 1 of 2 items');

// 2. Voucher Strategies
// 2a. PercentageDiscountStrategy with max cap
$pctVoucher = new PromotionVoucher(1, 'percentage', ['percent' => 20], 80000);
$pctResult = $strategyResolver->resolve('percentage')->calculate($pctVoucher, $context);
assertSameValue(80000, $pctResult->discountAmountVnd, 'Percentage capped at max_discount_amount');
assertSameValue(80000, array_sum($pctResult->itemAllocations), 'Percentage proration sum');

// 2b. FixedAmountDiscountStrategy
$fixVoucher = new PromotionVoucher(2, 'fixed_amount', ['amount' => 50000]);
$fixResult = $strategyResolver->resolve('fixed_amount')->calculate($fixVoucher, $context);
assertSameValue(50000, $fixResult->discountAmountVnd, 'Fixed amount discount');
assertSameValue(50000, array_sum($fixResult->itemAllocations), 'Fixed amount proration sum');

// 2c. FreeShippingStrategy
$shipVoucher = new PromotionVoucher(3, 'free_shipping', [], 25000);
$shipResult = $strategyResolver->resolve('free_shipping')->calculate($shipVoucher, $context);
assertSameValue(0, $shipResult->discountAmountVnd, 'Free shipping item discount is 0');
assertSameValue(25000, $shipResult->shippingDiscountAmountVnd, 'Free shipping capped at 25000');

// 2d. BuyXGetYStrategy (Buy 2 Get 1 across 4 units -> 1 cheapest unit = 50,000 VND free)
$bxgyVoucher = new PromotionVoucher(4, 'buy_x_get_y', ['buy_qty' => 2, 'get_qty' => 1, 'get_discount_percent' => 100]);
$bxgyResult = $strategyResolver->resolve('buy_x_get_y')->calculate($bxgyVoucher, $context);
assertSameValue(50000, $bxgyResult->discountAmountVnd, 'BXGY discounts cheapest unit');
assertSameValue([2 => 50000], $bxgyResult->itemAllocations, 'BXGY allocates to cheapest item index');

// 2e. ProductDiscountStrategy (category 10 only: Serum A 100k + Toner C 50k = 150k, 10% = 15k)
$prodVoucher = new PromotionVoucher(5, 'product_discount', ['category_group_ids' => [10], 'mode' => 'percentage', 'value' => 10]);
$prodResult = $strategyResolver->resolve('product_discount')->calculate($prodVoucher, $context);
assertSameValue(15000, $prodResult->discountAmountVnd, 'ProductDiscount only discounts matching category');
assertSameValue(false, isset($prodResult->itemAllocations[1]), 'Non-matching item receives no discount');

// 3. All 7 Conditions + AND / OR evaluator
$conditionsPass = [
    new PromotionCondition(1, 'min_order_amount', ['min_amount' => 500000]),
    new PromotionCondition(2, 'product', ['product_group_ids' => [2]]),
    new PromotionCondition(3, 'category', ['category_group_ids' => [10]]),
    new PromotionCondition(4, 'customer', ['segments' => ['vip'], 'first_order_only' => true]),
    new PromotionCondition(5, 'usage_limit', ['max_total_uses' => 10, 'max_per_customer' => 1]),
    new PromotionCondition(6, 'time', ['starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2026-12-31 23:59:59']),
    new PromotionCondition(7, 'quantity', ['min_quantity' => 4]),
];
$andEval = $conditionEvaluator->evaluate($conditionsPass, $context, 'AND');
assertSameValue(true, $andEval['valid'], 'All 7 conditions pass under AND');

$conditionsMixed = [
    new PromotionCondition(1, 'min_order_amount', ['min_amount' => 9999999]), // fail
    new PromotionCondition(2, 'customer', ['segments' => ['vip']]),          // pass
];
assertSameValue(false, $conditionEvaluator->evaluate($conditionsMixed, $context, 'AND')['valid'], 'AND fails when one fails');
assertSameValue(true, $conditionEvaluator->evaluate($conditionsMixed, $context, 'OR')['valid'], 'OR passes when one passes');

// 4. PromotionEngine end-to-end with in-memory repository stub
$inMemoryRepo = new class implements PromotionRepositoryInterface {
    /** @var array<string, array{coupon: PromotionCoupon, promotion: Promotion}> */
    public array $store = [];
    public function findByCouponCode(string $code, bool $forUpdate = false): ?array { return $this->store[strtoupper(trim($code))] ?? null; }
    public function getUsageCounts(int $promotionId, string $customerKey, bool $forUpdate = false): array { return ['total' => 0, 'customer' => 0]; }
    public function reserveUsage(int $orderId, int $promotionId, ?int $couponId, string $customerKey, int $discountAmountVnd): void {}
    public function updateUsageStatus(int $orderId, string $status): void {}
    public function saveOrderSnapshot(int $orderId, PromotionResult $result): void {}
    public function findOrderSnapshots(int $orderId): array { return []; }
};

$activePromo = new Promotion(
    id: 100,
    name: 'VIP Holiday 20%',
    status: 'active',
    conditionOperator: 'AND',
    priority: 10,
    startsAt: new DateTimeImmutable('2026-12-01 00:00:00'),
    endsAt: new DateTimeImmutable('2026-12-31 23:59:59'),
    isPublic: true,
    voucher: $pctVoucher,
    conditions: $conditionsPass
);
$inMemoryRepo->store['VIP20'] = [
    'coupon' => new PromotionCoupon(1, 100, 'VIP20', maxUses: 10, usedCount: 1, isActive: true),
    'promotion' => $activePromo,
];
$inMemoryRepo->store['EXHAUSTED'] = [
    'coupon' => new PromotionCoupon(2, 100, 'EXHAUSTED', maxUses: 5, usedCount: 5, isActive: true),
    'promotion' => $activePromo,
];

$engine = new PromotionEngine($inMemoryRepo, $conditionEvaluator, $strategyResolver);

$ok = $engine->apply('vip20', $context);
assertSameValue(true, $ok->applied, 'Engine applies valid coupon');
assertSameValue(80000, $ok->discountResult?->discountAmountVnd, 'Engine returns expected discount');
$snapshot = $ok->toSnapshotArray();
assertSameValue('VIP20', $snapshot['coupon_code'], 'Snapshot stores coupon code');
assertSameValue(80000, $snapshot['discount_amount_vnd'], 'Snapshot stores discount amount');

$missing = $engine->apply('NOPE', $context);
assertSameValue(false, $missing->applied, 'Engine rejects unknown coupon');
assertSameValue('Mã khuyến mãi không tồn tại.', $missing->rejectionReason, 'Engine returns missing reason');

$exhausted = $engine->apply('EXHAUSTED', $context);
assertSameValue(false, $exhausted->applied, 'Engine rejects exhausted coupon');
assertSameValue('Mã khuyến mãi đã hết lượt sử dụng.', $exhausted->rejectionReason, 'Engine returns exhausted reason');

echo "ALL PROMOTION ENGINE UNIT TESTS PASSED\n";
