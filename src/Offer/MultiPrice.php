<?php

declare(strict_types=1);

namespace Kata\Checkout\Offer;

use Kata\Checkout\Basket;

/**
 * "Buy N of SKU for a fixed price", e.g. 3 x A for 130.
 *
 * Applies as many times as possible; leftovers fall through to unit price.
 */
final class MultiPrice implements Offer
{
    public function __construct(
        private readonly string $sku,
        private readonly int $quantity,
        private readonly int $price,
    ) {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Offer quantity must be at least 1.');
        }
        if ($price < 0) {
            throw new \InvalidArgumentException('Offer price cannot be negative.');
        }
    }

    public function apply(Basket $basket): int
    {
        $bundles = intdiv($basket->quantityOf($this->sku), $this->quantity);
        $basket->take($this->sku, $bundles * $this->quantity);

        return $bundles * $this->price;
    }
}
