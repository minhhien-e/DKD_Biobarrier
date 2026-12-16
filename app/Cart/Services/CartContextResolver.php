<?php

final class CartContextResolver
{
    public function __construct(private CartRepository $carts) {}

    /** Resolve and lock the active cart inside the caller's transaction. */
    public function lockActiveCart(?Customer $customer, string $guestToken): ?int
    {
        if ($customer !== null) {
            return $this->carts->customerCart($customer->id);
        }
        $guest = $this->carts->guestCart($guestToken, create: true, lock: true);
        if ($guest['status'] !== 'active' || $guest['expired']) {
            if ($guest['expired']) {
                $this->carts->finishGuest((int)$guest['id'], false);
            }
            return null;
        }
        return (int)$guest['id'];
    }
}
