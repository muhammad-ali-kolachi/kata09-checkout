<?php

declare(strict_types=1);

namespace Kata\Checkout\Offer;

use Kata\Checkout\Basket;

/**
 * A cross-item deal: one of each listed SKU for a fixed price,
 * e.g. "meal deal: C + D for 30".
 *
 * Not required by the kata; it shows why offers receive the whole
 * basket rather than just the quantity of a single SKU.
 */
final class Bundle implements Offer
{
    /** @var list<string> */
    private readonly array $skus;

    /** @param list<string> $skus */
    public function __construct(array $skus, private readonly int $price)
    {
        if (count($skus) < 2) {
            throw new \InvalidArgumentException('A bundle needs at least two different items.');
        }
        if (count(array_unique($skus)) !== count($skus)) {
            throw new \InvalidArgumentException('A bundle cannot list the same item twice.');
        }
        if ($price < 0) {
            throw new \InvalidArgumentException('Bundle price cannot be negative.');
        }

        $this->skus = array_values($skus);
    }

    public function apply(Basket $basket): int
    {
        $bundles = min(array_map($basket->quantityOf(...), $this->skus));

        foreach ($this->skus as $sku) {
            $basket->take($sku, $bundles);
        }

        return $bundles * $this->price;
    }
}
