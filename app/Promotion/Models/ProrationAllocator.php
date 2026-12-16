<?php

final class ProrationAllocator
{
    /**
     * Prorate an integer VND discount across eligible line items with zero rounding drift.
     *
     * @param array<int, int> $eligibleLineTotals Map of item index => line total in VND
     * @return array<int, int> Map of item index => allocated discount in VND
     */
    public function allocate(array $eligibleLineTotals, int $totalDiscountVnd): array
    {
        $allocations = [];
        $positive = array_filter($eligibleLineTotals, static fn(int $amount): bool => $amount > 0);
        $base = array_sum($positive);

        if ($totalDiscountVnd <= 0 || $base <= 0) {
            foreach (array_keys($eligibleLineTotals) as $index) {
                $allocations[$index] = 0;
            }
            return $allocations;
        }

        $remainingDiscount = min($totalDiscountVnd, $base);
        $remainingBase = $base;

        foreach ($eligibleLineTotals as $index => $amount) {
            if ($amount <= 0) {
                $allocations[$index] = 0;
                continue;
            }

            if ($amount === $remainingBase) {
                $share = $remainingDiscount;
            } else {
                $share = (int) intdiv($remainingDiscount * $amount * 2 + $remainingBase, $remainingBase * 2);
                $share = min($share, $remainingDiscount, $amount);
            }

            $allocations[$index] = $share;
            $remainingBase -= $amount;
            $remainingDiscount -= $share;
        }

        return $allocations;
    }

    /**
     * Calculate exact refund amount in VND for returning part of an order item.
     */
    public function calculatePartialRefund(int $lineTotalVnd, int $allocatedDiscountVnd, int $orderedQty, int $returnQty): int
    {
        if ($orderedQty <= 0 || $returnQty <= 0) {
            return 0;
        }
        $qty = min($returnQty, $orderedQty);
        $netPaid = max(0, $lineTotalVnd - $allocatedDiscountVnd);
        if ($qty === $orderedQty) {
            return $netPaid;
        }
        return (int) intdiv($netPaid * $qty, $orderedQty);
    }
}
