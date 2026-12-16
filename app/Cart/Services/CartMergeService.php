<?php

final class CartMergeService
{
    public function __construct(private PDO $pdo, private CartRepository $carts, private CartItemRepository $items) {}

    public function merge(Customer $customer): CartMergeResult
    {
        $token = GuestCartCookie::readCartToken();
        if ($token === '') {
            return new CartMergeResult(false);
        }
        if ($this->pdo->inTransaction()) {
            throw new LogicException('Merge must own its commit before releasing the guest credential.');
        }
        $result = PdoTransaction::retryDeadlocks($this->pdo, function () use ($token, $customer): CartMergeResult {
            // Serialize merges to the same destination before locking the guest source.
            $target = $this->carts->customerCart($customer->id);
            $guest = $this->carts->guestCart($token, create: true, lock: true);
            if ($guest['status'] === 'merged') {
                return new CartMergeResult(false);
            }
            $source = (int)$guest['id'];
            if ($guest['expired'] || $guest['status'] === 'expired') {
                $this->carts->finishGuest($source, false);
                return new CartMergeResult(false, ['Giỏ khách đã hết hạn.']);
            }

            $warnings = [];
            foreach ($this->items->linesForMerge($source) as $row) {
                $group = (int)$row['product_group_id'];
                $variant = $row['variant_group_id'] === null ? null : (int)$row['variant_group_id'];
                $this->items->upsertItem($target, $group, $variant, (int)$row['quantity']);
                $quantity = $this->items->lineQuantity($target, $group, $variant);
                if ($this->items->getStockQuantity($group, $variant) < $quantity) {
                    $label = $variant === null ? "#$group" : "#$group (biến thể #$variant)";
                    $warnings[] = "Đã giữ $quantity sản phẩm $label trong giỏ. Vui lòng kiểm tra lại tình trạng hàng.";
                }
            }
            $this->items->clearCart($source);
            $this->carts->finishGuest($source, true);
            return new CartMergeResult(true, $warnings);
        });
        GuestCartCookie::forget();
        return $result;
    }

    public function attempt(Customer $customer): CartMergeResult
    {
        try {
            return $this->merge($customer);
        } catch (Throwable $error) {
            error_log('Cart merge failed: ' . $error->getCode());
            return new CartMergeResult(false, ['Chưa gộp được giỏ khách. Hệ thống sẽ thử lại khi tải giỏ hàng.'], retry: true);
        }
    }
}
