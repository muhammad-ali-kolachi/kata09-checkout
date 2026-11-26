<?php

declare(strict_types=1);

namespace Kata\Checkout\Offer;

use Kata\Checkout\Basket;

/**
 * "Buy N, get M free", e.g. buy 2 C, get 1 C free.
 *
 * It only claims the FREE items (charging 0); the items being paid for
 * stay in the basket and are charged at their normal unit price. So the
 * offer never needs to know the price, and a price change can't leave
 * it out of date.
 *
 * Not required by the kata; included to show that a new style of pricing
 * rule plugs in without touching Checkout or PricingRules.
 */
final class BuyNGetMFree implements Offer
{
    public function __construct(
        private readonly string $sku,
        private readonly int $buy,
        private readonly int $free,
    ) {
        if ($buy < 1 || $free < 1) {
            throw new \InvalidArgumentException('Both "buy" and "free" quantities must be at least 1.');
        }
    }

    public function apply(Basket $basket): int
    {
        $groups = intdiv($basket->quantityOf($this->sku), $this->buy + $this->free);
        $basket->take($this->sku, $groups * $this->free);

        return 0;
    }
}
