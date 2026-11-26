<?php

declare(strict_types=1);

namespace Kata\Checkout;

use Kata\Checkout\Offer\Offer;

/**
 * This week's prices: a unit price per SKU plus an ordered list of offers.
 *
 * Pricing algorithm:
 *   1. Each offer, in the order given, claims the items it applies to
 *      from the basket and returns what it charges for them.
 *   2. Anything left unclaimed is charged at its unit price.
 *
 * New styles of pricing are added by writing a new Offer implementation;
 * neither this class nor Checkout needs to change.
 */
final class PricingRules
{
    /** @var array<string, int> */
    private array $unitPrices;

    /** @var list<Offer> */
    private array $offers;

    /**
     * @param array<string, int> $unitPrices SKU => price in cents
     * @param list<Offer>        $offers     applied in order (first wins)
     */
    public function __construct(array $unitPrices, array $offers = [])
    {
        foreach ($unitPrices as $sku => $price) {
            if (!is_int($price) || $price < 0) {
                throw new \InvalidArgumentException("Unit price for '$sku' must be a non-negative integer (cents).");
            }
        }

        foreach ($offers as $offer) {
            if (!$offer instanceof Offer) {
                throw new \InvalidArgumentException('Every offer must implement ' . Offer::class . '.');
            }
        }

        $this->unitPrices = $unitPrices;
        $this->offers = array_values($offers);
    }

    public function canPrice(string $sku): bool
    {
        return array_key_exists($sku, $this->unitPrices);
    }

    public function priceOf(Basket $basket): int
    {
        $total = 0;

        foreach ($this->offers as $offer) {
            $total += $offer->apply($basket);
        }

        foreach ($basket->remaining() as $sku => $quantity) {
            if (!$this->canPrice((string) $sku)) {
                throw new UnknownItemException((string) $sku);
            }
            $total += $quantity * $this->unitPrices[$sku];
        }

        return $total;
    }
}
